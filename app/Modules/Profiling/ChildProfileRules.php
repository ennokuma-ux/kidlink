<?php

namespace App\Modules\Profiling;

use App\Modules\Profiling\Enums\Handedness;
use App\Modules\Profiling\Enums\StudentSex;
use Illuminate\Validation\Rule;

class ChildProfileRules
{
    // Validates the child's identification fields for edits, requests, and imports.
    public static function rules(): array
    {
        $text = ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')];
        $name = ['required', 'string', 'max:'.config('kidlink.profiling.name_limit')];

        return [
            'first_name' => $name,
            'last_name' => $name,
            'middle_name' => $text,
            'name_extension' => $text,
            'nickname' => $text,
            'sex' => ['required', Rule::enum(StudentSex::class)],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'dominant_hand' => ['nullable', Rule::enum(Handedness::class)],
            'birthplace' => $text,
            'birth_registered' => ['nullable', 'boolean'],
            'religion' => $text,
            'ethnicity' => $text,
            ...self::address(),
        ];
    }

    // Provides the same structured address validation for children and guardians.
    public static function address(): array
    {
        return array_fill_keys([
            'address_street', 'address_barangay', 'address_city', 'address_province', 'address_region',
        ], ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')]);
    }

    // Maps the validation attributes to their labels on the child form.
    public static function attributes(string $prefix = ''): array
    {
        return collect(array_keys(self::rules()))
            ->mapWithKeys(fn (string $field) => [$prefix.$field => __('profiling.fields.'.$field)])->all();
    }
}
