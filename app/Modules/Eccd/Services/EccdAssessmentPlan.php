<?php

namespace App\Modules\Eccd\Services;

use App\Models\Student;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class EccdAssessmentPlan
{
    // Receives the official instrument reference and active-year date rules.
    public function __construct(private EccdReference $reference, private EccdSchoolYear $years) {}

    // Previews the assessment without creating a draft or prefilled responses.
    public function preview(Student $student, CarbonImmutable $date, ?SchoolYear $year): array
    {
        try {
            return ['plan' => $this->forDate($student, $date, $year), 'planError' => null];
        } catch (ValidationException $exception) {
            return ['plan' => null, 'planError' => $exception->getMessage()];
        }
    }

    // Determines the booklet, age, and next allowed assessment slot on the test date.
    public function forDate(Student $student, CarbonImmutable $date, ?SchoolYear $year): array
    {
        $this->years->validateDate($date, $year);

        if ($student->date_of_birth === null || $date->lt($student->date_of_birth)) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.birth_date')]);
        }

        $age = AssessmentAge::between($student->date_of_birth, $date);
        $months = $age->totalMonths();
        $booklet = $this->reference->forAge($months);

        if ($booklet === null) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.age')]);
        }

        $window = EccdWindow::at($booklet, $months);
        $existing = EccdEvaluation::query()->where('student_id', $student->id)->where('instrument', $booklet->code->value);
        $sequence = $window?->sequence ?? ((int) $existing->max('sequence') + 1);

        if ($window !== null && $existing->where('sequence', $sequence)->exists()) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.window_taken')]);
        }

        if ($sequence > $booklet->max_evaluations) {
            throw ValidationException::withMessages(['tested_on' => __('eccd_checklist.errors.limit')]);
        }

        return [
            'booklet' => $booklet,
            'age' => $age,
            'window' => $window,
            'sequence' => $sequence,
            'canStartAtOptional' => $booklet->code === Instrument::RecordOne && $months >= config('kidlink.eccd.optional_start_min_months'),
        ];
    }
}
