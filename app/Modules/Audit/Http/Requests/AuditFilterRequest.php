<?php

namespace App\Modules\Audit\Http\Requests;

use App\Modules\Audit\Enums\AuditAction;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AuditFilterRequest extends FormRequest
{
    // Validates the filters available for the audit log.
    public function rules(): array
    {
        return [
            'module' => ['nullable', Rule::in(array_keys(AuditAction::modules()))],
            'action' => ['nullable', Rule::enum(AuditAction::class)],
            'user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    // Supplies the translated error messages for invalid audit filters.
    public function messages(): array
    {
        return __('audit.validation');
    }

    // Returns an invalid filter submission to a clean audit URL.
    protected function getRedirectUrl(): string
    {
        return route('admin.audit-logs.index');
    }
}
