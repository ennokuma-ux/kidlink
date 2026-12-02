<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ config('kidlink.theme.identity.orange') }}">
    <x-theme-tokens />
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <meta name="description" content="{{ __('KidLink: early childhood learning, attendance and progress for teachers, parents and children.') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KidLink - @yield('title', __('page.parent_dashboard'))</title>
    
    
    <link rel="preload" href="{{ asset('fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ \App\Support\Asset::v('css/fonts.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/kidlink-theme.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/icons.css') }}" rel="stylesheet">
    <x-swal-lazy :prefetch="true" />
    <script defer src="{{ \App\Support\Asset::v('js/alpine.min.js') }}"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
    <style>
        /* Phones: wide tables scroll sideways inside their card instead of stretching the page */
        @media (max-width: 767px) {
            main div:has(> table:not(.kl-table)) { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            main table:not(.kl-table) { min-width: 34rem; }
            .swal2-popup { width: 92% !important; }
        }
        button, a, select, input[type="checkbox"], input[type="radio"] { touch-action: manipulation; }
    </style>
    @stack('styles')
    <link href="{{ \App\Support\Asset::v('css/tailwind.css') }}" rel="stylesheet">
<style>
    input.password-entry::-ms-reveal,
    input.password-entry::-ms-clear,
    input.password-entry::-webkit-credentials-auto-fill-button {
        display: none !important;
        visibility: hidden !important;
        pointer-events: none !important;
    }
</style>
</head>
<body class="bg-kl-surface-muted font-sans text-kl-ink antialiased">
    <div class="flex h-screen h-[100dvh]" x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">
        @include('components.parent_sidebar')
        <div x-show="navOpen" x-cloak style="display:none;" @click="navOpen = false" class="fixed inset-0 bg-black/50 z-30 md:hidden" aria-hidden="true"></div>
        <div class="flex-1 flex flex-col overflow-hidden md:ml-64 min-w-0">
            <x-ui.app-header :user="auth()->user()" :sidebar="true">
                <x-slot:schoolYearBadge><x-school-year.badge :year="$activeSchoolYear" /></x-slot:schoolYearBadge>
                @yield('page-title', __('page.dashboard'))
            </x-ui.app-header>
            <main class="flex-1 overflow-y-auto p-4 md:p-6">
                @yield('content')
            </main>
        </div>
    </div>
    <x-page-loader />
    <x-connection-status />
    <x-session-keep-alive />

    <script>
    // One active device per parent account on each parent page.
    // The server issues a unique HttpOnly device cookie and validates every page request.
    (() => {
        const pageKey = @json(request()->route()->getName());
        const heartbeatUrl = @json(route('parent.page-lock.heartbeat'));
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const heartbeat = async () => {
            try {
                const body = new URLSearchParams({ page_key: pageKey });
                const response = await fetch(heartbeatUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                    },
                    body
                });
                if (response.status === 409) {
                    window.location.reload();
                }
            } catch (error) {
                // The 90-second server lease handles brief network interruptions.
            }
        };
        const timer = window.setInterval(heartbeat, 30000);
        window.addEventListener('pagehide', () => window.clearInterval(timer));
    })();
    </script>

    <script src="{{ \App\Support\Asset::v('js/ajax-filters.js') }}"></script>
    @stack('scripts')
    @if(session('success'))
    <script>Swal.fire({ icon: 'success', title: @json(__('misc.success_title')), text: @json(session('success')), timer: 3000, showConfirmButton: false });</script>
    @endif
    @if(session('error'))
    <script>Swal.fire({ icon: 'error', title: @json(__('misc.oops_title')), text: @json(session('error')) });</script>
    @endif

    @if($errors->any())
    <script>
        Swal.fire({
            icon: 'error',
            title: @json(__('misc.error_title')),
            text: @json($errors->first()),
            confirmButtonText: @json(__('OK')),
        });
    </script>
    @endif

    @if(session('info'))
    <script>Swal.fire({ icon: 'info', title: @json(__('misc.notice_title')), text: @json(session('info')), timer: 3500, showConfirmButton: false });</script>
    @endif

</body>
</html>
