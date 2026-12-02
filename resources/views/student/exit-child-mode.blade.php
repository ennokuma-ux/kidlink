@extends('layouts.app')

@section('title', __('student.exit_child_mode'))
@section('theme-color', config('kidlink.theme.child.primary'))
@section('body-class', 'theme-child bg-kl-surface-muted text-kl-ink')

@section('content')
<main class="mx-auto max-w-lg p-6">
    <x-ui.card class="space-y-4">
        <x-mascot :size="80" state="happy" aria-hidden="true" />
        <h1 class="text-2xl font-extrabold">{{ __('student.exit_child_mode') }}</h1>
        <p>{{ __('hardening.exit_prompt') }}</p>
        <form method="POST" action="{{ route('child-mode.exit') }}" class="space-y-4">
            @csrf
            <x-ui.field type="password" name="password" autocomplete="off" required :label="__('hardening.adult_password')" />
            <x-ui.button type="submit">{{ __('student.exit_child_mode') }}</x-ui.button>
            <x-ui.button :href="route('student.home')" variant="secondary">{{ __('hardening.back_to_games') }}</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('student.logout') }}</x-ui.button>
        </form>
    </x-ui.card>
</main>
@endsection
