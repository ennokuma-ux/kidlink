<?php

namespace Tests\Feature\Concerns;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\SchoolYear\Models\CenterSetting;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Carbon\Carbon;

trait CreatesAttendanceFixtures
{
    use CreatesPhaseThreeFixtures;

    private User $worker;

    private SchoolYear $year;

    private Section $section;

    // Sets the center clock on a school day and creates its assigned section.
    protected function startAttendanceDay(): void
    {
        $this->travelTo(Carbon::parse('2026-06-10 10:00'));
        $this->worker = $this->account('teacher');
        $this->year = $this->createActiveSchoolYear();
        $this->section = $this->section($this->year, $this->worker);
        $this->actingAs($this->worker);
    }

    // Adds a child with a dated placement and a configurable enrollment status.
    protected function enrolledChild(?Section $section = null, array $attributes = [], EnrollmentStatus $status = EnrollmentStatus::Continuing): Student
    {
        $section ??= $this->section;
        $student = $this->child($section->teacher, attributes: $attributes);
        $student->enrollments()->create([
            'school_year_id' => $section->school_year_id, 'section_id' => $section->id,
            'enrolled_on' => '2026-06-01', 'age_months_at_start' => 44, 'eligibility' => 'eligible', 'status' => $status,
        ]);

        return $student;
    }

    // Builds the form body used to save a page of marks.
    protected function draft(array $marks, ?Section $section = null, ?string $date = null): array
    {
        $section ??= $this->section;
        $date ??= today()->toDateString();
        $revision = AttendanceSheet::where('section_id', $section->id)->whereDate('date', $date)->value('revision') ?? 0;

        return ['section_id' => $section->id, 'date' => $date, 'marks' => $marks, 'revision' => $revision];
    }

    // Saves and submits a sheet through the normal review and confirmation routes.
    protected function publish(array $marks, ?string $date = null, ?Section $section = null): AttendanceSheet
    {
        $section ??= $this->section;
        $date ??= today()->toDateString();
        $this->put(route('teacher.attendance.draft.save'), $this->draft($marks, $section, $date))->assertRedirect()->assertSessionHasNoErrors();
        $sheet = AttendanceSheet::query()->where('section_id', $section->id)->whereDate('date', $date)->firstOrFail();
        $token = $this->reviewToken($sheet);
        $this->post(route('teacher.attendance.sheets.submit', $sheet), ['review_token' => $token])
            ->assertRedirectToRoute('teacher.attendance.sheets.show', $sheet)->assertSessionHasNoErrors();

        return $sheet->refresh();
    }

    // Returns the seal shown by a complete draft's review.
    protected function reviewToken(AttendanceSheet $sheet): string
    {
        return $this->get(route('teacher.attendance.sheets.review', $sheet))
            ->assertOk()->assertSee(__('attendance.locked_consequence'))->viewData('reviewToken');
    }

    // Creates a pre-sheet attendance row without obscuring its original marker.
    protected function legacy(Student $child, string $status, ?string $date = null, ?User $marker = null): Attendance
    {
        return Attendance::create([
            'student_id' => $child->id, 'status' => $status, 'date' => $date ?? today()->toDateString(),
            'marked_by' => ($marker ?? $this->worker)->id,
        ]);
    }

    // Updates an existing center setting through the same model used by the settings service.
    protected function centerSetting(string $key, string|int $value): void
    {
        $setting = CenterSetting::query()->findOrFail($key);
        $setting->value = $value;
        $setting->save();
    }
}
