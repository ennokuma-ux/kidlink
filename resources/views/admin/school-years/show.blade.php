@extends('layouts.admin')

@section('title', __('school_year.year_badge', ['label' => $year->label]))
@section('page-title', __('school_year.year_badge', ['label' => $year->label]))
@section('inline-feedback', '1')

@section('content')
@php
    $sectionColumns = [__('school_year.fields.name'), __('school_year.age'), __('school_year.fields.session'), __('school_year.fields.capacity'), __('school_year.fields.teacher_id')];
    $calendarColumns = [__('school_year.fields.date'), __('school_year.fields.type'), __('school_year.fields.title')];
    if ($year->isEditable()) {
        $sectionColumns[] = __('school_year.actions');
        $calendarColumns[] = __('school_year.actions');
    }
@endphp

<div class="mx-auto max-w-6xl space-y-5">
    <div class="flex flex-wrap gap-2">
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.index')">{{ __('school_year.back_to_years') }}</x-ui.button>
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.enrollments.index', $year)">{{ __('enrollment.enrollments') }}</x-ui.button>
        <x-ui.button variant="secondary" size="sm" :href="route('admin.school-years.enrollments.unplaced', $year)">{{ __('hardening.unplaced_children') }}</x-ui.button>
    </div>
    <x-school-year.feedback />
    <x-ui.card class="flex flex-wrap items-center gap-3">
        <x-school-year.status :status="$year->status" />
        <p class="text-sm text-kl-ink-muted">{{ __('school_year.dates', ['start' => $year->starts_on, 'end' => $year->ends_on]) }}</p>
    </x-ui.card>
    @unless($year->isEditable())
        <x-ui.alert>{{ __('school_year.errors.closed_read_only') }}</x-ui.alert>
    @endunless

    @if($year->status === \App\Modules\SchoolYear\Enums\SchoolYearStatus::Active)
        @include('admin.school-years.unfinished-work')
    @endif
    @include('admin.school-years.assessment-terms')

    <x-ui.card id="sections" class="space-y-4">
        <x-ui.page-header :title="__('school_year.sections')">
            @if($year->isEditable())
                <x-slot:actions>
                    <x-ui.button size="sm" :href="route('admin.school-years.sections.create', $year)">{{ __('school_year.add_section') }}</x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.page-header>
        <x-ui.table :columns="$sectionColumns" :caption="__('school_year.sections')" :is-empty="$sections->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('school_year.empty_sections')" icon="grid" /></x-slot:empty>
            @foreach($sections as $section)
                <tr role="row">
                    <x-ui.table-cell :label="$sectionColumns[0]">{{ $section->display_name }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$sectionColumns[1]">{{ __('school_year.age_range', ['min' => $section->age_min_months, 'max' => $section->age_max_months]) }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$sectionColumns[2]">{{ $section->session ? __('school_year.sessions.'.$section->session->value) : __('school_year.unspecified') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$sectionColumns[3]">{{ $section->capacity ?? __('school_year.unspecified') }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$sectionColumns[4]">
                        {{ $section->teacher?->full_name ?? __('school_year.unassigned') }}
                        @if($section->teacher && ! $section->teacher->is_active)
                            <x-ui.badge variant="warning">{{ __('school_year.archived_cdw') }}</x-ui.badge>
                        @endif
                    </x-ui.table-cell>
                    @if($year->isEditable())
                        <x-ui.table-cell :label="$sectionColumns[5]">
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.sections.edit', [$year, $section])">{{ __('school_year.edit') }}</x-ui.button>
                                <x-ui.confirm variant="secondary" :title="__('school_year.confirm.section_title', ['name' => $section->display_name])"
                                    :consequence="__('school_year.confirm.section_consequence')" :verb="__('school_year.delete_section')"
                                    :action="route('admin.school-years.sections.destroy', [$year, $section])" method="DELETE" />
                            </div>
                        </x-ui.table-cell>
                    @endif
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$sections" />
    </x-ui.card>

    <x-ui.card id="calendar" class="space-y-4">
        <x-ui.page-header :title="__('school_year.calendar')" :subtitle="__('school_year.weekday_schedule')">
            @if($year->isEditable())
                <x-slot:actions>
                    <x-ui.button size="sm" :href="route('admin.school-years.calendar.create', $year)">{{ __('school_year.add_calendar_day') }}</x-ui.button>
                </x-slot:actions>
            @endif
        </x-ui.page-header>
        <x-ui.table :columns="$calendarColumns" :caption="__('school_year.calendar')" :is-empty="$calendar->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('school_year.empty_calendar')" icon="flag" /></x-slot:empty>
            @foreach($calendar as $day)
                <tr role="row">
                    <x-ui.table-cell :label="$calendarColumns[0]"><time datetime="{{ $day->date }}">{{ $day->date }}</time></x-ui.table-cell>
                    <x-ui.table-cell :label="$calendarColumns[1]"><x-ui.badge>{{ __('school_year.calendar_types.'.$day->type->value) }}</x-ui.badge></x-ui.table-cell>
                    <x-ui.table-cell :label="$calendarColumns[2]">{{ $day->title }}</x-ui.table-cell>
                    @if($year->isEditable())
                        <x-ui.table-cell :label="$calendarColumns[3]">
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.calendar.edit', [$year, $day])">{{ __('school_year.edit') }}</x-ui.button>
                                <x-ui.confirm variant="secondary" :title="__('school_year.confirm.calendar_title', ['title' => $day->title])"
                                    :consequence="__('school_year.confirm.calendar_consequence')" :verb="__('school_year.delete_calendar_day')"
                                    :action="route('admin.school-years.calendar.destroy', [$year, $day])" method="DELETE" />
                            </div>
                        </x-ui.table-cell>
                    @endif
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$calendar" />
    </x-ui.card>
</div>
@endsection
