@extends('layouts.admin')

@section('title', __('account_review.title'))
@section('page-title', __('account_review.title'))
@section('inline-feedback', 'true')

@section('content')
@php
    $columns = __('account_review.columns');
@endphp

<div class="space-y-4">
    <x-ui.page-header :title="__('account_review.review_heading')" :subtitle="__('account_review.intro')">
        <x-slot:actions>
            <x-ui.badge variant="warning">{{ trans_choice('account_review.pending_count', $pendingCount) }}</x-ui.badge>
        </x-slot:actions>
    </x-ui.page-header>

    @if(session('success'))
        <x-ui.alert variant="success" dismissible>{{ session('success') }}</x-ui.alert>
    @endif
    @if(session('error') || $errors->any())
        <x-ui.alert variant="danger">{{ session('error') ?? $errors->first() }}</x-ui.alert>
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

    <x-ui.card>
        <x-ui.table :columns="$columns" :caption="__('account_review.title')" :is-empty="$requests->isEmpty()">
            @foreach($requests as $accountRequest)
                @php
                    $name = trim($accountRequest->first_name.' '.$accountRequest->last_name);
                    $childRequest = $accountRequest->role === 'student';
                    $statusVariant = match ($accountRequest->status) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    };
                @endphp
                <tr role="row">
                    <x-ui.table-cell :label="$columns['account']">
                        <p class="font-semibold">{{ $name }}</p>
                        @if($accountRequest->student)
                            <p class="mt-1 text-xs text-kl-ink-muted">{{ __('account_review.student_name', ['name' => $accountRequest->student->name]) }}</p>
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['contact']">
                        <p class="break-words">{{ $accountRequest->email }}</p>
                        <p class="mt-1 text-xs text-kl-ink-muted">{{ $accountRequest->contact ?: __('account_review.no_contact') }}</p>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['type']">
                        <x-ui.badge :variant="$childRequest ? 'info' : 'neutral'">
                            {{ __($childRequest ? 'account_review.child' : 'account_review.parent') }}
                        </x-ui.badge>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['requester']">{{ $accountRequest->requester?->full_name ?? __('account_review.deleted_user') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['submitted']">{{ $accountRequest->created_at?->format('M d, Y g:i A') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['status']">
                        <x-ui.badge :variant="$statusVariant">{{ __('account_review.status.'.$accountRequest->status) }}</x-ui.badge>
                        @if($accountRequest->review_notes)
                            <p class="mt-2 break-words text-xs text-kl-ink-muted">{{ $accountRequest->review_notes }}</p>
                        @endif
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns['action']">
                        @if($accountRequest->status === 'pending')
                            <div class="flex flex-wrap gap-2">
                                <x-ui.confirm variant="primary"
                                    :action="route('admin.account-requests.approve', $accountRequest)"
                                    :trigger="__('account_review.approve')" :title="__('account_review.approve_title')"
                                    :consequence="__('account_review.approve_consequence', ['name' => $name])"
                                    :verb="__('account_review.approve_verb')" />
                                <x-ui.confirm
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
                    </x-ui.table-cell>
                </tr>
                @if($childRequest)
                    <tr role="row" class="bg-kl-surface-muted">
                        <td role="cell" colspan="{{ count($columns) }}" class="kl-table-detail">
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
                                            'class' => $accountRequest->class_name,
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
                        </td>
                    </tr>
                @endif
            @endforeach

            <x-slot:empty>
                <x-ui.empty-state :message="__($filter === 'pending' ? 'account_review.empty_pending' : 'account_review.empty_filtered')">
                    @if($filter !== 'all')
                        <x-slot:action>
                            <x-ui.button variant="secondary" size="sm" :href="route('admin.account-requests.index', ['status' => 'all'])">
                                {{ __('account_review.view_all') }}
                            </x-ui.button>
                        </x-slot:action>
                    @endif
                </x-ui.empty-state>
            </x-slot:empty>
        </x-ui.table>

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
    </x-ui.card>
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
