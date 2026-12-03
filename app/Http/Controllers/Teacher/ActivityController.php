<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Modules\Activities\ActivitySchedule;
use App\Modules\Activities\ActivityType;
use App\Modules\Activities\BrowseActivities;
use App\Modules\Activities\SaveActivityRequest;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\ChildAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Activity;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Throwable;

class ActivityController extends Controller
{
    // Opens the filtered weekly planner with a single page of activities.
    public function index(Request $request, BrowseActivities $browse): \Illuminate\Contracts\View\View
    {
        $worker = $request->user();
        $teacherId = $worker->id;
        $weekStart = $this->weekStart($request->query('week'));
        $filters = $request->validate(CdwRecordFilters::rules() + ['type' => ['nullable', Rule::enum(ActivityType::class)]]);
        $activities = $browse->week($worker, $weekStart, $filters);
        $targetIds = $activities->getCollection()->pluck('target_student_ids')->flatten()
            ->merge((array) old('target_student_ids', []))->flatten()
            ->filter(
                // Ignores malformed values from a previous failed form submission.
                fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)->unique();
        $pickerChildren = $browse->children($worker, [])->whereKey($targetIds->all())->with('currentEnrollment.section')->get();
        $classNames = $browse->children($worker, [])->whereNotNull('class_name')->where('class_name', '<>', '')
            ->distinct()->orderBy('class_name')->pluck('class_name');

        return view('teacher.activities', [
            'calendarDays' => $this->calendarDays($teacherId, $weekStart),
            'minimumDate' => today(config('app.timezone'))->toDateString(),
            'activities' => $activities->groupBy('day_of_week'),
            'activityPage' => $activities,
            'sections' => CdwRecordFilters::sections($teacherId),
            'pickerStudents' => $browse->choices($pickerChildren),
            'classNames' => $classNames,
            'stats' => $this->weeklyTotals($teacherId, $weekStart),
            'days' => config('kidlink.activities.weekdays'),
            'weekStart' => $weekStart,
            'weekEnd' => $weekStart->copy()->addDays(6),
            'prevWeek' => $weekStart->copy()->subWeek()->toDateString(),
            'nextWeek' => $weekStart->copy()->addWeek()->toDateString(),
            'isCurrentWeek' => $weekStart->equalTo(Carbon::today()->startOfWeek(Carbon::MONDAY)),
        ]);
    }

