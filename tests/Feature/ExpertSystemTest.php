<?php

namespace Tests\Feature;

use App\Modules\Notifications\Enums\NotificationType;
use App\Models\Attendance;
use App\Models\GameScore;
use App\Models\Student;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Actions\FinalizeEccdEvaluation;
use App\Modules\Eccd\Actions\SaveEccdDetails;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdChecklist;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Events\ExpertRecommendationCreated;
use App\Modules\Expert\Facts\Fact;
use App\Modules\Expert\Facts\FactSet;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Services\InferenceEngine;
use App\Modules\SchoolYear\Enums\CalendarDayType;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

final class ExpertSystemTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Checks official boundary values against the scorer for the same assessments.
    public function test_referral_rules_agree_with_eccd_scoring_at_both_boundaries(): void
    {
        $this->startAttendanceDay();
        $scoring = app(EccdScoring::class);

        foreach ([[6, 80], [7, 79], [7, 80], [6, 79], [null, null]] as [$scaled, $standard]) {
            $child = $this->enrolledChild();
            $evaluation = $this->scoredEvaluation($child, 1, '2026-06-10', $scaled, $standard);
            $this->runRules();
            $codes = $this->pending($child);
            $this->assertSame($scaled === 6, in_array('ECCD-01', $codes, true));
            $this->assertSame($standard === 79, in_array('ECCD-02', $codes, true));
            $this->assertSame($scoring->needsReferral($evaluation->scores->pluck('scaled'), $standard),
                in_array('ECCD-01', $codes, true) || in_array('ECCD-02', $codes, true));
        }
    }

    // Checks persistence before and at both earlier monitoring intervals, and the exact drop boundary.
    public function test_eccd_follow_up_uses_the_earlier_band_and_drop_boundary(): void
    {
        $this->startAttendanceDay();
        $this->travelTo(CarbonImmutable::parse('2026-12-10'));
        foreach ([
            [3, 69, '2026-09-08', false, 1, false],
            [3, 69, '2026-09-09', true, 1, false],
            [6, 79, '2026-12-08', false, 3, true],
            [6, 79, '2026-12-09', true, 4, false],
        ] as [$earlier, $standard, $followUp, $persists, $current, $drops]) {
            $child = $this->enrolledChild();
            $this->scoredEvaluation($child, 1, '2026-06-09', $earlier, $standard);
            $this->scoredEvaluation($child, 2, $followUp, $current, 68);
            $this->runRules();
            $codes = $this->pending($child);
            $this->assertSame($persists, in_array('ECCD-03', $codes, true));
            $this->assertSame($persists, in_array('ECCD-04', $codes, true));
            $this->assertSame($drops, in_array('ECCD-05', $codes, true));
        }
    }

    // Checks attendance boundaries across a weekend and holiday using published sheets.
    public function test_attendance_submission_triggers_streak_and_ignores_drafts(): void
    {
        $this->startAttendanceDay();
        $this->year->calendarDays()->create(['date' => '2026-06-08', 'title' => 'Center holiday',
            'type' => CalendarDayType::Holiday, 'created_by' => $this->worker->id]);
        $child = $this->enrolledChild();
        $this->mark($child, '2026-06-05', 'Absent');
        $this->mark($child, '2026-06-09', 'Absent');
        $this->travelTo(CarbonImmutable::parse('2026-06-09 10:00'));
        $this->runRules();
        $this->assertNotContains('ATT-01', $this->pending($child));

        $this->travelTo(CarbonImmutable::parse('2026-06-10 10:00'));
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$child->id => ['status' => 'Absent']]))->assertRedirect();
        $this->runRules();
        $this->assertNotContains('ATT-01', $this->pending($child));

        $this->publish([$child->id => ['status' => 'Absent']]);
        $row = $this->recommendation($child, 'ATT-01');
        $this->assertSame(Trigger::AttendanceSubmitted, $row->trigger);
        $this->assertSame(['2026-06-10', '2026-06-09', '2026-06-05'],
            array_column($row->facts_snapshot['conditions']['attendance.consecutive_absences']['evidence']['marks'], 'date'));
        $this->post(route('teacher.recommendations.dismiss', $row), ['review_note' => 'Family contacted'])->assertRedirect();
        $this->mark($child, '2026-06-11', 'Absent');
        $this->travelTo(CarbonImmutable::parse('2026-06-11'));
        $this->runRules();
        $this->assertNotContains('ATT-01', $this->pending($child));

        $this->mark($child, '2026-06-12', 'Present');
        foreach (['2026-06-15', '2026-06-16', '2026-06-17'] as $date) {
            $this->mark($child, $date, 'Absent');
        }
        $this->travelTo(CarbonImmutable::parse('2026-06-17'));
        $this->runRules();
        $this->assertNotSame($row->id, $this->recommendation($child, 'ATT-01')->id);
    }

    // Verifies the rate, minimum marked days, lateness, and game condition boundaries.
    public function test_draft_rule_boundaries_use_real_facts_where_available(): void
    {
        $this->startAttendanceDay();
        $this->travelTo(CarbonImmutable::parse('2026-06-26'));
        $child = $this->enrolledChild();
        $days = [];
        for ($date = CarbonImmutable::parse('2026-06-01'); $date->lte(CarbonImmutable::today()); $date = $date->addDay()) {
            if ($date->isWeekday()) {
                $days[] = $date->toDateString();
            }
        }

        foreach (array_slice($days, 0, 19) as $i => $date) {
            $this->mark($child, $date, $i < 4 ? 'Absent' : ($i < 6 ? 'Late' : 'Present'));
        }
        $this->runRules();
        $this->assertContains('ATT-02', $this->pending($child));
        $this->assertNotContains('ATT-03', $this->pending($child));
        $this->assertSame(79, $this->recommendation($child, 'ATT-02')->facts_snapshot['conditions']['attendance.rate']['value']);
        $this->assertNotContains('LINK-01', $this->pending($child));
        $this->scoredEvaluation($child, 1, '2026-06-25', 7, 79);
        $this->runRules();
        $linked = $this->recommendation($child, 'LINK-01');
        $this->assertSame('ECCD-02', $linked->facts_snapshot['conditions']['eccd.supervisor_report']['derived_from'][0]['code']);

        $this->mark($child, $days[19], 'Late');
        $this->runRules();
        $this->assertNotContains('ATT-02', $this->pending($child));
        $this->assertContains('ATT-03', $this->pending($child));

        for ($level = 1; $level <= 5; $level++) {
            GameScore::create(['student_id' => $child->id, 'game_type' => $level <= 2 ? 'numbers' : 'whats-missing', 'level' => $level,
                'score' => 5, 'total' => 5, 'mistakes' => 5, 'percentage' => 100]);
            $this->runRules();
            $this->assertSame($level >= 5, in_array('GAME-01', $this->pending($child), true));
        }

        $this->assertSame('numbers', $this->recommendation($child, 'GAME-01')->subject);
        $rules = ExpertRule::all();
        $facts = new FactSet;
        $facts->put('attendance.rate', new Fact(79, []));
        $facts->put('attendance.marked_days', new Fact(9, []));
        $facts->put('game.topic.levels', new Fact(5, []), 'letters');
        $facts->put('game.topic.accuracy', new Fact(60.0, []), 'letters');
        $this->assertSame([], app(InferenceEngine::class)->infer($facts, $rules, 5));
    }

    // Uses the overdue term end in EVAL-01 evidence and preserves the snooze.
    public function test_overdue_boundary_and_snooze(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $term = $this->year->assessmentTerms()->firstOrFail();
        $due = $term->ends_on;
        $this->travelTo($due->addDays(13));
        $this->runRules();
        $this->assertNotContains('EVAL-01', $this->pending($child));

        $this->travelTo($due->addDays(14));
        $this->runRules();
        $row = $this->recommendation($child, 'EVAL-01');
        $fact = $row->facts_snapshot['conditions']['evaluation.days_overdue'];
        $this->assertSame(14, $fact['value']);
        $this->assertSame($due->toDateString(), $fact['evidence']['date']);
        $this->assertSame($term->id, $fact['evidence']['assessment_term_id']);
        $this->post(route('teacher.recommendations.dismiss', $row), ['review_note' => 'Family already scheduled a visit'])->assertRedirect();
        $this->travelTo($due->addDays(14 + config('kidlink.expert.snooze_days') - 1));
        $this->runRules();
        $this->assertNotContains('EVAL-01', $this->pending($child));

        $this->travelTo($due->addDays(14 + config('kidlink.expert.snooze_days')));
        $this->runRules();
        $this->assertContains('EVAL-01', $this->pending($child));
    }

    // Exercises pending refresh, dismissal suppression, new evidence, resolution, and creation events.
    public function test_recommendation_lifecycle_preserves_review_and_evidence(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        Event::fake([ExpertRecommendationCreated::class]);
        $draft = $this->scoredEvaluation($child, 1, '2026-06-07', 6, null, EvaluationStatus::Draft);
        $this->runRules();
        $this->assertNotContains('ECCD-01', $this->pending($child));
        $draft->update(['status' => EvaluationStatus::Finalized]);
        $this->runRules();
        $row = $this->recommendation($child, 'ECCD-01');
        $this->runRules();
        $this->assertSame($row->id, $this->recommendation($child, 'ECCD-01')->id);
        Event::assertDispatchedTimes(ExpertRecommendationCreated::class, 1);

        $second = $this->scoredEvaluation($child, 2, '2026-06-08', 5, null);
        $this->runRules();
        $row->refresh();
        $this->assertSame(5, $row->facts_snapshot['conditions']['eccd.domain.scaled_score']['value']);
        $this->assertContains($second->id, $row->facts_snapshot['evaluation_ids']);

        $this->post(route('teacher.recommendations.dismiss', $row), ['review_note' => 'Recording reviewed with observer'])->assertRedirect();
        $this->runRules();
        $this->assertNotContains('ECCD-01', $this->pending($child));
        $third = $this->scoredEvaluation($child, 3, '2026-06-09', 6, null);
        $this->runRules();
        $open = $this->recommendation($child, 'ECCD-01');
        $this->assertNotSame($row->id, $open->id);
        $this->assertSame(RecommendationStatus::Dismissed, $row->refresh()->status);
        $third->scores()->update(['scaled' => 7]);
        $this->runRules();
        $this->assertSame(RecommendationStatus::Resolved, $open->refresh()->status);
        $this->assertNotNull($open->resolved_at);
    }

    // Finalizes an actual marked checklist and follows its recommendation link.
    public function test_finalization_dispatches_and_links_to_stored_recommendations(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild();
        $draft = app(SaveEccdDetails::class)->start($this->worker, $child, $this->eccdDetails('2026-06-10'));
        $marks = [];
        foreach (EccdItem::query()->where('instrument', $draft->instrument->value)->pluck('id') as $item) {
            $marks[] = ['evaluation_id' => $draft->id, 'item_id' => $item, 'mark' => Mark::Absent->value, 'comment' => 'Not demonstrated'];
        }
        DB::table('eccd_evaluation_items')->insert($marks);
        app(FinalizeEccdEvaluation::class)->execute($this->worker, $draft, app(EccdChecklist::class)->token($draft->refresh()));

        $this->assertSame(Trigger::EvaluationFinalized, $this->recommendation($child, 'ECCD-01')->trigger);
        $this->get(route('eccd.evaluations.results', $draft))->assertOk()->assertSee(__('expert.evaluation_links'));
        $this->get(route('teacher.recommendations.index', ['student' => $child->id, 'evaluation' => $draft->id]))
            ->assertOk()->assertSee('ECCD-01')->assertSee(__('expert.why'));
    }

    // Exercises role scope, review validation, history, triggering, auditing, and activation.
    public function test_staff_and_parent_permissions_and_audit(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['first_name' => 'Assigned']);
        $foreignWorker = $this->account('teacher');
        $other = $this->enrolledChild($this->section($this->year, $foreignWorker, ['name' => 'Daisies']), ['first_name' => 'Foreign']);
        $this->scoredEvaluation($child, 1, '2026-06-10', 6, null);
        $this->scoredEvaluation($other, 1, '2026-06-10', 6, null);
        $this->artisan('kidlink:expert-run')->assertSuccessful();

        $row = $this->recommendation($child, 'ECCD-01');
        $foreign = $this->recommendation($other, 'ECCD-01');
        $rule = ExpertRule::where('code', 'ECCD-01')->sole();
        $this->assertSame(Trigger::Nightly, $row->trigger);
        $this->get(route('teacher.recommendations.index'))->assertOk()->assertSee('Assigned')->assertDontSee('Foreign');
        $this->post(route('teacher.recommendations.accept', $foreign))->assertForbidden();
        $this->post(route('teacher.recommendations.dismiss', $row))->assertSessionHasErrors('review_note');
        $this->post(route('teacher.recommendations.accept', $row), ['review_note' => 'Will follow up'])->assertRedirect();
        $this->get(route('teacher.recommendations.index', ['tab' => 'history']))->assertOk()->assertSee('Will follow up');

        $this->actingAs($this->account('parent'));
        $this->get(route('teacher.recommendations.index'))->assertForbidden();
        $this->get(route('admin.recommendations.index'))->assertForbidden();
        $this->get(route('admin.expert.rules'))->assertForbidden();
        $this->post(route('teacher.recommendations.accept', $row))->assertForbidden();
        $this->post(route('teacher.recommendations.dismiss', $row))->assertForbidden();
        $this->post(route('admin.expert.run'))->assertForbidden();
        $this->patch(route('admin.expert.toggle', $rule), ['active' => false])->assertForbidden();

        $this->actingAs($this->account('super_admin'));
        $this->get(route('admin.recommendations.index'))->assertOk()->assertSee('Foreign');
        $this->get(route('admin.recommendations.index', ['rule' => 'ECCD-01', 'category' => 'eccd', 'severity' => 'high',
            'school_year' => $this->year->id, 'section' => $other->enrollments()->value('section_id')]))
            ->assertOk()->assertSee('Foreign')->assertDontSee('Assigned');
        $this->get(route('admin.expert.rules'))->assertOk()->assertSee(__('expert.rule_status.draft'));
        $this->post(route('teacher.recommendations.dismiss', $foreign), ['review_note' => 'Test'])->assertForbidden();
        $this->patch(route('admin.expert.toggle', $rule), ['active' => false])->assertRedirect();
        $this->assertFalse($rule->refresh()->active);
        $this->scoredEvaluation($child, 2, '2026-06-10', 6, 79);
        $this->post(route('admin.expert.run'))->assertRedirect();
        $this->assertSame(Trigger::Manual, $this->recommendation($child, 'ECCD-02')->trigger);
        $this->assertSame(RecommendationStatus::Resolved, $foreign->refresh()->status);
        $this->post(route('admin.expert.run'))->assertTooManyRequests();

        foreach (['expert.accepted', 'expert.rule_activation_changed', 'expert.run'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action]);
        }
    }

    // Checks the guarded demo's score, attendance, and assessment term examples.
    public function test_demo_seeds_real_scores_and_follow_up_rules(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Demo seeding is intentionally restricted to SQLite.');
        }

        $this->travelTo(CarbonImmutable::parse('2026-12-03 10:00'));
        $this->seed(DemoSeeder::class);

        $lia = Student::where('first_name', 'Lia')->sole();
        $miguel = Student::where('first_name', 'Miguel')->sole();
        $andrea = Student::where('first_name', 'Andrea')->sole();
        $this->assertContains('ECCD-03', $this->pending($lia));
        $this->assertContains('ATT-01', $this->pending($lia));
        $this->assertNotContains('ECCD-01', $this->pending($miguel));
        $this->assertSame(6, EccdEvaluation::query()->finalized()->count());
        $year = \App\Modules\SchoolYear\Models\SchoolYear::query()->where('label', '2026-2027')->sole();
        $terms = app(EccdSchedule::class)->forStudents($lia->newCollection([$lia, $miguel, $andrea]), $year);
        $this->assertSame([DueStatus::Done, DueStatus::Done, DueStatus::Done], array_column($terms[$lia->id], 'status'));
        $this->assertSame([DueStatus::Done, DueStatus::Done, DueStatus::Due], array_column($terms[$miguel->id], 'status'));
        $this->assertSame([DueStatus::Done, DueStatus::Overdue, DueStatus::Due], array_column($terms[$andrea->id], 'status'));
        $this->assertDemoNotices('admin@kidlink.test', NotificationType::CorrectionRequested, NotificationType::RecommendationCreated);
        $this->assertDemoNotices('teacher@kidlink.test', NotificationType::RecommendationCreated, NotificationType::EccdDue);
        $this->assertDemoNotices('parent@kidlink.test', NotificationType::ChildAbsent, NotificationType::AnnouncementPosted);
        $this->assertDemoNotices('lia@kidlink.test', NotificationType::AnnouncementPosted, NotificationType::GameAssigned);
    }

    // Confirms the seeded account received the expected real notifications.
    private function assertDemoNotices(string $email, NotificationType ...$expected): void
    {
        $user = \App\Models\User::query()->where('email', $email)->sole();
        $actual = $user->unreadNotifications()->pluck('type')->all();
        foreach ($expected as $type) {
            $this->assertContains($type->notificationClass(), $actual);
        }
    }

    // Adds an attendance mark scoped to the official sheet and calendar date.
    private function mark(Student $child, string $date, string $status): void
    {
        $sheet = AttendanceSheet::firstOrCreate(['section_id' => $this->section->id, 'date' => $date],
            ['school_year_id' => $this->year->id, 'status' => SheetStatus::Submitted, 'submitted_at' => now(), 'submitted_by' => $this->worker->id]);
        Attendance::create(['student_id' => $child->id, 'date' => $date, 'status' => $status,
            'attendance_sheet_id' => $sheet->id, 'marked_by' => $this->worker->id]);
    }

    // Inserts controlled score boundaries for the fact providers.
    private function scoredEvaluation(Student $child, int $sequence, string $date, ?int $scaled, ?int $standard,
        EvaluationStatus $status = EvaluationStatus::Finalized): EccdEvaluation
    {
        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, $standard);
        $evaluation = $this->storedEccdEvaluation($child, ['sequence' => $sequence, 'tested_on' => $date,
            'standard_score' => $standard, 'interpretation_band' => $band?->id, 'status' => $status]);
        $this->storedEccdDomain($child, 'Gross Motor', scaled: $scaled, evaluation: $evaluation);

        return $evaluation;
    }

    // Runs the real configured providers and persistence for the active year.
    private function runRules(): void
    {
        app(RunExpertSystem::class)->execute(Trigger::Nightly);
    }

    // Looks up a required pending record by child and rule code.
    private function recommendation(Student $child, string $code): ExpertRecommendation
    {
        return ExpertRecommendation::where('student_id', $child->id)->where('status', RecommendationStatus::Pending->value)
            ->where('rule_id', ExpertRule::where('code', $code)->value('id'))->orderBy('id')->firstOrFail();
    }

    // Lists the stored pending rule codes for the supplied child.
    private function pending(Student $child): array
    {
        return ExpertRecommendation::where('student_id', $child->id)->where('status', RecommendationStatus::Pending->value)
            ->with('rule')->orderBy('id')->get()->pluck('rule.code')->all();
    }
}
