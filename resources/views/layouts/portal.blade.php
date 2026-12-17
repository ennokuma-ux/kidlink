<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ config('kidlink.theme.adult.surface') }}">
    <x-theme-tokens />
    <x-brand-icon />
    <meta name="description" content="{{ __('KidLink: early childhood learning, attendance and progress for teachers, parents and children.') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KidLink - @yield('title', View::yieldContent('portal-title'))</title>
    <link rel="preload" href="{{ asset('fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ \App\Support\Asset::v('css/fonts.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/kidlink-theme.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/icons.css') }}" rel="stylesheet">
    <x-swal-lazy :prefetch="true" />
    <script defer src="{{ \App\Support\Asset::v('js/alpine.min.js') }}"></script>
    <script defer src="{{ \App\Support\Asset::v('js/modal-focus.js') }}"></script>
    @stack('styles')
    <link href="{{ \App\Support\Asset::v('css/tailwind.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/kidlink-pages.css') }}" rel="stylesheet">
</head>
<body class="bg-kl-background font-sans text-kl-ink antialiased">
    <a href="#portal-main" class="skip-link" data-no-print>{{ __('design.skip_to_content') }}</a>
    <div data-app-shell class="flex h-screen h-[100dvh]"
        x-data="{ navOpen: false, mobileNav: window.innerWidth < 768 }"
        @resize.window="mobileNav = window.innerWidth < 768; if (!mobileNav) navOpen = false"
        @keydown.escape.window="if (navOpen) { navOpen = false; await $nextTick(); $refs.navTrigger.focus(); }">
        <x-shell.sidebar :user="auth()->user()" :active-school-year="$activeSchoolYear" />
        <div data-nav-overlay x-show="mobileNav && navOpen" x-cloak style="display:none;"
            @click="navOpen = false; await $nextTick(); $refs.navTrigger.focus()" class="fixed inset-0 z-30 bg-kl-ink/50 md:hidden" aria-hidden="true"></div>
        <div data-app-content class="flex min-w-0 flex-1 flex-col overflow-hidden md:ml-[300px]" :inert="mobileNav && navOpen">
            @php
                $portalUser = auth()->user();
                $learnerCount = $portalUser->role === 'teacher'
                    ? ($cdwSummary['learners'] ?? app(\App\Modules\Enrollment\EnrollmentPlacement::class)
                        ->cdwRoster($portalUser, $activeSchoolYear, today()->toDateString())->count())
                    : null;
            @endphp
            <x-ui.app-header :user="$portalUser" :sidebar="true" :active-school-year="$activeSchoolYear" :learner-count="$learnerCount">
                @hasSection('page-subtitle')
                    <x-slot:subtitle>@yield('page-subtitle')</x-slot:subtitle>
                @endif
                @hasSection('page-status')
                    <x-slot:status>@yield('page-status')</x-slot:status>
                @endif
                @yield('page-title', View::yieldContent('portal-page-title'))
            </x-ui.app-header>
            <main id="portal-main" tabindex="-1" class="mx-auto w-full min-w-0 max-w-[1600px] flex-1 overflow-y-auto p-4 md:p-6 xl:p-10">
                @yield('portal-notice')
                @yield('content')
            </main>
        </div>
    </div>
    <x-page-loader />
    <x-connection-status />
    <x-session-keep-alive />

    @yield('portal-page-lock')
    <script src="{{ \App\Support\Asset::v('js/ajax-filters.js') }}"></script>
    @yield('portal-confirm-script')
    @stack('scripts')
    @if(! View::hasSection('inline-feedback') || View::hasSection('portal-force-flash'))
        @if(session('success'))
            <script>Swal.fire({ icon: 'success', title: @json(__(View::yieldContent('portal-success-title', 'misc.success_title'))), text: @json(session('success')), timer: 3000, showConfirmButton: false });</script>
        @endif
        @if(session('error'))
            <script>Swal.fire({ icon: 'error', title: @json(__(View::yieldContent('portal-error-title', 'misc.oops_title'))), text: @json(session('error')) });</script>
        @endif
        @if($errors->any())
            <script>Swal.fire({ icon: 'error', title: @json(__('misc.error_title')), text: @json($errors->first()), confirmButtonText: @json(__('misc.ok')) });</script>
        @endif
        @if(session('info'))
            <script>Swal.fire({ icon: 'info', title: @json(__(View::yieldContent('portal-info-title', 'misc.notice_title'))), text: @json(session('info')), timer: 3500, showConfirmButton: false });</script>
        @endif
    @endif
</body>
</html>
