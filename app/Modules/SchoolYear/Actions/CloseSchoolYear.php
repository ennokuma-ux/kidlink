<?php

namespace App\Modules\SchoolYear\Actions;

use App\Models\User;
use App\Modules\SchoolYear\Events\SchoolYearClosed;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdTermEvaluations;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CloseSchoolYear
{
    // Receives the audit recorder and the ECCD term completion query.
    public function __construct(private RecordAudit $audit, private EccdTermEvaluations $terms) {}

    // Closes the active year and records who closed it and when.
    public function execute(User $actor, SchoolYear $schoolYear): void
    {
        // Locks and modifies the domain record as one transaction.
        DB::transaction(function () use ($actor, $schoolYear): void {
            $year = SchoolYear::query()->lockForUpdate()->findOrFail($schoolYear->id);

            if ($year->status !== SchoolYearStatus::Active) {
                throw ValidationException::withMessages(['school_year' => __('school_year.errors.close_active')]);
            }
            $this->requireCompletedWork($year);

            $before = $year->attributesToArray();
            $year->update([
                'status' => SchoolYearStatus::Closed,
                'closed_at' => now(),
                'closed_by' => $actor->id,
            ]);
            $this->audit->record($actor, AuditAction::SchoolYearClosed, SchoolYear::class, $year->id, $before, $year->attributesToArray());
            SchoolYearClosed::dispatch($year, $actor->id);
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Pages existing draft blockers and the term assessments still missing at closure.
    public function pending(SchoolYear $year): array
    {
        if ($year->status !== SchoolYearStatus::Active) {
            return ['draftSheets' => null, 'draftEvaluations' => null, 'missingTermEvaluations' => null];
        }

        $size = config('kidlink.school_year.page_size');

        return [
            'missingTermEvaluations' => $this->terms->missing($year),
            'draftSheets' => $this->draftSheets($year)->with('section.teacher')->orderBy('date')->orderBy('id')
                ->paginate($size, pageName: 'draft_sheets_page')->withQueryString()->fragment('unfinished-work'),
            'draftEvaluations' => $this->draftEvaluations($year)->with('student')->orderBy('tested_on')->orderBy('id')
                ->paginate($size, pageName: 'draft_evaluations_page')->withQueryString()->fragment('unfinished-work'),
        ];
    }

    // Explains which drafts block closure and opens the list of affected records.
    private function requireCompletedWork(SchoolYear $year): void
    {
        $sheets = $this->draftSheets($year)->count();
        $evaluations = $this->draftEvaluations($year)->count();
        $pending = [];
        if ($sheets > 0) {
            $pending[] = trans_choice('hardening.close_attendance_drafts', $sheets);
        }
        if ($evaluations > 0) {
            $pending[] = trans_choice('hardening.close_eccd_drafts', $evaluations);
        }
        if ($pending !== []) {
            throw ValidationException::withMessages(['school_year' => $pending])
                ->redirectTo(route('admin.school-years.show', $year).'#unfinished-work');
        }
    }

    // Selects only unsubmitted attendance sheets in the specified year.
    private function draftSheets(SchoolYear $year): Builder
    {
        return AttendanceSheet::query()->where('school_year_id', $year->id)->where('status', SheetStatus::Draft);
    }

    // Selects unfinished pre-term evaluations still subject to the original closure rule.
    private function draftEvaluations(SchoolYear $year): Builder
    {
        return EccdEvaluation::query()->where('school_year_id', $year->id)
            ->whereNull('assessment_term_id')->where('status', EvaluationStatus::Draft);
    }
}
