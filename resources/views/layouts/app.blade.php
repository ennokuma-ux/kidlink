<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ config(auth()->user()?->role === 'student' ? 'kidlink.theme.child.surface' : 'kidlink.theme.adult.surface') }}">
    <x-theme-tokens />
    <x-brand-icon />
    <meta name="description" content="{{ __('KidLink: early childhood learning, attendance and progress for teachers, parents and children.') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>KidLink - @yield('title', __('misc.daycare_management'))</title>
    
    
    <link rel="preload" href="{{ asset('fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ \App\Support\Asset::v('css/fonts.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/kidlink-theme.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/mascot.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/icons.css') }}" rel="stylesheet">
    <x-swal-lazy :prefetch="auth()->check()" />
    @if(auth()->check() || View::hasSection('needs-alpine'))
    <script defer src="{{ \App\Support\Asset::v('js/alpine.min.js') }}"></script>
    @endif
    <script defer src="{{ \App\Support\Asset::v('js/mascot.js') }}"></script>
    <script defer src="{{ \App\Support\Asset::v('js/modal-focus.js') }}"></script>
    @stack('styles')
    <link href="{{ \App\Support\Asset::v('css/tailwind.css') }}" rel="stylesheet">
    <link href="{{ \App\Support\Asset::v('css/kidlink-pages.css') }}" rel="stylesheet">
</head>
<body @class(['theme-child' => auth()->user()?->role === 'student', 'bg-kl-background text-kl-ink antialiased', View::yieldContent('body-class')])>
    @if(auth()->check() && auth()->user()->role === 'student')
    <x-child-transition />
    @endif
    @auth
        @unless(View::hasSection('child-shell'))
        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-kl-border/40 bg-kl-surface px-4 py-1.5">
            <x-brand-logo />
            <div class="flex flex-wrap items-center gap-2">
                <x-school-year.badge :year="$activeSchoolYear" />
                @if(auth()->user()->role !== 'student')
                    <x-notifications.bell :user="auth()->user()" />
                @endif
            </div>
        </header>
        @endunless
    @endauth
    @yield('content')

    @php
        $loadingGame = request()->routeIs('student.games.*')
            ? \App\Games\GameCatalog::game(explode('.', request()->route()->getName())[2])
            : null;
    @endphp
    <x-page-loader :game="$loadingGame" />
    <x-connection-status />
    <x-session-keep-alive />

    <script src="{{ \App\Support\Asset::v('js/effects.js') }}"></script>
    @stack('scripts')
    @if(session('success'))
    <script>
        Swal.fire({ icon: 'success', title: @json(__('misc.success_title')), text: @json(session('success')), timer: 3000, showConfirmButton: false });
    </script>
    @endif
    @if(session('info'))
    <script>
        Swal.fire({ icon: 'info', title: @json(__('misc.notice_title')), text: @json(session('info')), timer: 3000, showConfirmButton: false });
    </script>
    @endif
    @if(session('error'))
    <script>
        Swal.fire({ icon: 'error', title: @json(__('misc.error_title')), text: @json(session('error')) });
    </script>
    @endif
    @if($errors->any())
    <script>
        Swal.fire({ icon: 'error', title: @json(__('misc.error_title')), text: @json($errors->first()), timer: 5000, showConfirmButton: false });
    </script>
    @endif
</body>
</html>
