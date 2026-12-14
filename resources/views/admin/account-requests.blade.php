@extends('layouts.admin')

@section('title', __('account_review.title'))
@section('page-title', __('account_review.title'))
@section('page-subtitle', __('account_review.intro'))
@section('inline-feedback', 'true')

@section('content')
@php
    $columns = __('account_review.columns');
@endphp

<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach(['pending', 'approved', 'rejected'] as $status)
            <x-ui.stat :label="__('account_review.status.'.$status)" :value="$counts[$status]" />
        @endforeach
    </div>
    <x-ui.page-header :title="__('account_review.review_heading')" :subtitle="__('account_review.intro')">
        <x-slot:actions>
            <x-ui.badge variant="warning">{{ trans_choice('account_review.pending_count', $pendingCount) }}</x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    <x-school-year.feedback />
    @if(session('error'))
        <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
    @endif
    @if(session('info'))
        <x-ui.alert>{{ session('info') }}</x-ui.alert>
    @endif

    <nav class="flex flex-wrap gap-2" aria-label="{{ __('account_review.filters') }}">
        @foreach($counts as $key => $count)
            <x-ui.button :href="route('admin.account-requests.index', ['status' => $key])"
                :variant="$filter === $key ? 'primary' : 'secondary'" :aria-current="$filter === $key ? 'page' : null" size="sm">
                {{ __('account_review.status.'.$key) }}
                <span class="tabular-nums">({{ $count }})</span>
            </x-ui.button>
        @endforeach
    </nav>

    <div class="grid items-start gap-4 lg:grid-cols-2">
            @forelse($requests as $accountRequest)
                @php
                    $name = trim($accountRequest->first_name.' '.$accountRequest->last_name);
                    $childRequest = $accountRequest->role === 'student';
                    $statusVariant = match ($accountRequest->status) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    };
                @endphp
                <x-ui.card class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-lg font-semibold">{{ $name }}</h3>
                        <x-ui.badge :variant="$statusVariant">{{ __('account_review.status.'.$accountRequest->status) }}</x-ui.badge>
                    </div>
                    <div>
                        @if($accountRequest->student)
                            <p class="mb-1 text-sm text-kl-ink-muted">{{ __('account_review.student_name', ['name' => $accountRequest->student->name]) }}</p>
                        @endif
                        <p class="break-words">{{ $accountRequest->email }}</p>
                        <p class="mt-1 text-xs text-kl-ink-muted">{{ $accountRequest->contact ?: __('account_review.no_contact') }}</p>
                    </div>
                    <div>
                        <x-ui.badge :variant="$childRequest ? 'info' : 'neutral'">
                            {{ __($childRequest ? 'account_review.child' : 'account_review.parent') }}
                        </x-ui.badge>
                    </div>
                    <div class="text-sm text-kl-ink-muted">{{ $columns['requester'] }} · {{ $accountRequest->requester?->full_name ?? __('account_review.deleted_user') }}</div>
                    <div class="font-mono text-sm text-kl-ink-muted">{{ $accountRequest->created_at?->format('M d, Y g:i A') }}</div>
                    @if($accountRequest->review_notes)
                        <p class="break-words text-sm text-kl-ink-muted">{{ $accountRequest->review_notes }}</p>
                    @endif
                    <div>
                        @if($accountRequest->status === 'pending')
                            <div class="grid grid-cols-2 gap-2">
                                <x-ui.confirm variant="primary" trigger-class="w-full"
                                    :action="route('admin.account-requests.approve', $accountRequest)"
                                    :trigger="__('account_review.approve')" :title="__('account_review.approve_title')"
                                    :consequence="__('account_review.approve_consequence', ['name' => $name])"
                                    :verb="__('account_review.approve_verb')" />
                                <x-ui.confirm trigger-class="w-full"
                                    :action="route('admin.account-requests.reject', ['accountRequest' => $accountRequest, 'status' => $filter])"
                                    :trigger="__('account_review.reject')" :title="__('account_review.reject_title')"
                                    :consequence="__('account_review.reject_consequence', ['name' => $name])"
                                    :verb="__('account_review.reject_verb')" :cancel-label="__('account_review.keep_pending')">
                                    <x-ui.field as="textarea" name="review_notes" :id="'review-notes-'.$accountRequest->id"
                                        :label="__('account_review.reason')" :maxlength="config('kidlink.ui.review_notes_limit')" rows="3" />
                                </x-ui.confirm>
                            </div>
                        @else
                            <p class="text-xs text-kl-ink-muted">{{ $accountRequest->reviewer?->full_name ?? __('account_review.reviewed') }}</p>
                            <p class="text-xs text-kl-ink-muted">{{ $accountRequest->reviewed_at?->format('M d, Y') }}</p>
                        @endif
                    </div>
                @if($childRequest)
                    <div>
                            <details>
                                <summary class="kl-touch kl-focus cursor-pointer rounded-lg py-3 text-sm font-semibold text-kl-info">
                                    {{ __('account_review.details') }}
                                </summary>
                                @if($accountRequest->payload !== null)
                                    @include('profiling.request-summary', ['payload' => $accountRequest->payload])
                                @else
                                <dl class="mt-2 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                    @php
                                        $details = [
                                            'sex' => $accountRequest->sex,
                                            'birth_date' => $accountRequest->date_of_birth,
                                            'class' => $accountRequest->class_name ? \App\Models\Student::sectionLabel($accountRequest->class_name) : null,
                                            'academic_year' => $accountRequest->academic_year ?: __('account_review.default_year', ['year' => \App\Models\Student::currentAcademicYear()]),
                                            'address' => $accountRequest->address,
                                            'dominant_hand' => $accountRequest->dominant_hand ?: __('account_review.hand_unknown'),
                                            'siblings' => $accountRequest->siblings_count ?? 0,
                                            'father' => $accountRequest->father_name,
                                            'mother' => $accountRequest->mother_name,
                                        ];
                                    @endphp
                                    @foreach($details as $field => $value)
                                        <div>
                                            <dt class="font-semibold">{{ __('account_review.'.$field) }}</dt>
                                            <dd class="text-kl-ink-muted">
                                                {{ $value === null || $value === '' ? __('account_review.not_provided') : $value }}
                                                @if($field === 'father' && $accountRequest->father_contact)
                                                    &middot; {{ $accountRequest->father_contact }}
                                                @elseif($field === 'mother' && $accountRequest->mother_contact)
                                                    &middot; {{ $accountRequest->mother_contact }}
                                                @endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                                @endif
                            </details>
                    </div>
                @endif
                </x-ui.card>
            @empty
                <x-ui.empty-state :message="__($filter === 'pending' ? 'account_review.empty_pending' : 'account_review.empty_filtered')">
                    @if($filter !== 'all')
                        <x-slot:action>
                            <x-ui.button variant="secondary" size="sm" :href="route('admin.account-requests.index', ['status' => 'all'])">
                                {{ __('account_review.view_all') }}
                            </x-ui.button>
                        </x-slot:action>
                    @endif
                </x-ui.empty-state>
            @endforelse
    </div>

        @if($requests->hasPages())
            <nav aria-label="{{ __('account_review.pagination') }}" class="mt-4 flex flex-wrap items-center justify-end gap-2">
                @if($requests->previousPageUrl())
                    <x-ui.button :href="$requests->previousPageUrl()" variant="secondary" size="sm" rel="prev">{{ __('design.previous') }}</x-ui.button>
                @endif
                <span class="text-sm text-kl-ink-muted">{{ __('design.page_of', ['page' => $requests->currentPage(), 'last' => $requests->lastPage()]) }}</span>
                @if($requests->nextPageUrl())
                    <x-ui.button :href="$requests->nextPageUrl()" variant="secondary" size="sm" rel="next">{{ __('design.next') }}</x-ui.button>
                @endif
            </nav>
        @endif
</div>
@endsection

@if($credentials = session('generated_credentials'))
    @push('scripts')
        <template id="generated-credentials">
            <div class="space-y-2 text-left">
                <p class="font-semibold">{{ $credentials['name'] }}</p>
                <p><strong>{{ __('account_review.email') }}</strong> {{ $credentials['email'] }}</p>
                <p><strong>{{ __('account_review.temporary_password') }}</strong> <code>{{ $credentials['password'] }}</code></p>
                <p class="text-sm">{{ __('account_review.credentials_hint') }}</p>
            </div>
        </template>
        <script>
            Swal.fire({
                title: @js(__('account_review.account_created')),
                icon: 'success',
                html: document.getElementById('generated-credentials').content.firstElementChild.cloneNode(true),
                confirmButtonText: @js(__('account_review.done')),
            });
        </script>
    @endpush
@endif
