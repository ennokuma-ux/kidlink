<?php

namespace Tests\Feature;

use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\CreatesAttendanceFixtures;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class HardeningSchoolRecordsTest extends TestCase
{
    use CreatesAttendanceFixtures;
    use CreatesEccdFixtures;
    use RefreshDatabase;

    // Checks bulk placement, the unplaced archive, and exclusion of legacy marks from official section reports.
    public function test_unplaced_enrollments_have_bulk_placement_and_historical_attendance_reports(): void
    {
        $this->startAttendanceDay();
        $child = $this->enrolledChild(attributes: ['first_name' => 'UnplacedToday']);
        $pending = $child->enrollments()->sole();
        $pending->update(['section_id' => null]);
        $placed = $this->enrolledChild(attributes: ['first_name' => 'AlreadyPlaced']);
        $otherWorker = $this->account('teacher');
        $waiting = $this->child($otherWorker, attributes: ['first_name' => 'DifferentCDW']);
        $otherIntake = $waiting->enrollments()->create([
            'school_year_id' => $this->year->id, 'enrolled_on' => '2026-06-01', 'age_months_at_start' => 44, 'eligibility' => 'eligible',
        ]);
        $older = $this->enrolledChild();
        $older->enrollments()->update(['section_id' => null, 'age_months_at_start' => 35]);
        $this->legacy($child, 'Absent');
        $this->legacy($placed, 'Present');

        $screen = route('admin.school-years.enrollments.unplaced', $this->year);
        $place = route('admin.school-years.enrollments.place', $this->year);
        $this->get($screen)->assertForbidden();
        $this->post($place, ['enrollment_ids' => [$pending->id]])->assertForbidden();

        $this->actingAs($this->account('super_admin'));
        $rows = $this->get($screen)->assertOk()->assertSee(__('hardening.unplaced_children'))->assertDontSee($placed->name)->viewData('enrollments');
        $this->assertSame($this->section->id, $rows->firstWhere('id', $pending->id)->suggestedSection->id);
        $this->assertNull($rows->firstWhere('id', $otherIntake->id)->suggestedSection);
        $this->assertNull($rows->firstWhere('student_id', $older->id)->suggestedSection);
        $this->post($place, ['enrollment_ids' => [$otherIntake->id]])->assertSessionHasErrors('enrollment_ids');

        $this->get(route('admin.attendance.reports.daily', ['section' => 'unplaced', 'date' => '2026-06-10']))
            ->assertOk()->assertSee(__('hardening.unplaced'))->assertSee($child->name)->assertDontSee($placed->name);
        $monthly = $this->get(route('admin.attendance.reports.monthly', ['section' => 'unplaced', 'month' => '2026-06']))
            ->assertOk()->assertSee($child->name)->assertDontSee($placed->name);
        $this->assertEquals(1, $monthly->viewData('totals')->absent);
        $this->get(route('admin.attendance.reports.daily', ['section' => $this->section->id, 'date' => '2026-06-10']))
            ->assertOk()->assertSee(__('attendance.empty_report'))->assertDontSee($placed->name)->assertDontSee($child->name);

        $this->post($place, ['enrollment_ids' => [$pending->id]])->assertRedirect($screen)->assertSessionHasNoErrors();
        $this->assertSame($this->section->id, $pending->fresh()->section_id);
        $this->assertSame($this->section->name, $child->fresh()->class_name);
        $this->get(route('admin.school-years.sections.create', $this->year))->assertOk()->assertSee(__('hardening.place_matching'));
        $this->post(route('admin.school-years.sections.store', $this->year), [
            'name' => 'New Placement Section', 'age_min_months' => 40, 'age_max_months' => 59,
            'teacher_id' => $otherWorker->id, 'session' => 'morning', 'place_matching' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame('New Placement Section', $otherIntake->fresh()->section->name);
        $this->assertNull($older->enrollments()->sole()->section_id);
    }

    // Creates a real enrollment for a child login made by the Super Admin.
    public function test_admin_student_accounts_use_enrollments_for_placement(): void
    {
        $this->startAttendanceDay();
        $this->child($this->worker, attributes: ['academic_year' => $this->year->label]);
        $form = [
            'role' => 'student', 'first_name' => 'New', 'last_name' => 'Student',
            'email' => 'admin-child@example.test', 'contact' => '09170000000', 'sex' => 'Female', 'date_of_birth' => '2022-07-03',
            'guardians' => $this->intake()['guardians'],
            'section_id' => $this->section->id, 'enrolled_on' => '2026-06-01', 'teacher_id' => $this->worker->id,
        ];

        $this->post(route('admin.users.store'), $form)->assertForbidden();
        $this->actingAs($this->account('super_admin'))->post(route('admin.users.store'), $form)->assertSessionHasNoErrors();
        $enrollment = Enrollment::sole();
        $this->assertSame($this->year->id, $enrollment->school_year_id);
        $this->assertSame($this->section->id, $enrollment->section_id);
        $this->assertSame($form['email'], $enrollment->student->user->email);
        $this->assertSame($this->section->name, $enrollment->student->class_name);
    }

    // Protects the year prerequisite and rolls back the login when there is no active year.
    public function test_admin_cannot_create_a_student_login_without_an_active_year(): void
    {
        $this->actingAs($this->account('super_admin'))->post(route('admin.users.store'), [
            'contact' => '09170000000',
            'role' => 'student', 'first_name' => 'Unenrolled', 'last_name' => 'Child',
            'email' => 'no-year@example.test', 'sex' => 'Female', 'date_of_birth' => '2022-07-03',
            'guardians' => $this->intake()['guardians'],
        ])->assertSessionHasErrors('school_year');
        $this->assertDatabaseMissing('users', ['email' => 'no-year@example.test']);
        $this->assertDatabaseCount('students', 0);
    }

    // Prevents a stale attendance page from restoring older selections over a more recent save.
    public function test_attendance_draft_rejects_a_stale_revision_without_reverting_marks(): void
    {
        $this->startAttendanceDay();
        $student = $this->enrolledChild();
        $save = route('teacher.attendance.draft.save');
        $sheetPage = route('teacher.attendance.index', ['section' => $this->section->id]);
        $this->get($sheetPage)->assertOk()->assertSee('name="revision" value="0"', false);
        $initial = $this->draft([$student->id => ['status' => 'Present']]);
        $this->put($save, $initial)->assertSessionHasNoErrors();

        $current = $this->draft([$student->id => ['status' => 'Absent']]);
        $stale = $this->draft([$student->id => ['status' => 'Present']]);
        $this->put($save, $current)->assertSessionHasNoErrors();
        $this->from($sheetPage)->put($save, $stale)->assertSessionHasErrors([
            'revision' => __('hardening.stale_attendance'),
        ]);
        $reloaded = $this->get($sheetPage)->assertOk()->assertSee('name="revision" value="2"', false)->getContent();
        $this->assertMatchesRegularExpression('/value="Absent"\s+checked/', $reloaded);
        $this->assertDoesNotMatchRegularExpression('/value="Present"\s+checked/', $reloaded);
        $this->assertDatabaseHas('attendance_draft_marks', ['student_id' => $student->id, 'status' => 'Absent']);
        $this->assertSame(2, AttendanceSheet::sole()->revision);
    }

    // Blocks school-year closure and identifies the individual drafts that need to be completed.
    public function test_school_year_closure_lists_unsubmitted_attendance_and_eccd_drafts(): void
    {
        $this->startAttendanceDay();
        $student = $this->enrolledChild();
        $this->put(route('teacher.attendance.draft.save'), $this->draft([$student->id => ['status' => 'Present']]))
            ->assertSessionHasNoErrors();
        $evaluation = $this->storedEccdEvaluation($student, ['status' => EvaluationStatus::Draft]);
        $close = route('admin.school-years.close', $this->year);
        $index = route('admin.school-years.index');
        $details = route('admin.school-years.show', $this->year);
        $this->get($details)->assertForbidden();

        $this->actingAs($this->account('super_admin'))->from($index)->post($close)
            ->assertRedirect($details.'#unfinished-work')->assertSessionHasErrors('school_year');
        $page = $this->get($details)->assertOk()->assertSee(__('hardening.unfinished_work'))->assertSee($student->name)
            ->assertSee(trans_choice('hardening.close_attendance_drafts', 1))->assertSee(trans_choice('hardening.close_eccd_drafts', 1));
        $this->assertSame([AttendanceSheet::sole()->id], $page->viewData('draftSheets')->getCollection()->modelKeys());
        $this->assertSame([$evaluation->id], $page->viewData('draftEvaluations')->getCollection()->modelKeys());
        $this->assertSame(SchoolYearStatus::Active, $this->year->fresh()->status);

        AttendanceSheet::sole()->update(['status' => SheetStatus::Submitted]);
        $evaluation->update(['status' => EvaluationStatus::Finalized]);
        $this->travel(5)->seconds();
        $this->post($close)->assertRedirect($index)->assertSessionHasNoErrors();
        $this->assertSame(SchoolYearStatus::Closed, $this->year->fresh()->status);
    }

    // Protects all three section history sources, including ECCD after a child changes section.
    public function test_section_deletion_refuses_enrollments_sheets_and_evaluation_history(): void
    {
        $this->startAttendanceDay();
        $student = $this->enrolledChild();
        $this->post(route('children.eccd.store', $student), $this->eccdDetails('2026-06-10'))->assertSessionHasNoErrors();
        $this->assertSame($this->section->id, EccdEvaluation::sole()->section_id);

        $roster = $this->section($this->year, $this->worker, ['name' => 'Enrollment only']);
        $student->enrollments()->update(['section_id' => $roster->id]);
        $sheets = $this->section($this->year, $this->worker, ['name' => 'Sheets only']);
        AttendanceSheet::create(['school_year_id' => $this->year->id, 'section_id' => $sheets->id, 'date' => '2026-06-10']);
        $empty = $this->section($this->year, $this->worker, ['name' => 'Removable']);

        $this->actingAs($this->account('super_admin'));
        foreach ([$roster, $sheets, $this->section] as $section) {
            $this->delete(route('admin.school-years.sections.destroy', [$this->year, $section]))
                ->assertSessionHasErrors(['section' => __('hardening.section_has_records')]);
            $this->assertDatabaseHas('sections', ['id' => $section->id]);
        }
        $this->delete(route('admin.school-years.sections.destroy', [$this->year, $empty]))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sections', ['id' => $empty->id]);
    }

    // Backfills evaluation section references from existing enrollment records.
    public function test_eccd_section_history_migration_preserves_existing_evaluations(): void
    {
        $this->startAttendanceDay();
        $student = $this->enrolledChild();
        $migration = require database_path('migrations/2026_12_03_000003_protect_eccd_section_history.php');
        $migration->down();
        $evaluation = $this->storedEccdEvaluation($student, ['enrollment_id' => $student->enrollments()->sole()->id]);
        $migration->up();

        $this->assertSame($this->section->id, $evaluation->fresh()->section_id);
    }

    // Validates both year boundaries for enrollment creation and updates.
    public function test_enrollment_dates_must_be_inside_the_selected_school_year(): void
    {
        $this->startAttendanceDay();
        $student = $this->child($this->worker);
        $this->addCompleteGuardian($student);
        $store = route('children.enrollments.store', $student);
        $this->postJson($store, ['enrolled_on' => '2026-05-31'])->assertUnprocessable()->assertJsonValidationErrors('enrolled_on');
        $this->postJson($store, ['enrolled_on' => '2027-06-01'])->assertUnprocessable()->assertJsonValidationErrors('enrolled_on');
        $this->post($store, ['enrolled_on' => $this->year->starts_on])->assertSessionHasNoErrors();
        $enrollment = Enrollment::sole();
        $update = route('children.enrollments.update', [$student, $enrollment]);

        $this->putJson($update, ['enrolled_on' => '2027-06-01'])->assertUnprocessable()->assertJsonValidationErrors('enrolled_on');
        $this->assertSame($this->year->starts_on, $enrollment->fresh()->enrolled_on->toDateString());
        $this->put($update, ['enrolled_on' => $this->year->ends_on])->assertSessionHasNoErrors();
        $this->assertSame($this->year->ends_on, $enrollment->fresh()->enrolled_on->toDateString());

        $enrollment->update(['enrolled_on' => '2026-05-31']);
        $this->putJson($update, ['siblings_count' => 1])->assertUnprocessable()->assertJsonValidationErrors('enrolled_on');
        $this->put($update, ['enrolled_on' => $this->year->starts_on])->assertSessionHasNoErrors();
    }

    // Asserts PostgreSQL's 255-character limit even when the test database accepts longer strings.
    public function test_derived_service_provider_fits_the_postgresql_varchar_limit(): void
    {
        $this->startAttendanceDay();
        $first = str_repeat("\u{00e9}", 200);
        $last = str_repeat('W', 200);
        $this->worker->update(['first_name' => $first, 'last_name' => $last]);
        $student = $this->child($this->worker);

        $this->addCompleteGuardian($student);
        $this->post(route('children.enrollments.store', $student), ['section_id' => $this->section->id])->assertSessionHasNoErrors();
        $provider = Enrollment::sole()->service_provider;
        $this->assertSame(255, mb_strlen($provider));
        $this->assertTrue(mb_check_encoding($provider, 'UTF-8'));
        $this->assertSame($first.' '.str_repeat('W', 54), $provider);
    }
}
