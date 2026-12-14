@extends('layouts.admin')

@section('title', __($section ? 'school_year.edit_section' : 'school_year.add_section'))
@section('page-title', __($section ? 'school_year.edit_section' : 'school_year.add_section'))
@section('page-subtitle', __('school_year.year_badge', ['label' => $year->label]))
@section('inline-feedback', '1')

@push('scripts')
    <script src="{{ \App\Support\Asset::v('js/account-picker.js') }}"></script>
@endpush

@section('content')
@php
    $backUrl = route('admin.school-years.show', $year).'#sections';
    $saveUrl = $section ? route('admin.school-years.sections.update', [$year, $section]) : route('admin.school-years.sections.store', $year);
    $minAge = $settings['enrollment_age_min_months'];
    $maxAge = $settings['enrollment_age_max_months'];
@endphp
<div class="mx-auto max-w-3xl space-y-7">
    <x-ui.button variant="secondary" size="sm" :href="$backUrl">{{ __('school_year.back_to_year', ['label' => $year->label]) }}</x-ui.button>
    <x-school-year.feedback />
    <x-ui.card>
        <form action="{{ $saveUrl }}" method="POST" class="space-y-4">
            @csrf
            @if($section)
                @method('PUT')
            @endif
            <x-ui.field name="name" :label="__('school_year.fields.name')" :value="old('name', $section?->name)" maxlength="255" required />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="age_min_months" type="number" :label="__('school_year.fields.age_min_months')"
                    :value="old('age_min_months', $section?->age_min_months ?? $minAge)" :min="$minAge" :max="$maxAge" required />
                <x-ui.field name="age_max_months" type="number" :label="__('school_year.fields.age_max_months')"
                    :value="old('age_max_months', $section?->age_max_months ?? $maxAge)" :min="$minAge" :max="$maxAge" required />
                <x-ui.field as="select" name="session" :label="__('school_year.fields.session')">
                    <option value="">{{ __('school_year.unspecified') }}</option>
                    @foreach(\App\Modules\SchoolYear\Enums\SectionSession::cases() as $session)
                        <option value="{{ $session->value }}" @selected(old('session', $section?->session?->value) === $session->value)>{{ __('school_year.sessions.'.$session->value) }}</option>
                    @endforeach
                </x-ui.field>
                <x-ui.field name="capacity" type="number" :label="__('school_year.fields.capacity')" :value="old('capacity', $section?->capacity)" min="1" />
            </div>

            <x-school-year.cdw-picker :url="route('admin.school-years.cdws.index', $year)" :selected="$selectedCdw" />

            <fieldset class="space-y-2">
                <legend class="font-bold text-kl-ink">{{ __('game_audio.class_audio') }}</legend>
                <x-game-audio-fields :section="$section" />
            </fieldset>

            @if($section === null)
                <label class="flex items-center gap-2 text-sm font-semibold text-kl-ink">
                    <input type="checkbox" name="place_matching" value="1" @checked(old('place_matching'))>
                    {{ __('hardening.place_matching') }}
                </label>
            @endif

            <x-ui.button type="submit">{{ __('school_year.save') }}</x-ui.button>
        </form>
    </x-ui.card>
</div>
@endsection
