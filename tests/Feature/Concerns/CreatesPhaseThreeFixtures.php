<?php

namespace Tests\Feature\Concerns;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Support\Str;

trait CreatesPhaseThreeFixtures
{
    // Creates an active account with the requested role.
    protected function account(string $role): User
    {
        return User::create([
            'first_name' => 'Phase', 'last_name' => 'Test', 'email' => Str::uuid().'@example.test',
            'password' => bcrypt('kidlink-test-password'), 'role' => $role, 'is_active' => true,
        ]);
    }

    // Creates a profile with a teacher assignment and an optional child login.
    protected function child(?User $worker = null, ?User $login = null, array $attributes = []): Student
    {
        return Student::create($attributes + [
            'first_name' => 'Mia', 'last_name' => 'Rivera', 'sex' => 'Female',
            'date_of_birth' => '2022-07-03', 'teacher_id' => $worker?->id, 'user_id' => $login?->id,
        ]);
    }

    // Links a parent login through its new guardian record.
    protected function linkGuardian(Student $child, User $parent): Guardian
    {
        $guardian = Guardian::create([
            'user_id' => $parent->id, 'first_name' => 'Ana', 'last_name' => 'Rivera',
            'date_of_birth' => '1994-04-10', 'occupation' => 'Baker', 'contact' => '09170000001',
        ]);
        $child->guardians()->attach($guardian->id, ['relationship' => 'mother', 'is_primary' => true]);

        return $guardian;
    }

    // Adds a complete guardian without granting access through an adult login.
    protected function addCompleteGuardian(Student $child): Guardian
    {
        $guardian = Guardian::create(['first_name' => 'Ada', 'last_name' => 'Guardian', 'contact' => '09170000001']);
        $child->guardians()->attach($guardian->id, ['relationship' => 'guardian']);

        return $guardian;
    }

    // Creates an assigned age band with a morning session in the chosen year.
    protected function section(SchoolYear $year, ?User $worker = null, array $attributes = []): Section
    {
        return $year->sections()->create($attributes + [
            'name' => 'Sunflowers', 'age_min_months' => 40, 'age_max_months' => 60,
            'session' => SectionSession::Morning, 'teacher_id' => $worker?->id,
        ]);
    }

    // Supplies valid nested intake data for the current school year.
    protected function intake(array $child = [], array $enrollment = [], array $guardians = []): array
    {
        return [
            'role' => 'student',
            'child' => $child + ['first_name' => 'Mia', 'last_name' => 'Rivera', 'sex' => 'Female', 'date_of_birth' => '2022-07-03'],
            'guardians' => $guardians ?: [['first_name' => 'Ana', 'last_name' => 'Rivera', 'relationship' => 'mother', 'is_primary' => true, 'contact' => '09170000001']],
            'enrollment' => $enrollment + ['session' => 'morning'],
        ];
    }

    // Supplies a child account form with a valid enrollment date for the active year.
    protected function adminChildAccountForm(SchoolYear $year, array $overrides = []): array
    {
        return $overrides + [
            'role' => 'student', 'first_name' => 'Mia', 'last_name' => 'Reyes', 'email' => 'mia@test.local', 'contact' => '09170000000',
            'sex' => 'Female', 'date_of_birth' => '2022-04-15', 'enrolled_on' => $year->starts_on,
            'guardians' => $this->intake()['guardians'],
        ];
    }
}
