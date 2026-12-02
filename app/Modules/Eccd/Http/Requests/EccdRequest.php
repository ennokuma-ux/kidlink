<?php

namespace App\Modules\Eccd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class EccdRequest extends FormRequest
{
    // Provides localized validation messages shared by the ECCD forms.
    public function messages(): array
    {
        return __('eccd_checklist.validation');
    }

    // Names fields using the labels shown on the ECCD forms.
    public function attributes(): array
    {
        $labels = [
            'tested_on' => 'date', 'place' => 'place', 'siblings_count' => 'siblings_count',
            'birth_order' => 'birth_order', 'presently_studying' => 'presently_studying',
            'school_name' => 'school_name', 'examiner_notes' => 'notes', 'start_point' => 'start_point',
            'mark' => 'mark', 'comment' => 'comment', 'reason' => 'reason', 'review_token' => 'review',
            'revision' => 'draft', 'student_id' => 'select_child', 'child_id' => 'select_child', 'q' => 'find_child',
        ];

        // Resolves each field label through the current locale.
        return array_map(static fn (string $key): string => __('eccd_checklist.'.$key), $labels);
    }
}
