<?php

namespace Tests\Feature\Concerns;

use App\Models\Student;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\AssessmentAge;
use App\Modules\SchoolYear\Models\SchoolYear;
use Carbon\CarbonImmutable;

trait CreatesEccdFixtures
{
    // Supplies a complete, valid starting form for an assessment date.
    protected function eccdDetails(string $date, array $overrides = []): array
    {
        return $overrides + [
            'tested_on' => $date,
            'place' => 'Sunflower Day Care',
            'siblings_count' => 2,
            'birth_order' => 2,
            'presently_studying' => true,
            'school_name' => 'Riverside Learning Center',
            'examiner_notes' => ['home_environment' => 'A quiet room for reading.'],
        ];
    }

    // Inserts a published or draft result for tests of read-only consumers.
    protected function storedEccdEvaluation(Student $child, array $overrides = []): EccdEvaluation
    {
        $date = CarbonImmutable::parse($overrides['tested_on'] ?? '2026-09-01');
        $age = AssessmentAge::between($child->date_of_birth, $date);
        $status = $overrides['status'] ?? EvaluationStatus::Finalized;
        $yearId = $overrides['school_year_id'] ?? (SchoolYear::query()->first() ?? $this->createActiveSchoolYear())->id;

        return EccdEvaluation::create($overrides + [
            'student_id' => $child->id,
            'school_year_id' => $yearId,
            'instrument' => Instrument::RecordTwo,
            'sequence' => 1,
            'tested_on' => $date,
            'age_years' => $age->years,
            'age_months' => $age->months,
            'age_days' => $age->days,
            'age_total_months' => $age->totalMonths(),
            'examiner_id' => $child->teacher_id,
            'examiner_name' => $child->teacher?->full_name ?? 'Test Examiner',
            'status' => $status,
            'finalized_at' => $status === EvaluationStatus::Finalized ? $date : null,
            'finalized_by' => $status === EvaluationStatus::Finalized ? $child->teacher_id : null,
        ] + $this->eccdDetails($date->toDateString()));
    }

    // Inserts a domain result using the item count of the published instrument.
    protected function storedEccdDomain(Student $child, string $name, ?int $raw = null, ?int $scaled = null, ?EccdEvaluation $evaluation = null): void
    {
        $evaluation ??= EccdEvaluation::query()->finalized()->where('student_id', $child->id)->first()
            ?? $this->storedEccdEvaluation($child);
        $domain = EccdDomain::where('instrument', $evaluation->instrument->value)->where('name', $name)->sole();

        $evaluation->scores()->create(['domain_id' => $domain->id, 'raw' => $raw ?? $domain->item_count, 'scaled' => $scaled]);
    }
}
