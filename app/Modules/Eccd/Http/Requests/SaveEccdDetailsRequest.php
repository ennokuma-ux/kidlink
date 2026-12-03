<?php

namespace App\Modules\Eccd\Http\Requests;

use App\Modules\Eccd\Enums\StartPoint;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdReference;
use Illuminate\Validation\Rule;

class SaveEccdDetailsRequest extends EccdRequest
{
    // Checks the child assignment when starting and the draft's edit policy when updating.
    public function authorize(): bool
    {
        $evaluation = $this->route('evaluation');

        return $evaluation === null
            ? $this->user()->can('start', [EccdEvaluation::class, $this->route('student')])
            : $this->user()->can('update', $evaluation);
    }

    // Validates the test date or revision, profile snapshot, and official note fields.
    public function rules(EccdReference $reference): array
    {
        $detailLength = config('kidlink.eccd.max_detail_length');
        $noteLength = config('kidlink.eccd.max_note_length');
        $maxCount = config('kidlink.eccd.max_snapshot_count');
        $fields = $this->route('evaluation') === null
            ? ['tested_on' => ['required', 'date_format:Y-m-d'], 'term_id' => ['nullable', 'integer', 'min:1']]
            : ['revision' => ['required', 'integer', 'min:0']];
        $noteKeys = array_keys($reference->noteFields());

        return $fields + [
            'place' => ['required', 'string', 'max:'.$detailLength],
            'siblings_count' => ['required', 'integer', 'min:0', 'max:'.$maxCount],
            'birth_order' => ['required', 'integer', 'min:1', 'max:'.$maxCount],
            'presently_studying' => ['required', 'boolean'],
            'school_name' => [Rule::requiredIf($this->boolean('presently_studying')), 'nullable', 'string', 'max:'.$detailLength],
            'start_point' => ['nullable', Rule::enum(StartPoint::class)],
            'examiner_notes' => ['nullable', 'array:'.implode(',', $noteKeys)],
            'examiner_notes.*' => ['nullable', 'string', 'max:'.$noteLength],
        ];
    }
}
