<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdScoring;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

final class CdwRevisionR14Test extends TestCase
{
    use CreatesAttendanceFixtures, CreatesEccdFixtures, RefreshDatabase;

    // Shows only the worker's current learners, official attendance, checklists and pending recommendations.
    public function test_dashboard_summary_counts_only_the_current_worker_records(): void
    {
        $this->startAttendanceDay();
        $otherWorker = User::factory()->create(['role' => 'teacher']);
        $otherSection = $this->section($this->year, $otherWorker, ['name' => 'Private Section']);
        $present = $this->learner($this->section, 'Present Learner');
        $late = $this->learner($this->section, 'Late Learner');
        $excused = $this->learner($this->section, 'Excused Learner');
        $private = $this->learner($otherSection, 'Private Learner');
        $this->learner($this->section, 'Archived Learner', active: false);
        Student::factory()->create(['teacher_id' => $this->worker->id, 'first_name' => 'Unplaced']);

        $day = today()->toDateString();
        $sheet = $this->sheet($this->section, SheetStatus::Submitted);
        foreach ([[$present, AttendanceStatus::Present], [$late, AttendanceStatus::Late], [$excused, AttendanceStatus::Excused]] as [$child, $status]) {
            $sheet->records()->create(['student_id' => $child->id, 'date' => $day, 'status' => $status->value]);
        }
        $this->sheet($otherSection, SheetStatus::Submitted)->records()->create([
            'student_id' => $private->id, 'date' => $day, 'status' => AttendanceStatus::Present->value,
        ]);

        $term = $this->year->assessmentTerms()->where('number', 1)->sole();
        $assessment = ['assessment_term_id' => $term->id, 'tested_on' => $day];
        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, 100);
        $final = $this->storedEccdEvaluation($present, $assessment + ['interpretation_band' => $band->id, 'standard_score' => 100]);
        $this->storedEccdDomain($present, 'Gross Motor', scaled: 10, evaluation: $final);
        $draft = $this->storedEccdEvaluation($late, $assessment + ['status' => EvaluationStatus::Draft]);
        $items = EccdItem::query()->where('instrument', Instrument::RecordTwo);
        $draft->marks()->create(['item_id' => (clone $items)->firstOrFail()->id, 'mark' => Mark::Present]);
        $this->storedEccdEvaluation($private, $assessment);

        $this->recommend($present, RecommendationStatus::Pending);
        $this->recommend($late, RecommendationStatus::Accepted);
        $this->recommend($private, RecommendationStatus::Pending);

        $response = $this->get(route('teacher.dashboard'))->assertOk()
            ->assertSeeText('3 Learners')->assertSeeText('2 of 3')->assertSeeText('1 excused absence')
            ->assertSeeText('1 of 3')->assertSeeText('1 of '.$items->count())
            ->assertSeeText(__('cdw.in_progress'))->assertSeeText('Present Learner')
            ->assertDontSeeText('Private Learner')->assertDontSeeText('Archived Learner');
        $summary = $response->viewData('cdwSummary');
        $this->assertSame(3, $summary['learners']);
        $this->assertSame(2, $summary['present']);
        $this->assertSame(1, $summary['excused']);
        $this->assertSame(1, $summary['completed']);
        $this->assertSame(1, $summary['recommendations']);
        $this->assertSame(3, $summary['queue']->total());