    // Returns paginated activity targets without embedding the worker's entire roster.
    public function targets(Request $request, BrowseActivities $browse, \App\Modules\Profiling\Actions\SearchChildAccounts $search): \Illuminate\Http\JsonResponse
    {
        $filters = $request->validate(CdwRecordFilters::rules() + [
            'q' => ['nullable', 'string', 'max:'.config('kidlink.profiling.name_limit')],
            'class_name' => ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $children = $browse->children($request->user(), $filters)->with('currentEnrollment.section');
        if (isset($filters['class_name'])) {
            $children->where('class_name', $filters['class_name']);
        }
        $page = $search->page($children, trim($filters['q'] ?? ''), $filters['page'] ?? 1, CdwRecordFilters::pageSize(), ['students.*']);

        return response()->json([
            'children' => $browse->choices($page->getCollection()), 'has_more' => $page->hasMorePages(),
        ]);
    }

    // Counts the entire week's activities without loading its records.
    private function weeklyTotals(int $workerId, Carbon $week): array
    {
        $totals = Activity::query()->where('teacher_id', $workerId)
            ->whereBetween('week_start', [$week->toDateString(), $week->copy()->addDays(6)->toDateString()])
            ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN is_completed THEN 1 ELSE 0 END) AS completed')->first();
        $total = (int) $totals->total;
        $completed = (int) $totals->completed;

        return ['total' => $total, 'completed' => $completed, 'pending' => $total - $completed];
    }

    // Schedules a new activity for the signed-in worker.
    public function store(SaveActivityRequest $request, ActivitySchedule $schedule): RedirectResponse
    {
        $activity = $schedule->save($request->user(), $request->validated());

        return to_route('teacher.activities.index', ['week' => $activity->week_start->toDateString()])
            ->with('success', __('records.activity_saved'));
    }

    // Updates an activity in the signed-in worker's own planner.
    public function update(SaveActivityRequest $request, Activity $activity, ActivitySchedule $schedule): RedirectResponse
    {
        $this->authorize($activity);
        $activity = $schedule->save($request->user(), $request->validated(), $activity);

        return to_route('teacher.activities.index', ['week' => $activity->week_start->toDateString()])
            ->with('success', __('records.activity_saved'));
    }

    public function toggleComplete(Request $request, Activity $activity)
    {
        $this->authorize($activity);

        $activity->update(['is_completed' => ! $activity->is_completed]);

        return redirect()
            ->route('teacher.activities.index', ['week' => $this->weekOf($activity)->toDateString()])
            ->with('success', $activity->is_completed ? 'Marked as completed!' : 'Marked as not completed!');
    }

    // Removes the selected activity using the existing planner action.
    public function destroy(Request $request, Activity $activity)
    {
        $this->authorize($activity);

        $week = $this->weekOf($activity);

        $activity->delete();

        return redirect()
            ->route('teacher.activities.index', ['week' => $week->toDateString()])
            ->with('success', 'Activity deleted!');
    }

    // Pages the targeted roster and loads records for the children on that page.
    public function participation(Request $request, Activity $activity): \Illuminate\Contracts\View\View
    {
        $this->authorize($activity);
        $filters = $request->validate(CdwRecordFilters::rules());
        $students = CdwRecordFilters::children($this->studentQuery($activity), $filters)
            ->with('currentEnrollment.section')->orderBy('last_name')->orderBy('first_name')->orderBy('id')
            ->paginate(CdwRecordFilters::pageSize())->withQueryString();
        $attendance = $activity->attendances();
        $records = (clone $attendance)->whereIn('student_id', $students->modelKeys())->get()->keyBy('student_id');
        $totals = $attendance->selectRaw('COUNT(*) AS participating, COUNT(score) AS scored, AVG(score) AS average')->first();
        $sections = CdwRecordFilters::sections($activity->teacher_id);

        return view('teacher.activity-participation', [
            'activity' => $activity, 'students' => $students, 'records' => $records, 'sections' => $sections,
            'stats' => [
                'participating' => (int) $totals->participating,
                'scored' => (int) $totals->scored,
                'average' => $totals->average === null ? null : round((float) $totals->average, 1),
            ],
        ]);
    }

    // Saves only submitted roster rows and preserves attendance on other pages.
    public function saveParticipation(Request $request, Activity $activity): RedirectResponse
    {
        $this->authorize($activity);
        $limit = CdwRecordFilters::pageSize();
        $validated = $request->validate(CdwRecordFilters::rules() + [
            'page' => ['nullable', 'integer', 'min:1'],
            'shown' => ['nullable', 'array', 'list', 'max:'.$limit],
            'shown.*' => ['integer', 'distinct'],
            'participating' => ['nullable', 'array', 'list', 'max:'.$limit],
            'participating.*' => ['integer', 'distinct'],
            'score' => ['nullable', 'array', 'max:'.$limit],
            'score.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'feedback' => ['nullable', 'array', 'max:'.$limit],
            'feedback.*' => ['nullable', 'string', 'max:'.config('kidlink.enrollment.notes_limit')],
        ]);
        $shown = $validated['shown'] ?? $validated['participating'] ?? [];

        DB::transaction(
            // Serializes edits and restricts all changes to the authorized activity roster.
            function () use ($activity, $shown, $validated): void {
                $locked = Activity::query()->lockForUpdate()->findOrFail($activity->id);
                $eligible = CdwRecordFilters::children($this->studentQuery($locked), $validated)
                    ->whereKey($shown)->pluck('students.id')->all();
                $participating = array_intersect($eligible, $validated['participating'] ?? []);
                $locked->attendances()->whereIn('student_id', $eligible)->whereNotIn('student_id', $participating)->delete();

                foreach ($participating as $studentId) {
                    $locked->attendances()->updateOrCreate(['student_id' => $studentId], [
                        'score' => $validated['score'][$studentId] ?? null,
                        'feedback' => $validated['feedback'][$studentId] ?? null,
                    ]);
                }
            },
        );

        return to_route('teacher.activities.participation', ['activity' => $activity] + $request->only('section', 'age_group', 'page'))
            ->with('success', __('records.participation_saved'));
    }

    // Restricts participation to active children assigned to this worker and activity.
    private function studentQuery(Activity $activity): Builder
    {
        $query = app(ChildAccess::class)->forCdw(request()->user())->where('is_active', true);

        if ($activity->target_mode === 'individual') {
            $query->whereIn('students.id', $activity->target_student_ids ?? []);
        } elseif ($activity->target_mode === 'section' && $activity->group_name) {
            $query->where('class_name', $activity->group_name);
        }

        return $query;
    }

    // Returns dates with activities around the displayed calendar month.
    private function calendarDays(int $teacherId, Carbon $week): array
    {
        $offsets = array_flip(config('kidlink.activities.weekdays'));
        $months = config('kidlink.activities.calendar_months');
        $days = [];

        Activity::where('teacher_id', $teacherId)
            ->whereBetween('week_start', [$week->copy()->subMonths($months)->startOfMonth()->toDateString(), $week->copy()->addMonths($months)->endOfMonth()->toDateString()])
            ->selectRaw('week_start, day_of_week, COUNT(*) AS total, SUM(CASE WHEN is_completed THEN 1 ELSE 0 END) AS done')
            ->groupBy('week_start', 'day_of_week')->get()
            ->each(
                // Places each grouped activity count on the matching calendar day.
                function (Activity $activity) use ($offsets, &$days): void {
                    if (! isset($offsets[$activity->day_of_week]) || ! $activity->week_start) {
                        return;
                    }

                    $date = Carbon::parse($activity->week_start)
                        ->startOfWeek(Carbon::MONDAY)
                        ->addDays($offsets[$activity->day_of_week])
                        ->toDateString();

                    $days[$date] = ['total' => (int) $activity->total, 'done' => (int) $activity->done];
                }
            );

        return $days;
    }

    private function weekStart(mixed $raw): Carbon
    {
        if (is_string($raw) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) === 1) {
            try {
                return Carbon::parse($raw)->startOfWeek(Carbon::MONDAY)->startOfDay();
            } catch (Throwable) {
                // fall through to the current week
            }
        }

        return Carbon::today()->startOfWeek(Carbon::MONDAY);
    }

    private function weekOf(Activity $activity): Carbon
    {
        return $activity->week_start
            ? Carbon::parse($activity->week_start)->startOfWeek(Carbon::MONDAY)
            : Carbon::today()->startOfWeek(Carbon::MONDAY);
    }

    private function authorize(Activity $activity): void
    {
        abort_unless($activity->teacher_id === auth()->id(), 403);
    }
}
