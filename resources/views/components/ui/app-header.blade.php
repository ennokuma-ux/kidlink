@props(['user' => null, 'sidebar' => false])

@php
    $canOpenChildMode = $user && in_array($user->role, config('kidlink.child_mode.roles'), true);
@endphp

<header {{ $attributes->class('border-b border-kl-border/40 bg-kl-surface px-4 py-2 text-kl-ink sm:px-6') }} data-app-header>
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <div class="flex min-w-0 flex-1 basis-48 items-center gap-3">
            @if($sidebar)
                <x-ui.button variant="secondary" size="sm" class="shrink-0 md:hidden"
                    aria-controls="app-sidebar" ::aria-expanded="navOpen"
                    :aria-label="__('design.open_menu')" @click="navOpen = !navOpen">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </x-ui.button>
            @endif
            <x-brand-logo />
            <h1 class="min-w-0 break-words text-lg font-bold sm:text-2xl">{{ $slot }}</h1>
        </div>
        <div class="flex max-w-full flex-wrap items-center gap-2">
            {{ $schoolYearBadge ?? '' }}
            @if($user && $user->role !== 'student')
                <x-notifications.bell :user="$user" />
            @endif
            <x-lang_switcher />
            @if($canOpenChildMode)
                @include('components.child_mode')
            @endif
            @if($user)
                <details class="relative" x-data @click.outside="$el.open = false"
                    @keydown.escape.stop="if ($el.open) { $el.open = false; $refs.accountSummary.focus(); }">
                    <summary x-ref="accountSummary" class="kl-disclosure kl-touch kl-focus inline-flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-kl-border bg-kl-surface-muted px-2 font-semibold text-kl-ink"
                             aria-label="{{ __('design.account_menu') }}">
                        <span aria-hidden="true">{{ mb_strtoupper(mb_substr($user->full_name, 0, 1)) }}</span>
                        <svg aria-hidden="true" class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/>
                        </svg>
                    </summary>
                    <div class="absolute right-0 z-20 mt-2 w-56 max-w-[75vw] rounded-xl border border-kl-border bg-kl-surface p-3 shadow-lg">
                        <p class="mb-2 break-words text-sm text-kl-ink-muted">{{ __('header.welcome', ['name' => $user->full_name]) }}</p>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-ui.button type="submit" variant="secondary" size="sm" class="w-full">{{ __('header.logout') }}</x-ui.button>
                        </form>
                    </div>
                </details>
            @endif
        </div>
    </div>
</header>
