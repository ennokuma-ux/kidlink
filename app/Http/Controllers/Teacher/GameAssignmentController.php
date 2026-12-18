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
            ->whereIn('class_name', $classNames)->get(['class_name', 'game_slug'])->groupBy('class_name');
        $classGames = $classAssignments->map(fn ($rows) => $rows->pluck('game_slug')->values()->all())->all();
        $activeGames = $overview->forCdw($request->user())['games'];

        return view('teacher.game-assignments', compact(
            'students', 'games', 'classNames', 'directAssignments', 'classAssignments', 'classGames', 'gameProgress', 'search', 'section', 'sections', 'activeGames',
        ));
    }

    // Changes the games assigned directly to a child and returns to that child's open panel.
    public function updateStudent(SaveGameAssignmentsRequest $request, Student $student, AssignGames $assign): RedirectResponse
    {
        $assign->execute($request->user(), $student, null, $request->slugs());
        $index = route('teacher.game-assignments.index');
        $previous = strtok(url()->previous(), '#');
        $list = str_starts_with($previous, $index.'?') || $previous === $index ? $previous : $index;

        return redirect()->to($list.'#child-games-'.$student->id)
            ->with('success', __('notifications.assignments_saved', ['name' => $student->name]))
            ->with('assignment_mode', 'individual')->with('assignment_student', $student->id);
    }

    // Changes the assignments for one of the CDW's classes and reopens that class's form.
    public function updateClass(SaveGameAssignmentsRequest $request, AssignGames $assign, ChildAccess $access): RedirectResponse
    {
        $cdw = $request->user();
        $class = $request->validated('class_name');
        abort_unless($access->forCdw($cdw)->where('class_name', $class)->where('is_active', true)->exists(), 404);
        $assign->execute($cdw, null, $class, $request->slugs());

        return redirect()->to(route('teacher.game-assignments.index').'#classAssignmentSection')
            ->with('success', __('notifications.assignments_saved', ['name' => CdwRecordFilters::sections($cdw->id)->firstWhere('name', $class)?->display_name ?? Student::sectionLabel($class)]))
            ->with('assignment_mode', 'class')->with('assignment_class', $class);
    }
}
