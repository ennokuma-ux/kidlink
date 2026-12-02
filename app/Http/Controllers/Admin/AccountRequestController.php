<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountRequest;
use App\Modules\Profiling\Actions\ReviewAccountIntake;
use App\Modules\Profiling\Http\Requests\RejectAccountRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountRequestController extends Controller
{
    public const FILTERS = ['pending', 'approved', 'rejected', 'all'];

    // Lists account requests in the selected status with counts for every filter.
    public function index(Request $request): View
    {
        $filter = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : 'pending';

        $counts = AccountRequest::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $pendingCount = (int) ($counts['pending'] ?? 0);
        $counts = [
            'pending' => $pendingCount,
            'approved' => (int) ($counts['approved'] ?? 0),
            'rejected' => (int) ($counts['rejected'] ?? 0),
        ];
        $counts['all'] = array_sum($counts);

        $requests = AccountRequest::with(['requester', 'student', 'reviewer'])
            ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
            ->latest()
            ->orderByDesc('id')
            ->paginate(config('kidlink.ui.account_request_page_size'))
            ->appends(['status' => $filter]);

        return view('admin.account-requests', compact('requests', 'pendingCount', 'filter', 'counts'));
    }

    // Approves a pending request and creates its account or standalone child profile.
    public function approve(AccountRequest $accountRequest, Request $request, ReviewAccountIntake $review): RedirectResponse
    {
        [$user, $generatedPassword] = $review->approve($request->user(), $accountRequest);

        $redirect = redirect()->route('admin.account-requests.index');
        if (! $user) {
            return $redirect->with('success', __('account_review.no_login_approved'));
        }

        $redirect->with('success', __('account_review.request_approved'));
        if ($generatedPassword !== null) {
            $redirect->with('generated_credentials', ['name' => $user->full_name, 'email' => $user->email, 'password' => $generatedPassword]);
        }
        return $redirect;
    }

    // Rejects a pending request and records the optional reason.
    public function reject(RejectAccountRequest $request, AccountRequest $accountRequest, ReviewAccountIntake $review): RedirectResponse
    {
        $review->reject($request->user(), $accountRequest, $request->validated('review_notes'));

        return redirect()->route('admin.account-requests.index', ['status' => $request->query('status', 'pending')])
            ->with('success', __('account_review.request_rejected'));
    }
}
