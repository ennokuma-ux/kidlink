<?php

namespace App\Modules\Expert\Http\Controllers;

use App\Modules\Expert\Actions\ManageExpertRules;
use App\Modules\Expert\Http\Requests\ToggleRuleRequest;
use App\Modules\Expert\Models\ExpertRule;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

final class ExpertRuleController
{
    // Shows the ordered knowledge base in a printable layout.
    public function index(): View
    {
        Gate::authorize('manage', ExpertRule::class);

        return view('expert.rules', [
            'rules' => ExpertRule::query()->orderBy('id')->get(),
            'activeRuleCount' => ExpertRule::query()->where('active', true)->count(),
        ]);
    }

    // Changes one rule's active state.
    public function toggle(ToggleRuleRequest $request, ExpertRule $rule, ManageExpertRules $manage): RedirectResponse
    {
        $manage->toggle($request->user(), $rule, $request->boolean('active'));

        return back()->with('success', __('expert.rule_saved'));
    }

    // Rate limits active-year manual runs per Super Admin account.
    public function run(Request $request, ManageExpertRules $manage): RedirectResponse
    {
        Gate::authorize('manage', ExpertRule::class);
        $attempts = RateLimiter::hit('expert-run:'.$request->user()->id);
        abort_if($attempts > config('kidlink.expert.manual_runs_per_minute'), 429);
        $count = $manage->run($request->user());

        return back()->with('success', __('expert.run_finished', ['count' => $count]));
    }
}
