<?php

namespace App\Modules\Expert\Http\Requests;

use App\Modules\Expert\Models\ExpertRule;
use Illuminate\Foundation\Http\FormRequest;

final class ToggleRuleRequest extends FormRequest
{
    // Checks the Super Admin's rule management permission.
    public function authorize(): bool
    {
        return $this->user()->can('manage', ExpertRule::class);
    }

    // Requires an explicit activation state so repeated requests are safe.
    public function rules(): array
    {
        return ['active' => ['required', 'boolean']];
    }
}
