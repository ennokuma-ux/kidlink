<?php

namespace App\Modules\Enrollment;

use App\Models\Student;
use App\Models\User;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentPlacement
{
    // Finds active children in the worker's continuing placements for the given school day.
    public function cdwRoster(User $worker, ?SchoolYear $year, string $date): Builder
    {
        $students = Student::query()->where('students.is_active', true);

        return $year === null ? $students->whereRaw('1 = 0') : $students->whereHas('enrollments',
            // Checks the current section owner and the same date boundary used by attendance.
            fn (Builder $placements) => $placements->where('school_year_id', $year->id)
                ->where('status', EnrollmentStatus::Continuing)
                ->where('enrolled_on', '<=', $date.' 23:59:59')
                ->whereHas('section',
                    // Excludes unplaced children and sections assigned to another worker.
                    fn (Builder $sections) => $sections->where('teacher_id', $worker->id)->where('school_year_id', $year->id)));
    }

    // Selects active children with a continuing placement on the given attendance date.
    public function continuingStudents(int $yearId, int $sectionId, string $date): Builder
    {
        return Student::query()->where('students.is_active', true)->whereHas('enrollments',
            fn (Builder $enrollments) => $enrollments
                ->where('school_year_id', $yearId)
                ->where('section_id', $sectionId)
                ->where('status', EnrollmentStatus::Continuing->value)
                ->where('enrolled_on', '<=', $date.' 23:59:59')
        );
    }

    // Finds the child's placement on the assessment date when one was recorded.
    public function assessmentEnrollment(Student $student, SchoolYear $year, string $date): ?Enrollment
    {
        return $student->enrollments()->where('school_year_id', $year->id)->where('enrolled_on', '<=', $date)->first();
    }

    // Lists current section placements for children who are active and already enrolled.
    public function assessmentRoster(Section $section, string $date): Builder
    {
        return Enrollment::query()->where('school_year_id', $section->school_year_id)
            ->where('section_id', $section->id)->where('status', EnrollmentStatus::Continuing->value)
            ->where('enrolled_on', '<=', $date)
            // Excludes children whose profiles are archived.
            ->whereHas('student', static fn (Builder $children): Builder => $children->where('is_active', true));
    }

    // Resolves historical placement from the latest matching enrollment year, including unplaced enrollments.
    public function sectionAtDate(string $studentColumn, string $dateColumn): Builder
    {
        $day = DB::raw('DATE('.$dateColumn.')');

        return Enrollment::query()->select('enrollments.section_id')
            ->join('school_years', 'school_years.id', '=', 'enrollments.school_year_id')
            ->whereColumn('enrollments.student_id', $studentColumn)
            ->whereColumn('school_years.starts_on', '<=', $day)
            ->whereColumn('school_years.ends_on', '>=', $day)
            ->orderByDesc('school_years.starts_on')->orderByDesc('school_years.id')->limit(1);
    }

    // Updates the legacy worker projection for children enrolled in a reassigned section.
    public function syncSectionTeacher(Section $section): int
    {
        return Student::query()->whereIn('id', $section->enrollments()->select('student_id'))
            ->update(['teacher_id' => $section->teacher_id]);
    }

    // Limits placements to the selected year's sections and the responsible worker's assignment.
    public function sections(SchoolYear $year, ?int $teacherId): Builder
    {
        return Section::query()->where('school_year_id', $year->id)->when($teacherId !== null,
            fn (Builder $sections) => $sections->where(
                fn (Builder $assigned) => $assigned->where('teacher_id', $teacherId)->orWhereNull('teacher_id')
            )
        );
    }

    // Honors an explicit section or chooses a matching placement by age and session.
    public function section(SchoolYear $year, int $age, array $data, ?int $teacherId, string $prefix = '', bool $automatic = true): ?Section
    {
        $query = $this->sections($year, $teacherId);
        $selectedId = $data['section_id'] ?? null;
        $selectedName = $data['section_name'] ?? null;
        $session = $data['session'] ?? null;

        if ($selectedId !== null || $selectedName !== null) {
            $section = $selectedId !== null ? $query->find($selectedId) : $query->where('name', $selectedName)->first();
            if ($section === null) {
                throw ValidationException::withMessages([$prefix.'section_id' => __('enrollment.errors.section')]);
            }

            $this->validateSession($section, $session, $prefix);

            return $section;
        }

        if (! $automatic) {
            return null;
        }

        return $query->where('age_min_months', '<=', $age)->where('age_max_months', '>=', $age)
            ->when($teacherId !== null, fn (Builder $sections) => $sections->orderByRaw('CASE WHEN teacher_id IS NULL THEN 1 ELSE 0 END'))
            ->when($session !== null, fn (Builder $sections) => $sections
                ->where(fn (Builder $matching) => $matching->where('session', $session)->orWhereNull('session'))
                ->orderByRaw('CASE WHEN session = ? THEN 0 ELSE 1 END', [$session]))
            ->orderBy('age_max_months')->orderByDesc('age_min_months')->orderBy('id')->first();
    }

    // Ensures a separately selected session agrees with a section that has a schedule.
    private function validateSession(Section $section, ?string $session, string $prefix): void
    {
        if ($session !== null && $section->session !== null && $section->session !== SectionSession::from($session)) {
            throw ValidationException::withMessages([$prefix.'session' => __('enrollment.errors.session')]);
        }
    }
}
