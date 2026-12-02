<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\SchoolYear\Events\SchoolYearActivated;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivateSchoolYear
{
    // Receives the service that records activation.
    public function __construct(private RecordAudit $audit) {}

    // Activates a draft only when no other school year is active.
    public function execute(User $actor, SchoolYear $schoolYear): void
    {
        try {
            // Rechecks the draft and active statuses inside the activation transaction.
            DB::transaction(function () use ($actor, $schoolYear): void {
                $year = SchoolYear::query()->lockForUpdate()->findOrFail($schoolYear->id);

                if ($year->status !== SchoolYearStatus::Draft) {
                    throw ValidationException::withMessages(['school_year' => __('school_year.errors.activate_draft')]);
                }

                if (SchoolYear::query()->where('status', SchoolYearStatus::Active->value)->exists()) {
                    throw ValidationException::withMessages(['school_year' => __('school_year.errors.close_first')]);
                }

                $before = $year->attributesToArray();
                $year->update([
                    'status' => SchoolYearStatus::Active,
                    'activated_at' => now(),
                    'activated_by' => $actor->id,
                ]);
                $this->audit->record($actor, AuditAction::SchoolYearActivated, SchoolYear::class, $year->id, $before, $year->attributesToArray());
                SchoolYearActivated::dispatch($year, $actor->id);
            }, config('kidlink.school_year.transaction_attempts'));
        } catch (UniqueConstraintViolationException $exception) {
            $detail = $exception->getPrevious()?->getMessage() ?? '';

            if (! str_contains($detail, 'school_years_one_active') && ! str_contains($detail, 'school_years.status')) {
                throw $exception;
            }

            throw ValidationException::withMessages(['school_year' => __('school_year.errors.close_first')]);
        }
    }
}
