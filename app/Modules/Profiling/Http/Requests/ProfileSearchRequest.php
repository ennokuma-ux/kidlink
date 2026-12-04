<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Enums\StudentAccountSort;
use App\Modules\Profiling\Enums\StudentSex;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileSearchRequest extends FormRequest
{
    // Validates name searches, profile filters, and roster sort choices.
    public function rules(): array
    {
        return CdwRecordFilters::rules() + [
            'q' => ['nullable', 'string', 'max:'.config('kidlink.profiling.name_limit')],
            'sex' => ['nullable', Rule::enum(StudentSex::class)],
            'sort' => ['nullable', Rule::enum(StudentAccountSort::class)],
        ];
    }
}
