<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountRequest;
use App\Models\Student;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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
    public function approve(AccountRequest $accountRequest): RedirectResponse
    {
        if ($accountRequest->status !== 'pending') {
            return back()->with('error', __('account_review.already_reviewed'));
        }
        if ($accountRequest->email && User::where('email', $accountRequest->email)->exists()) {
            return back()->with('error', __('account_review.email_taken'));
        }

        $hasLogin = (bool) $accountRequest->email;
        $usesDefaultParentPassword = $accountRequest->role === 'parent' && ! $accountRequest->password;
        $generatedPassword = $usesDefaultParentPassword ? 'password123' : ($hasLogin && $accountRequest->role !== 'parent' ? Str::password(12, symbols: false, spaces: false) : null);
        $passwordHash = $accountRequest->role === 'parent'
            ? ($accountRequest->password ?: Hash::make('password123'))
            : ($generatedPassword ? Hash::make($generatedPassword) : null);
        $user = DB::transaction(function () use ($accountRequest, $passwordHash, $hasLogin) {
            $user = ! $hasLogin ? null : User::create([
                'first_name' => $accountRequest->first_name,
                'last_name' => $accountRequest->last_name,
                'email' => $accountRequest->email,
                'password' => $passwordHash,
                'must_change_password' => $accountRequest->role === 'parent',
                'role' => $accountRequest->role,
                'contact' => $accountRequest->contact,
                'is_active' => true,
            ]);

            if ($accountRequest->role === 'student') {
                $parentIds = User::whereIn('id', $accountRequest->parent_ids ?? [])
                    ->where('role', 'parent')->whereRaw('is_active = true')->pluck('id')->all();
                $student = Student::create([
                    'first_name' => $accountRequest->first_name,
                    'last_name' => $accountRequest->last_name,
                    'full_name' => trim($accountRequest->first_name . ' ' . $accountRequest->last_name),
                    'sex' => $accountRequest->sex,
                    'date_of_birth' => $accountRequest->date_of_birth,
                    'address' => $accountRequest->address,
                    'class_name' => $accountRequest->class_name,
                    'academic_year' => $accountRequest->academic_year ?: Student::currentAcademicYear(),
                    'dominant_hand' => $accountRequest->dominant_hand ?: 'Not yet established',
                    'teacher_id' => $accountRequest->teacher_id ?? $accountRequest->requested_by,
                    'user_id' => $user?->id,
                    'enrolled_date' => now()->toDateString(),
                    'status' => 'active',
                    'father_name' => $accountRequest->father_name,
                    'father_contact' => $accountRequest->father_contact,
                    'mother_name' => $accountRequest->mother_name,
                    'mother_contact' => $accountRequest->mother_contact,
                    'siblings_count' => $accountRequest->siblings_count ?? 0,
                    'parent_id' => $parentIds[0] ?? null,
                ]);
                $student->parents()->attach($parentIds);
            }

            $accountRequest->update([
                'status' => 'approved',
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => null,
            ]);
            return $user;
        });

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
    public function reject(Request $request, AccountRequest $accountRequest): RedirectResponse
    {
        if ($accountRequest->status !== 'pending') {
            return back()->with('error', __('account_review.already_reviewed'));
        }
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:'.config('kidlink.ui.review_notes_limit')],
        ]);
        $accountRequest->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $validated['review_notes'] ?? null,
        ]);
        return redirect()->route('admin.account-requests.index', ['status' => $request->query('status', 'pending')])
            ->with('success', __('account_review.request_rejected'));
    }
}
