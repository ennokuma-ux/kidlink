<?php

namespace App\Modules\Eccd\Http\Requests;

use App\Modules\Eccd\Enums\StartPoint;
use Illuminate\Validation\Rule;

class SaveEccdStartRequest extends EccdDraftRequest
{
    // Accepts one official start-point choice for the current draft revision.
    public function rules(): array
    {
        return parent::rules() + ['start_point' => ['required', Rule::enum(StartPoint::class)]];
    }
}
