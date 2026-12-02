<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    // Creates an active Super Admin using the hidden password and the supplied name.
    public function test_command_creates_an_active_super_admin(): void
    {
        $this->artisan('kidlink:create-super-admin', [
            'email' => 'FirstAdmin@test.local', '--first' => 'Maria', '--last' => 'Reyes',
        ])->expectsQuestion(__('school_year.command.password'), 'school-year-password')
            ->expectsQuestion(__('school_year.command.confirm_password'), 'school-year-password')
            ->expectsOutput(__('school_year.command.created', ['email' => 'firstadmin@test.local']))
            ->assertSuccessful();

        $admin = User::query()->sole();
        $this->assertSame('firstadmin@test.local', $admin->email);
        $this->assertSame('Maria Reyes', $admin->full_name);
        $this->assertSame('super_admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('school-year-password', $admin->password));
    }

    // Refuses an existing email even when the entered capitalization differs.
    public function test_command_refuses_a_duplicate_email(): void
    {
        User::create([
            'first_name' => 'Existing', 'last_name' => 'User', 'email' => 'CDW@test.local',
            'role' => 'teacher', 'password' => bcrypt('password123'),
        ]);

        $this->artisan('kidlink:create-super-admin', ['email' => 'cdw@test.local'])
            ->expectsOutput(__('school_year.command.duplicate'))->assertFailed();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('users', ['role' => 'super_admin']);
    }

    // Enforces the configured minimum length after both entries are collected.
    public function test_command_refuses_a_short_password(): void
    {
        config(['kidlink.ui.password_min_length' => 12]);

        $this->artisan('kidlink:create-super-admin', ['email' => 'admin@test.local'])
            ->expectsQuestion(__('school_year.command.password'), 'tenletters')
            ->expectsQuestion(__('school_year.command.confirm_password'), 'tenletters')
            ->expectsOutput(__('school_year.command.short_password', ['min' => 12]))
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    // Requires confirmation to match the hidden password.
    public function test_command_refuses_a_password_mismatch(): void
    {
        $this->artisan('kidlink:create-super-admin', ['email' => 'admin@test.local'])
            ->expectsQuestion(__('school_year.command.password'), 'school-year-password')
            ->expectsQuestion(__('school_year.command.confirm_password'), 'different-password')
            ->expectsOutput(__('school_year.command.password_mismatch'))
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }
}
