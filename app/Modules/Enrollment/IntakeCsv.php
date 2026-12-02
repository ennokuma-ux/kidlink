<?php

namespace App\Modules\Enrollment;

use App\Modules\Profiling\Enums\Handedness;
use App\Modules\Profiling\Enums\StudentSex;
use App\Modules\Profiling\GuardianRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use JsonException;

class IntakeCsv
{
    private const FACILITY = ['facility_region', 'facility_province', 'facility_city', 'facility_barangay', 'facility_street', 'facility_name', 'service_provider'];

    private const CHILD_NAME = ['last_name', 'first_name', 'middle_name', 'name_extension', 'nickname', 'sex'];

    private const CHILD_DETAILS = [
        'date_of_birth', 'birth_registered',
        'birthplace', 'address_region', 'address_province', 'address_city', 'address_barangay', 'address_street',
        'religion', 'ethnicity',
    ];

    private const ENROLLMENT = ['birth_order', 'siblings_count', 'participation_amount', 'participation', 'session', 'status', 'status_reason', 'enrolled_on', 'eligibility_reason'];

    private const REQUIRED_COLUMNS = [
        'first_name', 'last_name', 'sex', 'date_of_birth', 'school_year',
        'guardian_first_name', 'guardian_last_name', 'guardian_relationship',
    ];

    // Offers intake columns in form order with optional columns for one additional guardian.
    public function headings(): array
    {
        $guardian = array_keys(GuardianRules::profile());

        return [
            ...self::FACILITY, ...self::CHILD_NAME, 'birth_order', 'siblings_count', ...self::CHILD_DETAILS,
            'past_eccd_service_type', 'past_eccd_service', 'past_eccd_from', 'past_eccd_to', 'past_eccd_experience',
            'participation_amount', 'participation', 'school_year', 'session', 'status', 'status_reason',
            'dominant_hand', 'section_name', 'enrolled_on', 'eligibility_reason', 'student_id',
            ...array_map(fn (string $field) => 'guardian_'.$field, $guardian),
            ...array_map(fn (string $field) => 'guardian_2_'.$field, $guardian),
        ];
    }

    // Checks headers against the template while accepting column reordering and UTF-8 BOM.
    public function headers(array $cells): array
    {
        $cells = array_map(fn ($cell) => trim((string) $cell), $cells);
        $cells[0] = preg_replace('/^\xEF\xBB\xBF/', '', $cells[0] ?? '');
        if (array_diff(self::REQUIRED_COLUMNS, $cells) || array_diff($cells, $this->headings()) || count($cells) !== count(array_unique($cells))) {
            throw ValidationException::withMessages(['csv' => __('enrollment.csv.errors.headers')]);
        }

        return $cells;
    }

    // Converts a spreadsheet row to the same validated shape used by the intake form.
    public function payload(array $row): array
    {
        $child = Arr::only($row, [...self::CHILD_NAME, ...self::CHILD_DETAILS, 'dominant_hand']);
        $child['sex'] = $this->readEnum($child['sex'] ?? null, StudentSex::cases());
        $child['dominant_hand'] = $this->readEnum($child['dominant_hand'] ?? null, Handedness::cases());
        $child['birth_registered'] = $this->readBoolean($child['birth_registered'] ?? null);

        $enrollment = Arr::only($row, [...self::FACILITY, ...self::ENROLLMENT]);
        foreach (['session', 'status', 'participation'] as $field) {
            $enrollment[$field] = isset($enrollment[$field]) ? mb_strtolower($enrollment[$field]) : null;
        }
        $enrollment['past_eccd_experience'] = $this->readExperience($row);

        $guardians = [$this->guardian($row, 'guardian_')];
        $second = $this->guardian($row, 'guardian_2_');
        if (array_filter($second, fn ($value) => $value !== null) !== []) {
            $guardians[] = $second;
        }

        $data = Validator::make([
            'child' => $child,
            'enrollment' => $enrollment,
            'guardians' => $guardians,
            'school_year' => $row['school_year'] ?? null,
            'student_id' => $row['student_id'] ?? null,
            'section_name' => $row['section_name'] ?? null,
        ], IntakeRules::rules() + [
            'school_year' => ['required', 'string', 'max:'.config('kidlink.profiling.text_limit')],
            'student_id' => ['nullable', 'integer', 'min:1'],
            'section_name' => ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')],
        ], [], IntakeRules::attributes() + [
            'school_year' => __('enrollment.fields.school_year'),
            'section_name' => __('enrollment.fields.section_id'),
        ])->validate();

        $data['enrollment']['section_name'] = $data['section_name'] ?? null;

        return Arr::except($data, ['section_name']);
    }

    // Reads the optional plain service row and any additional experience rows encoded as JSON.
    private function readExperience(array $row): array
    {
        try {
            $entries = isset($row['past_eccd_experience'])
                ? json_decode($row['past_eccd_experience'], true, flags: JSON_THROW_ON_ERROR)
                : [];
        } catch (JsonException) {
            throw ValidationException::withMessages(['past_eccd_experience' => __('enrollment.csv.errors.experience')]);
        }

        if (! is_array($entries) || ! array_is_list($entries)) {
            throw ValidationException::withMessages(['past_eccd_experience' => __('enrollment.csv.errors.experience')]);
        }

        $first = [
            'service_type' => $row['past_eccd_service_type'] ?? null,
            'service' => $row['past_eccd_service'] ?? null,
            'from' => $row['past_eccd_from'] ?? null,
            'to' => $row['past_eccd_to'] ?? null,
        ];

        return array_filter($first) ? [$first, ...$entries] : $entries;
    }

    // Reads the fields belonging to one of the guardians in this intake row.
    private function guardian(array $row, string $prefix): array
    {
        $guardian = [];
        foreach (array_keys(GuardianRules::profile()) as $field) {
            $guardian[$field] = $row[$prefix.$field] ?? null;
        }

        foreach (['educational_attainment', 'occupational_status', 'relationship'] as $field) {
            $guardian[$field] = isset($guardian[$field]) ? mb_strtolower($guardian[$field]) : null;
        }
        $guardian['is_primary'] = $this->readBoolean($guardian['is_primary']);

        return $guardian;
    }

    // Translates printable yes and no CSV values to nullable booleans.
    private function readBoolean(?string $value): bool|string|null
    {
        return match (mb_strtolower((string) $value)) {
            'yes', 'true', '1' => true,
            'no', 'false', '0' => false,
            '' => null,
            default => $value,
        };
    }

    // Accepts enum values typed with different capitalization in spreadsheets.
    private function readEnum(?string $value, array $options): ?string
    {
        foreach ($options as $option) {
            if (strcasecmp($option->value, (string) $value) === 0) {
                return $option->value;
            }
        }

        return $value;
    }
}
