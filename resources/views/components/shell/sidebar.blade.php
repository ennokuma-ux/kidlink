@props(['user', 'activeSchoolYear' => null])

@php
    $navigation = config('kidlink.navigation.'.$user->role);
    $badgeCounts = app(\App\Support\Navigation\BadgeCounts::class);
    $subtitle = app(\App\Support\Navigation\SidebarProfile::class)->subtitle($user, $activeSchoolYear);
@endphp

<aside id="app-sidebar" {{ $attributes->class('fixed inset-y-0 left-0 z-40 flex w-[300px] max-w-full -translate-x-full flex-col overflow-y-auto border-r border-kl-border bg-kl-surface transition-transform duration-200 motion-reduce:transition-none md:translate-x-0') }}
    :class="{ '-translate-x-full': !navOpen, 'translate-x-0': navOpen }" :inert="mobileNav && !navOpen"
    :data-kl-focus-trap="mobileNav && navOpen ? '' : null" tabindex="-1">
    <div class="relative border-b border-kl-border-soft px-7 pb-6 pt-8 text-center">
        <button type="button" x-ref="navClose" @click="navOpen = false; await $nextTick(); $refs.navTrigger.focus()"
            class="kl-touch absolute right-2 top-2 rounded-full text-2xl text-kl-ink-muted hover:bg-kl-surface-muted md:hidden"
            aria-label="{{ __('school_year.close_menu') }}">&times;</button>
        <x-brand-logo size="h-20" class="mx-auto" />
        @if($navigation)
            <p class="mt-4 text-sm font-semibold text-kl-ink-muted">{{ __($navigation['portal']) }}</p>
        @endif
    </div>
    <nav class="flex-1 space-y-1 px-7 py-6" aria-label="{{ __('design.portal_navigation') }}">
        @foreach($navigation['items'] ?? [] as $item)
            @php
                $active = request()->routeIs(...$item['active']);
                $count = isset($item['badge']) ? $badgeCounts->count($item['badge'], $user) : 0;
            @endphp
            <a href="{{ route($item['route']) }}" @if($active) aria-current="page" @endif
                @class(['kl-touch kl-focus flex items-center gap-3 rounded-2xl px-4 py-2 text-sm font-semibold',
                    'bg-kl-accent text-kl-on-accent' => $active,
                    'text-kl-ink-muted hover:bg-kl-surface-muted' => ! $active])>
                <x-icon :name="$item['icon']" class="size-5" />
                <span class="flex-1">{{ __($item['label']) }}</span>
                @if($count > 0)
                    <span role="img" aria-label="{{ __($item['badge_label'] ?? 'sidebar.pending_count', ['count' => $count]) }}"
                        @class(['inline-flex min-h-7 min-w-7 items-center justify-center rounded-full px-1.5 font-mono text-xs text-kl-ink',
                            'bg-kl-brand-yellow' => ($item['badge_tone'] ?? null) === 'yellow',
                            'bg-kl-brand-red' => ($item['badge_tone'] ?? null) !== 'yellow'])>{{ $count }}</span>
                @endif
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-kl-border-soft pt-3">
            @csrf
            <button type="submit" data-sidebar-logout
                class="kl-touch kl-focus flex w-full items-center gap-3 rounded-2xl px-4 py-2 text-left text-sm font-semibold text-kl-on-danger-container hover:bg-kl-danger-container">
                <x-icon name="log-out" class="size-5" />
                <span class="flex-1">{{ __('header.logout') }}</span>
            </button>
        </form>
    </nav>
    <div class="border-t border-kl-border p-4">
        <div class="flex items-center gap-3 rounded-2xl bg-kl-surface-muted p-2.5">
            <x-ui.avatar :initials="mb_strtoupper(mb_substr($user->first_name, 0, 1).mb_substr($user->last_name, 0, 1))" />
            <div class="min-w-0">
                <p class="font-semibold text-kl-ink" title="{{ __('header.welcome', ['name' => $user->full_name]) }}">{{ $user->full_name }}</p>
                <p class="text-sm text-kl-ink-muted">{{ $subtitle }}</p>
            </div>
        </div>
        @if($user->role === 'parent')
            <p class="sr-only">{{ __('sidebar.footer') }}</p>
        @endif
    </div>
</aside>
