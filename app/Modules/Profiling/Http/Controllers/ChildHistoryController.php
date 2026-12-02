<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Contracts\View\View;

class ChildHistoryController extends Controller
{
    // Shows the child's existing attendance history in date order.
    public function attendance(Student $student): View
    {
        $records = $student->attendances()->orderByDesc('date')->orderByDesc('id')->paginate(config('kidlink.profiling.page_size'));

        return view('profiling.children.attendance', compact('student', 'records'));
    }
}
