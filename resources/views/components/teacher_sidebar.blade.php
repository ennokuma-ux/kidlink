<aside id="app-sidebar" class="fixed left-0 top-0 h-full w-64 border-r border-kl-border/40 bg-kl-surface text-kl-ink shadow-xl z-40 overflow-y-auto transition-transform duration-200 -translate-x-full md:translate-x-0" :class="{ '!translate-x-0': navOpen }">
    <div class="p-6 border-b border-kl-border/40 relative">
        <button type="button" @click="navOpen = false" class="md:hidden absolute top-3 right-3 w-9 h-9 rounded-lg text-kl-ink-muted hover:bg-kl-surface-muted text-2xl leading-none" aria-label="{{ __('school_year.close_menu') }}">&times;</button>
        <div class="flex items-center gap-3">
            <x-brand-logo />
            <p class="text-sm font-semibold text-kl-ink">{{ __('sidebar.teacher_portal') }}</p>
        </div>
    </div>
    <div class="p-4 border-b border-kl-border/40">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-kl-accent rounded-full flex items-center justify-center text-kl-on-accent font-bold text-lg">
                {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->last_name, 0, 1)) }}
            </div>
            <div>
                <p class="font-medium text-sm">{{ auth()->user()->full_name }}</p>
                <p class="text-xs text-kl-ink-muted">{{ __('sidebar.teacher') }}</p>
            </div>
        </div>
    </div>
    <nav class="p-4 space-y-2">
        <a href="{{ route('teacher.dashboard') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.dashboard') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            {{ __('nav.dashboard') }}
        </a>
        <a href="{{ route('teacher.accounts.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.accounts.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            {{ __('nav.accounts') }}
        </a>
        <a href="{{ route('teacher.attendance.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.attendance.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
            {{ __('nav.attendance') }}
        </a>
        <a href="{{ route('teacher.eccd.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.eccd.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ __('nav.eccd') }}
        </a>
        <a href="{{ route('teacher.recommendations.index') }}" class="kl-focus flex items-center gap-3 rounded-lg px-4 py-3 hover:bg-kl-surface-muted {{ request()->routeIs('teacher.recommendations.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <x-icon name="flag" class="h-5 w-5" />
            {{ __('expert.title') }}
        </a>
        <a href="{{ route('teacher.game-assignments.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.game-assignments.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <img src="{{ asset('assets/icons/game-controller.svg') }}" alt="" class="w-5 h-5 brightness-0">
            {{ __('nav.game_assignments') }}
        </a>
        <a href="{{ route('teacher.activities.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.activities.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            {{ __('nav.activities') }}
        </a>
        <a href="{{ route('announcements.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('announcements.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <i class="ico ico-megaphone w-5 h-5" aria-hidden="true"></i>
            <span class="flex-1">{{ __('nav.announcements') }}</span>
        </a>
        <hr class="border-kl-border/40">
        <a href="{{ route('teacher.settings.index') }}" class="kl-focus flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-kl-surface-muted transition {{ request()->routeIs('teacher.settings.*') ? 'bg-kl-accent text-kl-on-accent' : '' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            {{ __('nav.settings') }}
        </a>
    </nav>
</aside>
