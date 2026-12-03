<?php

namespace App\Modules\Activities;

use App\Models\Activity;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\ChildAccess;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

final class BrowseActivities
{
    // Uses the same authorized child scope as the participation editor.
    public function __construct(private ChildAccess $access) {}

    // Pages the weekly planner and filters activities by children they target.
    public function week(User $worker, Carbon $week, array $filters): LengthAwarePaginator
    {
        $query = Activity::query()->where('teacher_id', $worker->id)
            ->whereBetween('week_start', [$week->toDateString(), $week->copy()->addDays(6)->toDateString()]);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (isset($filters['age_group']) || isset($filters['section'])) {
            $this->restrictTargets($query, $this->children($worker, $filters));
        }

        $days = config('kidlink.activities.weekdays');
        $order = implode(' ', array_fill(0, count($days), 'WHEN ? THEN ?'));
        $bindings = [];
        foreach ($days as $position => $day) {
            array_push($bindings, $day, $position);
        }

        return $query->orderByRaw('CASE day_of_week '.$order.' END', $bindings)
            ->orderBy('start_time')->orderBy('id')->paginate(CdwRecordFilters::pageSize())->withQueryString();
    }

    // Limits picker and planner queries to active child profiles the CDW can access.
    public function children(User $worker, array $filters): Builder
    {
        return CdwRecordFilters::children($this->access->forCdw($worker)->where('is_active', true), $filters);
    }

    // Returns picker display fields for a bounded collection of children.
    public function choices(Collection $children): Collection
    {
        return $children->map(
            // Serializes only the fields needed by the planner's picker.
            fn (Student $child): array => [
                'id' => $child->id, 'name' => $child->name, 'section' => $child->section_display,
                'year' => $child->academic_year, 'age' => $child->age,
            ])->values();
    }

    // Matches all-child, class, and individual targets with SQL on the configured database engine.
    private function restrictTargets(Builder $query, Builder $children): void
    {
        $postgres = $query->getConnection()->getDriverName() === 'pgsql';
        $assigned = $postgres
            ? "jsonb_array_elements_text(COALESCE(CAST(activities.target_student_ids AS jsonb), '[]'::jsonb))"
            : "json_each(COALESCE(activities.target_student_ids, '[]'))";
        $children->where(
            // Correlates the active roster with section names or JSON child IDs.
            fn (Builder $matched) => $matched
                ->where(
                    // Includes the whole roster when the activity specifies no group.
                    fn (Builder $group) => $group->where('activities.target_mode', ActivityTarget::Section->value)
                        ->where(
                            // Matches the projected class name for targeted groups.
                            fn (Builder $scope) => $scope->whereNull('activities.group_name')
                                ->orWhereColumn('activities.group_name', 'students.class_name')))
                ->orWhere(
                    // Checks for the scoped student ID in this activity's individual target list.
                    fn (Builder $individual) => $individual->where('activities.target_mode', ActivityTarget::Individual->value)
                        ->whereRaw("EXISTS (SELECT 1 FROM $assigned AS ids WHERE CAST(ids.value AS TEXT) = CAST(students.id AS TEXT))")));
        $query->whereExists($children->selectRaw('1')->toBase());
    }
}
