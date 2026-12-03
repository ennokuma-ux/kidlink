<?php

namespace App\Modules\Activities;

use App\Models\Activity;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ActivitySchedule
{
    // Uses the worker's authorized roster for individual activity targets.
    public function __construct(private ChildAccess $access) {}

    // Resolves the requested week in the center's timezone.
    public function week(?string $date = null): CarbonImmutable
    {
        $timezone = config('app.timezone');

        return ($date === null ? CarbonImmutable::today($timezone) : CarbonImmutable::parse($date, $timezone))
            ->startOfWeek(CarbonImmutable::MONDAY);
    }

    // Serializes scheduling changes for a worker and persists the validated slot.
    public function save(User $worker, array $data, ?Activity $activity = null): Activity
    {
        return DB::transaction(
            // Rechecks conflicts while holding the worker's scheduling lock.
            function () use ($worker, $data, $activity): Activity {
                User::query()->lockForUpdate()->findOrFail($worker->id);
                $editing = $activity === null ? null : Activity::query()->lockForUpdate()->findOrFail($activity->id);
                $attributes = $this->attributes($worker, $data, $editing);
                $record = $editing ?? new Activity;
                $record->fill($attributes)->save();

                return $record;
            },
            config('kidlink.school_year.transaction_attempts'),
        );
    }

    // Validates the local start date, overlap, and targeted children before writing the slot.
    private function attributes(User $worker, array $data, ?Activity $activity): array
    {
        $days = config('kidlink.activities.weekdays');
        $timezone = config('app.timezone');
        $week = $this->week($data['scheduled_on'] ?? $data['week'] ?? null);
        $day = isset($data['scheduled_on'])
            ? CarbonImmutable::parse($data['scheduled_on'], $timezone)
            : $week->addDays(array_search($data['day_of_week'], $days, true));

        if (! in_array($day->format('l'), $days, true)) {
            throw ValidationException::withMessages(['scheduled_on' => __('records.activity_weekday')]);
        }

        $starts = CarbonImmutable::parse($day->toDateString().' '.$data['start_time'], $timezone);
        $sameSlot = $activity !== null && $activity->week_start?->toDateString() === $week->toDateString()
            && $activity->day_of_week === $day->format('l') && substr($activity->start_time, 0, 5) === $data['start_time'];

        if (! $sameSlot && $starts->lt(CarbonImmutable::now($timezone))) {
            throw ValidationException::withMessages(['start_time' => __('records.past_activity')]);
        }

        $this->checkOverlap($worker, $data, $day, $week, $activity);
        $individual = $data['target_mode'] === ActivityTarget::Individual->value;
        $targets = $individual ? ($data['target_student_ids'] ?? []) : [];
        if ($individual && $this->access->forCdw($worker)->where('is_active', true)->whereKey($targets)->count() !== count($targets)) {
            throw ValidationException::withMessages(['target_student_ids' => __('records.activity_targets')]);
        }

        return [
            'title' => $data['title'], 'type' => $data['type'], 'day_of_week' => $day->format('l'),
            'start_time' => $data['start_time'].':00', 'end_time' => $data['end_time'].':00',
            'group_name' => $individual ? null : ($data['group_name'] ?? null),
            'target_mode' => $data['target_mode'], 'target_student_ids' => $targets,
            'teacher_id' => $worker->id, 'week_start' => $week->toDateString(),
        ];
    }

    // Rejects intersecting slots with a portable comparison of their stored clock times.
    private function checkOverlap(User $worker, array $data, CarbonImmutable $day, CarbonImmutable $week, ?Activity $activity): void
    {
        $clash = Activity::query()->where('teacher_id', $worker->id)->where('day_of_week', $day->format('l'))
            ->whereBetween('week_start', [$week->toDateString(), $week->addDays(6)->toDateString()])
            ->whereRaw('substr(CAST(start_time AS TEXT), 1, 5) < ?', [$data['end_time']])
            ->whereRaw('substr(CAST(end_time AS TEXT), 1, 5) > ?', [$data['start_time']])
            ->when($activity !== null,
                // Excludes the record being edited from its own conflict check.
                fn (Builder $rows) => $rows->whereKeyNot($activity->id))
            ->first();

        if ($clash !== null) {
            throw ValidationException::withMessages(['start_time' => __('records.activity_overlap', [
                'title' => $clash->title, 'day' => $clash->day_of_week,
                'start' => substr($clash->start_time, 0, 5), 'end' => substr($clash->end_time, 0, 5),
            ])]);
        }
    }
}
