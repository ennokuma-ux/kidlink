<aside id="app-sidebar" class="fixed top-0 left-0 h-full w-64 border-r border-kl-border/40 bg-kl-surface text-kl-ink shadow-lg z-40 flex flex-col overflow-y-auto transition-transform duration-200 -translate-x-full md:translate-x-0" :class="{ '!translate-x-0': navOpen }">
    <div class="p-5 border-b border-kl-border/40 relative">
        <button type="button" @click="navOpen = false" class="md:hidden absolute top-3 right-3 w-9 h-9 rounded-lg text-kl-ink-muted hover:bg-kl-surface-muted text-2xl leading-none" aria-label="{{ __('school_year.close_menu') }}">&times;</button>
        <x-brand-logo />
    </div>
    <div class="p-4 border-b border-kl-border/40">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-kl-accent text-kl-on-accent rounded-full flex items-center justify-center font-bold text-lg shrink-0 shadow">
                {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->last_name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="font-medium text-sm text-kl-ink-muted truncate">{{ auth()->user()->full_name }}</p>
                <p class="text-xs text-kl-ink-muted">{{ __('admin_ui.parent') }}</p>
            </div>
        </div>
    </div>
    <nav class="flex-1 p-4 space-y-1">
        <a href="{{ route('parent.dashboard') }}" class="kl-focus flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('parent.dashboard') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-4 0a1 1 0 01-1-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 01-1 1h-2z"/></svg>
            {{ __('nav.dashboard') }}
        </a>
        <a href="{{ route('parent.children.index') }}" @if(request()->routeIs('parent.children.*')) aria-current="page" @endif
            class="kl-focus flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold {{ request()->routeIs('parent.children.*') ? 'bg-kl-surface-muted text-kl-primary' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <x-icon name="person" class="size-5" />
            {{ __('profiling.my_child') }}
        </a>
        <a href="{{ route('parent.details.edit') }}" @if(request()->routeIs('parent.details.*')) aria-current="page" @endif
            class="kl-focus flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold {{ request()->routeIs('parent.details.*') ? 'bg-kl-surface-muted text-kl-primary' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <x-icon name="notepad" class="size-5" />
            {{ __('profiling.my_details') }}
        </a>
        <a href="{{ route('parent.results.index') }}" class="kl-focus flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('parent.results.*') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            {{ __('nav.results') }}
        </a>
        <a href="{{ route('parent.milestones.index') }}" class="kl-focus flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('parent.milestones.*') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
            {{ __('nav.milestones') }}
        </a>
        <a href="{{ route('parent.attendance.index') }}" class="kl-focus flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('parent.attendance.*') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ __('nav.attendance') }}
        </a>
        <a href="{{ route('announcements.index') }}" class="kl-focus flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-semibold transition {{ request()->routeIs('announcements.*') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <i class="ico ico-megaphone w-5 h-5" aria-hidden="true"></i>
            <span class="flex-1">{{ __('nav.announcements') }}</span>
        </a>
        <hr class="border-kl-border/40">
        <a href="{{ route('notifications.settings.edit') }}" @if(request()->routeIs('notifications.settings.*')) aria-current="page" @endif
            class="kl-focus flex items-center gap-3 rounded-lg px-4 py-2.5 text-sm font-semibold {{ request()->routeIs('notifications.settings.*') ? 'bg-kl-accent text-kl-on-accent' : 'text-kl-ink-muted hover:bg-kl-surface-muted' }}">
            <x-icon name="target" class="size-5" />
            {{ __('notifications.settings') }}
        </a>
    </nav>
    <div class="p-4 border-t border-kl-border/40">
        <div class="text-xs text-kl-ink-muted text-center">{{ __('sidebar.footer') }}</div>
    </div>
</aside>
