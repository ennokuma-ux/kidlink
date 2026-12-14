@extends('layouts.app')

@section('title', __('hardening.set_password'))

@section('content')
<x-ui.rainbow class="!h-2 !gap-0 !rounded-none" />
<main id="main" class="grid min-h-[calc(100svh-4rem)] place-items-center px-4 pb-12 pt-6 sm:pt-12">
    <x-ui.card class="w-full max-w-[34rem] space-y-6 !p-5 sm:!p-10">
        <div class="text-center">
            <x-brand-logo size="h-16 sm:h-[4.5rem]" class="mx-auto" />
            <h1 class="mt-4 text-3xl font-semibold tracking-tight">{{ __('hardening.set_password') }}</h1>
            <p class="mt-2 text-kl-ink-muted">{{ __('hardening.set_password_prompt') }}</p>
        </div>
        <form method="POST" action="{{ route('parent.password.initial') }}" class="space-y-4">
            @csrf
            <x-ui.field password-toggle type="password" name="password" autocomplete="new-password" required
                :minlength="config('kidlink.ui.password_min_length')" :label="__('hardening.new_password')" />
            <x-ui.field password-toggle type="password" name="password_confirmation" autocomplete="new-password" required
                :label="__('hardening.confirm_password')" />
            <x-ui.button type="submit" class="w-full">{{ __('hardening.save_password') }}</x-ui.button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="border-t border-kl-border pt-4 text-center">
            @csrf
            <x-ui.button type="submit" variant="secondary">{{ __('student.logout') }}</x-ui.button>
        </form>
    </x-ui.card>
</main>
@endsection
