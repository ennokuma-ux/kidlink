@props(['title', 'body' => null, 'variant' => 'info', 'icon' => null, 'href' => null])

@php
    $appearance = match ($variant) {
        'success' => 'border-kl-brand-green bg-kl-success-container text-kl-on-success-container',
        'warning' => 'border-kl-brand-yellow bg-kl-warning-container text-kl-on-warning-container',
        'danger' => 'border-kl-danger bg-kl-danger-container text-kl-on-danger-container',
        'violet' => 'border-kl-brand-purple bg-kl-violet-container text-kl-on-violet-container',
        'neutral' => 'border-kl-border-soft bg-kl-surface-muted text-kl-ink',
        default => 'border-kl-brand-blue bg-kl-info-container text-kl-on-info-container',
    };
@endphp

<{{ $href ? 'a' : 'div' }} @if($href) href="{{ $href }}" @endif
    {{ $attributes->class(['flex items-start gap-2.5 rounded-2xl border p-4', $appearance, 'kl-focus hover:brightness-95' => $href]) }}>
    @if($icon)
        <x-icon :name="$icon" class="mt-0.5 size-5" />
    @endif
    <div class="min-w-0">
        {{ $eyebrow ?? '' }}
        <div class="font-semibold">{{ $title }}</div>
        {{ $body ?? $slot }}
    </div>
</{{ $href ? 'a' : 'div' }}>
