@extends('profiling.layout')

@section('title', __('enrollment.year_title', ['year' => $year->label]))
@section('page-title', __('enrollment.enrollments'))

@section('content')
<div class="space-y-4">
    <x-school-year.feedback />
    <x-ui.page-header :title="__('enrollment.year_title', ['year' => $year->label])">
        <x-slot:actions>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.enrollments.unplaced', $year)">{{ __('hardening.unplaced_children') }}</x-ui.button>
            <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.show', $year)">{{ __('enrollment.fields.school_year') }}</x-ui.button>
            <x-ui.button size="sm" :href="route('admin.enrollment-imports.create')">{{ __('enrollment.csv.title') }}</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>
    <x-ui.card class="space-y-4">
        <form action="{{ route('admin.school-years.enrollments.index', $year) }}" method="GET" class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <x-profiling.field namespace="enrollment" field="section_id" :values="$filters" as="select" :options="$sections->pluck('name', 'id')"
                :placeholder="__('enrollment.any_section')" />
            <x-profiling.field namespace="enrollment" field="status" :values="$filters" as="select" :options="\App\Modules\Enrollment\Enums\EnrollmentStatus::cases()"
                :placeholder="__('enrollment.any_status')" />
            <x-profiling.field namespace="enrollment" field="eligibility" :values="$filters" as="select" :options="\App\Modules\Enrollment\Enums\Eligibility::cases()"
                :placeholder="__('enrollment.any_eligibility')" />
            <x-ui.button type="submit" variant="secondary">{{ __('enrollment.filter') }}</x-ui.button>
        </form>
        @include('enrollment.table', ['yearList' => true])
    </x-ui.card>
</div>
@endsection
