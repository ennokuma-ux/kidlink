<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\ListCdwAccounts;
use App\Modules\Profiling\Enums\AccountsTab;
use App\Modules\Profiling\Http\Requests\CdwAccountsRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    // Shows the CDW's child, parent and request tabs with server-side filters and pagination.
    public function index(CdwAccountsRequest $request, ListCdwAccounts $list): View
    {
        $filters = $request->validated();
        $tab = AccountsTab::tryFrom($filters['view'] ?? session('open_view', '')) ?? AccountsTab::Students;

        return view('teacher.accounts', $list->execute($request->user(), $tab, $filters) + compact('tab', 'filters'));
    }

    // Changes the status of a child currently handled by this CDW.
    public function toggleActive(Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $archiving = (bool) $student->is_active;

        $student->update(['is_active' => !$archiving]);

        if ($student->user_id && $student->user && $student->user->role === 'student') {
            $student->user->update(['is_active' => !$archiving]);
        }

        return redirect()->route('teacher.accounts.index')
            ->with('success', __($archiving ? 'hardening.account_archived' : 'hardening.account_restored', ['name' => $student->name]));
    }

    // Rechecks the current parent's family scope before changing login status.
    public function toggleParentActive(User $user): RedirectResponse
    {
        if ($user->role !== 'parent') {
            abort(404);
        }

        $archiving = DB::transaction(function () use ($user): bool {
            $parent = User::query()->lockForUpdate()->findOrFail($user->id);
            Gate::authorize('toggleParentActive', $parent);
            $archiving = $parent->is_active;
            $parent->update(['is_active' => ! $archiving]);

            return $archiving;
        }, config('kidlink.school_year.transaction_attempts'));

        return redirect()->route('teacher.accounts.index')
            ->with('success', __($archiving ? 'hardening.account_archived' : 'hardening.account_restored', ['name' => $user->full_name]));
    }

}
