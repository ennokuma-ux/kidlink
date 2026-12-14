@extends('layouts.admin')

@section('title', __('school_year.years'))
@section('page-title', __('school_year.years'))
@section('page-subtitle', __('admin_revision.year_sub'))
@section('inline-feedback', '1')

@section('content')
@php
    use App\Modules\SchoolYear\Enums\SchoolYearStatus;

    $columns = [__('school_year.fields.label'), __('school_year.fields.starts_on'), __('school_year.fields.ends_on'), __('admin_revision.enrolled_children'), __('school_year.sections'), __('school_year.status_label'), __('school_year.actions')];
@endphp

<div class="space-y-7">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @if($active)
                <x-ui.badge variant="success">{{ __('school_year.active_year') }} &middot; {{ $active->label }}</x-ui.badge>
                <x-school-year.status :status="$active->status" />
            @endif
        </div>
        <x-ui.confirm variant="primary" icon="add-circle" :title="__('school_year.confirm.create_title')"
            :consequence="__('school_year.confirm.create_consequence')" :verb="__('school_year.create')"
            :action="route('admin.school-years.store')" :open="$errors->hasAny(['label', 'starts_on', 'ends_on'])">
            <x-ui.field name="label" :label="__('school_year.fields.label')" :help="__('school_year.label_help')"
                :value="old('label', $defaultLabel)" maxlength="9" required />
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.field name="starts_on" type="date" :label="__('school_year.fields.starts_on')" :value="old('starts_on', $defaultStart)" required />
                <x-ui.field name="ends_on" type="date" :label="__('school_year.fields.ends_on')" :value="old('ends_on', $defaultEnd)" required />
            </div>
        </x-ui.confirm>
    </div>

    <x-school-year.feedback />
    @if($active)
        <x-ui.card :title="__('school_year.year_badge', ['label' => $active->label]).' | '.__('eccd_terms.title')">
            <x-slot:actions><x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.show', $active).'#assessment-terms'">{{ __('school_year.edit') }}</x-ui.button></x-slot:actions>
            @include('admin.school-years.term-cards')
        </x-ui.card>
        <div class="grid items-start gap-6 xl:grid-cols-[2fr_1fr]">
            <x-ui.card :title="__('school_year.sections')">
                <x-slot:actions><x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.show', $active).'#sections'">{{ __('admin_revision.view_all') }}</x-ui.button></x-slot:actions>
                @include('admin.school-years.section-tiles', ['year' => $active, 'sectionActions' => false])
            </x-ui.card>
            <x-ui.card :title="__('school_year.calendar')">
                <x-slot:actions><x-ui.button size="sm" variant="secondary" :href="route('admin.school-years.show', $active).'#calendar'">{{ __('admin_revision.view_all') }}</x-ui.button></x-slot:actions>
                @include('admin.school-years.calendar-list', ['year' => $active, 'calendarActions' => false])
            </x-ui.card>
        </div>
    @endif
    <x-ui.card :title="__('admin_revision.year_directory')">
        <x-ui.table :columns="$columns" :caption="__('school_year.years')" :is-empty="$years->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('school_year.empty_years')" icon="flag" /></x-slot:empty>
            @foreach($years as $year)
                <tr role="row">
                    <x-ui.table-cell :label="$columns[0]">
                        <a class="kl-focus font-bold text-kl-info underline" href="{{ route('admin.school-years.show', $year) }}">{{ $year->label }}</a>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]"><time datetime="{{ $year->starts_on }}">{{ $year->starts_on }}</time></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]"><time datetime="{{ $year->ends_on }}">{{ $year->ends_on }}</time></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]" class="font-mono">{{ $year->enrollments_count }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[4]" class="font-mono">{{ $year->sections_count }}</x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[5]"><x-school-year.status :status="$year->status" /></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[6]">
                        @if($year->status === SchoolYearStatus::Draft)
                            <x-ui.confirm variant="primary" :title="__('school_year.confirm.activate_title', ['label' => $year->label])"
                                :consequence="__('school_year.confirm.activate_consequence', ['label' => $year->label])"
                                :verb="__('school_year.activate')" :action="route('admin.school-years.activate', $year)" />
                        @elseif($year->status === SchoolYearStatus::Active)
                            <x-ui.button variant="secondary" :href="route('admin.school-years.show', $year).'#unfinished-work'">{{ __('eccd_terms.review_closure') }}</x-ui.button>
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$years" />
    </x-ui.card>
</div>
@endsection
