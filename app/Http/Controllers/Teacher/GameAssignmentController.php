<?php

namespace App\Http\Controllers\Teacher;

use App\Games\GameCatalog;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Games\Actions\AssignGames;
use App\Games\Http\Requests\SaveGameAssignmentsRequest;
use Illuminate\Http\RedirectResponse;

class GameAssignmentController extends Controller
{
    public function index()
    {
        $teacherId = auth()->id();
        $students = Student::where('teacher_id', $teacherId)->whereRaw('is_active = true')
            ->orderBy('class_name')->orderBy('first_name')->orderBy('last_name')->get();
        $games = GameCatalog::all();
        $assignments = StudentGameAssignment::where('teacher_id', $teacherId)->get();
        $classNames = $students->pluck('class_name')->filter()->unique()->sort()->values();

        return view('teacher.game-assignments', compact('students', 'games', 'assignments', 'classNames'));
    }

    // Changes the games assigned directly to a child.
    public function updateStudent(SaveGameAssignmentsRequest $request, Student $student, AssignGames $assign): RedirectResponse
    {
        $assign->execute($request->user(), $student, null, $request->slugs());

        return back()->with('success', __('notifications.assignments_saved', ['name' => $student->name]));
    }

    // Changes the assignments for one of the CDW's classes.
    public function updateClass(SaveGameAssignmentsRequest $request, AssignGames $assign): RedirectResponse
    {
        $cdw = $request->user();
        $class = $request->validated('class_name');
        abort_unless(Student::where('teacher_id', $cdw->id)->where('class_name', $class)->exists(), 404);
        $assign->execute($cdw, null, $class, $request->slugs());

        return back()->with('success', __('notifications.assignments_saved', ['name' => $class]));
    }
}
