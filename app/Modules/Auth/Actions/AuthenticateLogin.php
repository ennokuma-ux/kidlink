<?php

namespace App\Modules\Auth\Actions;

use App\Http\Requests\LoginRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticateLogin
{
    // Authenticates an eligible account and clears its failed sign-in attempts.
    public function execute(LoginRequest $request): User
    {
        $credentials = $request->validated();
        $identity = Str::transliterate(Str::lower($credentials['email']).'|'.$request->ip());
        $key = 'login:'.hash('sha256', $identity);
        $this->ensureIsNotRateLimited($request, $key);

        $user = User::where('email', $credentials['email'])->first();
        if ($user && ! $user->is_active) {
            throw $this->failedAttempt($key, 'hardening.account_archived_login');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw $this->failedAttempt($key, 'hardening.login_failed');
        }

        $user = Auth::user();
        if ($user->role === 'student' && Student::loginIsShared($user->id)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw $this->failedAttempt($key, 'hardening.child_mode_login')->redirectTo(route('login'));
        }

        RateLimiter::clear($key);

        return $user;
    }

    // Dispatches the lockout event and directs the user back to the sign-in form.
    private function ensureIsNotRateLimited(LoginRequest $request, string $key): void
    {
        if (! RateLimiter::tooManyAttempts($key, config('kidlink.auth.login_max_attempts'))) {
            return;
        }

        event(new Lockout($request));

        $seconds = RateLimiter::availableIn($key);

        throw ValidationException::withMessages([
            'email' => trans_choice('hardening.login_rate_limited', $seconds, ['seconds' => $seconds]),
        ])->redirectTo(route('login'));
    }

    // Counts a failed sign-in and attaches the translated message to the email field.
    private function failedAttempt(string $key, string $message): ValidationException
    {
        RateLimiter::hit($key, config('kidlink.auth.login_decay_seconds'));

        return ValidationException::withMessages(['email' => __($message)]);
    }
}
