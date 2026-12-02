<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Models\CenterSetting;
use Illuminate\Support\Facades\DB;

class UpdateCenterSettings
{
    // Receives the services for reading and auditing center settings.
    public function __construct(private CenterSettings $settings, private RecordAudit $audit) {}

    // Saves the reviewed settings and their before and after values together.
    public function execute(User $actor, array $data): void
    {
        // Locks the settings while saving the submitted values and recording the change.
        DB::transaction(function () use ($actor, $data): void {
            $before = $this->settings->values(lock: true);
            $after = [];
            $rows = [];

            foreach (config('kidlink.center.defaults') as $key => $default) {
                $after[$key] = match (true) {
                    is_bool($default) => (bool) ($data[$key] ?? $before[$key]),
                    is_int($default) => (int) $data[$key],
                    default => $data[$key] ?? '',
                };
                $rows[] = [
                    'key' => $key,
                    'value' => json_encode($after[$key], JSON_THROW_ON_ERROR),
                    'updated_by' => $actor->id,
                ];
            }

            CenterSetting::query()->upsert($rows, ['key'], ['value', 'updated_by', 'updated_at']);
            $this->audit->record($actor, AuditAction::CenterSettingsUpdated, CenterSetting::class, 'center', $before, $after);
        }, config('kidlink.school_year.transaction_attempts'));
    }
}
