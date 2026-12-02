<?php

namespace App\Modules\Audit;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;

class RecordAudit
{
    // Appends a change with its actor and the current request metadata.
    public function record(User $actor, AuditAction $action, string $subjectType, int|string $subjectId, ?array $before, ?array $after): void
    {
        AuditLog::create([
            'user_id' => $actor->getKey(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => (string) $subjectId,
            'before' => $before,
            'after' => $after,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
