<?php

namespace App\Modules\Audit;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Pagination\LengthAwarePaginator;

class ListAuditLogs
{
    // Returns the filtered audit history in descending creation order.
    public function execute(array $filters): LengthAwarePaginator
    {
        $query = AuditLog::query()->with('actor:id,first_name,last_name');

        foreach ($filters as $column => $value) {
            if ($value !== null) {
                $query->where($column, $value);
            }
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(config('kidlink.audit.page_size'))->withQueryString();
    }
}
