<?php

namespace App\Modules\Audit\Http\Controllers;

use App\Modules\Audit\Http\Requests\AuditFilterRequest;
use App\Modules\Audit\ListAuditLogs;
use Illuminate\Contracts\View\View;

class AuditLogController
{
    // Displays the read-only audit history with the selected filters.
    public function index(AuditFilterRequest $request, ListAuditLogs $logs): View
    {
        $filters = $request->validated();

        return view('admin.audit-logs', [
            'logs' => $logs->execute($filters), 'filters' => $filters,
            'moduleCounts' => $logs->moduleCounts(isset($filters['user_id']) ? (int) $filters['user_id'] : null),
        ]);
    }
}
