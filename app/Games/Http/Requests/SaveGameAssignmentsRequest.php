<?php

namespace App\Games\Http\Requests;

use App\Games\GameCatalog;
use App\Models\Student;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGameAssignmentsRequest extends FormRequest
{
    // Allows a CDW to change assignments for a child they handle.
    public function authorize(): bool
    {
        $child = $this->route('student');

        return $this->user()->role === 'teacher' && ($child === null || (int) $child->teacher_id === $this->user()->id);
    }

    // Validates catalog entries and requires a class name for class assignments.
    public function rules(): array
    {
        $rules = [
            'games' => ['nullable', 'array'],
            'games.*' => ['required', 'string', Rule::in(array_column(GameCatalog::all(), 'slug'))],
        ];

        if ($this->route('student') === null) {
            $rules['class_name'] = ['required', 'string', Rule::in(Student::SECTIONS)];
        }

        return $rules;
    }

    // Returns unique game slugs so repeated form values create one assignment.
    public function slugs(): array
    {
        return array_values(array_unique($this->validated('games') ?? []));
    }
}
