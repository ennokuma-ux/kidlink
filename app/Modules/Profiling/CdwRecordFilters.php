<?php

namespace App\Modules\Profiling;

use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\Models\Section;
use App\Support\SectionPlacement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CdwRecordFilters
{
    // Defines the validated fields shared by CDW record lists.
    public static function rules(): array
    {
        return [
            'section' => ['nullable', 'integer', 'min:1'],
            'age_group' => EnrollmentRules::ageGroupRule(),
        ];
    }

    // Applies current placement and calendar-age filters to an already authorized child query.
    public static function children(Builder $query, array $filters): Builder
    {
        if (isset($filters['section']) && ctype_digit((string) $filters['section'])) {
            $query->whereHas('currentEnrollment',
                // Matches the selected section ID on the current enrollment.
                fn (Builder $placement) => $placement->where('section_id', $filters['section']));
        }

        return self::age($query, $filters['age_group'] ?? null);
    }

    // Filters birthdays in SQL using inclusive whole calendar months.
    public static function age(Builder $query, ?string $group): Builder
    {
        $range = SectionPlacement::ranges()[$group] ?? null;
        if ($range === null) {
            return $query;
        }

        [$oldest, $end] = SectionPlacement::birthDates($range['min'], $range['max'], today());

        return $query->where('students.date_of_birth', '>=', $oldest)->where('students.date_of_birth', '<', $end);
    }

    // Supplies the worker's section choices with the actual ages stored for each section.
    public static function sections(int $workerId, bool $historical = false): Collection
    {
        return Section::query()->where('teacher_id', $workerId)
            ->when(! $historical,
                // Limits ordinary roster choices to the same year used for current placement.
                fn (Builder $query) => $query->where('school_year_id', app(ActiveSchoolYear::class)->get()?->id))
            ->with('schoolYear:id,label')->orderBy('name')->orderByDesc('school_year_id')->orderBy('id')->get();
    }

    // Lists the center's active-year sections for the Super Admin's profile filters.
    public static function activeSections(): Collection
    {
        return app(ActiveSchoolYear::class)->get()?->sections()
            ->with('schoolYear:id,label')->orderBy('name')->orderBy('id')->get() ?? collect();
    }

    // Returns the common page size for growing CDW record lists.
    public static function pageSize(): int
    {
        return config('kidlink.records.page_size');
    }
}
