<?php

namespace Tests\Feature;

use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class AccountRequestFlowTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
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

    // Approves a JSON intake with the full child, guardian and active-year placement.
    public function test_teacher_student_account_becomes_a_pending_request_and_admin_approves_it(): void
    {
        $year = $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $parent = $this->user('parent', 'p@x.test');
        $section = $this->section($year, $teacher);

        $this->actingAs($teacher)->get(route('teacher.account-requests.create'))->assertOk()
            ->assertSee('name="child[first_name]"', false)->assertSee('Sunflowers');
        $intake = $this->intake(
            ['first_name' => 'Kid', 'middle_name' => 'Jose', 'nickname' => 'Kiki', 'address_city' => 'Iloilo City'],
            ['section_id' => $section->id, 'birth_order' => 2, 'siblings_count' => 4, 'breastfeeding' => 'exclusive'],
            [
                [
                    'first_name' => 'Lina', 'last_name' => 'Santos', 'relationship' => 'mother', 'occupation' => 'Cook',
                    'educational_attainment' => 'college_graduate', 'contact' => '0912345', 'login_email' => $parent->email,
                ],
                ['first_name' => 'Jill', 'last_name' => 'Santos', 'relationship' => 'grandparent', 'contact' => '0912346'],
            ],
        );
        $this->post('/teacher/account-requests', $intake)->assertRedirect(route('teacher.accounts.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('enrollments', 0);
        $this->assertDatabaseMissing('users', ['role' => 'student']);
        $request = AccountRequest::firstOrFail();
        $this->assertSame('pending', $request->status);
        $this->assertEquals($year->id, $request->payload['school_year_id']);
        $this->assertSame('Kiki', $request->payload['child']['nickname']);
        $this->assertNull($request->sex);

        $this->actingAs($admin)->get('/admin/account-requests')->assertOk()->assertSee('Kid')->assertSee('Sunflowers')->assertSee('0912345');
        $this->actingAs($admin)->post("/admin/account-requests/{$request->id}/approve")
            ->assertRedirect(route('admin.account-requests.index'))->assertSessionHas('success');

        $student = Student::firstOrFail();
        $this->assertSame($teacher->id, (int) $student->teacher_id);
        $this->assertSame('Iloilo City', $student->address_city);
        $this->assertEquals($parent->id, $student->guardians()->wherePivot('relationship', 'mother')->firstOrFail()->user_id);
        $this->assertSame(2, $student->guardians()->count());
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $student->id, 'school_year_id' => $year->id, 'section_id' => $section->id, 'siblings_count' => 4,
        ]);
        $this->assertDatabaseMissing('users', ['role' => 'student']);
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertEquals($student->id, $request->fresh()->student_id);
    }

    // Approves an old-format request without requiring a JSON intake or a new login.
    public function test_student_without_login_is_approved_without_a_user(): void
    {
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $parent = $this->user('parent', 'p@x.test');

        $request = AccountRequest::create([
            'role' => 'student', 'status' => 'pending', 'requested_by' => $teacher->id, 'parent_ids' => [$parent->id],
            'first_name' => 'No', 'last_name' => 'Login', 'sex' => 'Female', 'date_of_birth' => '2022-01-01',
            'father_name' => 'Legacy Name', 'father_contact' => '0912222', 'academic_year' => '2025-2026', 'class_name' => array_keys(\App\Support\SectionPlacement::ranges())[0],
        ]);

        $this->actingAs($admin)->post("/admin/account-requests/{$request->id}/approve")
            ->assertRedirect(route('admin.account-requests.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('generated_credentials');

        $this->assertNull(Student::firstOrFail()->user_id);
        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseHas('students', ['father_name' => 'Legacy Name', 'father_contact' => '0912222', 'academic_year' => '2025-2026', 'parent_id' => $parent->id]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id, 'student_id' => Student::firstOrFail()->id]);
        $this->assertDatabaseHas('guardians', ['first_name' => 'Legacy', 'last_name' => 'Name', 'legacy_imported' => false]);
        $this->assertDatabaseCount('enrollments', 0);
    }

    // Adds the known guardian and historical enrollment when a legacy request is approved.
    public function test_legacy_request_approval_uses_the_matching_imported_school_year(): void
    {
        $teacher = $this->account('teacher');
        $parent = $this->account('parent');
        $year = SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31']);
        $section = $this->section($year, $teacher);
        $request = AccountRequest::create([
            'role' => 'student', 'status' => 'pending', 'requested_by' => $teacher->id, 'parent_ids' => [$parent->id],
            'first_name' => 'Anna', 'last_name' => 'Child', 'sex' => 'Female', 'date_of_birth' => '2022-01-01',
            'mother_name' => 'Phase Maria Test', 'mother_contact' => '0912222', 'academic_year' => '2025/26', 'class_name' => $section->name,
        ]);

        $this->actingAs($this->account('super_admin'))->post(route('admin.account-requests.approve', $request))
            ->assertSessionHasNoErrors();

        $child = Student::findOrFail($request->fresh()->student_id);
        $guardian = $child->guardians()->sole();
        $this->assertEquals($parent->id, $guardian->user_id);
        $this->assertSame('Maria', $guardian->middle_name);
        $this->assertSame('0912222', $guardian->contact);
        $this->assertDatabaseHas('enrollments', [
            'student_id' => $child->id, 'school_year_id' => $year->id, 'section_id' => $section->id, 'legacy_imported' => false,
        ]);
    }

    // Requires guardians at submission and protects the original school year at approval.
    public function test_new_intake_cannot_skip_guardians_or_be_approved_into_a_different_year(): void
    {
        $year = $this->createActiveSchoolYear();
        $worker = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $intake = $this->intake();

        $this->actingAs($worker)->post(route('teacher.account-requests.store'), ['guardians' => []] + $intake)
            ->assertSessionHasErrors('guardians');
        $this->assertDatabaseCount('account_requests', 0);
        $this->post(route('teacher.account-requests.store'), $intake)->assertSessionHasNoErrors();

        $year->update(['status' => SchoolYearStatus::Closed]);
        SchoolYear::create([
            'label' => '2027-2028', 'starts_on' => '2027-06-01', 'ends_on' => '2028-05-31', 'status' => SchoolYearStatus::Active,
        ]);
        $request = AccountRequest::sole();
        $this->actingAs($worker)->post(route('teacher.account-requests.store'), ['school_year_id' => $year->id] + $intake)
            ->assertSessionHasErrors('school_year');
        $this->assertDatabaseCount('account_requests', 1);
        $this->actingAs($admin)->post(route('admin.account-requests.approve', $request))->assertSessionHasErrors('school_year');
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('guardians', 0);
        $this->assertDatabaseCount('enrollments', 0);
    }

    // Prevents CDW approval and leaves account data untouched when the Super Admin rejects it.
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

    // Returns a generated temporary password when granting the requested parent login.
    public function test_approved_parent_request_returns_initial_credentials(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->user('teacher', 't@x.test');
        $admin = $this->user('super_admin', 'a@x.test');
        $email = 'guardian@x.test';
        $this->actingAs($teacher)->post(route('teacher.account-requests.store'), [
            'role' => 'parent', 'first_name' => 'Pam', 'last_name' => 'Guardian', 'email' => $email,
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('admin.account-requests.approve', AccountRequest::sole()))
            ->assertSessionHas('generated_credentials.email', $email);
        $password = session('generated_credentials.password');
        $parent = User::where('email', $email)->sole();
        $this->assertNotSame('password123', $password);
        $this->assertTrue(Hash::check($password, $parent->password));
        $this->assertTrue($parent->must_change_password);
    }
}
