@extends('profiling.layout')

@section('title', __('enrollment.enrollment'))
@section('page-title', __('enrollment.enrollment'))
@section('page-subtitle', $student->name)

@section('content')
@php
    $nutrition = $enrollment->only([
        'breastfeeding_months', 'supplementary_feeding_days', 'disability', 'disability_cause',
        'disability_referral_details', 'pantawid_household_id',
    ]) + ['breastfeeding' => $enrollment->breastfeeding?->label()];
    foreach (['supplementary_feeding', 'has_disability', 'referred_for_disability', 'listahanan', 'pantawid_beneficiary'] as $field) {
        $nutrition[$field] = $enrollment->$field === null ? null : __($enrollment->$field ? 'profiling.yes' : 'profiling.no');
    }
@endphp
<div class="space-y-7">
    <x-school-year.feedback />
    <x-profiling.child-nav :student="$student" />
    <x-ui.page-header :title="$student->name" :subtitle="$enrollment->schoolYear->label">
        @can('update', [$enrollment, $student])
            <x-slot:actions>
                <x-ui.button :href="route('children.enrollments.edit', [$student, $enrollment])">{{ __('enrollment.edit') }}</x-ui.button>
            </x-slot:actions>
        @endcan
    </x-ui.page-header>
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('enrollment.intake')" />
        <x-profiling.facts namespace="enrollment" :facts="[
            'school_year' => $enrollment->schoolYear->label, 'section_id' => $enrollment->section?->display_name,
            'enrolled_on' => $enrollment->enrolled_on?->toDateString(), 'session' => $enrollment->session?->label(),
            'status' => $enrollment->status->label(), 'status_reason' => $enrollment->status_reason,
            'age_months_at_start' => $enrollment->age_months_at_start, 'eligibility' => $enrollment->eligibility->label(),
            'eligibility_reason' => $enrollment->eligibility_reason, 'birth_order' => $enrollment->birth_order,
            'siblings_count' => $enrollment->siblings_count, 'participation' => $enrollment->participation?->label(),
            'participation_amount' => $enrollment->participation_amount,
        ]" />
    </x-ui.card>
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('enrollment.facility')" />
        <x-profiling.facts namespace="enrollment"
            :facts="$enrollment->only(['facility_name', 'service_provider', 'facility_region', 'facility_province', 'facility_city', 'facility_barangay', 'facility_street'])" />
    </x-ui.card>
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('enrollment.experiences')" />
        @forelse($enrollment->past_eccd_experience ?? [] as $experience)
            <x-profiling.facts namespace="enrollment" :facts="$experience" class="rounded-xl border border-kl-border p-3" />
        @empty
            <p class="text-sm text-kl-ink-muted">{{ __('enrollment.no_experiences') }}</p>
        @endforelse
    </x-ui.card>
    <x-ui.card class="space-y-4">
        <x-ui.page-header :title="__('enrollment.nutrition')" />
        <x-profiling.facts namespace="enrollment" :facts="$nutrition" />
    </x-ui.card>
</div>
@endsection
