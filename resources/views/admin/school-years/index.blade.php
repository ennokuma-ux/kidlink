@extends('layouts.admin')

@section('title', __('school_year.years'))
@section('page-title', __('school_year.years'))
@section('inline-feedback', '1')

@section('content')
@php
    use App\Modules\SchoolYear\Enums\SchoolYearStatus;

    $columns = [__('school_year.fields.label'), __('school_year.fields.starts_on'), __('school_year.fields.ends_on'), __('school_year.status_label'), __('school_year.actions')];
@endphp

<div class="mx-auto max-w-6xl space-y-4">
    <div class="flex justify-end">
        <x-ui.confirm variant="primary" :title="__('school_year.confirm.create_title')"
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
    <x-ui.card>
        <x-ui.table :columns="$columns" :caption="__('school_year.years')" :is-empty="$years->isEmpty()">
            <x-slot:empty><x-ui.empty-state :message="__('school_year.empty_years')" icon="flag" /></x-slot:empty>
            @foreach($years as $year)
                <tr role="row">
                    <x-ui.table-cell :label="$columns[0]">
                        <a class="kl-focus font-bold text-kl-info underline" href="{{ route('admin.school-years.show', $year) }}">{{ $year->label }}</a>
                    </x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[1]"><time datetime="{{ $year->starts_on }}">{{ $year->starts_on }}</time></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[2]"><time datetime="{{ $year->ends_on }}">{{ $year->ends_on }}</time></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[3]"><x-school-year.status :status="$year->status" /></x-ui.table-cell>
                    <x-ui.table-cell :label="$columns[4]">
                        @if($year->status === SchoolYearStatus::Draft)
                            <x-ui.confirm variant="primary" :title="__('school_year.confirm.activate_title', ['label' => $year->label])"
                                :consequence="__('school_year.confirm.activate_consequence', ['label' => $year->label])"
                                :verb="__('school_year.activate')" :action="route('admin.school-years.activate', $year)" />
                        @elseif($year->status === SchoolYearStatus::Active)
                            <x-ui.confirm :title="__('school_year.confirm.close_title', ['label' => $year->label])"
                                :consequence="__('school_year.confirm.close_consequence', ['label' => $year->label])"
                                :verb="__('school_year.close')" :action="route('admin.school-years.close', $year)" />
                        @endif
                    </x-ui.table-cell>
                </tr>
            @endforeach
        </x-ui.table>
        <x-school-year.pagination :paginator="$years" />
    </x-ui.card>
</div>
@endsection
