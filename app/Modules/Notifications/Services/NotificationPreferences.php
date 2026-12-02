<?php

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Notifications\Enums\NotificationType;
use Illuminate\Support\Facades\DB;

class NotificationPreferences
{
    // Lists the optional preferences supported by this account.
    public function types(User $user): array
    {
        return array_values(array_filter(NotificationType::cases(), fn (NotificationType $type) => $type->optionalFor($user->role)));
    }

    // Reads preference overrides, leaving optional types enabled by default.
    public function values(User $user): array
    {
        return DB::table('notification_preferences')->where('user_id', $user->id)->pluck('enabled', 'type')->all();
    }

    // Saves only optional types available to the current role.
    public function save(User $user, array $values): void
    {
        $now = now();
        $rows = [];
        foreach ($this->types($user) as $type) {
            if (array_key_exists($type->value, $values)) {
                $rows[] = [
                    'user_id' => $user->id, 'type' => $type->value, 'enabled' => (bool) $values[$type->value],
                    'created_at' => $now, 'updated_at' => $now,
                ];
            }
        }

        DB::table('notification_preferences')->upsert($rows, ['user_id', 'type'], ['enabled', 'updated_at']);
    }
}
