<?php

namespace App\Modules\Notifications\Services;

use App\Models\Student;
use App\Models\User;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Notifications\DatabaseNotice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class NotificationDelivery
{
    // Filters out inactive accounts, the actor and optional opt-outs.
    public function eligible(Builder $users, NotificationType $type, ?int $actorId = null): Builder
    {
        $users->where('users.is_active', true)->when($actorId !== null, fn (Builder $users) => $users->where('users.id', '<>', $actorId))
            ->where(fn (Builder $users) => $users->where('users.role', '<>', 'student')
                ->orWhere(fn (Builder $children) => $children
                    ->whereExists(Student::query()->where('students.is_active', true)
                        ->whereColumn('students.user_id', 'users.id')->selectRaw('1'))
                    ->whereNotExists(Student::query()->whereColumn('students.user_id', 'users.id')
                        ->groupBy('students.user_id')->havingRaw('COUNT(*) > 1')->selectRaw('1'))));

        if ($type->optional()) {
            $users->whereNotExists(DB::table('notification_preferences')->selectRaw('1')
                ->whereColumn('user_id', 'users.id')->where('type', $type->value)->where('enabled', false));
        }

        return $users;
    }

    // Inserts one Laravel notification per eligible user in bounded batches.
    public function send(DatabaseNotice $notice, Builder $users, ?int $actorId = null): int
    {
        $inserted = 0;
        $size = $this->chunkSize();
        foreach ($this->eligible($users, $notice->type(), $actorId)->select('users.id')->lazyById($size, 'users.id', 'id')->chunk($size) as $chunk) {
            $rows = [];
            foreach ($chunk as $user) {
                $rows[] = $this->row($notice, $user->id);
            }
            $inserted += $this->insert($rows);
        }

        return $inserted;
    }

    // Builds a standard database notification row with an idempotent delivery ID.
    public function row(DatabaseNotice $notice, int $userId): array
    {
        $timestamp = now();
        $type = $notice->type();
        $identity = match ($type) {
            NotificationType::ChildAbsent, NotificationType::ChildLate => 'attendance',
            default => $type->value,
        };

        return [
            'id' => Uuid::uuid5(Uuid::NAMESPACE_URL, 'kidlink:'.$identity.':'.$notice->deliveryKey.':'.$userId)->toString(),
            'type' => $notice::class,
            'notifiable_type' => (new User)->getMorphClass(),
            'notifiable_id' => $userId,
            'data' => json_encode($notice->toDatabase(), JSON_THROW_ON_ERROR),
            'subject_type' => $notice->subjectType,
            'subject_id' => $notice->subjectId === null ? null : (string) $notice->subjectId,
            'read_at' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    // Ignores retries that refer to the same notification delivery.
    public function insert(array $rows): int
    {
        return DB::table('notifications')->insertOrIgnore($rows);
    }

    // Keeps bulk operations within the configured batch size.
    public function chunkSize(): int
    {
        return max(1, (int) config('kidlink.notifications.fanout_chunk'));
    }
}
