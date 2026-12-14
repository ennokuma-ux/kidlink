@extends('layouts.admin')

@section('title', __($day ? 'school_year.edit_calendar_day' : 'school_year.add_calendar_day'))
@section('page-title', __($day ? 'school_year.edit_calendar_day' : 'school_year.add_calendar_day'))
@section('page-subtitle', __('school_year.year_badge', ['label' => $year->label]))
@section('inline-feedback', '1')

@section('content')
@php
    $backUrl = route('admin.school-years.show', $year).'#calendar';
    $saveUrl = $day ? route('admin.school-years.calendar.update', [$year, $day]) : route('admin.school-years.calendar.store', $year);
@endphp
<div class="mx-auto max-w-3xl space-y-7">
    <x-ui.button variant="secondary" size="sm" :href="$backUrl">{{ __('school_year.back_to_year', ['label' => $year->label]) }}</x-ui.button>
    <x-school-year.feedback />
    <x-ui.card>
        <form action="{{ $saveUrl }}" method="POST" class="space-y-4">
            @csrf
            @if($day)
                @method('PUT')
            @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="date" type="date" :label="__('school_year.fields.date')" :value="old('date', $day?->date)"
                    :min="$year->starts_on" :max="$year->ends_on" required />
                <x-ui.field as="select" name="type" :label="__('school_year.fields.type')" required>
                    @foreach(\App\Modules\SchoolYear\Enums\CalendarDayType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(old('type', $day?->type?->value) === $type->value)>{{ __('school_year.calendar_types.'.$type->value) }}</option>
                    @endforeach
                </x-ui.field>
            </div>
            <x-ui.field name="title" :label="__('school_year.fields.title')" :value="old('title', $day?->title)" maxlength="255" required />
            <x-ui.button type="submit">{{ __('school_year.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
