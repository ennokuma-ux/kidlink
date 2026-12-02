<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Models\AccountRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

/**
 * A child's handedness is recorded at account creation and shown on every
 * screen that already lists the child's age and class. "Not yet established"
 * is the neutral fourth option: a toddler's dominant hand is often still
 * undecided, so leaving the field alone must never silently mark them
 * right-handed.
 */
class DominantHandTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'first_name' => 'Test', 'last_name' => $role,
            'email' => $email, 'password' => Hash::make('password123'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    private function makeStudent(User $teacher, string $hand, bool $active = true): Student
    {
        return Student::create([
            'first_name' => 'Kid', 'last_name' => 'Hand', 'sex' => 'Male',
            'date_of_birth' => '2022-01-01', 'class_name' => '1-3 years old',
            'dominant_hand' => $hand,
            'teacher_id' => $teacher->id,
            'enrolled_date' => now(), 'is_active' => $active,
        ]);
    }

    public function test_four_handedness_options_are_defined(): void
    {
        $this->assertSame(
            ['Right', 'Left', 'Both', 'Not yet established'],
            Student::HANDS
        );
    }

    public static function validHands(): array
    {
        return array_map(fn (string $hand) => [$hand], Student::HANDS);
    }

    public static function invalidHands(): array
    {
        return [
            ['Right-handed'],
            ['ambidextrous'],
            ['Middle'],
            ['left'],
            ['NONE'],
        ];
    }

    // ------------------------------------------------------- teacher: create

    #[DataProvider('validHands')]
    // Saves each supported handedness through a CDW intake and approval.
    public function test_teacher_can_save_each_handedness(string $hand): void
    {
        $this->approveTeacherIntake(['dominant_hand' => $hand]);

        $this->assertDatabaseHas('students', [
            'last_name' => 'Rivera', 'dominant_hand' => $hand,
        ]);
    }

    // Applies the handedness default when the CDW omits it from the approved intake.
    public function test_teacher_store_defaults_to_not_yet_established_when_the_field_is_omitted(): void
    {
        $this->approveTeacherIntake([]);

        $this->assertDatabaseHas('students', [
            'last_name' => 'Rivera', 'dominant_hand' => 'Not yet established',
        ]);
    }

    #[DataProvider('invalidHands')]
    // Rejects unsupported handedness before the intake can be approved.
    public function test_teacher_store_rejects_a_hand_outside_the_list(string $hand): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->makeUser('teacher', 'teacher@test.local');

        $this->actingAs($teacher)->post('/teacher/accounts', $this->intake(['dominant_hand' => $hand]))
            ->assertSessionHasErrors('child.dominant_hand');

        $this->assertDatabaseCount('account_requests', 0);
    }

    // Submits a child request through the legacy entry point and approves it as the Super Admin.
    private function approveTeacherIntake(array $profile): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->makeUser('teacher', 'teacher@test.local');
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($teacher)->post('/teacher/accounts', $this->intake($profile))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('students', 0);
        $this->actingAs($admin)->post(route('admin.account-requests.approve', AccountRequest::sole()))->assertSessionHasNoErrors();
    }

    // --------------------------------------------------------- admin: create

    #[DataProvider('validHands')]
    // Accepts each supported handedness on a complete admin child form.
    public function test_admin_can_save_each_handedness(string $hand): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($admin)->post('/admin/users', [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '4-5 years old',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
            'dominant_hand' => $hand,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['dominant_hand' => $hand]);
    }

    // Applies the handedness default on a complete admin child form.
    public function test_admin_store_defaults_to_not_yet_established_when_the_field_is_omitted(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($admin)->post('/admin/users', [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '4-5 years old',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['dominant_hand' => 'Not yet established']);
    }

    #[DataProvider('invalidHands')]
    // Rejects unsupported handedness on an otherwise complete admin child form.
    public function test_admin_store_rejects_a_hand_outside_the_list(string $hand): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($admin)->post('/admin/users', [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '4-5 years old',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
            'dominant_hand' => $hand,
        ])->assertSessionHasErrors('dominant_hand');

        $this->assertDatabaseMissing('students', ['dominant_hand' => $hand]);
    }

    // ---------------------------------------------------------- admin: edit

    // Changes handedness after creating a child with a recorded sex and birth date.
    public function test_admin_edit_can_change_the_handedness(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($admin)->post('/admin/users', [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '4-5 years old',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
            'dominant_hand' => 'Right',
        ])->assertSessionHasNoErrors();

        $student = Student::whereHas('user', fn ($q) => $q->where('email', 'mia@test.local'))->firstOrFail();

        $this->actingAs($admin)->put("/admin/users/{$student->user_id}", [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'is_active' => '1',
            'dominant_hand' => 'Both',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'dominant_hand' => 'Both']);
    }

    // Rejects an invalid handedness edit on a child with a complete profile.
    public function test_admin_edit_rejects_a_hand_outside_the_list(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $this->actingAs($admin)->post('/admin/users', [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'class_name' => '4-5 years old',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15',
            'dominant_hand' => 'Right',
        ])->assertSessionHasNoErrors();

        $student = Student::whereHas('user', fn ($q) => $q->where('email', 'mia@test.local'))->firstOrFail();

        $this->actingAs($admin)->put("/admin/users/{$student->user_id}", [
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'is_active' => '1',
            'dominant_hand' => 'ambidextrous',
        ])->assertSessionHasErrors('dominant_hand');

        $this->assertDatabaseHas('students', ['id' => $student->id, 'dominant_hand' => 'Right']);
    }

    // ------------------------------------------------------------- display

    // Checks the handedness choices on the intake form and the Super Admin's account form.
    public function test_all_four_options_are_offered_on_both_account_forms(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->makeUser('teacher', 'teacher@test.local');
        $admin = $this->makeUser('super_admin', 'admin@test.local');

        $teacherHtml = $this->actingAs($teacher)->get(route('teacher.account-requests.create'))->assertOk()->getContent();
        $adminHtml = $this->actingAs($admin)->get('/admin/users')->assertOk()->getContent();

        foreach (Student::HANDS as $hand) {
            $option = '<option value="' . $hand . '"';
            $this->assertStringContainsString($option, $teacherHtml, "The teacher form is missing the {$hand} option.");
            $this->assertStringContainsString($option, $adminHtml, "The admin form is missing the {$hand} option.");
        }
    }

    // Checks that the active and archived account tables display the recorded handedness.
    public function test_the_teacher_account_tables_show_every_handedness(): void
    {
        $teacher = $this->makeUser('teacher', 'teacher@test.local');

        foreach (Student::HANDS as $hand) {
            $this->makeStudent($teacher, $hand);
        }
        $this->makeStudent($teacher, 'Right', active: false);

        $html = $this->actingAs($teacher)->get('/teacher/accounts')->assertOk()->getContent();

        foreach (Student::HANDS as $hand) {
            $cell = '<td class="px-6 py-4 text-[#5f6873]">' . $hand . '</td>';
            $this->assertStringContainsString($cell, $html, "The table has no cell showing {$hand}.");
        }

        $this->assertGreaterThanOrEqual(
            2,
            substr_count($html, 'Handedness'),
            'Handedness should be labelled on both tables.'
        );
    }

    public function test_the_student_home_page_shows_the_handedness(): void
    {
        $teacher = $this->makeUser('teacher', 'teacher@test.local');
        $student = $this->makeStudent($teacher, 'Left');

        $this->actingAs($teacher)->post('/child-mode/enter/' . $student->id);

        $html = $this->get('/student/home')->assertOk()->getContent();

        $this->assertStringContainsString(
            '| Handedness Left',
            $html,
            'The welcome line should include the handedness next to age and class.'
        );
    }

    public function test_the_parent_dashboard_shows_the_handedness(): void
    {
        $parent = $this->makeUser('parent', 'parent@test.local');
        $teacher = $this->makeUser('teacher', 'teacher@test.local');
        $student = $this->makeStudent($teacher, 'Not yet established');
        $student->parents()->attach($parent->id);

        $html = $this->actingAs($parent)->get('/parent/dashboard')->assertOk()->getContent();

        $this->assertStringContainsString(
            '| Handedness Not yet established',
            $html,
            'The parent view should include the handedness next to age and class.'
        );
    }
}
