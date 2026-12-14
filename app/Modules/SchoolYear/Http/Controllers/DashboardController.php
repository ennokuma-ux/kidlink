<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\GetSetupDashboard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController
{
    // Shows the Super Admin the checklist and active school-year summary.
    public function __invoke(Request $request, GetSetupDashboard $dashboard): View
    {
        return view('admin.dashboard', $dashboard->execute($request->user()));
    }
}
