<?php

namespace App\Modules\Enrollment\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceUnassignedEnrollments
{
    // Uses the existing audit log to record changes to placement.
    public function __construct(private RecordAudit $audit) {}

    // Lists unplaced intakes with their child and one usable section suggestion.
    public function page(SchoolYear $year): LengthAwarePaginator
    {
        return $this->suggestions($year)->orderBy('enrollments.id')
            ->paginate(config('kidlink.enrollment.page_size'))->withQueryString();
    }

    // Places the checked rows under the current suggestions in a single transaction.
    public function place(User $actor, SchoolYear $schoolYear, array $ids): int
    {
        return DB::transaction(function () use ($actor, $schoolYear, $ids): int {
            $year = SchoolYear::query()->lockForUpdate()->findOrFail($schoolYear->id);
            $rows = $this->suggestions($year)->whereKey($ids)->orderBy('enrollments.id')->lockForUpdate()->get();
            if ($rows->count() !== count($ids) || $rows->contains(fn (Enrollment $row) => $row->suggestedSection === null)) {
                throw ValidationException::withMessages(['enrollment_ids' => __('hardening.placement_changed')]);
            }

            foreach ($rows->groupBy('suggested_section_id') as $group) {
                $this->assign($actor, $year, $group->first()->suggestedSection, $year->enrollments()->whereKey($group->modelKeys())->getQuery());
            }

            return $rows->count();
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Places matching rows in a newly created section while its school year is locked.
    public function placeMatching(User $actor, SchoolYear $year, Section $section): int
    {
        $matches = $year->enrollments()->whereNull('section_id')
            ->whereBetween('age_months_at_start', [$section->age_min_months, $section->age_max_months])
            ->whereHas('student', fn (Builder $child) => $child->where(fn (Builder $assignment) => $assignment
                ->where('teacher_id', $section->teacher_id)->orWhereNull('teacher_id')))
            ->when($section->session !== null, fn (Builder $enrollment) => $enrollment->where(
                fn (Builder $session) => $session->whereNull('session')->orWhere('session', $section->session)
            ));

        return $this->assign($actor, $year, $section, $matches->getQuery());
    }

    // Suggests a section by age, assigned CDW, and session, using a stable order for ties.
    private function suggestions(SchoolYear $year): Builder
    {
        $choice = Section::query()->select('sections.id')->where('sections.school_year_id', $year->id)
            ->whereNotNull('sections.teacher_id')
            ->when($year->status !== SchoolYearStatus::Closed, fn (Builder $section) => $section->whereHas('activeTeacher'))
            ->where(fn (Builder $worker) => $worker->whereColumn('sections.teacher_id', 'students.teacher_id')->orWhereNull('students.teacher_id'))
            ->whereColumn('sections.age_min_months', '<=', 'enrollments.age_months_at_start')
            ->whereColumn('sections.age_max_months', '>=', 'enrollments.age_months_at_start')
            ->where(fn (Builder $session) => $session->whereColumn('sections.session', 'enrollments.session')
                ->orWhereNull('sections.session')->orWhereNull('enrollments.session'))
            ->orderByRaw('CASE WHEN sections.session IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sections.age_max_months')->orderByDesc('sections.age_min_months')->orderBy('sections.id')->limit(1);

        return $year->enrollments()->whereNull('enrollments.section_id')->join('students', 'students.id', '=', 'enrollments.student_id')
            ->select('enrollments.*')->addSelect(['suggested_section_id' => $choice])
            ->with(['student.teacher', 'suggestedSection'])->getQuery();
    }

    // Writes the placements in bulk and updates the active-year projection and audit together.
    private function assign(User $actor, SchoolYear $year, Section $section, Builder $enrollments): int
    {
        if ($year->status === SchoolYearStatus::Active) {
            Student::query()->whereIn('students.id', (clone $enrollments)->select('student_id'))->update([
                'class_name' => $section->name, 'teacher_id' => $section->teacher_id, 'academic_year' => $year->label,
            ]);
        }

        $values = ['section_id' => $section->id];
        if ($section->session !== null) {
            $values['session'] = $section->session;
        }
        $placed = $enrollments->update($values);
        if ($placed > 0) {
            $this->audit->record($actor, AuditAction::EnrollmentPlacementChanged, Section::class, $section->id,
                ['section_id' => null], ['section_id' => $section->id, 'enrollments_placed' => $placed]);
        }

        return $placed;
    }
}
