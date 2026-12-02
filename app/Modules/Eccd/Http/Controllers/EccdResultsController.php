<?php

namespace App\Modules\Eccd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdRecordPages;
use Illuminate\Contracts\View\View;

class EccdResultsController extends Controller
{
    // Shows the locked domain scores, interpretation, charts, and referral guidance.
    public function show(EccdEvaluation $evaluation, EccdRecordPages $record): View
    {
        return view('eccd.results', $record->results($evaluation));
    }

    // Shows the complete printable record in the official booklet order.
    public function print(EccdEvaluation $evaluation, EccdRecordPages $record): View
    {
        return view('eccd.print', $record->printable($evaluation));
    }
}
