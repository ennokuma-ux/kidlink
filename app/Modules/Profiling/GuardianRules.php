<?php

namespace App\Modules\Profiling;

use App\Modules\Profiling\Enums\EducationalAttainment;
use App\Modules\Profiling\Enums\GuardianRelationship;
use App\Modules\Profiling\Enums\OccupationalStatus;
use Illuminate\Validation\Rule;

class GuardianRules
{
    // Validates an adult's personal details and their link to the child.
    public static function profile(bool $allowLogin = true): array
    {
        $name = ['required', 'string', 'max:'.config('kidlink.profiling.name_limit')];
        $rules = [
            'first_name' => $name,
            'last_name' => $name,
            'middle_name' => ['nullable', 'string', 'max:'.config('kidlink.profiling.name_limit')],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'relationship' => ['required', Rule::enum(GuardianRelationship::class)],
            'is_primary' => ['nullable', 'boolean'],
            ...self::details(),
            'contact' => ['required', 'string', 'max:'.config('kidlink.ui.contact_limit')],
            ...ChildProfileRules::address(),
        ];

        return $allowLogin ? $rules + ['login_email' => ['nullable', 'email', 'max:'.config('kidlink.profiling.text_limit')]] : $rules;
    }

    // Accepts the profile fields a parent is allowed to change on their own.
    public static function details(): array
    {
        return [
            'occupation' => ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')],
            'occupational_status' => ['nullable', Rule::enum(OccupationalStatus::class)],
            'educational_attainment' => ['nullable', Rule::enum(EducationalAttainment::class)],
            'contact' => ['nullable', 'string', 'max:'.config('kidlink.ui.contact_limit')],
        ];
    }

    // Defines a bounded list of guardian records for a new child intake.
    public static function intake(): array
    {
        return [
            'guardians' => ['required', 'array', 'list', 'min:1', 'max:'.config('kidlink.profiling.guardian_limit')],
            'guardians.*' => ['required', 'array:'.implode(',', array_keys(self::profile()))],
            ...collect(self::profile())->mapWithKeys(fn (array $rules, string $field) => ['guardians.*.'.$field => $rules])->all(),
            'guardians.*.login_email' => [...self::profile()['login_email'], 'distinct:ignore_case'],
        ];
    }

    // Maps the adult profile's submitted attributes to their form labels.
    public static function attributes(string $prefix = ''): array
    {
        return collect(array_keys(self::profile()))
            ->mapWithKeys(fn (string $field) => [$prefix.$field => __('profiling.fields.'.$field)])->all();
    }
}
