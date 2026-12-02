@extends('layouts.teacher')

@section('title', __('teacher.settings_title'))
@section('page-title', __('teacher.settings_title'))
@section('inline-feedback', 'true')

@push('styles')
<style>
    input.password-entry::-ms-reveal,
    input.password-entry::-ms-clear,
    input.password-entry::-webkit-credentials-auto-fill-button {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
</style>
@endpush

@section('content')
<div class="space-y-4">
    <x-ui.button :href="route('notifications.settings.edit')" variant="secondary">{{ __('notifications.settings') }}</x-ui.button>
    @if(session('success'))
        <x-ui.alert variant="success" dismissible>{{ session('success') }}</x-ui.alert>
    @endif
    @if(session('error'))
        <x-ui.alert variant="danger">{{ session('error') }}</x-ui.alert>
    @endif
    @if(session('info'))
        <x-ui.alert>{{ session('info') }}</x-ui.alert>
    @endif

    <div class="grid gap-4 xl:grid-cols-2 xl:items-start">
        <x-ui.card class="space-y-4">
            <x-ui.page-header :title="__('teacher.profile_information')" :subtitle="__('design.profile_managed')" />
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.field name="first_name" :label="__('teacher.first_name')" :value="$user->first_name" readonly />
                <x-ui.field name="last_name" :label="__('teacher.last_name')" :value="$user->last_name" readonly />
            </div>
            <x-ui.field name="email" :label="__('teacher.email')" :value="$user->email" type="email" readonly />

            <form method="POST" action="{{ route('teacher.settings.profile') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.field name="contact" :label="__('teacher.contact')" :value="old('contact', $user->contact)"
                    :maxlength="config('kidlink.ui.contact_limit')" autocomplete="tel" />
                <x-ui.button type="submit">{{ __('design.save_contact') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <x-ui.page-header :title="__('teacher.change_password')" />
            <form method="POST" action="{{ route('teacher.settings.password') }}" class="space-y-4">
                @csrf
                @method('PUT')
                <x-ui.field name="current_password" :label="__('teacher.current_password')" type="password"
                    class="password-entry" autocomplete="current-password" required />
                <x-ui.field name="password" :label="__('teacher.new_password')" type="password"
                    class="password-entry" :minlength="config('kidlink.ui.password_min_length')" autocomplete="new-password" required />
                <x-ui.field name="password_confirmation" :label="__('teacher.confirm_password')" type="password"
                    class="password-entry" :minlength="config('kidlink.ui.password_min_length')" autocomplete="new-password" required />
                <x-ui.button type="submit">{{ __('teacher.update_password') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</div>
@endsection
