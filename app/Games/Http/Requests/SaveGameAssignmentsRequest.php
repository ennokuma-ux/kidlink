<?php

namespace App\Games\Http\Requests;

use App\Games\GameCatalog;
use App\Modules\Profiling\ChildAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveGameAssignmentsRequest extends FormRequest
{
    // Allows a CDW to change assignments for a child they handle.
    public function authorize(): bool
    {
        $child = $this->route('student');

        return $this->user()->role === 'teacher' && ($child === null || app(ChildAccess::class)->handles($this->user(), $child));
    }

    // Validates catalog entries and requires a class name for class assignments.
    public function rules(): array
    {
        $rules = [
            'games' => ['nullable', 'array'],
            'games.*' => ['required', 'string', Rule::in(array_column(GameCatalog::all(), 'slug'))],
        ];

        if ($this->route('student') === null) {
            $rules['class_name'] = ['required', 'string', 'max:'.config('kidlink.profiling.text_limit')];
        }

        return $rules;
    }

    // Returns unique game slugs so repeated form values create one assignment.
    public function slugs(): array
    {
        return array_values(array_unique($this->validated('games') ?? []));
    }
}
