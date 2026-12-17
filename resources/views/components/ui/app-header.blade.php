@props(['user' => null, 'sidebar' => false, 'activeSchoolYear' => null, 'learnerCount' => null])

@php($canOpenChildMode = $user && in_array($user->role, config('kidlink.child_mode.roles'), true))

<header {{ $attributes->class('relative z-10 shrink-0 border-b border-kl-border bg-kl-surface px-4 py-3 text-kl-ink sm:px-7 xl:py-5') }} data-app-header>
    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <div class="flex min-w-0 flex-1 basis-48 items-center gap-3">
            @if($sidebar)
                <x-ui.button variant="ghost" size="sm" class="shrink-0 md:hidden" x-ref="navTrigger"
                    aria-controls="app-sidebar" ::aria-expanded="navOpen"
                    :aria-label="__('design.open_menu')" @click="navOpen = !navOpen; if (navOpen) { await $nextTick(); $refs.navClose.focus(); }">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </x-ui.button>
            @else
                <x-brand-logo />
            @endif
            <div class="min-w-0">
                <h1 class="break-words text-xl font-semibold tracking-tight sm:text-2xl xl:text-[2rem] xl:leading-tight">{{ $slot }}</h1>
                @if($sidebar || isset($subtitle))
                    <p class="mt-0.5 text-sm text-kl-ink-muted">{{ $subtitle ?? now()->locale(app()->getLocale())->isoFormat('LL') }}</p>
                @endif
                @if($learnerCount !== null && !isset($status) && !isset($schoolYearBadge))
                    <div class="mt-1"><x-school-year.badge :year="$activeSchoolYear" variant="warning" compact /></div>
                @endif
            </div>
        </div>
        <div class="flex max-w-full flex-wrap items-center gap-1 sm:gap-2">
            @if($learnerCount !== null)
                <x-ui.badge variant="success" class="tabular-nums" data-cdw-learners>
                    <x-icon name="people" class="size-4 sm:hidden" />
                    <span class="sm:hidden" aria-hidden="true">{{ $learnerCount }}</span>
                    <span class="sr-only sm:not-sr-only">{{ trans_choice('cdw.learners', $learnerCount) }}</span>
                </x-ui.badge>
            @endif
            @if(isset($status) || isset($schoolYearBadge))
                {{ $status ?? $schoolYearBadge }}
            @elseif($sidebar && $learnerCount === null)
                <x-school-year.badge :year="$activeSchoolYear" variant="warning" compact />
            @endif
            @if($user && $user->role !== 'student')
                <x-notifications.bell :user="$user" :portal="$sidebar" />
            @endif
            @unless($sidebar)
                <x-lang_switcher />
            @endunless
            @if($canOpenChildMode)
                @include('components.child_mode')
            @endif
            @if($user && ! $sidebar)
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-ui.button type="submit" variant="danger" size="sm" :aria-label="__('header.logout')">
                        <x-icon name="log-out" class="size-4" />
                        <span class="sr-only xl:not-sr-only">{{ __('header.logout') }}</span>
                    </x-ui.button>
                </form>
            @endif
        </div>
    </div>
</header>
