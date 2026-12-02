<?php

namespace App\Modules\Expert\Facts;

use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EvaluationScheduleFacts implements FactProvider
{
    // Shares the due date calculation used by the CDW's ECCD roster.
    public function __construct(private EccdSchedule $schedule) {}

    // Reads assessment history in bulk and converts an overdue date into evidence.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array
    {
        $history = EccdEvaluation::query()->finalized()->whereIn('student_id', $enrollments->pluck('student_id'))
            ->where('tested_on', '<', $today->addDay()->toDateString())->orderByDesc('tested_on')->orderByDesc('id')
            ->get(['id', 'student_id', 'instrument', 'sequence', 'tested_on'])->groupBy('student_id');

        $output = [];
        foreach ($enrollments as $enrollment) {
            $schedule = $this->schedule->schedule($enrollment, $history->get($enrollment->student_id, collect()), $today);
            $due = $schedule['overdueSince'] ?? $schedule['dueBy'];
            if ($due === null || $schedule['status'] !== DueStatus::Overdue) {
                continue;
            }

            $set = new FactSet;
            $set->put('evaluation.days_overdue', new Fact(max(0, (int) $due->diffInDays($today)), [
                'source' => 'schedule', 'date' => $due->toDateString(), 'as_of' => $today->toDateString(),
            ]));
            $output[$enrollment->student_id] = $set;
        }

        return $output;
    }
}
