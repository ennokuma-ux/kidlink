<?php

namespace App\Modules\Expert\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Expert\Models\ExpertRule;
use App\Modules\SchoolYear\ActiveSchoolYear;
use Illuminate\Support\Facades\DB;

final class ManageExpertRules
{
    // Receives the inference action and the audit writer for operator changes.
    public function __construct(private RunExpertSystem $run, private RecordAudit $audit, private ActiveSchoolYear $years) {}

    // Saves and audits a changed rule activation state atomically.
    public function toggle(User $actor, ExpertRule $rule, bool $active): void
    {
        DB::transaction(
            // Prevents concurrent updates from recording conflicting activation changes.
            function () use ($actor, $rule, $active): void {
                $current = ExpertRule::query()->lockForUpdate()->findOrFail($rule->id);
                if ($current->active !== $active) {
                    $before = ['active' => $current->active];
                    $current->update(['active' => $active]);
                    $this->audit->record($actor, AuditAction::ExpertRuleActivationChanged, ExpertRule::class, $current->id, $before, ['active' => $active]);
                }
            });
    }

    // Runs the active-year cohort and audits the completed request.
    public function run(User $actor): int
    {
        $count = $this->run->execute(Trigger::Manual, actorId: $actor->id);
        $this->audit->record($actor, AuditAction::ExpertRun, ExpertRule::class, $this->years->get()?->id ?? 'none',
            null, ['children_processed' => $count]);

        return $count;
    }
}
