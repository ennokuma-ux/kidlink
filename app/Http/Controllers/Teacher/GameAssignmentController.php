<?php

namespace App\Http\Controllers\Teacher;

use App\Games\GameCatalog;
use App\Games\AssignedGameOverview;
use App\Games\GameProgress;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\ChildAccess;
use App\Games\Actions\AssignGames;
use App\Games\Http\Requests\SaveGameAssignmentsRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GameAssignmentController extends Controller
{
    // Shows active games and one page of the CDW's assignment editor and learner levels.
    public function index(Request $request, GameProgress $progress, ChildAccess $access, AssignedGameOverview $overview): View
    {
        $teacherId = $request->user()->id;
        $children = $access->forCdw($request->user())->where('is_active', true);
        $sections = CdwRecordFilters::sections($teacherId);
        $filters = $request->validate(['section' => ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')]] + CdwRecordFilters::rules());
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

        CdwRecordFilters::children($children, $filters);
        $students = $children->with('currentEnrollment.section')->orderBy('class_name')->orderBy('first_name')->orderBy('last_name')->orderBy('id')
            ->paginate(CdwRecordFilters::pageSize())->withQueryString();
        $studentIds = $students->pluck('id')->all();
        $games = GameCatalog::all();
        $gameProgress = $progress->forStudents($studentIds, array_column($games, 'slug'));
        $directAssignments = StudentGameAssignment::where('teacher_id', $teacherId)->whereIn('student_id', $studentIds)
            ->get(['student_id', 'game_slug'])->groupBy('student_id');
        $classAssignments = StudentGameAssignment::where('teacher_id', $teacherId)->whereNull('student_id')
            ->whereIn('class_name', $students->pluck('class_name')->filter()->unique())
            ->get(['class_name', 'game_slug'])->groupBy('class_name');
        $activeGames = $overview->forCdw($request->user())['games'];

        return view('teacher.game-assignments', compact(
            'students', 'games', 'classNames', 'directAssignments', 'classAssignments', 'gameProgress', 'search', 'section', 'sections', 'activeGames',
        ));
    }

    // Changes the games assigned directly to a child.
    public function updateStudent(SaveGameAssignmentsRequest $request, Student $student, AssignGames $assign): RedirectResponse
    {
        $assign->execute($request->user(), $student, null, $request->slugs());

        return back()->with('success', __('notifications.assignments_saved', ['name' => $student->name]));
    }

    // Changes the assignments for one of the CDW's classes.
    public function updateClass(SaveGameAssignmentsRequest $request, AssignGames $assign, ChildAccess $access): RedirectResponse
    {
        $cdw = $request->user();
        $class = $request->validated('class_name');
        abort_unless($access->forCdw($cdw)->where('class_name', $class)->where('is_active', true)->exists(), 404);
        $assign->execute($cdw, null, $class, $request->slugs());

        return back()->with('success', __('notifications.assignments_saved', ['name' => $class]));
    }
}
