<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Models\Student;
use App\Modules\Profiling\Actions\DecideChildPhotoReview;
use App\Modules\Profiling\Actions\RequestChildPhotoReview;
use App\Modules\Profiling\ChildPhotoStorage;
use App\Modules\Profiling\Enums\PhotoReviewStatus;
use App\Modules\Profiling\Http\Requests\DecideChildPhotoRequest;
use App\Modules\Profiling\Http\Requests\UploadChildPhotoRequest;
use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChildPhotoReviewController
{
    // Submits a guardian's photo and consent for CDW review.
    public function store(UploadChildPhotoRequest $request, Student $student, RequestChildPhotoReview $submit): RedirectResponse
    {
        $submit->execute($request->user(), $student, $request->file('photo'));

        return to_route('parent.children.show', $student)->with('success', __('photo_reviews.submitted'));
    }

    // Shows the authorized CDW the pending or decided review.
    public function show(ChildPhotoReview $photoReview): View
    {
        return view('profiling.children.photo-review', ['review' => $photoReview, 'student' => $photoReview->student]);
    }

    // Streams the pending image after staff-only route authorization.
    public function photo(ChildPhotoReview $photoReview, ChildPhotoStorage $media): StreamedResponse
    {
        abort_unless($photoReview->status === PhotoReviewStatus::Pending && $photoReview->path !== null, 404);

        return $media->image($photoReview->path) ?? abort(404);
    }

    // Publishes the pending image after the assigned worker approves.
    public function approve(DecideChildPhotoRequest $request, ChildPhotoReview $photoReview, DecideChildPhotoReview $decide): RedirectResponse
    {
        $decide->execute($request->user(), $photoReview, PhotoReviewStatus::Approved);

        return to_route('children.show', $photoReview->student_id)->with('success', __('photo_reviews.approved'));
    }

    // Rejects the image and passes the worker's explanation to the guardian.
    public function reject(DecideChildPhotoRequest $request, ChildPhotoReview $photoReview, DecideChildPhotoReview $decide): RedirectResponse
    {
        $decide->execute($request->user(), $photoReview, PhotoReviewStatus::Rejected, $request->validated('reason'));

        return to_route('children.show', $photoReview->student_id)->with('success', __('photo_reviews.rejected'));
    }
}
