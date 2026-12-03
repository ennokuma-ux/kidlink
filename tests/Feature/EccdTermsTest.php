<?php

namespace Tests\Feature;

use App\Models\GameScore;
use App\Models\Student;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Enums\StartPoint;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdChecklist;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

final class EccdTermsTest extends TestCase
{
    use CreatesEccdFixtures;
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Verifies default dates, setup authorization, validation, and the before and after audit.
    public function test_super_admin_configures_exactly_three_terms_inside_the_year(): void
    {
        $admin = $this->account('super_admin');
        $this->actingAs($admin)->post(route('admin.school-years.store'), [
            'label' => '2026-2027', 'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31',
        ])->assertSessionHasNoErrors();
        $year = SchoolYear::query()->sole();
        $data = [];
        foreach ($year->assessmentTerms as $term) {
            $data[] = [
                'name' => 'Cycle '.$term->number, 'starts_on' => $term->starts_on->toDateString(), 'ends_on' => $term->ends_on->toDateString(),
            ];
        }
        $this->assertSame(['2026-06-01', '2026-09-30', '2027-01-30'], array_column($data, 'starts_on'));
        $this->assertSame(['2026-09-29', '2027-01-29', '2027-05-31'], array_column($data, 'ends_on'));

        $url = route('admin.school-years.assessment-terms.update', $year);
        $this->actingAs($this->account('teacher'))->putJson($url, ['terms' => $data])->assertForbidden();
        $this->actingAs($this->account('parent'))->putJson($url, ['terms' => $data])->assertForbidden();
        $this->actingAs($admin)->putJson($url, ['terms' => array_slice($data, 0, 2)])->assertUnprocessable()->assertJsonValidationErrors('terms');
        $this->putJson($url, ['terms' => [...$data, $data[2]]])->assertUnprocessable()->assertJsonValidationErrors('terms');
        $invalid = $data;
        $invalid[0]['starts_on'] = '2026-05-31';
        $invalid[1]['starts_on'] = '2026-09-29';
        $this->putJson($url, ['terms' => $invalid])->assertUnprocessable()
            ->assertJsonValidationErrors(['terms.0.ends_on', 'terms.1.starts_on']);
        $this->assertDatabaseMissing('audit_logs', ['action' => AuditAction::AssessmentTermsUpdated->value]);

        $data[0]['ends_on'] = '2026-09-27';
        $this->put($url, ['terms' => $data])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('admin.school-years.show', $year))->assertOk()->assertSee('Cycle 1');
        $audit = AuditLog::query()->where('action', AuditAction::AssessmentTermsUpdated->value)->sole();
        $this->assertSame($admin->id, $audit->user_id);
        $this->assertStringStartsWith('2026-09-29', $audit->before['terms'][0]['ends_on']);
        $this->assertStringStartsWith('2026-09-27', $audit->after['terms'][0]['ends_on']);
        $this->assertSame('Cycle 1', $audit->after['terms'][0]['name']);
        $year->update(['status' => SchoolYearStatus::Closed]);
        $this->putJson($url, ['terms' => $data])->assertUnprocessable()->assertJsonValidationErrors('school_year');
    }

    // Shows the same due status on the CDW roster and child page and lets closure proceed with missing terms.
    public function test_term_statuses_use_finalization_and_closure_lists_missing_terms(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-29 10:00'));
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $student = $this->child($worker);
        $this->enroll($student, $this->section($year, $worker));
        $term = $year->assessmentTerms()->firstOrFail();
        $draft = $this->storedEccdEvaluation($student, [
            'assessment_term_id' => $term->id, 'status' => EvaluationStatus::Draft, 'tested_on' => '2026-09-05',
        ]);

        $roster = route('teacher.eccd.index');
        $this->actingAs($worker)->get($roster)->assertOk()->assertSeeInOrder(['Term 1', 'Due', 'Term 2', 'Not yet open', 'Term 3']);
        $this->travelTo(CarbonImmutable::parse('2026-09-30 10:00'));
        $response = $this->get(route('children.eccd', $student))->assertOk()
            ->assertSeeInOrder(['Term 1', 'Overdue', '2026-09-29', 'Term 2', 'Due', 'Term 3', 'Not yet open']);
        $this->assertSame([DueStatus::Overdue, DueStatus::Due, DueStatus::NotYetOpen], array_column($response->viewData('termStatuses'), 'status'));

        $draft->update(['status' => EvaluationStatus::Finalized, 'finalized_at' => now()]);
        $this->get($roster)->assertOk()->assertSeeInOrder(['Term 1', 'Done', 'Term 2', 'Due', 'Term 3', 'Not yet open']);
        $termTwo = $year->assessmentTerms()->where('number', 2)->sole();
        $this->storedEccdEvaluation($student, [
            'assessment_term_id' => $termTwo->id, 'sequence' => 2, 'tested_on' => '2026-09-30', 'status' => EvaluationStatus::Draft,
        ]);

        $this->actingAs($this->account('teacher'))->get(route('children.eccd', $student))->assertForbidden();
        $page = $this->actingAs($this->account('super_admin'))->get(route('admin.school-years.show', $year))->assertOk()
            ->assertSee(trans_choice('eccd_terms.missing_warning', 2))->assertSee($student->name);
        $this->assertSame([2, 3], $page->viewData('missingTermEvaluations')->getCollection()->pluck('term_number')->all());
        $this->post(route('admin.school-years.close', $year))->assertSessionHasNoErrors();
        $this->assertSame(SchoolYearStatus::Closed, $year->refresh()->status);
    }

    // Finalizes the same Record 1 window in two terms and prints only the newer result.
    public function test_record_one_term_recheck_preserves_the_window_rules_and_full_history(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-02 10:00'));
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $student = $this->child($worker, attributes: ['date_of_birth' => '2025-05-01']);
        $this->enroll($student, $this->section($year, $worker));
        $this->actingAs($worker);
        $url = route('children.eccd.store', $student);
        $terms = $year->assessmentTerms;
        $this->postJson($url, $this->eccdDetails('2026-09-28', ['term_id' => $terms[2]->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('tested_on');

        $first = $this->publishedRecordOne($student, $terms[0]->id, '2026-10-01');
        $second = $this->publishedRecordOne($student, $terms[1]->id, '2026-10-02');
        $this->assertSame([$terms[0]->id, $terms[1]->id], [$first->assessment_term_id, $second->assessment_term_id]);
        $this->assertSame([13, 18], [$second->window_min_months, $second->window_max_months]);
        $this->assertSame($first->bookletSequence(), $second->bookletSequence());
        $this->assertFalse($first->is_term_recheck);
        $this->assertTrue($second->is_term_recheck);
        $this->assertGreaterThan(0, $second->marks()->where('mark', Mark::CreditedSkip)->count());
        $this->postJson($url, $this->eccdDetails('2026-10-02'))->assertUnprocessable()->assertJsonValidationErrors('tested_on');

        $page = $this->get(route('children.eccd', $student))->assertOk()->assertSee(__('eccd_terms.recheck'));
        $this->assertSame([$second->id, $first->id], $page->viewData('evaluations')->getCollection()->modelKeys());
        $print = $this->get(route('eccd.evaluations.print', $first))->assertOk();
        $this->assertSame([$second->id], array_values($print->viewData('assessments')->modelKeys()));
    }

    // Shows official numerical results, an explanation, and topic progress only on authorized child pages.
    public function test_parent_and_cdw_see_the_same_published_scores_and_game_progress(): void
    {
        $year = $this->createActiveSchoolYear();
        $worker = $this->account('teacher');
        $student = $this->child($worker, attributes: ['first_name' => 'Lia']);
        $this->enroll($student, $this->section($year, $worker));
        $parent = $this->account('parent');
        $this->linkGuardian($student, $parent);
        $terms = $year->assessmentTerms;
        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, 100);
        $evaluation = $this->storedEccdEvaluation($student, [
            'assessment_term_id' => $terms[0]->id, 'interpretation_band' => $band->id, 'standard_score' => 100,
        ]);
        $this->storedEccdDomain($student, 'Gross Motor', raw: 3, scaled: 5, evaluation: $evaluation);
        $this->storedEccdEvaluation($student, [
            'assessment_term_id' => $terms[1]->id, 'sequence' => 2, 'status' => EvaluationStatus::Draft,
            'tested_on' => '2026-11-15', 'examiner_name' => 'Draft Private Examiner',
        ]);
        GameScore::create(['student_id' => $student->id, 'game_type' => 'letters', 'level' => 1, 'score' => 9, 'total' => 10, 'mistakes' => 2]);
        $parentPage = route('parent.children.show', $student);
        $staffPage = route('children.show', $student);
        $this->actingAs($this->account('parent'))->get($parentPage)->assertForbidden();
        $this->actingAs($this->account('teacher'))->get($staffPage)->assertForbidden();

        foreach ([[$parent, $parentPage], [$worker, $staffPage]] as [$viewer, $url]) {
            $response = $this->actingAs($viewer)->get($url)->assertOk()
                ->assertSee('Term 1')->assertSee('2026-09-01')->assertSee('Standard scores by term')
                ->assertSee('Standard score')->assertSee('100')->assertSee($band->label)
                ->assertSee('Gross Motor')->assertSee('Development in the domain must be monitored after 6 months')
                ->assertSee('Lia\'s overall development is in the expected range for this assessment.')
                ->assertSee('Large movements are becoming steadier with practice.')
                ->assertSee('Walk together along a line marked on the floor.')
                ->assertSee('75%')->assertSee(__('games_progress.easy'))->assertDontSee('Draft Private Examiner');
            $progress = $response->viewData('progress');
            $this->assertSame(5, $progress['details'][$evaluation->id]['domains'][0]['score']);
            $this->assertSame([100, null, null], array_column($progress['charts'][$year->label]['columns'], 'score'));
        }
    }

    // Checks every official domain and band against the published wording in all three locale keys.
    public function test_interpretation_texts_cover_all_official_domains_bands_and_locales(): void
    {
        $document = json_decode(file_get_contents(database_path('data/eccd/interpretation-texts.json')), true, flags: JSON_THROW_ON_ERROR);
        $domains = DB::table('eccd_domains')->distinct()->pluck('key');
        $scoreBands = DB::table('eccd_interpretation_bands')->get()->groupBy('type');
        $sets = ['' => $document['standard']];
        foreach ($domains as $domain) {
            $sets[$domain] = $document['domains'][$domain];
        }
        $this->assertSame(['fil', 'hil'], $document['placeholder_locales']);
        foreach ($sets as $domain => $texts) {
            foreach ($scoreBands[$domain === '' ? 'standard' : 'scaled'] as $band) {
                foreach (['en', 'fil', 'hil'] as $locale) {
                    $wording = $texts[$band->range_label][$locale];
                    $this->assertNotEmpty(trim($wording['meaning']));
                    $this->assertContains(count($wording['activities']), [2, 3]);
                    foreach ($wording['activities'] as $activity) {
                        $this->assertNotEmpty(trim($activity));
                    }
                    $this->assertDatabaseHas('eccd_interpretation_texts', [
                        'domain_key' => $domain, 'band_id' => $band->id, 'locale' => $locale, 'meaning' => $wording['meaning'],
                    ]);
                }
            }
        }
    }

    // Rolls back and reapplies term metadata while preserving the underlying assessment history.
    public function test_term_migration_backfills_the_latest_published_result_and_rolls_back_safely(): void
    {
        $year = $this->createActiveSchoolYear();
        $student = $this->child($this->account('teacher'));
        $older = $this->storedEccdEvaluation($student, ['tested_on' => '2026-08-01']);
        $latest = $this->storedEccdEvaluation($student, ['tested_on' => '2026-09-01', 'sequence' => 2]);
        $draft = $this->storedEccdEvaluation($student, ['tested_on' => '2026-09-02', 'sequence' => 3, 'status' => EvaluationStatus::Draft]);
        $this->storedEccdDomain($student, 'Gross Motor', evaluation: $latest);
        $migration = require database_path('migrations/2026_12_03_000013_add_eccd_assessment_terms.php');
        $this->deferSqliteForeignKeys();

        $migration->down();
        $this->assertFalse(Schema::hasTable('assessment_terms'));
        $this->assertFalse(Schema::hasColumn('eccd_evaluations', 'assessment_term_id'));
        $this->assertDatabaseCount('eccd_evaluations', 3);
        $this->assertDatabaseCount('eccd_domain_scores', 1);
        $migration->up();

        $this->assertSame($year->assessmentTerms()->firstOrFail()->id, $latest->refresh()->assessment_term_id);
        $this->assertNull($older->refresh()->assessment_term_id);
        $this->assertNull($draft->refresh()->assessment_term_id);
        $this->assertSame(2, $latest->sequence);
        $this->assertSame(1, $latest->bookletSequence());
    }

    // Lets SQLite rebuild a referenced table inside the test transaction, which is rolled back afterwards.
    private function deferSqliteForeignKeys(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA defer_foreign_keys = ON');
        }
    }

    // Creates a continuing enrollment before the first term's deadline.
    private function enroll(Student $student, Section $section): void
    {
        $student->enrollments()->create([
            'school_year_id' => $section->school_year_id, 'section_id' => $section->id, 'enrolled_on' => '2026-06-01',
            'age_months_at_start' => 24, 'eligibility' => 'eligible', 'status' => 'continuing',
        ]);
    }

    // Starts a real Record 1 draft and finalizes it with the optional starting point.
    private function publishedRecordOne(Student $student, int $termId, string $date): EccdEvaluation
    {
        $this->post(route('children.eccd.store', $student), $this->eccdDetails($date, [
            'term_id' => $termId, 'start_point' => StartPoint::OptionalStart->value,
        ]))->assertSessionHasNoErrors();
        $evaluation = EccdEvaluation::query()->where('student_id', $student->id)->where('assessment_term_id', $termId)->sole();
        $remaining = EccdItem::query()->where('instrument', $evaluation->instrument)
            ->whereNotIn('id', $evaluation->marks()->select('item_id'))->pluck('id');
        $marks = [];
        foreach ($remaining as $itemId) {
            $marks[] = ['evaluation_id' => $evaluation->id, 'item_id' => $itemId, 'mark' => Mark::Present->value];
        }
        DB::table('eccd_evaluation_items')->insert($marks);
        $this->post(route('eccd.evaluations.finalize', $evaluation), [
            'review_token' => app(EccdChecklist::class)->token($evaluation),
        ])->assertSessionHasNoErrors();

        return $evaluation->refresh();
    }
}
