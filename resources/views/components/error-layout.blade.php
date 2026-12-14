@props([
    'title' => '',
    'tag' => null,
    'heading' => null,
    'homeLabel' => null,
    'homeClass' => 'btn-primary',
    'homeUrl' => null,
    'actions' => null,
    'footnote' => null,
])

@php
    $homeLabel = $homeLabel ?: __('errors.back_home');
    $homeUrl = $homeUrl ?: url('/');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-brand-icon />
    <x-theme-tokens />
    <title>{{ $title }}</title>
    <style>
        @font-face {
            font-family: Inter;
            font-weight: 100 900;
            font-display: swap;
            src: url('{{ asset('fonts/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2') }}') format('woff2');
        }
        :root { color-scheme: light; }
        *, *::before, *::after { box-sizing: border-box; }
        body {
            display: grid;
            min-height: 100vh;
            place-items: center;
            margin: 0;
            padding: clamp(1rem, 5vw, 3rem);
            font-family: Inter, system-ui, sans-serif;
            line-height: 1.6;
            background: rgb(var(--kl-background));
            color: rgb(var(--kl-ink-muted));
        }
        .kl-error-card {
            width: 100%;
            max-width: 38rem;
            min-width: 0;
            background: rgb(var(--kl-surface));
            border: 1px solid rgb(var(--kl-border-soft));
            border-radius: 1.5rem;
            padding: clamp(1.25rem, 5vw, 2.5rem);
            overflow-wrap: anywhere;
        }
        .kl-error-heading { margin-bottom: 1.25rem; text-align: center; }
        .kl-error-mascot { margin: 0 auto .75rem; line-height: 0; }
        .kl-error-tag {
            display: inline-block;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
            color: rgb(var(--kl-on-warning-container));
            background: rgb(var(--kl-warning-container));
            border: 1px solid rgb(var(--kl-brand-yellow));
            border-radius: 999px;
            padding: .25rem .75rem;
        }
        h1, h2, strong { color: rgb(var(--kl-ink)); }
        h1 { margin: .75rem 0 0; font-size: clamp(1.5rem, 4vw, 2rem); line-height: 1.2; font-weight: 600; letter-spacing: -.025em; }
        h2 { font-size: 1rem; margin: 1.6rem 0 .5rem; }
        p { margin: 0 0 1rem; }
        code, pre { font-family: ui-monospace, SFMono-Regular, Consolas, "Liberation Mono", monospace; font-size: .875rem; }
        code { background: rgb(var(--kl-table-head)); border-radius: .25rem; padding: .1rem .3rem; }
        pre {
            background: rgb(var(--kl-table-head));
            border: 1px solid rgb(var(--kl-border-soft));
            color: rgb(var(--kl-ink));
            border-radius: 1rem;
            padding: .8rem 1rem;
            overflow-x: auto;
        }
        ol { margin: 0; padding-left: 1.2rem; }
        li { margin-bottom: .6rem; }
        .kl-error-actions { display: flex; flex-wrap: wrap; gap: .625rem; margin-top: 1.5rem; }
        .btn {
            display: inline-flex;
            min-height: 48px;
            min-width: 48px;
            align-items: center;
            justify-content: center;
            font: inherit;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            border-radius: 999px;
            padding: .625rem 1.25rem;
            cursor: pointer;
        }
        .btn-primary { background: rgb(var(--kl-primary)); color: rgb(var(--kl-on-primary)); border: 1px solid rgb(var(--kl-primary)); }
        .btn-primary:hover { filter: brightness(.94); }
        .btn:focus-visible { outline: 3px solid rgb(var(--kl-focus)); outline-offset: 2px; }
        .btn-quiet { background: rgb(var(--kl-surface)); color: rgb(var(--kl-primary)); border: 1px solid rgb(var(--kl-border)); }
        .btn-quiet:hover { background: rgb(var(--kl-surface-muted)); }
        .muted { color: rgb(var(--kl-ink-muted)); font-size: .875rem; }
        .kl-error-footnote { margin: 1rem 0 0; }
    </style>
</head>
<body>
<main class="kl-error-card">
    <header class="kl-error-heading">
        <div class="kl-error-mascot"><x-mascot mascot="kido" state="question" :size="96" /></div>
        @if($tag)<span class="kl-error-tag">{{ $tag }}</span>@endif
        @if($heading)<h1>{{ $heading }}</h1>@endif
    </header>

    {{ $slot }}

    <div class="kl-error-actions">
        {{ $actions }}
        <a class="btn {{ $homeClass }}" href="{{ $homeUrl }}">{{ $homeLabel }}</a>
    </div>

    @if($footnote)<p class="muted kl-error-footnote">{{ $footnote }}</p>@endif
</main>
</body>
</html>
