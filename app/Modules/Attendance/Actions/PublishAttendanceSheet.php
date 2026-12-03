<?php

namespace App\Modules\Attendance\Actions;

use App\Models\User;
use App\Modules\Attendance\Enums\AttendanceStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\SchoolYear\CenterSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishAttendanceSheet
{
    // Receives the services that determine which saved marks can be reviewed and published.
    public function __construct(
        private AttendanceDay $day,
        private AttendanceMarks $marks,
        private EnrollmentPlacement $placement,
        private CenterSettings $settings,
        private RecordAudit $audit,
    ) {}

    // Summarizes the draft and seals the exact reviewed roster and marks for confirmation.
    public function review(User $actor, AttendanceSheet $sheet): array
    {
        return DB::transaction(function () use ($actor, $sheet): array {
            [$current, $draft, $total, $cutoff] = $this->lockDraft($actor, $sheet);
            $counts = (clone $draft)->selectRaw('status, count(*) as total')->groupBy('status')->toBase()->pluck('total', 'status');
            $problem = $this->submissionIssue($draft, $total, $cutoff);
            $exceptions = (clone $draft)->whereIn('status', [AttendanceStatus::Absent->value, AttendanceStatus::Late->value, AttendanceStatus::Excused->value])
                ->with('student')->orderBy('student_id')->paginate(config('kidlink.attendance.roster_page_size'));

            return [
                'sheet' => $current,
                'counts' => $counts,
                'exceptions' => $exceptions,
                'problem' => $problem,
                'reviewToken' => $problem === null ? Crypt::encryptString($this->fingerprint($current, $draft)) : null,
            ];
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Publishes the reviewed marks, locks the sheet and dispatches the event after commit.
    public function submit(User $actor, AttendanceSheet $sheet, string $reviewToken): void
    {
        DB::transaction(function () use ($actor, $sheet, $reviewToken): void {
            [$current, $draft, $total, $cutoff] = $this->lockDraft($actor, $sheet);
            if ($problem = $this->submissionIssue($draft, $total, $cutoff)) {
                throw ValidationException::withMessages(['marks' => $problem]);
            }

            $before = $current->only(['status', 'submitted_at', 'submitted_by']);
            $current->update(['status' => SheetStatus::Submitted, 'submitted_at' => now(), 'submitted_by' => $actor->id]);

            if ($this->insertRecords($draft) !== $total) {
                throw ValidationException::withMessages(['marks' => __('attendance.errors.review_again')]);
            }

            $this->validateReview($current, $current->records()->getQuery(), $reviewToken);
            $this->audit->record($actor, AuditAction::AttendanceSubmitted, AttendanceSheet::class, $current->id,
                $before, $current->only(['status', 'submitted_at', 'submitted_by']) + ['record_count' => $total]);
            AttendanceSubmitted::dispatch($current);
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Rechecks the current sheet, its worker, the calendar and eligible roster under section lock.
    private function lockDraft(User $actor, AttendanceSheet $sheet): array
    {
        [$year, $section] = $this->day->lockSection($actor, $sheet->section_id);
        $current = AttendanceSheet::query()->findOrFail($sheet->id);
        $current->setRelation('section', $section);
        $this->day->requireDraft($current);
        $settings = $this->settings->values();
        $this->day->validateDate($year, $current->date, $settings);
        $enrolled = $this->placement->continuingStudents($year->id, $section->id, $current->date->toDateString());
        $roster = $this->marks->recordable($enrolled, $current->date);

        return [$current, $this->marks->eligible($current, $roster), $roster->count(), $settings['attendance_late_cutoff']];
    }

    // Explains which condition still prevents the complete draft from being published.
    private function submissionIssue(Builder $draft, int $total, string $cutoff): ?string
    {
        $unmarked = $total - (clone $draft)->count();
        if ($total === 0 || $unmarked > 0) {
            return $total === 0 ? __('attendance.empty_roster') : trans_choice('attendance.errors.unmarked', $unmarked);
        }

        if (config('kidlink.attendance.excused_proof_required') && (clone $draft)
            ->where('status', AttendanceStatus::Excused->value)->whereNull('proof_path')->exists()) {
            return __('attendance.errors.proof_required');
        }

        $invalidLate = (clone $draft)->where('status', AttendanceStatus::Late->value)->where(
            // Checks the cutoff against every saved late arrival.
            fn (Builder $late) => $late->whereNull('arrival_time')->orWhere('arrival_time', '<=', $cutoff.':00')
        )->exists();
        return $invalidLate ? __('attendance.errors.saved_cutoff', ['time' => $cutoff]) : null;
    }

    // Hashes the sheet and its marks in student order in both draft and published storage.
    private function fingerprint(AttendanceSheet $sheet, Builder $marks): string
    {
        $hash = hash_init('sha256');
        hash_update($hash, (string) $sheet->id);

        $rows = (clone $marks)->select(['student_id', 'status', 'arrival_time', 'reason', 'proof_path']);
        foreach ($rows->lazyById(config('kidlink.attendance.snapshot_chunk_size'), 'student_id') as $mark) {
            hash_update($hash, "\n".json_encode($mark->getAttributes(), JSON_THROW_ON_ERROR));
        }

        return hash_final($hash);
    }

    // Verifies that the rows inserted in the transaction exactly match the confirmed review.
    private function validateReview(AttendanceSheet $sheet, Builder $published, string $token): void
    {
        try {
            $reviewed = Crypt::decryptString($token);
        } catch (DecryptException) {
            $reviewed = '';
        }

        if (! hash_equals($this->fingerprint($sheet, $published), $reviewed)) {
            throw ValidationException::withMessages(['marks' => __('attendance.errors.review_again')]);
        }
    }

    // Copies only eligible marks into the existing attendance table using one insert-select.
    private function insertRecords(Builder $draft): int
    {
        $source = $draft->toBase()->join('attendance_sheets', 'attendance_sheets.id', '=', 'attendance_draft_marks.attendance_sheet_id')
            ->select([
                'attendance_draft_marks.student_id', 'attendance_sheets.date', 'attendance_draft_marks.status',
                'attendance_sheets.submitted_by', 'attendance_sheets.id', 'attendance_draft_marks.arrival_time',
                'attendance_draft_marks.reason', 'attendance_draft_marks.proof_path', 'attendance_sheets.submitted_at', 'attendance_sheets.submitted_at',
            ]);

        return DB::table('attendance')->insertUsing([
            'student_id', 'date', 'status', 'marked_by', 'attendance_sheet_id', 'arrival_time', 'reason', 'proof_path', 'created_at', 'updated_at',
        ], $source);
    }
}
