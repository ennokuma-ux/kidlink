<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChildModeAccountsRequest;
use App\Http\Requests\ExitChildModeRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\ChildMode\Actions\ListPlayableChildren;
use App\Modules\ChildMode\Actions\PrepareChildLogin;
use App\Modules\Profiling\ChildAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ChildModeController extends Controller
{
    // Uses the same current CDW assignment as the picker and the child profile.
    public function __construct(private ChildAccess $access) {}

    // Returns a page of active child accounts scoped to the signed-in adult.
    public function accounts(ChildModeAccountsRequest $request, ListPlayableChildren $list): JsonResponse
    {
        $accounts = $list(
            $request->user(),
            (string) $request->validated('q', ''),
            (int) $request->validated('page', 1),
        );

        return response()->json([
            'accounts' => $accounts->items(),
            'page' => $accounts->currentPage(),
            'last_page' => $accounts->lastPage(),
            'page_label' => __('design.page_of', ['page' => $accounts->currentPage(), 'last' => $accounts->lastPage()]),
            'summary' => trans_choice('design.child_accounts_available', $accounts->total()),
        ]);
    }

    // Switches this browser from the adult login to the child's own account.
    public function enter(Student $student, PrepareChildLogin $logins): RedirectResponse
    {
        $user = Auth::user();

        if (! $this->canPlayAs($user, $student)) {
            return back()->with('error', __('hardening.child_mode_access'));
        }

        $studentUser = $logins->execute($student);
        if ($studentUser === null) {
            return back()->with('error', __('hardening.child_mode_login'));
        }

        Auth::logoutCurrentDevice();
        session([
            'parent_user_id' => $user->id,
            'parent_role' => $user->role,
            'student_mode' => true,
            'student_child_id' => $student->id,
            'student_child_name' => $student->name,
        ]);

        Auth::login($studentUser);

        return redirect()->route('student.home');
    }

    // Opens the child-themed exit form for a session started by an adult.
    public function exitForm(): View|RedirectResponse
    {
        return session()->has('parent_user_id') ? view('student.exit-child-mode') : to_route('student.home');
    }

    // Confirms a rate-limited password attempt before restoring the adult login.
    public function exit(ExitChildModeRequest $request): RedirectResponse
    {
        $adult = User::find(session('parent_user_id'));
        if ($adult === null || ! $adult->is_active || ! in_array($adult->role, ['parent', 'teacher', 'super_admin', 'admin'], true)) {
            throw ValidationException::withMessages(['password' => __('hardening.exit_password_invalid')])
                ->redirectTo(route('child-mode.exit-form'));
        }

        $key = 'child-mode:exit:'.$adult->id;
        $attempt = RateLimiter::hit($key, config('kidlink.child_mode.exit_decay_seconds'));
        if ($attempt > config('kidlink.child_mode.exit_attempts')) {
            throw ValidationException::withMessages(['password' => __('hardening.exit_rate_limited', ['seconds' => RateLimiter::availableIn($key)])])
                ->redirectTo(route('child-mode.exit-form'));
        }

        if (! Hash::check($request->validated('password'), $adult->password)) {
            throw ValidationException::withMessages(['password' => __('hardening.exit_password_invalid')])
                ->redirectTo(route('child-mode.exit-form'));
        }

        RateLimiter::clear($key);
        session()->forget([
            'parent_user_id', 'parent_role', 'parent_first_name',
            'parent_last_name', 'parent_name', 'student_mode',
            'student_child_id', 'student_child_name',
        ]);
        Auth::login($adult);

        return to_route(match ($adult->role) {
            'teacher' => 'teacher.dashboard',
            'super_admin', 'admin' => 'admin.analytics.index',
            default => 'parent.dashboard',
        });
    }

    // Sets the adult's selected child after checking that the child is in scope.
    public function set(Request $request): JsonResponse
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
        ]);

        $user = auth()->user();
        $student = Student::findOrFail($request->student_id);

        abort_unless($this->canPlayAs($user, $student), 403, __('hardening.child_mode_access'));

        session([
            'student_mode' => true,
            'student_child_id' => $student->id,
            'student_child_name' => $student->name,
        ]);

        return response()->json([
            'ok' => true,
            'student' => ['id' => $student->id, 'name' => $student->name],
        ]);
    }

    // Limits Child Mode to the adult's assigned or linked children.
    private function canPlayAs(User $user, Student $student): bool
    {
        if (! $student->is_active) {
            return false;
        }

        return match ($user->role) {
            'teacher' => $this->access->handles($user, $student),
            'parent' => Student::forGuardianLogin($user->id)->whereKey($student->id)->exists(),
            'super_admin', 'admin' => true,
            default => false,
        };
    }

}
