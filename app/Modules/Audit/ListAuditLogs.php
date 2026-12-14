<?php

namespace App\Modules\Audit;

use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ListAuditLogs
{
    // Returns the filtered audit history in descending creation order.
    public function execute(array $filters): LengthAwarePaginator
    {
        $query = $this->newest()->where(array_filter(\Illuminate\Support\Arr::only($filters, ['action', 'user_id'])));
        if (isset($filters['module'])) {
            $query->whereIn('action', AuditAction::modules()[$filters['module']]);
        }

        return $query->paginate(config('kidlink.audit.page_size'))->withQueryString();
    }

    // Counts events per module for the selected actor across all action filters.
    public function moduleCounts(?int $actorId): array
    {
        $query = AuditLog::query();
        if ($actorId !== null) {
            $query->where('user_id', $actorId);
        }

        $totals = $query->toBase()->selectRaw('action, COUNT(*) AS total')->groupBy('action')->pluck('total', 'action');
        $counts = ['all' => (int) $totals->sum()];
        foreach (AuditAction::modules() as $module => $actions) {
            $counts[$module] = (int) $totals->only($actions)->sum();
        }

        return $counts;
    }

    // Reads the bounded dashboard preview.
    public function recent(): Collection
    {
        return $this->newest()->limit(config('kidlink.dashboard.recent_audit_entries'))->get();
    }

    // Gives the history and dashboard the same deterministic order and actor preload.
    private function newest(): Builder
    {
        return AuditLog::query()->with('actor:id,first_name,last_name')->latest()->orderByDesc('id');
    }
}
