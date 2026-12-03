<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class StudentSectionTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Checks that only two sections are defined.
    public function test_only_two_sections_are_defined()
    {
        $this->assertSame(['2-3 years old', '3 years to 4 years 11 months'], array_keys(\App\Support\SectionPlacement::ranges()));
    }

    private function makeUser(string $role, string $email): User
    {
        return User::create([
            'first_name' => 'Test', 'last_name' => $role,
            'email' => $email, 'password' => Hash::make('password123'),
            'role' => $role, 'is_active' => true,
        ]);
    }

    public static function invalidSections(): array
    {
        return [
            ['3-4 years old'],
            ['5-6 years old'],
            ['4 years old'],
            ['nursery'],
            ['4-5'],
        ];
    }

    #[DataProvider('invalidSections')]
    // Requires a section ID when the Super Admin explicitly selects a placement.
    public function test_admin_cannot_submit_a_section_label_in_place_of_an_id(string $section): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $form = $this->adminChildAccountForm($this->createActiveSchoolYear(), ['section_id' => $section]);

        $this->actingAs($admin)->post('/admin/users', $form)->assertSessionHasErrors('section_id');

        $this->assertDatabaseCount('students', 0);
    }

    // Enrolls each child in the active-year section selected by the Super Admin.
    public function test_admin_can_save_either_section_from_the_active_year(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $year = $this->createActiveSchoolYear();
        $sections = [$this->section($year), $this->section($year, attributes: ['name' => 'Moonflowers'])];

        foreach ($sections as $index => $section) {
            $form = $this->adminChildAccountForm($year, ['email' => "mia{$index}@test.local", 'section_id' => $section->id]);
            $this->actingAs($admin)->post('/admin/users', $form)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('students', ['class_name' => $section->name]);
            $this->assertDatabaseHas('enrollments', ['school_year_id' => $year->id, 'section_id' => $section->id]);
        }
    }

    // Refuses a section from another year when editing the child's enrollment.
    public function test_admin_enrollment_edit_rejects_a_section_from_another_year(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $year = $this->createActiveSchoolYear();
        $section = $this->section($year);
        $outside = $this->section($this->previousYear());

        $this->actingAs($admin)->post('/admin/users', $this->adminChildAccountForm($year, ['section_id' => $section->id]))
            ->assertSessionHasNoErrors();
        $student = Student::sole();
        $enrollment = $student->enrollments()->sole();

        $this->put(route('children.enrollments.update', [$student, $enrollment]), ['section_id' => $outside->id])
            ->assertSessionHasErrors('section_id');
        $this->assertSame($section->id, $enrollment->fresh()->section_id);
    }

    // Rejects section IDs outside the active year's choices on the CDW intake route.
    public function test_teacher_can_only_pick_from_the_section_list(): void
    {
        $this->createActiveSchoolYear();
        $teacher = $this->makeUser('teacher', 'teacher@test.local');

        $this->actingAs($teacher)->post('/teacher/accounts', $this->intake(enrollment: ['section_id' => 99999]))
            ->assertSessionHasErrors('enrollment.section_id');

        $this->assertDatabaseCount('account_requests', 0);
        $this->assertDatabaseCount('students', 0);
    }

    // Shows only the active year's section IDs and names on the account form.
    public function test_only_active_year_sections_are_offered_on_the_account_form(): void
    {
        $admin = $this->makeUser('super_admin', 'admin@test.local');
        $year = $this->createActiveSchoolYear();
        $sections = [$this->section($year), $this->section($year, attributes: ['name' => 'Moonflowers'])];
        $outside = $this->section($this->previousYear(), attributes: ['name' => 'Previous section']);

        $page = $this->actingAs($admin)->get('/admin/users')->assertOk()->assertDontSee($outside->name);

        foreach ($sections as $section) {
            $page->assertSee('value="'.$section->id.'"', false)->assertSee($section->name);
        }
    }

    // Creates another year for section validation and picker scoping tests.
    private function previousYear(): SchoolYear
    {
        return SchoolYear::create(['label' => '2025-2026', 'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31']);
    }
}
