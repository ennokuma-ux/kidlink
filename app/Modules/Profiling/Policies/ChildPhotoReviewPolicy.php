<?php

namespace App\Modules\Profiling\Policies;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\Models\ChildPhotoReview;

class ChildPhotoReviewPolicy
{
    // Shares the staff assignment rules used on the child profile.
    public function __construct(private ChildAccess $access) {}

    // Allows current guardians of an active child to submit a photo for review.
    public function requestUpload(User $parent, Student $student): bool
    {
        return $student->is_active && $parent->can('viewAsParent', $student);
    }

    // Limits review and pending photo preview to the child's assigned CDW.
    public function review(User $worker, ChildPhotoReview $review): bool
    {
        return $review->student->is_active && $this->access->handles($worker, $review->student);
    }
}
