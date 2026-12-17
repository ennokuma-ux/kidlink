<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChildModeAccountsRequest;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\CreateAdminAccount;
use App\Modules\Profiling\Actions\ListAccountChoices;
use App\Modules\Profiling\Actions\UpdateAdminAccount;
use App\Modules\Profiling\Enums\AccountPickerKind;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    // Lists account pages and loads only selections from an unsuccessful create form.
    public function index(Request $request, ActiveSchoolYear $years, ListAccountChoices $choices): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = in_array($request->query('role'), ['teacher', 'parent', 'student', 'super_admin'], true)
            ? $request->query('role')
            : '';

        $filtered = $this->filteredAccounts($search, $role);
        $size = config('kidlink.profiling.admin_account_page_size');
        $users = (clone $filtered)->where('is_active', true)->paginate($size, pageName: 'active_page')->withQueryString();
        $archivedUsers = (clone $filtered)->where('is_active', false)->paginate($size, pageName: 'archived_page')->withQueryString();

        $activeCounts = User::query()->where('is_active', true)->toBase()->selectRaw('role, COUNT(*) AS total')
            ->groupBy('role')->pluck('total', 'role');
        $stats = [
            'active' => (int) $activeCounts->except(config('kidlink.profiling.admin_account_hidden_roles'))->sum(),
            'teachers' => (int) ($activeCounts['teacher'] ?? 0),
            'parents' => (int) ($activeCounts['parent'] ?? 0),
            'students' => (int) ($activeCounts['student'] ?? 0),
            'admins' => User::where('role', 'super_admin')->count(),
        ];
        $pendingApprovals = app(\App\Support\Navigation\BadgeCounts::class)
            ->count(\App\Support\Navigation\PendingAccountRequests::class, $request->user());

        $year = $years->get();
        $sections = $year?->sections()->orderBy('name')->get(['id', 'name', 'age_min_months', 'age_max_months']);
        $addSelections = $this->previousSelections($request, $choices);

        return view('admin.users', compact('users', 'archivedUsers', 'stats', 'year', 'sections', 'addSelections', 'pendingApprovals'));
    }

    // Applies account name, email, and role filters to both account tabs; child logins show only when that role is chosen.
    private function filteredAccounts(string $search, string $role): Builder
    {
        $accounts = User::query();
        if ($search !== '') {
            $accounts->whereAny([
                DB::raw('lower(first_name)'), DB::raw('lower(last_name)'),
                DB::raw("lower(first_name || ' ' || last_name)"), DB::raw('lower(email)'),
            ], 'like', '%'.mb_strtolower($search).'%');
        }
        if ($role !== '') {
            $accounts->where('role', $role);
        } else {
            $accounts->whereNotIn('role', config('kidlink.profiling.admin_account_hidden_roles'));
        }

        return $accounts->orderBy('first_name')->orderBy('last_name')->orderBy('id');
    }

    // Returns a requested page of children, parents, or Child Development Workers.
    public function picker(ChildModeAccountsRequest $request, AccountPickerKind $kind, ListAccountChoices $choices): JsonResponse
    {
        return response()->json($choices->search($kind, $request->validated('q') ?? '', $request->integer('page', 1)));
    }

    // Returns only the choices already attached to the account being opened.
    public function selections(User $user, ListAccountChoices $choices): JsonResponse
    {
        return response()->json($choices->selections($user));
    }

    // Reloads valid choices that the Super Admin submitted on the create form.
    private function previousSelections(Request $request, ListAccountChoices $choices): array
    {
        if ($request->old('role') !== 'student') {
            return ['cdws' => [], 'parents' => []];
        }

        $cdwId = filter_var($request->old('teacher_id'), FILTER_VALIDATE_INT);
        $cdw = $cdwId ? User::activeChildDevelopmentWorkers()->find($cdwId) : null;
        $parentIds = array_filter((array) $request->old('parent_ids'), fn ($id) => filter_var($id, FILTER_VALIDATE_INT));
        $parents = User::query()->where('role', 'parent')->where('is_active', true)->whereKey($parentIds)->get()->keyBy('id');
        $selections = collect($parentIds)->unique()->map(fn ($id) => $parents->get($id))->filter()->values();

        return ['cdws' => $cdw === null ? [] : [$choices->option($cdw)], 'parents' => $selections->map($choices->option(...))->all()];
    }

    // Creates an account and flashes any generated login credentials once.
    public function store(StoreAdminUserRequest $request, CreateAdminAccount $action): RedirectResponse
    {
        $credentials = $action->execute($request->user(), $request->validated());

        return redirect()->route('admin.users.index')
            ->with('success', __('school_year.child_form.account_created'))
            ->with('generated_credentials', $credentials);
    }

    // Updates the editable login details and the selected family relationships.
    public function update(UpdateAdminUserRequest $request, User $user, UpdateAdminAccount $action): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return to_route('admin.users.index')->with('error', __('hardening.self_edit'));
        }

        if ($user->role === 'super_admin') {
            return to_route('admin.users.index')->with('error', __('hardening.admin_edit'));
        }

        $action->execute($user, $request->validated(), $request->boolean('is_active'));

        return to_route('admin.users.index')->with('success', __('hardening.account_updated'));
    }

    // Archives or restores a login with the associated child's access status.
    public function archive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return to_route('admin.users.index')->with('error', __('hardening.self_archive'));
        }

        if ($user->role === 'super_admin') {
            return to_route('admin.users.index')->with('error', __('hardening.admin_archive'));
        }
        if ($user->role === 'parent') {
            Gate::authorize('toggleParentActive', $user);
        }

        $archiving = DB::transaction(function () use ($user): bool {
            $login = User::query()->lockForUpdate()->findOrFail($user->id);
            $archiving = $login->is_active;
            $login->update(['is_active' => ! $archiving]);

            if ($login->role === 'student') {
                Student::query()->where('user_id', $login->id)->update(['is_active' => ! $archiving]);
            }

            return $archiving;
        }, config('kidlink.school_year.transaction_attempts'));

        return to_route('admin.users.index')
            ->with('success', __($archiving ? 'hardening.account_archived' : 'hardening.account_restored', ['name' => $user->full_name]));
    }

}
