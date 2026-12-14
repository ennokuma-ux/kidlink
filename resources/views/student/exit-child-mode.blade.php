@extends('layouts.app')

@section('title', __('student.exit_child_mode'))
@section('theme-color', config('kidlink.theme.child.primary'))
@section('body-class', 'kl-child-shell')
@section('child-shell', '1')

@section('content')
<header class="bg-kl-surface" data-child-exit-header>
    <div class="mx-auto flex max-w-screen-2xl items-center px-4 py-4 sm:px-8">
        <x-brand-logo size="h-10" />
    </div>
    <x-ui.rainbow class="kl-child-rainbow" />
</header>

<main class="mx-auto max-w-lg px-4 py-10">
    <section class="kl-child-card space-y-5 p-6 text-center sm:p-8">
        <x-mascot :size="88" circle state="happy" class="kl-child-avatar mx-auto border-kl-border" aria-hidden="true" />
        <h1 class="text-2xl font-bold">{{ __('student.exit_child_mode') }}</h1>
        <p class="text-kl-ink-muted">{{ __('hardening.exit_prompt') }}</p>
        <form method="POST" action="{{ route('child-mode.exit') }}" class="space-y-4 text-left">
            @csrf
            <x-ui.field type="password" name="password" autocomplete="off" required :label="__('hardening.adult_password')" />
            <div class="flex flex-wrap gap-3">
                <x-ui.button type="submit" variant="danger">{{ __('student.exit_child_mode') }}</x-ui.button>
                <x-ui.button :href="route('student.home')" variant="secondary">{{ __('hardening.back_to_games') }}</x-ui.button>
            </div>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-ui.button type="submit" variant="ghost">{{ __('student.logout') }}</x-ui.button>
        </form>
    </section>
</main>
@endsection
