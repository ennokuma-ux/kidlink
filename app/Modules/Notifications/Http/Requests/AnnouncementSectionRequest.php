<?php

namespace App\Modules\Notifications\Http\Requests;

use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;

class AnnouncementSectionRequest extends FormRequest
{
    // Allows the section picker only for users who may publish.
    public function authorize(): bool
    {
        return $this->user()->can('create', Announcement::class);
    }

    // Validates the section search term and page.
    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
