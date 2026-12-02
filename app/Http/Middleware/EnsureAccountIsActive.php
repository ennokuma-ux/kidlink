<?php

namespace App\Http\Middleware;

use App\Models\Student;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    // Signs out archived accounts and ambiguous student logins before granting access.
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        $sharedStudentLogin = $user?->role === 'student' && Student::loginIsShared($user->id);
        if ($user && (! $user->is_active || $sharedStudentLogin)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __($sharedStudentLogin ? 'hardening.child_mode_login' : 'hardening.account_archived_login'),
            ]);
        }

        return $next($request);
    }
}
