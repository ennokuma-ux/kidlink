<?php

namespace App\Games\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SubmitGameResultRequest extends FormRequest
{
    private const MAX_RECORDED_INTEGER = 2_147_483_647;

    // Validates the fields shared by every game result endpoint.
    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'min:0'],
            'mistakes' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_RECORDED_INTEGER],
            'time_taken' => ['nullable', 'integer', 'min:0', 'max:'.self::MAX_RECORDED_INTEGER],
            'level' => $this->routeIs('student.score.save') ? ['required', 'integer', 'min:1'] : ['exclude'],
        ];
    }
}
