<?php

namespace App\Modules\Expert\Http\Controllers;

use App\Modules\Expert\Actions\ReviewRecommendation;
use App\Modules\Expert\Actions\ShareRecommendation;
use Illuminate\Http\Request;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Http\Requests\RecommendationFilterRequest;
use App\Modules\Expert\Http\Requests\ReviewRecommendationRequest;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Services\RecommendationQueries;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class RecommendationController
{
    // Shows the staff member's scoped recommendation list and filters.
    public function index(RecommendationFilterRequest $request, RecommendationQueries $queries): View
    {
        return view('expert.index', $queries->page($request->user(), $request->validated()));
    }

    // Accepts a pending recommendation with an optional note.
    public function accept(ReviewRecommendationRequest $request, ExpertRecommendation $recommendation, ReviewRecommendation $review): RedirectResponse
    {
        $review->execute($request->user(), $recommendation, RecommendationStatus::Accepted, $request->validated('review_note'),
            $request->boolean('share', true));

        return back()->with('success', __('expert.review_saved'));
    }

    // Sends an accepted recommendation to the guardians when the CDW chooses to share it later.
    public function share(Request $request, ExpertRecommendation $recommendation, ShareRecommendation $share): RedirectResponse
    {
        $sent = $share->execute($request->user(), $recommendation);

        return $sent ? back()->with('success', __('interventions.shared')) : back()->withErrors(['share' => __('interventions.no_guardians')]);
    }

    // Dismisses a pending recommendation with a required explanation.
    public function dismiss(ReviewRecommendationRequest $request, ExpertRecommendation $recommendation, ReviewRecommendation $review): RedirectResponse
    {
        $review->execute($request->user(), $recommendation, RecommendationStatus::Dismissed, $request->validated('review_note'));

        return back()->with('success', __('expert.review_saved'));
    }
}
