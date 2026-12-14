<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    // Supplies a basic active learner profile without assigning a login or section.
    public function definition(): array
    {
        return [
            'first_name' => 'Mia',
            'last_name' => 'Rivera',
            'sex' => 'Female',
            'date_of_birth' => '2022-07-03',
            'is_active' => true,
        ];
    }
}
