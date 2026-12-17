@extends('layouts.admin')

@section('title', __('school_year.settings'))
@section('page-title', __('school_year.settings'))
@section('page-subtitle', __('admin_revision.settings_sub'))
@section('inline-feedback', '1')

@section('content')
<div class="mx-auto max-w-6xl space-y-7">
    <x-school-year.feedback />
    <form action="{{ route('admin.center-settings.update') }}" method="POST" class="space-y-7">
        @csrf
        @method('PUT')
        <x-ui.card class="space-y-4">
            <x-ui.page-header :title="__('admin_revision.center_profile')" />
            <x-ui.field name="center_name" :label="__('school_year.fields.center_name')" :value="old('center_name', $settings['center_name'])" maxlength="255" required />
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['barangay', 'municipality', 'province', 'region'] as $field)
                    <x-ui.field :name="$field" :label="__('school_year.fields.'.$field)" :value="old($field, $settings[$field])" maxlength="255" />
                @endforeach
            </div>
            <h3 class="font-semibold">{{ __('school_year.age') }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['enrollment_age_min_months', 'enrollment_age_max_months'] as $field)
                    <x-ui.field :name="$field" type="number" min="0" :label="__('school_year.fields.'.$field)" :value="old($field, $settings[$field])" required />
                @endforeach
            </div>
        </x-ui.card>
        <x-ui.card class="space-y-4">
            <x-ui.page-header :title="__('admin_revision.attendance_schedule')" :subtitle="__('school_year.attendance_settings_help')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="attendance_late_cutoff" type="time" :label="__('school_year.fields.attendance_late_cutoff')"
                    :value="old('attendance_late_cutoff', $settings['attendance_late_cutoff'])" required />
                <x-ui.field name="attendance_grace_days" type="number" min="0" :label="__('school_year.fields.attendance_grace_days')"
                    :value="old('attendance_grace_days', $settings['attendance_grace_days'])" required />
            </div>
        </x-ui.card>
        <x-ui.card :title="__('admin_revision.notifications_policies')" class="space-y-4">
            <input type="hidden" name="notify_guardians_attendance" value="0">
            <label class="kl-touch flex items-center gap-3 rounded-2xl bg-kl-table-head p-3 font-semibold">
                <input type="checkbox" name="notify_guardians_attendance" value="1" class="kl-focus size-5 accent-kl-primary"
                    @checked(old('notify_guardians_attendance', $settings['notify_guardians_attendance']))>
                {{ __('notifications.center_attendance') }}
            </label>
            <div class="flex justify-end"><x-ui.button type="submit">{{ __('school_year.save_settings') }}</x-ui.button></div>
        </x-ui.card>
    </form>

    <x-settings.language-card />
</div>
@endsection
