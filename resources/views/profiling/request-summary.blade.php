@php
    $child = $payload['child'];
    $child['sex'] = \App\Modules\Profiling\Enums\StudentSex::tryFrom($child['sex'])?->label();
    $child['dominant_hand'] = \App\Modules\Profiling\Enums\Handedness::tryFrom($child['dominant_hand'] ?? '')?->label();
    $child['birth_registered'] = isset($child['birth_registered']) ? __($child['birth_registered'] ? 'profiling.yes' : 'profiling.no') : null;
    $intake = $payload['enrollment'];
    $placement = $payload['placement'] ?? [];
    $services = $intake['past_eccd_experience'] ?? [];
    $intake = [
        'school_year' => $payload['school_year_label'],
        'section_id' => isset($placement['section']) ? \App\Modules\SchoolYear\Models\Section::formatLabel(
            $placement['section'], $placement['age_min_months'] ?? null, $placement['age_max_months'] ?? null) : null,
        'session' => \App\Modules\SchoolYear\Enums\SectionSession::tryFrom($placement['session'] ?? '')?->label(),
        'status' => (\App\Modules\Enrollment\Enums\EnrollmentStatus::tryFrom($intake['status'] ?? '') ?? \App\Modules\Enrollment\Enums\EnrollmentStatus::Continuing)->label(),
        'eligibility' => \App\Modules\Enrollment\Enums\Eligibility::tryFrom($placement['eligibility'] ?? '')?->label(),
        'age_months_at_start' => $placement['age_months_at_start'] ?? null,
        'participation' => \App\Modules\Enrollment\Enums\Participation::tryFrom($intake['participation'] ?? '')?->label(),
        'breastfeeding' => \App\Modules\Enrollment\Enums\Breastfeeding::tryFrom($intake['breastfeeding'] ?? '')?->label(),
    ] + \Illuminate\Support\Arr::except($intake, ['past_eccd_experience']);
    foreach (['supplementary_feeding', 'has_disability', 'referred_for_disability', 'listahanan', 'pantawid_beneficiary'] as $field) {
        $intake[$field] = isset($intake[$field]) ? __($intake[$field] ? 'profiling.yes' : 'profiling.no') : null;
    }
@endphp

<div class="space-y-4 py-3">
    <section class="space-y-2">
        <h3 class="font-semibold">{{ __('profiling.child_profile') }}</h3>
        <x-profiling.facts :facts="$child" />
    </section>
    <section class="space-y-2">
        <h3 class="font-semibold">{{ __('profiling.guardians') }}</h3>
        @foreach($payload['guardians'] as $guardian)
            @php
                $guardian['relationship'] = \App\Modules\Profiling\Enums\GuardianRelationship::tryFrom($guardian['relationship'])?->label();
                $guardian['occupational_status'] = \App\Modules\Profiling\Enums\OccupationalStatus::tryFrom($guardian['occupational_status'] ?? '')?->label();
                $guardian['educational_attainment'] = \App\Modules\Profiling\Enums\EducationalAttainment::tryFrom($guardian['educational_attainment'] ?? '')?->label();
                $guardian['is_primary'] = __(!empty($guardian['is_primary']) ? 'profiling.yes' : 'profiling.no');
            @endphp
            <x-profiling.facts :facts="$guardian" class="rounded-xl border border-kl-border/40 p-3" />
        @endforeach
    </section>
    <section class="space-y-2">
        <h3 class="font-semibold">{{ __('enrollment.enrollment') }}</h3>
        <x-profiling.facts namespace="enrollment" :facts="$intake" />
        @foreach($services as $service)
            @if(filled($service['service'] ?? null))
                <x-profiling.facts namespace="enrollment" :facts="$service" />
            @endif
        @endforeach
    </section>
</div>
