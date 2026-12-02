<aside id="app-sidebar" class="fixed left-0 top-0 h-full w-64 bg-kl-primary text-kl-on-primary shadow-xl z-40 overflow-y-auto transition-transform duration-200 -translate-x-full md:translate-x-0" :class="{ '!translate-x-0': navOpen }">
    <div class="p-6 border-b border-kl-on-primary/10 relative">
        <button type="button" @click="navOpen = false" class="md:hidden absolute top-3 right-3 w-9 h-9 rounded-lg text-kl-on-primary/70 hover:bg-kl-on-primary/10 text-2xl leading-none" aria-label="{{ __('school_year.close_menu') }}">&times;</button>
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-kl-surface rounded-full flex items-center justify-center">
                <span class="text-kl-accent font-bold text-lg">K</span>
            </div>
            <div>
                <h2 class="font-bold text-lg">Kid<span class="text-kl-accent">Link</span></h2>
                <p class="text-xs text-kl-on-primary/70">{{ __('sidebar.admin_portal') }}</p>
            </div>
        </div>
    </div>
    <div class="p-4 border-b border-kl-on-primary/10">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 bg-kl-accent rounded-full flex items-center justify-center text-kl-on-accent font-bold text-lg">
                {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}{{ strtoupper(substr(auth()->user()->last_name, 0, 1)) }}
            </div>
            <div>
                <p class="font-medium text-sm">{{ auth()->user()->full_name }}</p>
                <p class="text-xs text-kl-on-primary/70">{{ __('sidebar.super_admin') }}</p>
            </div>
        </div>
    </div>
    <nav class="p-4 space-y-2">
        @foreach([
            ['admin.dashboard', 'admin.dashboard', 'nav.dashboard', 'grid'],
            ['admin.school-years.index', 'admin.school-years.*', 'school_year.years', 'flag'],
            ['admin.children.index', 'admin.children.index', 'profiling.children', 'graduation-cap'],
            ['admin.enrollment-imports.create', 'admin.enrollment-imports.*', 'enrollment.csv.title', 'clipboard'],
            ['admin.enrollments.needs-review', 'admin.enrollments.needs-review', 'enrollment.needs_review', 'eye'],
            ['admin.center-settings.edit', 'admin.center-settings.*', 'school_year.settings', 'target'],
            ['admin.audit-logs.index', 'admin.audit-logs.*', 'audit.title', 'checkmark-circle'],
            ['admin.attendance.corrections.index', 'admin.attendance.corrections.*', 'attendance.corrections_title', 'checkmark-circle'],
            ['admin.attendance.reports.daily', 'admin.attendance.reports.*', 'attendance.reports_title', 'calendar'],
            ['admin.eccd.index', 'admin.eccd.*', 'eccd_checklist.staff_overview', 'target'],
            ['admin.recommendations.index', 'admin.recommendations.*', 'expert.title', 'flag'],
            ['admin.expert.rules', 'admin.expert.*', 'expert.rule_base', 'target'],
        ] as [$routeName, $pattern, $label, $icon])
            <a href="{{ route($routeName) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif
                class="kl-focus flex items-center gap-3 rounded-lg px-4 py-3 transition {{ request()->routeIs($pattern) ? 'bg-kl-accent text-kl-on-accent' : 'hover:bg-kl-on-primary/10' }}">
                <x-icon :name="$icon" class="size-5" />
                {{ __($label) }}
            </a>
        @endforeach
        <a href="{{ route('admin.analytics.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg transition {{ request()->routeIs('admin.analytics.*') ? 'bg-kl-accent text-kl-on-accent' : 'hover:bg-kl-on-primary/10' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            {{ __('nav.system_analytics') }}
        </a>
        <a href="{{ route('admin.users.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg transition {{ request()->routeIs('admin.users.*') ? 'bg-kl-accent text-kl-on-accent' : 'hover:bg-kl-on-primary/10' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            {{ __('nav.manage_users') }}
        </a>
        @php
            try { $pendingAccountRequests ??= \App\Models\AccountRequest::where('status', 'pending')->count(); } catch (\Throwable $e) { $pendingAccountRequests = 0; }
        @endphp
        <a href="{{ route('admin.account-requests.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg transition {{ request()->routeIs('admin.account-requests.*') ? 'bg-kl-accent text-kl-on-accent' : 'hover:bg-kl-on-primary/10' }}">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span class="flex-1">{{ __('nav.account_requests') }}</span>
            @if($pendingAccountRequests > 0)
                <x-ui.badge variant="danger">{{ $pendingAccountRequests }}</x-ui.badge>
            @endif
        </a>
        <a href="{{ route('announcements.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-lg transition {{ request()->routeIs('announcements.*') ? 'bg-kl-accent text-kl-on-accent' : 'hover:bg-kl-on-primary/10' }}">
            <i class="ico ico-megaphone w-5 h-5" aria-hidden="true"></i>
            <span class="flex-1">{{ __('nav.announcements') }}</span>
        </a>
    </nav>
</aside>
