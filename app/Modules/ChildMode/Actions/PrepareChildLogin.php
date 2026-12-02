<?php

namespace App\Modules\ChildMode\Actions;

use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PrepareChildLogin
{
    // Reuses an exclusive student login or provisions a new internal account for this child.
    public function execute(Student $student): ?User
    {
        return DB::transaction(function () use ($student): ?User {
            $child = Student::query()->lockForUpdate()->findOrFail($student->id);
            if (! $child->is_active) {
                return null;
            }

            $account = $child->user()->lockForUpdate()->first();
            if ($account?->role === 'student') {
                return $account->is_active && ! Student::loginIsShared($account->id) ? $account : null;
            }

            $account = User::create([
                'first_name' => $child->first_name,
                'last_name' => $child->last_name,
                'email' => Str::uuid().'@'.config('kidlink.child_mode.internal_login_domain'),
                'password' => Hash::make(Str::random(config('kidlink.child_mode.internal_password_length'))),
                'role' => 'student',
                'is_active' => true,
            ]);
            $child->update(['user_id' => $account->id]);

            return $account;
        }, config('kidlink.school_year.transaction_attempts'));
    }
}
