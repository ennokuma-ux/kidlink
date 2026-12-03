<?php

namespace App\Modules\Expert\Http\Requests;

use App\Modules\Expert\Enums\Category;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Models\ExpertRecommendation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecommendationFilterRequest extends FormRequest
{
    // Checks that the caller may open the recommendation list.
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', ExpertRecommendation::class);
    }

    // Validates the filters and bounds access to administrative filters by role.
    public function rules(): array
    {
        $admin = $this->user()->role === 'super_admin';

        return [
            'status' => ['nullable', Rule::enum(RecommendationStatus::class)],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'category' => ['nullable', Rule::enum(Category::class)],
            'tab' => ['nullable', Rule::in(['pending', 'history'])],
            'section' => ['nullable', 'integer', 'min:1'],
            'student' => ['nullable', 'integer', 'min:1'],
            'evaluation' => ['nullable', 'integer', 'min:1'],
            'rule' => $admin ? ['nullable', 'string', 'exists:expert_rules,code'] : ['prohibited'],
            'school_year' => $admin ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
        ] + \App\Modules\Profiling\CdwRecordFilters::rules();
    }
}
