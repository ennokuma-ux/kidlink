@php
    $prefix ??= '';
    $center ??= [];
    $values = $editing ? $values : $values + [
        'facility_name' => $center['center_name'] ?? null,
        'facility_barangay' => $center['barangay'] ?? null,
        'facility_city' => $center['municipality'] ?? null,
        'facility_province' => $center['province'] ?? null,
        'facility_region' => $center['region'] ?? null,
        'enrolled_on' => today()->toDateString(),
        'status' => \App\Modules\Enrollment\Enums\EnrollmentStatus::Continuing,
    ];
    $booleanOptions = [1 => __('profiling.yes'), 0 => __('profiling.no')];
    $countMax = config('kidlink.enrollment.intake_count_limit');
@endphp

<x-ui.card class="space-y-4">
    <x-ui.page-header :title="__('enrollment.intake')" :subtitle="$year->label" />
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-profiling.field namespace="enrollment" field="section_id" :values="$values" :prefix="$prefix" as="select"
            :options="$sections->pluck('display_name', 'id')" :placeholder="__($editing ? 'enrollment.unknown_section' : 'enrollment.automatic_section')" />
        <x-profiling.field namespace="enrollment" field="session" :values="$values" :prefix="$prefix" as="select"
            :options="\App\Modules\SchoolYear\Enums\SectionSession::cases()" :placeholder="__('enrollment.section_session')" />
        <x-profiling.field namespace="enrollment" field="enrolled_on" :values="$values" :prefix="$prefix" type="date" />
        <x-profiling.field namespace="enrollment" field="status" :values="$values" :prefix="$prefix" as="select"
            :options="\App\Modules\Enrollment\Enums\EnrollmentStatus::cases()" />
        <x-profiling.field namespace="enrollment" field="birth_order" :values="$values" :prefix="$prefix" type="number" min="1" :max="$countMax" />
        <x-profiling.field namespace="enrollment" field="siblings_count" :values="$values" :prefix="$prefix" type="number" min="0" :max="$countMax" />
        <x-profiling.field namespace="enrollment" field="participation_amount" :values="$values" :prefix="$prefix" type="number" min="0" step="0.01" />
        <x-profiling.field namespace="enrollment" field="participation" :values="$values" :prefix="$prefix" as="select"
            :options="\App\Modules\Enrollment\Enums\Participation::cases()" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-profiling.field namespace="enrollment" field="status_reason" :values="$values" :prefix="$prefix" as="textarea" rows="2"
            :help="__('enrollment.status_help')" :maxlength="config('kidlink.enrollment.notes_limit')" />
        <x-profiling.field namespace="enrollment" field="eligibility_reason" :values="$values" :prefix="$prefix" as="textarea" rows="2"
            :help="__('enrollment.eligibility_help')" :maxlength="config('kidlink.enrollment.notes_limit')" />
    </div>
</x-ui.card>

<x-ui.card class="space-y-4">
    <x-ui.page-header :title="__('enrollment.facility')" />
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach(['facility_name', 'service_provider', 'facility_region', 'facility_province', 'facility_city', 'facility_barangay', 'facility_street'] as $field)
            <x-profiling.field namespace="enrollment" :field="$field" :values="$values" :prefix="$prefix" />
        @endforeach
    </div>
</x-ui.card>

<x-ui.card class="space-y-4">
    <x-ui.page-header :title="__('enrollment.experiences')" />
    @include('enrollment.experience-fields')
</x-ui.card>

<x-ui.card class="space-y-4">
    <x-ui.page-header :title="__('enrollment.nutrition')" />
    <div class="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-profiling.field namespace="enrollment" field="breastfeeding" :values="$values" :prefix="$prefix" as="select"
            :options="\App\Modules\Enrollment\Enums\Breastfeeding::cases()" />
        @foreach(['breastfeeding_months', 'supplementary_feeding_days'] as $field)
            <x-profiling.field namespace="enrollment" :field="$field" :values="$values" :prefix="$prefix" type="number" min="0" :max="$countMax" />
        @endforeach
        @foreach(['supplementary_feeding', 'has_disability', 'referred_for_disability', 'listahanan', 'pantawid_beneficiary'] as $field)
            <x-profiling.field namespace="enrollment" :field="$field" :values="$values" :prefix="$prefix" as="select" :options="$booleanOptions" />
        @endforeach
        <x-profiling.field namespace="enrollment" field="pantawid_household_id" :values="$values" :prefix="$prefix" />
        @foreach(['disability', 'disability_cause', 'disability_referral_details'] as $field)
            <x-profiling.field namespace="enrollment" :field="$field" :values="$values" :prefix="$prefix" as="textarea" rows="3"
                :maxlength="config('kidlink.enrollment.notes_limit')" />
        @endforeach
    </div>
</x-ui.card>
