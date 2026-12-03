<?php

namespace App\Modules\Expert\Http\Controllers;

use App\Modules\Expert\Actions\FollowUpRecommendation;
use App\Modules\Expert\Actions\ReviewRecommendation;
use App\Modules\Expert\Actions\ShareRecommendation;
use Illuminate\Http\Request;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Http\Requests\FollowUpRecommendationRequest;
use App\Modules\Expert\Http\Requests\RecommendationFilterRequest;
use App\Modules\Expert\Http\Requests\ReviewRecommendationRequest;
use App\Modules\Expert\Models\ExpertRecommendation;
use App\Modules\Expert\Services\RecommendationQueries;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

final class RecommendationController
{
    // Shows the staff member's scoped recommendation list and filters.
    public function index(RecommendationFilterRequest $request, RecommendationQueries $queries): View
    {
        return view('expert.index', $queries->page($request->user(), $request->validated())
            + ['guideOpen' => $request->cookie(config('kidlink.expert.guide_cookie')) !== '0']);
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

    // Records that the CDW completed the follow-up for an accepted recommendation.
    public function followUp(FollowUpRecommendationRequest $request, ExpertRecommendation $recommendation, FollowUpRecommendation $followUp): RedirectResponse
    {
        $followUp->execute($request->user(), $recommendation, $request->validated('follow_up_note'));

        return back()->with('success', __('expert.follow_up_saved'));
    }

    // Remembers whether the explainer stays open in this browser.
    public function guide(Request $request): Response
    {
        $open = $request->validate(['open' => ['required', 'boolean']])['open'];

        return response()->noContent()->withCookie(cookie(config('kidlink.expert.guide_cookie'),
            filter_var($open, FILTER_VALIDATE_BOOLEAN) ? '1' : '0', config('kidlink.expert.guide_cookie_minutes')));
    }

    // Dismisses a pending recommendation with a required explanation.
    public function dismiss(ReviewRecommendationRequest $request, ExpertRecommendation $recommendation, ReviewRecommendation $review): RedirectResponse
    {
        $review->execute($request->user(), $recommendation, RecommendationStatus::Dismissed, $request->validated('review_note'));

        return back()->with('success', __('expert.review_saved'));
    }
}
