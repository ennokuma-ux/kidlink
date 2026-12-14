<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\SetParentPasswordRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    // Shows the mandatory password change without exposing other parent pages.
    public function editInitialPassword(Request $request): View|RedirectResponse
    {
        return $request->user()->must_change_password ? view('parent.set-password') : to_route('parent.dashboard');
    }

    // Changes a still-current temporary password and releases the parent route restriction.
    public function updateInitialPassword(SetParentPasswordRequest $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->must_change_password, 403);
        $password = $request->validated('password');

        if (Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => __('hardening.new_password_different')]);
        }

        $updates = ['password' => Hash::make($password), 'must_change_password' => false];
        $changed = User::query()->whereKey($user->id)->where('must_change_password', true)->where('password', $user->password)
            ->update($updates);
        abort_unless($changed === 1, 409, __('hardening.password_changed_elsewhere'));
        $user->fill($updates);

        $request->session()->regenerate();

        return $request->expectsJson() ? response()->json(['ok' => true]) : to_route('parent.dashboard');
    }

}
