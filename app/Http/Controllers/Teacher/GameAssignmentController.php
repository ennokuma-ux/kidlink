<?php

namespace App\Http\Controllers\Teacher;

use App\Games\GameCatalog;
use App\Games\GameProgress;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Games\Actions\AssignGames;
use App\Games\Http\Requests\SaveGameAssignmentsRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GameAssignmentController extends Controller
{
    // Lists one page of the CDW's children and their current game levels.
    public function index(Request $request, GameProgress $progress): View
    {
        $teacherId = $request->user()->id;
        $children = Student::where('teacher_id', $teacherId)->where('is_active', true);
        $classNames = (clone $children)->whereNotNull('class_name')->where('class_name', '<>', '')
            ->distinct()->orderBy('class_name')->pluck('class_name');
        $search = trim($request->string('search')->toString());
        $section = $request->string('section')->toString();

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%';
            $children->whereRaw("LOWER(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '') || ' ' || COALESCE(class_name, '')) LIKE ? ESCAPE '!'", [$pattern]);
        }

        if ($section === '__unassigned') {
            $children->whereNull('class_name');
        } elseif ($classNames->contains($section)) {
            $children->where('class_name', $section);
        }

        $students = $children->orderBy('class_name')->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(config('kidlink.games.assignment_page_size'))->withQueryString();
        $studentIds = $students->pluck('id')->all();
        $games = GameCatalog::all();
        $gameProgress = $progress->forStudents($studentIds, array_column($games, 'slug'));
        $directAssignments = StudentGameAssignment::where('teacher_id', $teacherId)->whereIn('student_id', $studentIds)
            ->get(['student_id', 'game_slug'])->groupBy('student_id');
        $classAssignments = StudentGameAssignment::where('teacher_id', $teacherId)->whereNull('student_id')
            ->whereIn('class_name', $students->pluck('class_name')->filter()->unique())
            ->get(['class_name', 'game_slug'])->groupBy('class_name');

        return view('teacher.game-assignments', compact(
            'students', 'games', 'classNames', 'directAssignments', 'classAssignments', 'gameProgress', 'search', 'section',
        ));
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
