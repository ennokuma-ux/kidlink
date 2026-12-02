<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    // Requires parents who still use the historical default to set a new password.
    public function up(): void
    {
        DB::table('users')->where('role', 'parent')->where('must_change_password', false)
            ->select(['id', 'password'])->eachById(function (object $parent): void {
                try {
                    $matches = Hash::check('password123', $parent->password);
                } catch (RuntimeException) {
                    return;
                }

                if ($matches) {
                    DB::table('users')->where('id', $parent->id)->where('password', $parent->password)
                        ->update(['must_change_password' => true]);
                }
            });
    }

    // Intentionally retains the reset requirement on rollback because it cannot be safely distinguished from a later reset.
    public function down(): void {}
};
