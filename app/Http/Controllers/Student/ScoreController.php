<?php

namespace App\Http\Controllers\Student;

use App\Games\Actions\SubmitLevel;
use App\Games\Http\Requests\SubmitGameResultRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ScoreController extends Controller
{
    // Keeps the legacy score URL subject to the same level gates and scoring rules.
    public function save(SubmitGameResultRequest $request, SubmitLevel $submit): JsonResponse
    {
        $result = $submit->execute(
            $request->attributes->get('gameStudent'),
            $request->string('type')->toString(),
            $request->integer('level'),
            $request->validated(),
        );

        return response()->json(['ok' => true] + $result);
    }
}
