<?php

namespace App\Modules\Enrollment;

use App\Modules\Profiling\ChildProfileRules;
use App\Modules\Profiling\GuardianRules;

class IntakeRules
{
    // Validates one complete intake for account requests and imports.
    public static function rules(): array
    {
        $child = ChildProfileRules::rules();
        $enrollment = EnrollmentRules::rules();
        $enrollmentKeys = collect(array_keys($enrollment))->reject(fn (string $field) => str_contains($field, '.'));

        return [
            'child' => ['required', 'array:'.implode(',', array_keys($child))],
            ...collect($child)->mapWithKeys(fn (array $rules, string $field) => ['child.'.$field => $rules])->all(),
            ...GuardianRules::intake(),
            'enrollment' => ['required', 'array:'.$enrollmentKeys->implode(',')],
            ...EnrollmentRules::rules('enrollment.'),
        ];
    }

    // Uses consistent form labels for requests and CSV row errors.
    public static function attributes(): array
    {
        return [
            'child' => __('profiling.child_profile'),
            'guardians' => __('profiling.guardians'),
            'enrollment' => __('enrollment.enrollment'),
            ...ChildProfileRules::attributes('child.'),
            ...GuardianRules::attributes('guardians.*.'),
            ...EnrollmentRules::attributes('enrollment.'),
        ];
    }
}
