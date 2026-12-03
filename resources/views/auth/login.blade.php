@extends('layouts.app')

@section('title', __('page.login'))

@section('content')
<main id="main" class="flex min-h-screen items-center justify-center px-4 py-8">
    <div class="fixed top-5 right-5 z-10">
        <x-lang_switcher />
    </div>
    <div class="bg-kl-surface rounded-2xl shadow-2xl p-8 w-full max-w-md">
        <div class="mb-6">
            <a href="{{ route('home') }}"
                class="kl-focus inline-flex items-center gap-1.5 py-2 text-sm font-medium text-kl-ink-muted transition hover:gap-2.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                {{ __('login.back_home') }}
            </a>
        </div>

        <div class="text-center mb-8">
            <a href="{{ route('home') }}" class="kl-focus mb-4 inline-block">
                <x-brand-logo size="h-28" />
            </a>
            <h1 class="text-3xl font-extrabold tracking-tight">{{ __('login.welcome_back') }}</h1>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium mb-2">{{ __('login.email') }}</label>
                <input type="email" name="email" id="email" autocomplete="username" value="{{ old('email') }}" required autofocus
                    class="kl-control"
                    placeholder="{{ __('login.email_placeholder') }}">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium mb-2">{{ __('login.password') }}</label>
                <x-ui.password-input name="password" id="password" autocomplete="current-password" required
                    :placeholder="__('login.password_placeholder')" />
            </div>
            <div class="flex items-center justify-between">
                <label class="flex items-center gap-2 text-sm text-kl-ink-muted">
                    <input type="checkbox" name="remember" class="kl-focus size-6 rounded accent-kl-primary">
                    {{ __('login.remember') }}
                </label>
            </div>
            <x-ui.button type="submit" class="w-full">
                {{ __('login.submit') }}
            </x-ui.button>
        </form>

        <p class="mt-6 text-center text-sm text-kl-ink-muted">
            {{ __('login.no_account') }}
            <span class="font-semibold">{{ __('login.contact_admin') }}</span>
        </p>
    </div>
</main>
@endsection