        $domainColor = config('kidlink.theme.brand.green');
        $this->get(route('teacher.eccd.index', ['chart_child' => $present->id]))->assertOk()
            ->assertSeeText($band->label)->assertSeeText(__('cdw.bar_chart'))
            ->assertSee('stroke="'.$domainColor.'"', false)->assertSee('fill="'.$domainColor.'"', false)
            ->assertSee(route('eccd.evaluations.results', $final), false);
        $this->get(route('teacher.eccd.index', ['chart_child' => $private->id]))->assertNotFound();
        $this->from(route('teacher.eccd.index'))->get(route('teacher.eccd.index', ['chart_child' => 'invalid']))
            ->assertSessionHasErrors('chart_child');
        $this->actingAs(User::factory()->create())->get(route('teacher.dashboard'))->assertForbidden();
    }

    // Shows only the worker's assigned games and scores from children eligible for those games.
    public function test_game_cards_keep_other_workers_and_unassigned_scores_out_of_the_average(): void
    {
        $this->startAttendanceDay();
        $student = $this->learner($this->section, 'Assigned Learner');
        $unassigned = $this->learner($this->section, 'Unassigned Learner');
        $otherWorker = User::factory()->create(['role' => 'teacher']);
        $private = $this->learner($this->section($this->year, $otherWorker, ['name' => 'Private Section']), 'Private Learner');

        foreach ([[$student, 'letters', 80], [$unassigned, 'letters', 0], [$private, 'shapes', 100]] as [$child, $slug, $accuracy]) {
            if ($child->isNot($unassigned)) {
                StudentGameAssignment::create(['teacher_id' => $child->teacher_id, 'student_id' => $child->id, 'game_slug' => $slug, 'assigned_by' => $child->teacher_id]);
            }
            GameScore::create(['student_id' => $child->id, 'game_type' => $slug, 'level' => 2, 'score' => $accuracy, 'total' => 100]);
        }

        $response = $this->get(route('teacher.game-assignments.index'))->assertOk()
            ->assertSeeText('1 active game')->assertSeeText('80%')->assertDontSeeText('Private Learner');
        $games = $response->viewData('activeGames');
        $this->assertSame(['letters'], array_column($games, 'slug'));
        $this->assertSame(1, $games[0]['played']);
        $this->assertSame(80, $games[0]['average']);
    }

    // Shows current guardian contact information and counts parent requests without inventing child links.
    public function test_account_summary_uses_guardian_logins_and_own_pending_requests(): void
    {
        $this->startAttendanceDay();
        $student = $this->learner($this->section, 'Linked Learner');
        $parent = User::factory()->create();
        $this->linkGuardian($student, $parent);
        AccountRequest::create([
            'requested_by' => $this->worker->id, 'role' => 'parent', 'first_name' => 'Requested',
            'last_name' => 'Guardian', 'email' => 'request@example.test', 'status' => 'pending',
        ]);
        $this->get(route('teacher.accounts.index'))->assertOk()
            ->assertSeeText('1 active parent')->assertSeeText('1 pending request')
            ->assertSeeText($parent->email)->assertSeeText(__('teacher.active'))
            ->assertSee(route('teacher.account-requests.create', ['role' => 'parent']), false);
    }

    // Creates an active-year placement for a factory learner.
    private function learner(Section $section, string $name, bool $active = true): Student
    {
        $student = Student::factory()->create([
            'first_name' => $name, 'last_name' => 'Rivera', 'teacher_id' => $section->teacher_id,
            'class_name' => $section->name, 'is_active' => $active,
        ]);
        $student->enrollments()->create([
            'school_year_id' => $section->school_year_id, 'section_id' => $section->id,
            'enrolled_on' => $this->year->starts_on, 'age_months_at_start' => 47, 'eligibility' => 'eligible',
            'status' => EnrollmentStatus::Continuing,
        ]);

        return $student;
    }

    // Creates a sheet in the requested state on the test school day.
    private function sheet(Section $section, SheetStatus $status): AttendanceSheet
    {
        return $section->attendanceSheets()->create([
            'school_year_id' => $section->school_year_id, 'date' => today()->toDateString(), 'status' => $status,
        ]);
    }

    // Stores a recommendation with its original rule snapshot for the dashboard counter.
    private function recommend(Student $student, RecommendationStatus $status): void
    {
        $rule = ExpertRule::query()->orderBy('id')->firstOrFail();
        ExpertRecommendation::create([
            'student_id' => $student->id, 'school_year_id' => $this->year->id, 'rule_id' => $rule->id,
            'rule_version' => $rule->version, 'rule_snapshot' => $rule->snapshot(), 'facts_snapshot' => [],
            'severity' => $rule->severity, 'status' => $status, 'trigger' => Trigger::Nightly, 'subject' => 'summary',
        ]);
    }
}
