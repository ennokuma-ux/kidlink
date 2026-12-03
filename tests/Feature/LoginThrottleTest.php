<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Attempting;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'kidlink-test-password';

    // Rejects a correct sixth attempt before Laravel checks the credentials.
    public function test_the_sixth_attempt_is_locked_out_and_dispatches_the_event(): void
    {
        $this->freezeTime();
        $user = $this->createAccount('a@example.test');
        Event::fake([Attempting::class, Lockout::class]);

        $this->failPasswords($user->email, 5);
        Event::assertNotDispatched(Lockout::class);

        $this->signIn($user->email)
            ->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 60 seconds.'])
            ->assertSessionHasInput('email', $user->email)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        Event::assertDispatchedTimes(Attempting::class, 5);
        Event::assertDispatchedTimes(Lockout::class, 1);
    }

    // Allows the correct password again after the lockout expires.
    public function test_sign_in_succeeds_after_the_decay_time(): void
    {
        $this->freezeTime();
        $user = $this->createAccount('a@example.test');
        $this->failPasswords($user->email, 5);

        $this->travel(59)->seconds();
        $this->signIn($user->email)
            ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 1 second.']);

        $this->travel(2)->seconds();
        $this->signIn($user->email)->assertRedirectToRoute('teacher.dashboard');
        $this->assertAuthenticatedAs($user);
    }

    // Starts a fresh failure count after a successful sign-in and sign-out.
    public function test_successful_sign_in_clears_the_counter(): void
    {
        $user = $this->createAccount('a@example.test');

        $this->failPasswords($user->email, 4);
        $this->signIn($user->email)->assertRedirectToRoute('teacher.dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->assertGuest();

        $this->failPasswords($user->email, 4);
    }

    // Keeps other emails on the same IP and the same email on other IPs usable.
    public function test_lockouts_are_scoped_to_the_email_and_ip_pair(): void
    {
        $first = $this->createAccount('a@example.test');
        $second = $this->createAccount('b@example.test');

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1']);
        $this->failPasswords($first->email, 5);
        $this->signIn($first->email)->assertSessionHasErrors('email');
        $this->signIn($second->email)->assertRedirectToRoute('teacher.dashboard');
        $this->assertAuthenticatedAs($second);
        $this->post(route('logout'))->assertRedirectToRoute('home');

        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2']);
        $this->signIn($first->email)->assertRedirectToRoute('teacher.dashboard');
        $this->assertAuthenticatedAs($first);
    }

    // Shares the counter across normalized email variants and honors both settings.
    public function test_config_overrides_apply_to_the_normalized_email(): void
    {
        $this->freezeTime();
        config([
            'kidlink.auth.login_max_attempts' => 2,
            'kidlink.auth.login_decay_seconds' => 10,
        ]);
        $user = $this->createAccount('a@example.test');

        $this->failPasswords('Á@example.test', 1);
        $this->failPasswords('A@EXAMPLE.TEST', 1);
        $this->signIn($user->email)
            ->assertSessionHasErrors(['email' => 'Too many sign-in attempts. Try again in 10 seconds.']);
        $this->assertGuest();
    }

    // Counts inactive account denials even when the submitted password is correct.
    public function test_archived_accounts_are_subject_to_the_limit(): void
    {
        config(['kidlink.auth.login_max_attempts' => 1]);
        $user = $this->createAccount('a@example.test');
        $user->update(['is_active' => false]);

        $this->signIn($user->email)
            ->assertSessionHasErrors(['email' => __('hardening.account_archived_login')]);
        $this->signIn($user->email)->assertRedirectToRoute('login');
        $this->assertStringContainsString('Too many sign-in attempts.', session('errors')->first('email'));
        $this->assertGuest();
    }

    // Submits a series of wrong passwords that should still reach authentication.
    private function failPasswords(string $email, int $attempts): void
    {
        for ($attempt = 0; $attempt < $attempts; $attempt++) {
            $this->signIn($email, 'wrong-password')
                ->assertSessionHasErrors(['email' => __('hardening.login_failed')]);
        }
    }

    // Submits the public sign-in form with the given credentials.
    private function signIn(string $email, string $password = self::PASSWORD): TestResponse
    {
        return $this->from(route('login'))->post(route('login'), [
            'email' => $email,
            'password' => $password,
        ]);
    }

    // Creates an active account with a known password.
    private function createAccount(string $email): User
    {
        return User::create([
            'first_name' => 'Test',
            'last_name' => 'CDW',
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
            'role' => 'teacher',
            'is_active' => true,
        ]);
    }
}
