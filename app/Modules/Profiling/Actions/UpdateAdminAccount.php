<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ParentChildLinks;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UpdateAdminAccount
{
    // Reuses the centralized writer to update relationships with the account.
    public function __construct(private ParentChildLinks $links) {}

    // Saves login changes and replaces only the family selections explicitly submitted.
    public function execute(User $account, array $data, bool $active): void
    {
        DB::transaction(function () use ($account, $data, $active): void {
            $login = User::query()->lockForUpdate()->findOrFail($account->id);
            $login->fill(Arr::only($data, ['first_name', 'last_name', 'email']) + ['contact' => $data['contact'] ?? null, 'is_active' => $active]);
            if (filled($data['password'] ?? null)) {
                $login->password = Hash::make($data['password']);
                $login->must_change_password = $login->role === 'parent';
            }
            $login->save();

            if ($login->role === 'parent' && array_key_exists('student_ids', $data)) {
                $this->links->replaceChildren($login, $data['student_ids'] ?? []);
            }
            if ($login->role === 'student') {
                $this->updateChild($login, $data);
            }
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Synchronizes changes for the sole profile belonging to a student login.
    private function updateChild(User $login, array $data): void
    {
        $children = Student::query()->where('user_id', $login->id)->lockForUpdate()->limit(2)->get();
        if ($children->count() !== 1) {
            return;
        }

        $child = $children->first();
        if (array_key_exists('parent_ids', $data)) {
            $this->links->replaceParents($child, $data['parent_ids'] ?? []);
        }
        $child->update(['is_active' => $login->is_active, 'dominant_hand' => $data['dominant_hand'] ?? $child->dominant_hand]);
    }
}
