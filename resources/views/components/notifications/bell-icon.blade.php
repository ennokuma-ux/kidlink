{{-- Shining blue notification bell: glossy gradient body, deep blue rim and clapper, a gloss streak, a twinkling glint and a soft glow. --}}
@php
    $gradient = 'kl-bell-gloss-'.\Illuminate\Support\Str::random(8);
@endphp
<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-bell-shine {{ $attributes->class(['kl-bell-shine']) }}>
    <defs>
        <linearGradient id="{{ $gradient }}" x1="0.15" y1="0" x2="0.85" y2="1">
            <stop offset="0" class="kl-bell-shine__light" />
            <stop offset="0.55" class="kl-bell-shine__mid" />
            <stop offset="1" class="kl-bell-shine__deep" />
        </linearGradient>
    </defs>
    <path fill="url(#{{ $gradient }})" d="M12 2.5c-.83 0-1.5.67-1.5 1.5v.6C7.6 5.3 5.75 7.9 5.75 11v3.6L4.2 16.7c-.45.6-.02 1.45.73 1.45h14.14c.75 0 1.18-.85.73-1.45l-1.55-2.1V11c0-3.1-1.85-5.7-4.75-6.4V4c0-.83-.67-1.5-1.5-1.5z" />
    <path class="kl-bell-shine__rim" d="M4.93 18.15h14.14c.75 0 1.18-.85.73-1.45l-.9-1.25H5.1l-.9 1.25c-.45.6-.02 1.45.73 1.45z" />
    <path class="kl-bell-shine__rim" d="M9.6 19.15a2.4 2.4 0 0 0 4.8 0z" />
    <path class="kl-bell-shine__gloss" d="M8.2 13.2V11c0-2.05 1.1-3.75 2.85-4.45" />
    <circle class="kl-bell-shine__dot" cx="8.2" cy="14.9" r=".7" />
    <path class="kl-bell-shine__glint" d="M14.6 6.9l.45 1.35 1.35.45-1.35.45-.45 1.35-.45-1.35-1.35-.45 1.35-.45z" />
    <path class="kl-bell-shine__spark" d="M3.4 3.2l.45 1.3 1.3.45-1.3.45-.45 1.3-.45-1.3-1.3-.45 1.3-.45z" />
</svg>
