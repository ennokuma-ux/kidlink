<?php

namespace App\Modules\Profiling\Http\Requests;

use App\Modules\Profiling\Enums\AccountsTab;
use App\Modules\Profiling\Enums\Handedness;
use App\Modules\Profiling\Enums\StudentAccountSort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CdwAccountsRequest extends FormRequest
{
    // Validates the account tab and the filters applied before pagination.
    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')];

        return [
            'view' => ['nullable', Rule::enum(AccountsTab::class)],
            'q' => $text,
            'section' => $text,
            'year' => $text,
            'age' => ['nullable', 'integer', 'min:0', 'max:'.config('kidlink.profiling.account_age_filter_limit')],
            'hand' => ['nullable', Rule::enum(Handedness::class)],
            'parent' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::enum(StudentAccountSort::class)],
        ] + \App\Modules\Profiling\CdwRecordFilters::rules();
    }
}
