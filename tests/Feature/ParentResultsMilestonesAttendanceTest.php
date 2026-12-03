<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\EccdRecord;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Services\EccdScoring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class ParentResultsMilestonesAttendanceTest extends TestCase
{
    use CreatesEccdFixtures;
    use RefreshDatabase;

    private User $teacher;
    private User $parent;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'first_name' => 'Test', 'last_name' => 'Teacher',
            'email' => 'teacher@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);
        $this->parent = User::create([
            'first_name' => 'Pat', 'last_name' => 'Parent',
            'email' => 'parent@test.local', 'password' => Hash::make('password123'),
            'role' => 'parent', 'is_active' => true,
        ]);
        $this->student = Student::create([
            'first_name' => 'Mia', 'last_name' => 'Santos', 'sex' => 'Female',
            'date_of_birth' => '2021-01-01', 'class_name' => '4-5 years old',
            'teacher_id' => $this->teacher->id,
            'enrolled_date' => now(), 'is_active' => true,
        ]);
        $this->student->parents()->attach($this->parent->id);
    }

    public function test_results_lists_game_scores(): void
    {
        GameScore::create([
            'student_id' => $this->student->id, 'game_type' => 'colors-sort', 'level' => 3,
            'score' => 5, 'total' => 5, 'mistakes' => 0, 'percentage' => 100, 'time_taken' => 75,
        ]);
        GameScore::create([
            'student_id' => $this->student->id, 'game_type' => 'letters', 'level' => 1,
            'score' => 5, 'total' => 5, 'mistakes' => 5, 'percentage' => 50, 'time_taken' => 30,
        ]);

        $this->actingAs($this->parent)->get('/parent/results')
            ->assertOk()
            ->assertSee('Color Sort')
            ->assertSee('Letters')
            ->assertSee('5 / 5 correct')
            ->assertSee('1m 15s')
            ->assertSee('75%'); // average of 100 and 50
    }

    public function test_results_shows_an_empty_state_without_game_scores(): void
    {
        $this->actingAs($this->parent)->get('/parent/results')
            ->assertOk()
            ->assertSee(__('parent_ui.no_game_scores', ['name' => 'Mia']));
    }

    // Shows the late status and its color on the recorded date.
    public function test_attendance_calendar_marks_recorded_days(): void
    {
        $day = now()->startOfMonth();

        $this->publishedAttendance(['Late']);

        $html = $this->actingAs($this->parent)->get('/parent/attendance')->assertOk()->getContent();

        $this->assertStringContainsString('kl-attendance-late', $html);
        $this->assertStringContainsString('ico-calendar', $html);
        $this->assertStringContainsString('aria-label="'.$day->translatedFormat('l, F j, Y').', '.__('attendance.marks.Late').'"', $html);
    }

    // Checks the rate across submitted present, late, absent, and excused marks.
    public function test_attendance_rate_counts_late_and_ignores_excused(): void
    {
        $this->publishedAttendance(['Present', 'Late', 'Absent', 'Excused']);

        $this->actingAs($this->parent)->get('/parent/attendance')
            ->assertOk()
            ->assertSee('67%');
    }

    // Saves marks on a submitted sheet for each day in the test calendar.
    private function publishedAttendance(array $statuses): void
    {
        $year = $this->createActiveSchoolYear();
        $section = $year->sections()->create(['name' => 'Sunflowers',
            'teacher_id' => $this->teacher->id, 'session' => 'morning', 'age_min_months' => 36, 'age_max_months' => 65]);

        foreach ($statuses as $index => $status) {
            $date = now()->startOfMonth()->addDays($index)->toDateString();
            $sheet = AttendanceSheet::create(['school_year_id' => $year->id, 'section_id' => $section->id,
                'date' => $date, 'status' => SheetStatus::Submitted, 'submitted_at' => now(), 'submitted_by' => $this->teacher->id]);
            Attendance::create(['student_id' => $this->student->id, 'date' => $date, 'status' => $status,
                'attendance_sheet_id' => $sheet->id, 'marked_by' => $this->teacher->id]);
        }
    }

    // Falls back to the current month when the month query is malformed.
    public function test_attendance_ignores_a_malformed_month(): void
    {
        $this->actingAs($this->parent)->get('/parent/attendance?month=garbage')->assertOk();
    }

    public function test_month_navigation_keeps_the_selected_child(): void
    {
        $html = $this->actingAs($this->parent)
            ->get('/parent/attendance?child_id=' . $this->student->id)
            ->assertOk()->getContent();

        $this->assertStringContainsString('child_id=' . $this->student->id . '&amp;month=', $html);
    }

    // Shows finalized evaluations with plain-language results and keeps the legacy history collapsed.
    public function test_milestones_shows_finalized_results_and_hides_drafts(): void
    {
        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, 100);
        $published = $this->storedEccdEvaluation($this->student, [
            'standard_score' => 100, 'interpretation_band' => $band->id, 'examiner_name' => 'Examiner Published',
        ]);
        $this->storedEccdDomain($this->student, 'Gross Motor', raw: 10, scaled: 10, evaluation: $published);
        $draft = $this->storedEccdEvaluation($this->student, [
            'status' => EvaluationStatus::Draft, 'sequence' => 2, 'examiner_name' => 'Examiner Draft',
        ]);
        EccdRecord::create([
            'student_id' => $this->student->id, 'domain' => 'Gross Motor', 'indicator' => 'Walks backwards',
            'status' => 'Achieved', 'assessed_by' => $this->teacher->id,
        ]);

        $response = $this->actingAs($this->parent)->get('/parent/milestones')->assertOk()
            ->assertSee($published->tested_on->toDateString())->assertSee('Examiner Published')
            ->assertSee($band->label)->assertSee('Gross Motor')->assertSee('Average')
            ->assertSeeInOrder(['<details', 'Legacy observations (before the official checklist)', 'Walks backwards'], false)
            ->assertDontSee('Examiner Draft')->assertDontSee('Evaluation 2')
            ->assertDontSee(route('eccd.evaluations.results', $draft));
        $this->assertSame([$published->id], $response->viewData('progress')['evaluations']->getCollection()->modelKeys());
    }

    // Limits the parent picker and evaluation lookup to currently linked children.
    public function test_milestone_child_picker_is_scoped_to_the_parent(): void
    {
        $second = Student::create([
            'first_name' => 'Linked', 'last_name' => 'Child', 'sex' => 'Female', 'date_of_birth' => '2022-06-01',
        ]);
        $other = Student::create([
            'first_name' => 'Outside', 'last_name' => 'Child', 'sex' => 'Female', 'date_of_birth' => '2022-06-01',
        ]);
        $second->parents()->attach($this->parent);
        $this->storedEccdEvaluation($other, ['examiner_name' => 'Outside Examiner']);

        $this->actingAs($this->parent)->withCookie('kidlink_device_token', 'milestones-picker-browser')
            ->get(route('parent.milestones.index'))->assertOk()
            ->assertSee(route('parent.milestones.index', ['child_id' => $second->id]))
            ->assertDontSee('Outside Examiner');
        $this->get(route('parent.milestones.index', ['child_id' => $second->id]))->assertOk()->assertSee('Linked Child');
        $this->get(route('parent.milestones.index', ['child_id' => $other->id]))->assertNotFound();
    }
}
