@extends('layouts.app')

@section('title', __('hardening.set_password'))

@section('content')
<main class="mx-auto max-w-lg p-6">
    <x-ui.card class="space-y-4">
        <h1 class="text-2xl font-bold">{{ __('hardening.set_password') }}</h1>
        <p>{{ __('hardening.set_password_prompt') }}</p>
        <form method="POST" action="{{ route('parent.password.initial') }}" class="space-y-4">
            @csrf
            <x-ui.field password-toggle type="password" name="password" autocomplete="new-password" required
                :minlength="config('kidlink.ui.password_min_length')" :label="__('hardening.new_password')" />
            <x-ui.field password-toggle type="password" name="password_confirmation" autocomplete="new-password" required
                :label="__('hardening.confirm_password')" />
            <x-ui.button type="submit">{{ __('hardening.save_password') }}</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('student.logout') }}</x-ui.button>
        </form>
    </x-ui.card>
</main>
@endsection
