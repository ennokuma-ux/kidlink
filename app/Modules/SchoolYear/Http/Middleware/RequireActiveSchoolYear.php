<?php

namespace App\Modules\SchoolYear\Http\Middleware;

use App\Modules\SchoolYear\ActiveSchoolYear;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveSchoolYear
{
    // Receives the current request's school-year lookup.
    public function __construct(private ActiveSchoolYear $activeSchoolYear) {}

    // Sends CDWs to their dashboard when recording requires an active year.
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->activeSchoolYear->get() === null) {
            return redirect()->route('teacher.dashboard')->with('active_school_year_notice', __('school_year.gate_notice'));
        }

        return $next($request);
    }
}
