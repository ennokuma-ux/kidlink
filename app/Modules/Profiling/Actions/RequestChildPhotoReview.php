<?php

namespace App\Modules\Profiling\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Notifications\Enums\NotificationType;
use App\Modules\Notifications\Services\NotificationDelivery;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\Enums\PhotoReviewStatus;
use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

class RequestChildPhotoReview
{
    // Reuses photo preparation, child assignment and the Phase 7 delivery service.
    public function __construct(
        private StoreChildPhoto $photos,
        private ChildPhotoStorage $media,
        private ChildAccess $access,
        private NotificationDelivery $delivery,
    ) {}

    // Stages a parent upload and removes the file if its review could not be recorded.
    public function execute(User $parent, Student $student, UploadedFile $upload): void
    {
        $path = $this->photos->prepare($student, $upload);

        try {
            DB::transaction(
                // Locks the child before recording consent and notifying their CDW.
                fn () => $this->submit($parent, $student, $path), config('kidlink.school_year.transaction_attempts'));
        } catch (Throwable $exception) {
            $this->media->disk()->delete($path);
            throw $exception;
        }
    }

    // Creates the one pending review and sends it to the currently assigned worker.
    private function submit(User $parent, Student $student, string $path): void
    {
        $child = Student::query()->lockForUpdate()->findOrFail($student->id);
        Gate::forUser($parent)->authorize('requestUpload', [ChildPhotoReview::class, $child]);
        if (ChildPhotoReview::query()->where('student_id', $child->id)->pending()->exists()) {
            throw ValidationException::withMessages(['photo' => __('photo_reviews.already_pending')]);
        }

        $review = ChildPhotoReview::create([
            'student_id' => $child->id, 'requested_by' => $parent->id, 'path' => $path,
            'status' => PhotoReviewStatus::Pending, 'consented_at' => now(),
        ]);
        $notice = NotificationType::PhotoReview->notice(['child' => $child->first_name], 'teacher.photo-reviews.show',
            ['photoReview' => $review->id], 'eye', ChildPhotoReview::class, $review->id, (string) $review->id);
        $worker = User::query()->where('role', 'teacher')->whereKey($this->access->assignedWorkerId($child));

        if ($this->delivery->send($notice, $worker) === 0) {
            throw ValidationException::withMessages(['photo' => __('photo_reviews.no_worker')]);
        }
    }
}
