<?php

namespace App\Modules\Enrollment\Actions;

use App\Models\Student;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Pagination\LengthAwarePaginator;

class ListEnrollments
{
    // Pages the child's school-year records with placement names already loaded.
    public function forChild(Student $student): LengthAwarePaginator
    {
        return $student->enrollments()->with(['schoolYear', 'section'])
            ->orderByDesc('enrolled_on')->orderByDesc('id')->paginate(config('kidlink.enrollment.page_size'));
    }

    // Applies the admin's filters inside the selected school year.
    public function forYear(SchoolYear $year, array $filters): LengthAwarePaginator
    {
        $query = Enrollment::query()->where('school_year_id', $year->id)->with(['student', 'section']);
        foreach (array_filter($filters) as $field => $value) {
            $query->where($field, $value);
        }

        return $query->orderByDesc('id')->paginate(config('kidlink.enrollment.page_size'))->withQueryString();
    }

    // Lists profiles with a legacy label that still have no matched enrollment.
    public function needsReview(): LengthAwarePaginator
    {
        return Student::query()->whereNotNull('academic_year')->whereDoesntHave('enrollments')
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(config('kidlink.enrollment.page_size'));
    }
}
