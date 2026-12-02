<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Http\Requests\SetParentPasswordRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('parent.profile-edit', ['user' => auth()->user()]);
    }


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

    public function update(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'contact' => ['nullable', 'string', 'max:40'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'];
        $user->email = $validated['email'];
        $user->contact = $validated['contact'] ?? null;

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('parent.profile.edit')->with('success', 'Your parent profile has been updated.');
    }
}
