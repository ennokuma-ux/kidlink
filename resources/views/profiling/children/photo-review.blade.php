@extends('layouts.teacher')

@section('title', __('photo_reviews.title'))
@section('page-title', __('photo_reviews.title'))

@section('content')
<div class="mx-auto max-w-3xl space-y-4">
    <x-school-year.feedback />
    <x-ui.page-header :title="__('photo_reviews.title')" :subtitle="$student->name">
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('children.show', $student)">{{ __('profiling.child_profile') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    @if($review->status === \App\Modules\Profiling\Enums\PhotoReviewStatus::Pending)
        <x-ui.card class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="space-y-2 rounded-2xl bg-kl-surface-muted p-4">
                    <p class="font-semibold">{{ __('photo_reviews.current') }}</p>
                    <x-ui.avatar :student="$student" size="lg" />
                </div>
                <div class="space-y-2 rounded-2xl bg-kl-info-container p-4">
                    <p class="font-semibold">{{ __('photo_reviews.pending') }}</p>
                    <x-ui.avatar :src="route('teacher.photo-reviews.photo', $review)" :alt="__('photo_reviews.pending')" size="lg" />
                </div>
            </div>
            <p class="text-sm text-kl-ink-muted">{{ __('profiling.consent_recorded', ['date' => $review->consented_at->toDateString()]) }}</p>
            <div class="flex flex-wrap gap-2">
                <x-ui.confirm variant="success" :title="__('photo_reviews.approve')" :verb="__('photo_reviews.approve')"
                    :consequence="__('photo_reviews.approve_help')" :action="route('teacher.photo-reviews.approve', $review)" />
                <x-ui.confirm variant="danger" :title="__('photo_reviews.reject')" :verb="__('photo_reviews.reject')"
                    :consequence="__('photo_reviews.reject_help')" :action="route('teacher.photo-reviews.reject', $review)">
                    <x-ui.field as="textarea" name="reason" :label="__('photo_reviews.reason')" rows="3" required
                        :maxlength="config('kidlink.media.photo_review_reason_max')">{{ old('reason') }}</x-ui.field>
                </x-ui.confirm>
            </div>
        </x-ui.card>
    @else
        <x-ui.alert>{{ __('photo_reviews.'.$review->status->value) }}</x-ui.alert>
    @endif
</div>
@endsection
