<?php

namespace App\Modules\Profiling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfileSearchRequest extends FormRequest
{
    // Accepts a bounded name search for the authorized profile list.
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:'.config('kidlink.profiling.name_limit')]] + \App\Modules\Profiling\CdwRecordFilters::rules();
    }
}
