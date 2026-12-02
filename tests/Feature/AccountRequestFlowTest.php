<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountRequestFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, string $email): User
    {
        return User::create([
            'first_name' => ucfirst($role), 'last_name' => 'User', 'email' => $email,
            'password' => bcrypt('password123'), 'role' => $role, 'is_active' => true,
        ]);
    }

    // Leaves a requested parent account pending until the Super Admin reviews it.
    public function test_teacher_parent_account_becomes_a_pending_request(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');

        $this->actingAs($teacher)->post('/teacher/account-requests', [
            'role' => 'parent',
            'first_name' => 'Pam', 'last_name' => 'Parent', 'email' => 'pam@x.test',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['email' => 'pam@x.test']);
        $this->assertDatabaseHas('account_requests', [
            'email' => 'pam@x.test', 'role' => 'parent', 'status' => 'pending', 'requested_by' => $teacher->id,
        ]);
    }

    // Approves a pending student profile and links it to the intended guardian.
    public function test_teacher_student_account_becomes_a_pending_request_and_admin_approves_it(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $parent = $this->user('parent', 'p@x.test');

        $this->actingAs($teacher)->post('/teacher/account-requests', [
            'role' => 'student',
            'first_name' => 'Kid', 'last_name' => 'Child', 'sex' => 'Male', 'date_of_birth' => '2022-01-01',
            'class_name' => Student::SECTIONS[0], 'parent_ids' => [$parent->id],
        ])->assertRedirect(route('teacher.accounts.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseMissing('users', ['role' => 'student']);
        $request = AccountRequest::firstOrFail();
        $this->assertSame('pending', $request->status);

        $this->actingAs($admin)->get('/admin/account-requests')->assertOk()->assertSee('Kid');
        $this->actingAs($admin)->post("/admin/account-requests/{$request->id}/approve")
            ->assertRedirect(route('admin.account-requests.index'))->assertSessionHas('success');

        $student = Student::firstOrFail();
        $this->assertSame($teacher->id, (int) $student->teacher_id);
        $this->assertSame($parent->id, (int) $student->parent_id);
        $this->assertTrue($student->parents->contains($parent));
        $this->assertDatabaseMissing('users', ['role' => 'student']);
        $this->assertSame('approved', $request->fresh()->status);
    }

    // Approves a student profile without issuing credentials or creating a login.
    public function test_student_without_login_is_approved_without_a_user(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');

        $this->actingAs($teacher)->post('/teacher/account-requests', [
            'role' => 'student',
            'first_name' => 'No', 'last_name' => 'Login', 'sex' => 'Female', 'date_of_birth' => '2022-01-01',
        ])->assertSessionHasNoErrors();

        $request = AccountRequest::firstOrFail();
        $this->actingAs($admin)->post("/admin/account-requests/{$request->id}/approve")
            ->assertRedirect(route('admin.account-requests.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('generated_credentials');

        $this->assertNull(Student::firstOrFail()->user_id);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_reject_creates_nothing_and_teacher_cannot_approve(): void
    {
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $request = AccountRequest::create([
            'requested_by' => $teacher->id, 'role' => 'parent', 'first_name' => 'P', 'last_name' => 'Q',
            'email' => 'pq@x.test', 'status' => 'pending',
        ]);

        $this->actingAs($teacher)->post("/admin/account-requests/{$request->id}/approve")->assertForbidden();

        $this->actingAs($admin)->post("/admin/account-requests/{$request->id}/reject")->assertRedirect();
        $this->assertSame('rejected', $request->fresh()->status);
        $this->assertDatabaseMissing('users', ['email' => 'pq@x.test']);
    }

    // Rejects a request for an email already assigned to a parent.
    public function test_duplicate_email_is_rejected(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');
        $this->user('parent', 'dup@x.test');

        $this->actingAs($teacher)->post('/teacher/account-requests', [
            'role' => 'parent',
            'first_name' => 'D', 'last_name' => 'D', 'email' => 'dup@x.test',
        ])->assertSessionHasErrors('email');
        $this->assertSame(0, AccountRequest::count());
    }
}
