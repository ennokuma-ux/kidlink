<?php

namespace App\Modules\Enrollment;

use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class EnrollmentPlacement
{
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
