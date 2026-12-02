<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseSchoolYear
{
    // Receives the service that records closure.
    public function __construct(private RecordAudit $audit) {}

    // Closes the active year and records who closed it and when.
    public function execute(User $actor, SchoolYear $schoolYear): void
    {
        // Locks the year before changing its status and writing its audit entry.
        DB::transaction(function () use ($actor, $schoolYear): void {
            $year = SchoolYear::query()->lockForUpdate()->findOrFail($schoolYear->id);

            if ($year->status !== SchoolYearStatus::Active) {
                throw ValidationException::withMessages(['school_year' => __('school_year.errors.close_active')]);
            }

            $before = $year->attributesToArray();
            $year->update([
                'status' => SchoolYearStatus::Closed,
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ]);
            $this->audit->record($actor, AuditAction::SchoolYearClosed, SchoolYear::class, $year->id, $before, $year->attributesToArray());
        }, config('kidlink.school_year.transaction_attempts'));
    }
}
