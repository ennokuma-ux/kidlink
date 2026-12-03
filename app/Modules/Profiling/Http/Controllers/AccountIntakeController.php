<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AccountRequest;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Profiling\Actions\ReviewAccountIntake;
use App\Modules\Profiling\Actions\SubmitAccountIntake;
use App\Modules\Profiling\Enums\AccountRequestStatus;
use App\Modules\Profiling\Enums\RequestedAccountRole;
use App\Modules\Profiling\Http\Requests\SubmitAccountRequest;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AccountIntakeController extends Controller
{
    // Opens the CDW's new request form with the current school year's sections.
    public function create(Request $request, ActiveSchoolYear $active, EnrollmentPlacement $placement, CenterSettings $settings): View
    {
        $retry = $request->filled('retry') ? AccountRequest::findOrFail($request->integer('retry')) : null;
        if ($retry !== null) {
            Gate::authorize('viewOwn', $retry);
            abort_unless($retry->status === AccountRequestStatus::Rejected->value, 404);
        }

        $selectedRole = $retry?->role ?? $request->query('role');
        $role = (is_string($selectedRole) ? RequestedAccountRole::tryFrom($selectedRole) : null) ?? RequestedAccountRole::Child;
        $year = $active->get();

        return view('profiling.request', [
            'year' => $year, 'role' => $role, 'retry' => $retry,
            'sections' => $year ? $placement->sections($year, $request->user()->id)->orderBy('name')->get(['id', 'name', 'session', 'age_min_months', 'age_max_months']) : collect(),
            'center' => $settings->values(),
        ]);
    }

    // Sends the validated request to the Super Admin for review.
    public function store(SubmitAccountRequest $request, SubmitAccountIntake $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return to_route('teacher.accounts.index')->with('success', __('teacher.request_sent'))
            ->with('open_view', 'requests');
    }

    // Withdraws the CDW's own pending request.
    public function destroy(AccountRequest $accountRequest, ReviewAccountIntake $action): RedirectResponse
    {
        Gate::authorize('viewOwn', $accountRequest);
        $action->withdraw($accountRequest);

        return to_route('teacher.accounts.index')->with('success', __('teacher.request_withdrawn'))
            ->with('open_view', 'requests');
    }
}
