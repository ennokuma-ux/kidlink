@props(['variant' => 'neutral'])

@php
    $appearance = match ($variant) {
        'success' => 'bg-kl-success/10 text-kl-success',
        'info' => 'bg-kl-info/10 text-kl-info',
        'warning' => 'bg-kl-warning/10 text-kl-warning',
        'danger' => 'bg-kl-danger/10 text-kl-danger',
        default => 'bg-kl-surface-muted text-kl-ink',
    };
@endphp

<span {{ $attributes->class(['inline-flex max-w-full items-center rounded-lg px-2.5 py-1 text-xs font-semibold', $appearance]) }}>
    {{ $slot }}
</span>
