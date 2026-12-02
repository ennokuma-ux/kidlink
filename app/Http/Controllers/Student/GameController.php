<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class GameController extends Controller
{
    // Routes existing game links to the corresponding stage map.
    public function show(string $type): RedirectResponse
    {
        return redirect()->route('student.games.'.$type.'.stage-select');
    }
}
