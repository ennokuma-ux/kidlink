<?php

namespace App\Modules\Enrollment\Actions;

use App\Modules\Enrollment\AgeAtSchoolStart;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\SchoolYear\CenterSettings;
use App\Support\AcademicYear;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CopyLegacyEnrollments
{
    // Receives the center age limits for interpreting legacy intake records.
    public function __construct(private CenterSettings $settings) {}

    // Copies the dated intakes whose legacy labels match a school year.
    public function copy(Collection $students, bool $backfill): void
    {
        $labels = $students->mapWithKeys(fn (object $student) => [$student->id => AcademicYear::normalize($student->academic_year)]);
        $years = DB::table('school_years')->whereIn('label', $labels->filter()->unique())->get()->keyBy('label');
        if ($years->isEmpty()) {
            return;
        }

        $sections = DB::table('sections')->whereIn('school_year_id', $years->pluck('id'))->get()->keyBy(
            fn (object $section) => $section->school_year_id.':'.$this->sectionName($section->name)
        );
        $range = $this->settings->enrollmentAgeRangeMonths();
        $enrollments = [];

        foreach ($students as $student) {
            $year = $years->get($labels->get($student->id));
            if ($year !== null) {
                $section = $sections->get($year->id.':'.$this->sectionName($student->class_name));
                $enrollments[] = $this->attributes($student, $year, $section, $range, $backfill);
            }
        }

        DB::table('enrollments')->insertOrIgnore($enrollments);
    }

    // Compares class names case-insensitively while preserving the original spelling.
    private function sectionName(?string $name): string
    {
        return mb_strtolower(Str::squish((string) $name));
    }

    // Builds the year-specific record from the legacy details and their provenance.
    private function attributes(object $student, object $year, ?object $section, array $range, bool $backfill): array
    {
        $enrolledOn = $student->enrolled_date;
        if (! $backfill && ($enrolledOn < $year->starts_on || $enrolledOn > $year->ends_on)) {
            $enrolledOn = null;
        }

        return [
            'student_id' => $student->id,
            'school_year_id' => $year->id,
            'section_id' => $section?->id,
            'session' => $section?->session,
            'enrolled_on' => $enrolledOn ?? $year->starts_on,
            'status' => match ($student->status) {
                'dropped' => EnrollmentStatus::DroppedOut->value,
                'graduated' => EnrollmentStatus::Graduated->value,
                default => EnrollmentStatus::Continuing->value,
            },
            'age_months_at_start' => AgeAtSchoolStart::months($student->date_of_birth, $year->starts_on),
            'eligibility' => AgeAtSchoolStart::eligibility($student->date_of_birth, $year->starts_on, ...$range)->value,
            'siblings_count' => $student->siblings_count >= 0 && $student->siblings_count <= config('kidlink.enrollment.intake_count_limit')
                ? $student->siblings_count : null,
            'legacy_imported' => $backfill,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
