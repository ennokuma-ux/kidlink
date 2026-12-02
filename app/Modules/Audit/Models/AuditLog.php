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
}
