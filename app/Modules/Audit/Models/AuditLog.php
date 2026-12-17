<?php

namespace App\Modules\Audit\Models;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'before', 'after', 'ip', 'user_agent'];

    protected $casts = [
        'action' => AuditAction::class,
        'before' => 'array',
        'after' => 'array',
    ];

    // Returns the user who made the change when the account still exists.
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Lists each recorded field once with its value before and after the change, for the Change History card.
    public function changeRows(): array
    {
        $before = $this->before ?? [];
        $after = $this->after ?? [];
        $fields = array_values(array_unique([...array_keys($before), ...array_keys($after)]));

        return array_map(fn (string|int $field): array => [
            'field' => (string) $field,
            'before' => array_key_exists($field, $before) ? self::displayValue($before[$field]) : null,
            'after' => array_key_exists($field, $after) ? self::displayValue($after[$field]) : null,
            'changed' => ($before[$field] ?? null) !== ($after[$field] ?? null),
        ], $fields);
    }

    // Turns one stored snapshot value into short readable text.
    private static function displayValue(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            default => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    }
}
