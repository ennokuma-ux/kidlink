@extends('layouts.app')

@section('title', __('page.login'))
@section('needs-alpine', 'true')

@section('content')
@php
    $portals = config('kidlink.ui.sign_in_options');
    $requestedRole = request()->query('role');
    $selectedRole = is_string($requestedRole) && isset($portals[$requestedRole])
        ? $requestedRole
        : array_key_first($portals);
@endphp

<div class="flex min-h-svh flex-col">
    <header>
        <x-ui.rainbow class="!h-2 !gap-0 !rounded-none" />
        <div class="mx-auto flex max-w-[82rem] items-start justify-between gap-3 px-4 py-4 sm:px-8">
            <x-ui.button :href="route('home')" variant="secondary" size="sm" class="text-kl-ink">
                <x-icon name="arrow-forward" class="size-4 rotate-180" />
                {{ __('login.back_home') }}
            </x-ui.button>
            <x-lang_switcher segmented />
        </div>
    </header>

    <main id="main" class="grid flex-1 place-items-center px-4 pb-12 pt-6 sm:pt-12" x-data="{ selectedRole: @js($selectedRole) }">
        <x-ui.card class="w-full max-w-[34rem] !p-5 sm:!p-10">
            <div class="text-center">
                <a href="{{ route('home') }}" class="kl-touch kl-focus mx-auto inline-flex items-center rounded-full">
                    <x-brand-logo size="h-16 sm:h-[4.5rem]" />
                </a>
                <h1 class="mt-4 text-3xl font-semibold tracking-tight">{{ __('login.welcome_back') }}</h1>
                <p class="mt-2 text-kl-ink-muted" aria-live="polite">
                    @foreach($portals as $role => $portal)
                        <span x-show="selectedRole === @js($role)" @if($role !== $selectedRole) x-cloak @endif>
                            {{ __('login.portal_subtitle', ['portal' => __($portal['portal'])]) }}
                        </span>
                    @endforeach
                    @if($activeSchoolYear)
                        <span class="font-mono">({{ __('school_year.year_badge', ['label' => $activeSchoolYear->label]) }})</span>
                    @endif
                </p>
            </div>

            <div class="my-7 grid grid-cols-3 gap-1 rounded-3xl border border-kl-border bg-kl-table-head p-1"
                role="group" aria-label="{{ __('design.portal_navigation') }}">
                @foreach($portals as $role => $portal)
                    <button type="button" value="{{ $role }}"
                        class="kl-touch kl-focus flex min-w-0 flex-col items-center justify-center gap-1 rounded-[1.25rem] px-1 py-2.5 text-xs font-semibold text-kl-ink-muted transition hover:bg-kl-info-container aria-pressed:bg-kl-info-container aria-pressed:text-kl-on-info-container sm:text-sm"
                        aria-pressed="{{ $role === $selectedRole ? 'true' : 'false' }}"
                        aria-label="{{ __($portal['accessible_label'] ?? $portal['label']) }}"
                        x-bind:aria-pressed="selectedRole === @js($role)"
                        x-on:click="selectedRole = @js($role)">
                        <x-icon :name="$portal['icon']" class="size-5" />
                        <span>{{ __($portal['label']) }}</span>
                    </button>
                @endforeach
            </div>

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf
                <x-ui.field name="email" id="email" type="email" autocomplete="username" :value="old('email')" required autofocus
                    :label="__('login.email')" :placeholder="__('login.email_placeholder')" />
                <x-ui.field name="password" id="password" autocomplete="current-password" required password-toggle
                    :label="__('login.password')" :placeholder="__('login.password_placeholder')" />
                <label class="kl-touch flex w-fit cursor-pointer items-center gap-2 text-sm text-kl-ink-muted">
                    <input type="checkbox" name="remember" class="kl-focus size-5 rounded accent-kl-primary" @checked(old('remember'))>
                    {{ __('login.remember') }}
                </label>
                <x-ui.button type="submit" class="w-full">
                    @foreach($portals as $role => $portal)
                        <span x-show="selectedRole === @js($role)" @if($role !== $selectedRole) x-cloak @endif>
                            {{ __('login.submit_as', ['role' => __($portal['label'])]) }}
                        </span>
                    @endforeach
                </x-ui.button>
            </form>

            <p class="mt-6 border-t border-kl-border pt-4 text-center text-sm text-kl-ink-muted">
                {{ __('login.no_account') }}
                <span class="font-semibold">{{ __('login.contact_admin') }}</span>
            </p>
        </x-ui.card>
    </main>
</div>
@endsection
