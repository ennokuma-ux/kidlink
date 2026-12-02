<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Modules\Profiling\Enums\Handedness;

class SaveChildProfile
{
    // Adds a child profile with the ownership and login supplied by its caller.
    public function create(array $profile, array $ownership = []): Student
    {
        return Student::create($this->withName($profile) + $ownership + [
            'dominant_hand' => Handedness::NotEstablished->value,
            'is_active' => true,
        ]);
    }

    // Saves the child's recorded identification fields.
    public function update(Student $student, array $profile): void
    {
        $student->update($this->withName($profile));
    }

    // Keeps the display name and handedness compatible with existing KidLink screens.
    private function withName(array $profile): array
    {
        $name = array_filter([
            $profile['first_name'], $profile['middle_name'] ?? null,
            $profile['last_name'], $profile['name_extension'] ?? null,
        ]);

        $profile['full_name'] = mb_substr(implode(' ', $name), 0, config('kidlink.profiling.name_limit'));
        $profile['dominant_hand'] ??= Handedness::NotEstablished->value;

        return $profile;
    }
}
