@props(['variant' => 'neutral'])

@php
    $appearance = match ($variant) {
        'info' => 'bg-kl-info-container text-kl-on-info-container',
        'success' => 'bg-kl-success-container text-kl-on-success-container',
        'warning' => 'bg-kl-warning-container text-kl-on-warning-container',
        'danger' => 'bg-kl-danger-container text-kl-on-danger-container',
        'violet' => 'bg-kl-violet-container text-kl-on-violet-container',
        default => 'bg-kl-surface-muted text-kl-ink',
    };
@endphp

<span {{ $attributes->class(['inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold', $appearance]) }}>{{ $slot }}</span>
