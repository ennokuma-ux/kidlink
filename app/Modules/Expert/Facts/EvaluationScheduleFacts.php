<?php

namespace App\Modules\Expert\Facts;

use App\Modules\Eccd\Enums\DueStatus;
use App\Modules\Eccd\Services\EccdSchedule;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EvaluationScheduleFacts implements FactProvider
{
    // Shares the due date calculation used by the CDW's ECCD roster.
    public function __construct(private EccdSchedule $schedule) {}

    // Converts the oldest outstanding term deadline into an overdue fact for each active child.
    public function load(Collection $enrollments, SchoolYear $year, CarbonImmutable $today): array
    {
        $terms = $year->assessmentTerms;
        $history = $this->schedule->completions($year, $enrollments->pluck('student_id'), $today);

        $output = [];
        foreach ($enrollments as $enrollment) {
            if (! $enrollment->student?->is_active) {
                continue;
            }

            foreach ($this->schedule->schedule($enrollment, $terms, $history->get($enrollment->student_id, collect()), $today) as $entry) {
                if ($entry['status'] === DueStatus::Overdue) {
                    $due = $entry['dueBy'];
                    $set = new FactSet;
                    $set->put('evaluation.days_overdue', new Fact((int) $due->diffInDays($today), [
                        'source' => 'schedule', 'date' => $due->toDateString(), 'as_of' => $today->toDateString(),
                        'assessment_term_id' => $entry['term']->id, 'term_number' => $entry['term']->number,
                    ]));
                    $output[$enrollment->student_id] = $set;
                    break;
                }
            }
        }

        return $output;
    }
}
