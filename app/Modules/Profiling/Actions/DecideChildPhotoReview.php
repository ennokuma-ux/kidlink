<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\Enums\PhotoReviewStatus;
use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DecideChildPhotoReview
{
    // Uses the private disk, the audit log and the Phase 7 inbox.
    public function __construct(
        private ChildPhotoStorage $media,
        private RecordAudit $audit,
        private NotificationDelivery $delivery,
    ) {}

    // Records the decision under lock before deleting the superseded or rejected image.
    public function execute(User $worker, ChildPhotoReview $review, PhotoReviewStatus $decision, ?string $reason = null): void
    {
        $discard = DB::transaction(
            // Updates the review, photo pointer and audit entry atomically.
            fn (): ?string => $this->decide($worker, $review, $decision, $reason), config('kidlink.school_year.transaction_attempts'));

        if ($discard !== null) {
            $this->media->disk()->delete($discard);
        }
    }

    // Activates the pending photo or rejects it and notifies its submitting parent.
    private function decide(User $worker, ChildPhotoReview $review, PhotoReviewStatus $decision, ?string $reason): ?string
    {
        $child = Student::query()->lockForUpdate()->findOrFail($review->student_id);
        $current = ChildPhotoReview::query()->lockForUpdate()->findOrFail($review->id);
        $current->setRelation('student', $child);
        Gate::forUser($worker)->authorize('review', $current);
        abort_unless($current->status === PhotoReviewStatus::Pending, 409, __('photo_reviews.decided'));

        $current->update(['status' => $decision, 'reviewed_by' => $worker->id, 'reviewed_at' => now(), 'reason' => $reason]);
        $approved = $decision === PhotoReviewStatus::Approved;
        $discard = $approved ? $this->activate($child, $current) : $this->reject($child, $current);
        $this->audit->record($worker, $approved ? AuditAction::ChildPhotoApproved : AuditAction::ChildPhotoRejected,
            ChildPhotoReview::class, $current->id, ['status' => PhotoReviewStatus::Pending->value],
            $current->only(['status', 'student_id', 'requested_by', 'reason']));

        return $discard;
    }

    // Publishes the cleaned file with the original parent's consent details.
    private function activate(Student $child, ChildPhotoReview $review): ?string
    {
        abort_unless($review->path !== null && $this->media->disk()->exists($review->path), 409, __('photo_reviews.missing'));
        $previous = $child->photo_path;
        $child->update([
            'photo_path' => $review->path, 'photo_consent_at' => $review->consented_at, 'photo_consent_by' => $review->requested_by,
        ]);

        return $previous;
    }

    // Clears the pending reference and sends the submitting parent the reason.
    private function reject(Student $child, ChildPhotoReview $review): ?string
    {
        $path = $review->path;
        $review->update(['path' => null]);
        $notice = NotificationType::PhotoRejected->notice(['child' => $child->first_name, 'reason' => $review->reason],
            'parent.children.show', ['student' => $child->id], 'clipboard', ChildPhotoReview::class, $review->id, (string) $review->id);
        $this->delivery->send($notice, User::query()->where('role', 'parent')->whereKey($review->requested_by));

        return $path;
    }
}
