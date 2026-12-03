<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Student;
use App\Modules\Auth\Actions\AuthenticateLogin;
use Illuminate\Http\RedirectResponse;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    // Signs in an active account and opens its role home or intended page.
    public function login(LoginRequest $request, AuthenticateLogin $authenticate): RedirectResponse
    {
        $user = $authenticate->execute($request);
        $request->session()->regenerate();

        session([
            'user_id' => $user->id,
            'role' => $user->role,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'name' => $user->full_name,
        ]);

        if ($user->role === 'parent') {
            if ($user->must_change_password) {
                return to_route('parent.password.edit');
            }
            $child = Student::forGuardianLogin($user->id)->where('is_active', true)->orderBy('id')->first();
            if ($child) {
                session([
                    'child_id' => $child->id,
                    'child_name' => $child->name,
                ]);
            }
        }

        return match ($user->role) {
            'super_admin' => redirect()->intended(route('admin.dashboard')),
            'teacher' => redirect()->intended(route('teacher.dashboard')),
            'parent' => redirect()->intended(route('parent.dashboard')),
            'student' => redirect()->intended(route('student.home')),
            default => redirect()->intended(route('dashboard')),
        };
    }
}
