<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountMakerExcludesArchivedTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, string $email, bool $active = true): User
    {
        return User::create([
            'first_name' => 'Test', 'last_name' => $role,
            'email' => $email, 'password' => Hash::make('password123'),
            'role' => $role, 'is_active' => $active,
        ]);
    }

    // Returns active parents and CDWs from the search endpoints.
    public function test_account_maker_pickers_exclude_archived_parents_and_teachers(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $activeParent = $this->makeUser('parent', 'active.parent@test.local');
        $archivedParent = $this->makeUser('parent', 'archived.parent@test.local', false);
        $activeTeacher = $this->makeUser('teacher', 'active.teacher@test.local');
        $archivedTeacher = $this->makeUser('teacher', 'archived.teacher@test.local', false);

        $parents = $this->actingAs($admin)->getJson(route('admin.users.picker', 'parents'))->assertOk()->json('data');
        $cdws = $this->getJson(route('admin.users.picker', 'cdws'))->assertOk()->json('data');
        $this->assertSame([$activeParent->id], array_column($parents, 'id'));
        $this->assertSame([$activeTeacher->id], array_column($cdws, 'id'));
    }

    // Searches only active child profiles.
    public function test_account_maker_picker_excludes_archived_students(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $activeStudent = Student::create([
            'first_name' => 'Kylie', 'last_name' => 'Bright', 'sex' => 'Female',
            'date_of_birth' => now()->subYears(4), 'class_name' => '3 years to 4 years 11 months',
            'is_active' => true,
        ]);
        $archivedStudent = Student::create([
            'first_name' => 'Zaria', 'last_name' => 'Dimmed', 'sex' => 'Male',
            'date_of_birth' => now()->subYears(4), 'class_name' => '3 years to 4 years 11 months',
            'is_active' => false,
        ]);

        $students = $this->actingAs($admin)->getJson(route('admin.users.picker', 'children'))->assertOk()->json('data');
        $this->assertSame([$activeStudent->id], array_column($students, 'id'));
    }

    // Rejects archived CDW assignments when the child profile is otherwise valid.
    public function test_archived_teacher_cannot_be_assigned_to_a_new_student(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $archivedTeacher = $this->makeUser('teacher', 'archived.teacher@test.local', false);

        $this->actingAs($admin)->post('/admin/users', [
            'contact' => '09170000000',
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '3 years to 4 years 11 months', 'teacher_id' => $archivedTeacher->id,
            'guardians' => [['first_name' => 'Ada', 'last_name' => 'Test', 'relationship' => 'mother', 'contact' => '09170000000']],
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
        ])->assertSessionHasErrors('teacher_id');

        $this->assertDatabaseMissing('students', ['teacher_id' => $archivedTeacher->id]);
    }

    // Rejects archived parent links when the child profile is otherwise valid.
    public function test_archived_parent_cannot_be_connected_to_a_new_student(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $archivedParent = $this->makeUser('parent', 'archived.parent@test.local', false);

        $this->actingAs($admin)->post('/admin/users', [
            'contact' => '09170000000',
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '3 years to 4 years 11 months', 'parent_ids' => [$archivedParent->id],
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
        ])->assertSessionHasErrors('parent_ids.0');

        $this->assertDatabaseMissing('parent_student', ['parent_id' => $archivedParent->id]);
    }

    // Allows active CDW and parent links on a complete child profile.
    public function test_active_teacher_and_parents_still_work(): void
    {
        $year = $this->createActiveSchoolYear();
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $teacher = $this->makeUser('teacher', 'teacher@test.local');
        $parent = $this->makeUser('parent', 'parent@test.local');
        $parent->update(['contact' => '09170000000']);

        $this->actingAs($admin)->post('/admin/users', [
            'contact' => '09170000000',
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'enrolled_on' => $year->starts_on,
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
            'teacher_id' => $teacher->id,
            'parent_ids' => [$parent->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', [
            'teacher_id' => $teacher->id,
        ]);
        $this->assertDatabaseHas('parent_student', ['parent_id' => $parent->id]);
    }

    public function test_archived_accounts_remain_visible_in_the_archived_tab()
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $archivedParent = $this->makeUser('parent', 'archived.parent@test.local', false);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee($archivedParent->email, false);
    }
}
