<?php

namespace Tests\Feature;

use App\Models\EccdRecord;
use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\ItemSection;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class EccdEvaluationTest extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    private User $worker;

    private SchoolYear $year;

    private const DATE = '2026-12-10';

    // Sets a stable test date and a real active year for the assessment routes.
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse(self::DATE.' 10:00'));
        $this->year = $this->createActiveSchoolYear();
        $this->worker = $this->account('teacher');
        $this->actingAs($this->worker);
    }

    // Confirms selection and prevents a second Record 1 draft in the same term.
    public function test_opening_is_read_only_and_record_one_has_one_evaluation_per_term(): void
    {
        $child = $this->child($this->worker, attributes: ['date_of_birth' => '2025-06-20']);
        $this->get(route('teacher.eccd.index', ['student_id' => $child->id, 'age_group' => '3-5', 'evaluation' => 3]))
            ->assertRedirectToRoute('children.eccd', $child);
        $this->get(route('children.eccd', $child))->assertOk();
        $this->get(route('children.eccd.create', $child))->assertOk()->assertSee('13-18 months')->assertSee('1 yr 5 mo 20 d');
        $this->assertDatabaseCount('eccd_evaluations', 0);
        $this->assertDatabaseCount('eccd_evaluation_items', 0);
        $this->assertDatabaseCount('eccd_records', 0);

        $section = $this->section($this->year, $this->worker);
        $enrollment = $child->enrollments()->create([
            'school_year_id' => $this->year->id, 'section_id' => $section->id, 'enrolled_on' => '2026-07-01',
            'age_months_at_start' => 11, 'eligibility' => 'eligible',
        ]);
        $evaluation = $this->start($child);
        $this->assertSame(Instrument::RecordOne, $evaluation->instrument);
        $this->assertSame([4, 13, 18], [$evaluation->sequence, $evaluation->window_min_months, $evaluation->window_max_months]);
        $this->assertSame(2, $evaluation->term->number);
        $this->assertSame([1, 5, 20, 17], [$evaluation->age_years, $evaluation->age_months, $evaluation->age_days, $evaluation->age_total_months]);
        $this->assertSame($enrollment->id, $evaluation->enrollment_id);
        $this->get(route('eccd.evaluations.checklist', $evaluation))->assertOk()
            ->assertSee('Infant lifts head when held standing')->assertSee('Parent report is enough');
        $this->assertDatabaseCount('eccd_evaluation_items', 0);

        $this->postJson(route('children.eccd.store', $child), $this->eccdDetails(self::DATE))
            ->assertUnprocessable()->assertJsonValidationErrors('tested_on');
        $this->assertDatabaseCount('eccd_evaluations', 1);
    }

    // Maps the three Record 2 columns to the terms and refuses a duplicate or a child aged six.
    public function test_record_two_uses_three_separate_slots_and_enforces_the_age_limit(): void
    {
        $child = $this->child($this->worker, attributes: ['date_of_birth' => '2022-08-20']);
        $this->travelTo(CarbonImmutable::parse('2027-02-10 10:00'));
        $first = $this->start($child, ['tested_on' => '2026-08-10']);
        $second = $this->start($child, ['tested_on' => '2026-12-10']);
        $third = $this->start($child, ['tested_on' => '2027-02-10']);
        $this->assertSame([1, 2, 3], [$first->bookletSequence(), $second->bookletSequence(), $third->bookletSequence()]);
        $this->assertSame(Instrument::RecordTwo, $third->instrument);
        $this->assertNull($first->window_min_months);
        $this->assertNull($first->start_point);
        $item = $this->items(Instrument::RecordTwo)->first();
        $this->mark($first, $item, Mark::Present)->assertRedirect();
        $this->assertDatabaseHas('eccd_evaluation_items', ['evaluation_id' => $first->id, 'item_id' => $item->id]);
        $this->assertDatabaseMissing('eccd_evaluation_items', ['evaluation_id' => $second->id, 'item_id' => $item->id]);
        $this->postJson(route('children.eccd.store', $child), $this->eccdDetails(self::DATE))
            ->assertUnprocessable()->assertJsonValidationErrors('tested_on');

        $six = $this->child($this->worker, attributes: ['date_of_birth' => '2020-12-10']);
        $this->postJson(route('children.eccd.store', $six), $this->eccdDetails(self::DATE))
            ->assertUnprocessable()->assertJsonValidationErrors('tested_on');
    }

    // Validates the child snapshot and refuses marks outside the saved booklet.
    public function test_assessment_forms_reject_invalid_dates_snapshot_fields_and_items(): void
    {
        $child = $this->child($this->worker);
        $url = route('children.eccd.store', $child);
        $this->postJson($url, $this->eccdDetails('2026-12-11'))->assertUnprocessable()->assertJsonValidationErrors('tested_on');
        $this->postJson($url, $this->eccdDetails(self::DATE, [
            'siblings_count' => -1, 'birth_order' => 0, 'school_name' => '',
            'examiner_notes' => ['unrecognized_prompt' => 'Unexpected'],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['siblings_count', 'birth_order', 'school_name', 'examiner_notes']);
        $this->assertDatabaseCount('eccd_evaluations', 0);

        $evaluation = $this->start($child);
        $outside = $this->items(Instrument::RecordOne)->first();
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $outside]), ['revision' => 0, 'mark' => Mark::Present->value])->assertNotFound();
        $item = $this->items(Instrument::RecordTwo)->first();
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $item]), ['revision' => 0, 'mark' => Mark::CreditedSkip->value])
            ->assertUnprocessable()->assertJsonValidationErrors('mark');
        $this->assertDatabaseCount('eccd_evaluation_items', 0);
    }

    // Shows the active domain page, advances to the correct page after saving and retains the full review.
    public function test_checklist_tabs_paginate_only_the_selected_domain_and_keep_progress(): void
    {
        config(['kidlink.eccd.items_per_page' => 2]);
        $evaluation = $this->start($this->child($this->worker, attributes: ['date_of_birth' => '2026-01-01']));
        $items = $this->items(Instrument::RecordOne);
        $other = EccdDomain::query()->where('instrument', Instrument::RecordOne->value)
            ->where('key', 'fine_motor')->sole()->items()->firstOrFail();
        $url = route('eccd.evaluations.checklist', [$evaluation, 'gross_motor']);

        $this->get($url)->assertOk()
            ->assertSee('id="item-'.$items[0]->id.'"', false)
            ->assertDontSee('id="item-'.$items[2]->id.'"', false)
            ->assertDontSee('id="item-'.$other->id.'"', false)
            ->assertSee(__('eccd_checklist.progress', ['done' => 0, 'total' => $items->count()]))
            ->assertSee(__('school_year.pagination.next'));
        $this->mark($evaluation, $items[0], Mark::Present)->assertSessionHasNoErrors();
        $this->mark($evaluation, $items[1], Mark::Present)
            ->assertRedirect($url.'?page=2#item-'.$items[2]->id)->assertSessionHasNoErrors();

        $this->get($url.'?page=2')->assertOk()->assertSee('id="item-'.$items[2]->id.'"', false)
            ->assertDontSee('id="item-'.$items[0]->id.'"', false)
            ->assertSee(__('school_year.pagination.previous'))
            ->assertSee(__('eccd_checklist.progress', ['done' => 2, 'total' => $items->count()]));
        $this->get(route('eccd.evaluations.checklist', [$evaluation, 'fine_motor']))->assertOk()
            ->assertSee('id="item-'.$other->id.'"', false)->assertDontSee('id="item-'.$items[0]->id.'"', false);
        $this->get(route('eccd.evaluations.review', $evaluation))->assertOk()
            ->assertSee($items[0]->text)->assertSee($items[2]->text)->assertSee($other->text);
    }

    // Requires an absent comment and applies and reverses the consecutive-hyphen rule across pages.
    public function test_record_one_stops_a_domain_and_undo_restores_the_remaining_items(): void
    {
        config(['kidlink.eccd.items_per_page' => 2]);
        $child = $this->child($this->worker, attributes: ['date_of_birth' => '2026-01-01']);
        $evaluation = $this->start($child);
        $items = $this->items(Instrument::RecordOne);
        $limit = config('kidlink.eccd.stop_after_absences');
        $this->postJson(route('children.eccd.store', $child), $this->eccdDetails('2026-08-01', ['start_point' => 'optional_start']))
            ->assertUnprocessable()->assertJsonValidationErrors('start_point');
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $items[0]]), ['revision' => 0, 'mark' => Mark::Absent->value])
            ->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $items[1]]), ['revision' => 0, 'mark' => Mark::Present->value])
            ->assertUnprocessable()->assertJsonValidationErrors('mark');

        foreach ($items->take($limit) as $item) {
            $this->mark($evaluation, $item, Mark::Absent, 'Skill was not demonstrated.')->assertRedirect()->assertSessionHasNoErrors();
        }

        $this->get(route('eccd.evaluations.checklist', [$evaluation, 'gross_motor', 'page' => 3]))->assertOk()
            ->assertSee('stopped after 5 consecutive hyphens')->assertSee('Undo last mark');
        $this->assertSame($items->count() - $limit, $evaluation->marks()->where('mark', Mark::NotAdministered->value)->count());
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $items[$limit]]), [
            'revision' => $evaluation->refresh()->revision, 'mark' => Mark::Present->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('mark');

        $this->delete(route('eccd.evaluations.undo', [$evaluation, $items[$limit - 1]]), ['revision' => $evaluation->revision])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($limit - 1, $evaluation->marks()->count());
        $this->mark($evaluation, $items[$limit - 1], Mark::Present)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, $evaluation->marks()->where('mark', Mark::NotAdministered->value)->count());
    }

    // Credits every skipped infant item and protects an already adopted starting point.
    public function test_an_eligible_optional_start_credits_the_infant_items(): void
    {
        $child = $this->child($this->worker, attributes: ['date_of_birth' => '2025-06-20']);
        $evaluation = $this->start($child);
        $this->get(route('eccd.evaluations.checklist', $evaluation))->assertOk()->assertSee('Optional starting point');
        $this->put(route('eccd.evaluations.start-point', $evaluation), ['revision' => $evaluation->revision, 'start_point' => 'optional_start'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $items = $this->items(Instrument::RecordOne);
        $infants = $items->where('section', ItemSection::Infant)->count();
        $firstOptional = $items->firstWhere('section', ItemSection::Optional);

        $this->assertDatabaseHas('eccd_evaluation_items', ['evaluation_id' => $evaluation->id, 'item_id' => $items[0]->id, 'mark' => Mark::CreditedSkip->value]);
        $this->mark($evaluation, $firstOptional, Mark::Present)->assertRedirect()->assertSessionHasNoErrors();
        $raw = app(EccdScoring::class)->domainScores($evaluation)->firstWhere('domain_id', $firstOptional->domain_id);
        $this->assertSame($infants + 1, $raw->raw);

        $this->putJson(route('eccd.evaluations.update', $evaluation), $this->eccdDetails(self::DATE, [
            'revision' => $evaluation->refresh()->revision, 'start_point' => 'item_one',
        ]))->assertUnprocessable()->assertJsonValidationErrors('start_point');
    }

    // Identifies unmarked items and missing absent comments before publishing a Record 2 draft.
    public function test_review_shows_unmarked_items_and_missing_comments_and_blocks_publication(): void
    {
        $evaluation = $this->start($this->child($this->worker));
        $item = $this->items(Instrument::RecordTwo)->first();
        $evaluation->marks()->create(['item_id' => $item->id, 'mark' => Mark::Absent]);

        $this->get(route('eccd.evaluations.review', $evaluation))->assertOk()
            ->assertSee('Missing comments')->assertSee('Unmarked')->assertSee($item->text);
        $this->postJson(route('eccd.evaluations.finalize', $evaluation), ['review_token' => 'unreviewed'])
            ->assertUnprocessable()->assertJsonValidationErrors('marks');
        $this->assertSame(EvaluationStatus::Draft, $evaluation->refresh()->status);
    }

    // Verifies the published domain scores, checked review revision, and write lock.
    public function test_finalization_matches_the_official_tables_and_locks_every_write_route(): void
    {
        $evaluation = $this->start($this->child($this->worker));
        $expected = $this->completeRecordTwo($evaluation);
        $review = $this->get(route('eccd.evaluations.review', $evaluation))->assertOk();
        $first = $this->items(Instrument::RecordTwo)->first();
        $this->mark($evaluation, $first, Mark::Present)->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson(route('eccd.evaluations.finalize', $evaluation), ['review_token' => $review->viewData('token')])
            ->assertUnprocessable()->assertJsonValidationErrors('review_token');

        $this->publish($evaluation);
        $evaluation->refresh();
        $this->assertSame(EvaluationStatus::Finalized, $evaluation->status);
        $this->assertSame($this->worker->id, $evaluation->finalized_by);
        $this->assertSame($expected['sum'], $evaluation->sum_scaled);
        $this->assertSame($expected['standard'], $evaluation->standard_score);
        $this->assertSame($expected['band'], $evaluation->interpretation?->label);
        $this->assertSame($expected['referral'], $evaluation->needs_referral);
        $this->assertSame($expected['scores'], $evaluation->scores()->orderBy('domain_id')->get(['domain_id', 'raw', 'scaled'])->toArray());
        $this->assertDatabaseHas('audit_logs', ['subject_id' => (string) $evaluation->id, 'action' => AuditAction::EccdFinalized->value]);
        $this->get(route('eccd.evaluations.results', $evaluation))->assertOk()->assertSee('Scaled-score profile')->assertSee('Standard scores across evaluations');
        $this->get(route('eccd.evaluations.checklist', $evaluation))->assertForbidden();

        foreach ([
            ['PUT', 'mark', [$evaluation, $first]], ['DELETE', 'undo', [$evaluation, $first]],
            ['PUT', 'update', [$evaluation]], ['POST', 'finalize', [$evaluation]],
            ['PUT', 'start-point', [$evaluation]],
        ] as [$method, $route, $parameters]) {
            $this->json($method, route('eccd.evaluations.'.$route, $parameters))->assertForbidden();
        }
    }

    // Locks the older staff, parent, and child access paths to their appropriate scope.
    public function test_workers_parents_and_students_cannot_write_or_open_another_childs_assessment(): void
    {
        $child = $this->child($this->worker);
        $evaluation = $this->start($child);
        $item = $this->items(Instrument::RecordTwo)->first();
        $other = $this->account('teacher');
        $this->actingAs($other)->get(route('children.eccd', $child))->assertForbidden();
        $this->get(route('children.eccd.create', $child))->assertForbidden();
        $this->postJson(route('children.eccd.store', $child), $this->eccdDetails(self::DATE))->assertForbidden();
        $this->putJson(route('eccd.evaluations.mark', [$evaluation, $item]), ['revision' => 0, 'mark' => Mark::Present->value])
            ->assertForbidden();

        $parent = $this->account('parent');
        $this->linkGuardian($child, $parent);
        foreach ([$parent, $this->account('student')] as $actor) {
            $this->actingAs($actor)->get(route('children.eccd', $child))->assertForbidden();
            $this->get(route('eccd.evaluations.checklist', $evaluation))->assertForbidden();
            $this->get(route('eccd.evaluations.print', $evaluation))->assertForbidden();
            $this->postJson(route('children.eccd.store', $child), $this->eccdDetails(self::DATE))->assertForbidden();
        }
    }

    // Publishes the raw and scaled scores when the official standard table omits their sum.
    public function test_a_missing_standard_score_is_displayed_as_a_published_gap(): void
    {
        $evaluation = $this->start($this->child($this->worker, attributes: ['date_of_birth' => '2023-04-01']));
        $expected = $this->completeRecordTwo($evaluation, allPresent: true);
        $this->assertNull($expected['standard']);
        $this->publish($evaluation);

        $this->assertSame($expected['sum'], $evaluation->refresh()->sum_scaled);
        $this->assertNull($evaluation->standard_score);
        $this->assertNull($evaluation->interpretation_band);
        $this->get(route('eccd.evaluations.results', $evaluation))->assertOk()
            ->assertSee(__('eccd_checklist.no_official_score'));
    }

    // Requires a Super Admin reason, preserves the draft responses, and clears published results.
    public function test_super_admin_can_reopen_with_a_reason_and_audit(): void
    {
        $evaluation = $this->start($this->child($this->worker));
        $this->completeRecordTwo($evaluation);
        $this->publish($evaluation);
        $this->postJson(route('admin.eccd.reopen', $evaluation), ['reason' => 'Correct a mark.'])->assertForbidden();

        $admin = $this->account('super_admin');
        $this->actingAs($admin)->postJson(route('admin.eccd.reopen', $evaluation), ['reason' => '  '])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $reason = 'An examiner verified the observation was entered for the wrong item.';
        $this->post(route('admin.eccd.reopen', $evaluation), ['reason' => $reason])->assertRedirectToRoute('children.eccd', $evaluation->student_id);

        $evaluation->refresh();
        $this->assertSame(EvaluationStatus::Draft, $evaluation->status);
        $this->assertNull($evaluation->sum_scaled);
        $this->assertNull($evaluation->standard_score);
        $this->assertNull($evaluation->interpretation_band);
        $this->assertNull($evaluation->finalized_at);
        $this->assertNull($evaluation->finalized_by);
        $this->assertFalse($evaluation->needs_referral);
        $this->assertSame(109, $evaluation->marks()->count());
        $this->assertSame(0, $evaluation->scores()->count());

        $audit = AuditLog::where('action', AuditAction::EccdReopened->value)->sole();
        $this->assertSame($reason, $audit->after['reason']);
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertSame('finalized', $audit->before['status']);
        $this->assertCount(7, $audit->before['domain_scores']);
        $this->actingAs($this->worker)->get(route('eccd.evaluations.checklist', $evaluation))->assertOk();
        $this->publish($evaluation);
        $this->assertSame(7, $evaluation->scores()->count());
    }

    // Renders the two guardians, saved snapshot, assessment marks and charts in booklet order.
    public function test_printable_record_has_profile_notes_and_evaluation_columns(): void
    {
        $child = $this->child($this->worker, attributes: ['address_barangay' => 'San Jose', 'address_city' => 'Iloilo City', 'address_province' => 'Iloilo', 'address_region' => 'Western Visayas']);
        $mother = $this->linkGuardian($child, $this->account('parent'));
        $mother->update(['educational_attainment' => 'college_graduate']);
        $father = Guardian::create([
            'first_name' => 'Luis', 'last_name' => 'Rivera', 'date_of_birth' => '1993-05-15',
            'occupation' => 'Carpenter', 'educational_attainment' => 'high_school_graduate',
        ]);
        $child->guardians()->attach($father->id, ['relationship' => 'father', 'is_primary' => true]);
        $first = $this->start($child, ['tested_on' => '2026-09-20']);
        $this->completeRecordTwo($first);
        $this->publish($first);
        $second = $this->start($child);
        $this->completeRecordTwo($second);
        $this->publish($second);

        $response = $this->get(route('eccd.evaluations.print', $second))->assertOk()
            ->assertSeeInOrder(['Sociodemographic Profile', 'eccd-checklist-table text-sm', "Examiner's Notes", 'Scaled-score profile', 'Standard scores across evaluations'])
            ->assertSee('Luis Rivera')->assertSee('Ana Rivera')->assertSee('Carpenter')->assertSee('Baker')
            ->assertSee(__('profiling.education.college_graduate'))->assertSee('San Jose')->assertSee('Western Visayas')->assertSee('Riverside Learning Center')
            ->assertSee('A quiet room for reading.')->assertSee('Evaluation 1')->assertSee('Evaluation 2')
            ->assertSee('Skill was not demonstrated.')->assertSee('✓');
        $this->assertSame(3, substr_count($response->getContent(), '<svg class="eccd-chart'));
    }

    // Leaves legacy observations in place and removes the retired write endpoints.
    public function test_legacy_observations_are_read_only_and_old_writes_are_gone(): void
    {
        $child = $this->child($this->worker);
        $legacy = EccdRecord::create(['student_id' => $child->id, 'domain' => 'Gross Motor',
            'indicator' => 'Legacy balance note', 'status' => 'In Progress', 'assessed_by' => $this->worker->id]);
        $this->get(route('children.eccd', $child))->assertOk()->assertSee('Legacy observations')->assertSee($legacy->indicator);
        $this->post('/teacher/eccd/update', ['record_id' => $legacy->id])->assertNotFound();
        $this->post('/teacher/eccd/save', ['student_id' => $child->id])->assertNotFound();
        $this->assertSame('In Progress', $legacy->refresh()->status);
    }

    // Saves a draft through the authorized HTTP entry point.
    private function start(Student $child, array $overrides = []): EccdEvaluation
    {
        $this->post(route('children.eccd.store', $child), $this->eccdDetails(self::DATE, $overrides))
            ->assertRedirect()->assertSessionHasNoErrors();

        return EccdEvaluation::where('student_id', $child->id)->latest('id')->firstOrFail();
    }

    // Retrieves the printed first domain in item order for marking tests.
    private function items(Instrument $instrument): \Illuminate\Database\Eloquent\Collection
    {
        return EccdDomain::where('instrument', $instrument->value)->orderBy('position')->firstOrFail()->items()->get();
    }

    // Records an answer through the same optimistic revision check as the checklist form.
    private function mark(EccdEvaluation $evaluation, EccdItem $item, Mark $mark, ?string $comment = null): \Illuminate\Testing\TestResponse
    {
        return $this->put(route('eccd.evaluations.mark', [$evaluation, $item]), [
            'revision' => $evaluation->refresh()->revision, 'mark' => $mark->value, 'comment' => $comment,
        ]);
    }

    // Reviews and publishes the current saved assessment revision.
    private function publish(EccdEvaluation $evaluation): void
    {
        $review = $this->get(route('eccd.evaluations.review', $evaluation))->assertOk();
        $this->assertNotNull($review->viewData('token'));
        $this->post(route('eccd.evaluations.finalize', $evaluation), ['review_token' => $review->viewData('token')])
            ->assertRedirectToRoute('eccd.evaluations.results', $evaluation);
    }

    // Seeds responses for a full assessment and derives every expected score from the sources.
    private function completeRecordTwo(EccdEvaluation $evaluation, bool $allPresent = false): array
    {
        $tables = collect($this->source('scaled-scores')['tables'])->where('instrument', Instrument::RecordTwo->value);
        $bands = $tables->where('age_band.min_months', '<=', $evaluation->age_total_months)
            ->where('age_band.max_months', '>=', $evaluation->age_total_months)->sole()['domains'];
        $aliases = array_flip(config('kidlink.eccd.score_domain_aliases'));
        $domains = EccdDomain::where('instrument', Instrument::RecordTwo->value)->with('items')->orderBy('id')->get();
        $responses = [];
        $scores = [];
        foreach ($domains as $domain) {
            $cells = collect($bands[$aliases[$domain->key] ?? $domain->key]);
            $cell = $allPresent ? $cells->last() : $cells->firstWhere('scaled', '>=', 9);
            $raw = $allPresent ? $cell['raw_max'] : $cell['raw_min'];
            $scores[] = ['domain_id' => $domain->id, 'raw' => $raw, 'scaled' => $cell['scaled']];
            foreach ($domain->items as $item) {
                $present = $item->number <= $raw;
                $responses[] = ['evaluation_id' => $evaluation->id, 'item_id' => $item->id,
                    'mark' => $present ? Mark::Present->value : Mark::Absent->value,
                    'comment' => $present ? null : 'Skill was not demonstrated.'];
            }
        }
        DB::table('eccd_evaluation_items')->insert($responses);

        $sum = array_sum(array_column($scores, 'scaled'));
        $rows = collect($this->source('standard-scores')['tables'])->firstWhere('instrument', Instrument::RecordTwo->value)['rows'];
        $standard = collect($rows)->firstWhere('sum_min', $sum)['standard_score'] ?? null;
        $bands = collect($this->source('interpretation')['standard_score_bands']);
        // Finds the printed interpretation whose limits contain the expected score.
        $band = $standard === null ? null : $bands->first(static fn (array $band): bool =>
            ($band['min_score'] === null || $band['min_score'] <= $standard)
            && ($band['max_score'] === null || $band['max_score'] >= $standard)
        )['label'];

        return ['scores' => $scores, 'sum' => $sum, 'standard' => $standard, 'band' => $band, 'referral' => false];
    }

    // Reads fixture expectations from the verified JSON directly.
    private function source(string $file): array
    {
        return json_decode(file_get_contents(database_path('data/eccd/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
