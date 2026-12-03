<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateStudentAccountTest extends TestCase
{
    use \Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'first_name' => 'Admin', 'last_name' => 'User',
            'email' => 'admin@test.local', 'password' => Hash::make('password123'),
            'role' => 'super_admin', 'is_active' => true,
        ]);
    }

    // Stores the chosen section and the sex and birth date supplied by the Super Admin.
    public function test_student_is_saved_with_the_chosen_section(): void
    {
        $year = $this->createActiveSchoolYear();
        $section = $year->sections()->create(['name' => '3 years to 4 years 11 months', 'age_min_months' => 36, 'age_max_months' => 59]);
        $response = $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'section_id' => $section->id, 'enrolled_on' => $year->starts_on,
            'sex' => 'Male', 'date_of_birth' => '2022-04-15',
        ]);

        $response->assertRedirect('/admin/users')->assertSessionHasNoErrors();

        $student = Student::query()->sole();

        $this->assertSame('3 years to 4 years 11 months', $student->class_name);
        $this->assertSame('Male', $student->sex);
        $this->assertSame('2022-04-15', $student->date_of_birth->toDateString());
    }

    // Uses the recorded birth date to place the child if the section is blank.
    public function test_student_is_placed_by_birth_date_when_section_is_blank(): void
    {
        $year = $this->createActiveSchoolYear();
        $year->sections()->create(['name' => '3 years to 4 years 11 months', 'age_min_months' => 36, 'age_max_months' => 59]);
        $birthday = '2022-04-15';
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Kid', 'last_name' => 'Test',
            'email' => 'kid@test.local', 'role' => 'student',
            'sex' => 'Female', 'date_of_birth' => $birthday, 'enrolled_on' => $year->starts_on,
        ])->assertSessionHasNoErrors();

        $student = Student::query()->sole();
        $this->assertSame('3 years to 4 years 11 months', $student->class_name);
        $this->assertSame($birthday, $student->date_of_birth->toDateString());
        $this->assertSame($year->label, $student->academic_year);
    }

    // Generates a login password when the admin submits the required child details.
    public function test_student_needs_no_password_but_one_is_generated(): void
    {
        $year = $this->createActiveSchoolYear();
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'enrolled_on' => $year->starts_on,
            'sex' => 'Female', 'date_of_birth' => '2023-04-15',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'mia@test.local')->first();

        $this->assertNotNull($user->password);
        $this->assertSame(
            ['email' => 'mia@test.local'],
            ['email' => session('generated_credentials')['email']]
        );
        $this->assertTrue(Hash::check(session('generated_credentials')['password'], $user->password));
    }

    // Shows the generated password once after saving a complete child profile.
    public function test_generated_password_is_returned_once(): void
    {
        $year = $this->createActiveSchoolYear();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'enrolled_on' => $year->starts_on,
            'sex' => 'Female', 'date_of_birth' => '2023-04-15',
        ])->assertSessionHasNoErrors();

        $shown = session('generated_credentials')['password'];

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('mia@test.local')
            ->assertSee($shown);

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertDontSee($shown);
    }

    // Requires the recorded sex and birth date before creating a child login.
    public function test_student_sex_and_date_of_birth_are_required(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
        ])->assertSessionHasErrors(['sex', 'date_of_birth']);

        $this->assertDatabaseCount('users', 1);
    }

    // Refuses invalid sex and future birth dates without creating a child or login.
    public function test_student_sex_and_date_of_birth_must_be_valid(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000', 'guardians' => $this->intake()['guardians'],
            'first_name' => 'Mia', 'last_name' => 'Reyes',
            'email' => 'mia@test.local', 'role' => 'student',
            'sex' => 'Unknown', 'date_of_birth' => today()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['sex', 'date_of_birth']);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('students', 0);
    }

    // Requires a password when the Super Admin creates a CDW account.
    public function test_teacher_accounts_require_a_password(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000',
            'first_name' => 'Ana', 'last_name' => 'Cruz',
            'email' => 'ana@test.local', 'role' => 'teacher',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'ana@test.local']);
    }

    // Keeps the chosen password for a CDW login.
    public function test_cdw_accounts_do_not_show_generated_credentials(): void
    {
        $this->actingAs($this->admin())->post('/admin/users', [
            'contact' => '09170000000',
            'first_name' => 'Ana', 'last_name' => 'Cruz',
            'email' => 'ana@test.local', 'role' => 'teacher',
            'password' => 'password123',
        ])->assertSessionHasNoErrors();

        $this->assertNull(session('generated_credentials'));
    }

    // Renders the child profile fields and the automatic section option.
    public function test_create_form_offers_the_child_profile_fields(): void
    {
        $this->createActiveSchoolYear();
        $response = $this->actingAs($this->admin())->get('/admin/users');

        $response->assertOk();
        $response->assertSee('addStudentClassSection', false);
        $response->assertSee('Section / Class');
        $response->assertSee('addPasswordField', false);
        $response->assertSee('name="sex"', false);
        $response->assertSee('name="date_of_birth"', false);
        $response->assertSee(__('school_year.child_form.automatic_section'));
    }
}
