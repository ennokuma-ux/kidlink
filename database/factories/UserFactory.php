<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected $model = User::class;

    // Supplies an active test account with a unique address.
    public function definition(): array
    {
        return [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => Str::uuid().'@example.test',
            'password' => bcrypt('kidlink-test-password'),
            'role' => 'parent',
            'is_active' => true,
        ];
    }
}
