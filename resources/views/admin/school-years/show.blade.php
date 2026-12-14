@extends('layouts.admin')

@section('title', __('school_year.year_badge', ['label' => $year->label]))
@section('page-title', __('school_year.year_badge', ['label' => $year->label]))
@section('page-subtitle', __('admin_revision.year_sub'))
@section('inline-feedback', '1')

@section('content')
<div class="space-y-7">
    <x-school-year.feedback />
    <div class="flex flex-wrap items-center gap-3">
        <x-school-year.status :status="$year->status" />
        <p class="font-mono text-sm text-kl-ink-muted">{{ __('school_year.dates', ['start' => $year->starts_on, 'end' => $year->ends_on]) }}</p>
    </div>
    <nav class="flex flex-wrap gap-2" aria-label="{{ __('school_year.years') }}">
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.index')">{{ __('school_year.back_to_years') }}</x-ui.button>
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.enrollments.index', $year)">{{ __('enrollment.enrollments') }}</x-ui.button>
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.enrollments.unplaced', $year)">{{ __('hardening.unplaced_children') }}</x-ui.button>
    </nav>
    @unless($year->isEditable())
        <x-ui.alert>{{ __('school_year.errors.closed_read_only') }}</x-ui.alert>
    @endunless

    @include('admin.school-years.assessment-terms')

    <div class="grid items-start gap-6 xl:grid-cols-[2fr_1fr]">
        <x-ui.card id="sections" :title="__('school_year.sections')">
            @if($year->isEditable())
                <x-slot:actions>
                    <x-ui.button size="sm" :href="route('admin.school-years.sections.create', $year)">{{ __('school_year.add_section') }}</x-ui.button>
                </x-slot:actions>
            @endif
            @include('admin.school-years.section-tiles', ['sectionActions' => $year->isEditable()])
            <x-school-year.pagination :paginator="$sections" />
        </x-ui.card>
        <x-ui.card id="calendar" :title="__('school_year.calendar')" :subtitle="__('school_year.weekday_schedule')">
            @if($year->isEditable())
                <x-slot:actions>
                    <x-ui.button size="sm" :href="route('admin.school-years.calendar.create', $year)">{{ __('school_year.add_calendar_day') }}</x-ui.button>
                </x-slot:actions>
            @endif
            @include('admin.school-years.calendar-list', ['calendarActions' => $year->isEditable()])
            <x-school-year.pagination :paginator="$calendar" />
        </x-ui.card>
    </div>
    @if($year->status === \App\Modules\SchoolYear\Enums\SchoolYearStatus::Active)
        @include('admin.school-years.unfinished-work')
    @endif
</div>
@endsection
