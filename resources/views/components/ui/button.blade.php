@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
    'loading' => false,
    'disabled' => false,
])

@php
    $appearance = match ($variant) {
        'secondary' => 'border-kl-border bg-kl-surface text-kl-primary hover:bg-kl-surface-muted',
        'info' => 'border-transparent bg-kl-info-container text-kl-on-info-container hover:brightness-95',
        'success' => 'border-transparent bg-kl-success-container text-kl-on-success-container hover:brightness-95',
        'warning' => 'border-kl-brand-yellow bg-kl-warning-container text-kl-on-warning-container hover:brightness-95',
        'danger' => 'border-transparent bg-kl-danger-container text-kl-on-danger-container hover:brightness-95',
        'neutral' => 'border-transparent bg-kl-surface-muted text-kl-ink hover:brightness-95',
        'ghost' => 'border-transparent text-kl-ink hover:bg-kl-surface-muted',
        default => 'border-transparent bg-kl-primary text-kl-on-primary hover:brightness-95',
    };
    $spacing = match ($size) {
        'sm' => 'px-3 py-1.5 text-sm',
        'lg' => 'px-5 py-2.5 text-base',
        default => 'px-4 py-2 text-sm',
    };
    $inactive = $loading || $disabled;
    $attributes = $attributes->class([
        'kl-button inline-flex items-center justify-center gap-2 rounded-full border text-center font-semibold transition',
        $appearance,
        $spacing,
    ])->merge(['aria-busy' => $loading ? 'true' : null]);
@endphp

@if($href !== null)
    <a {{ $attributes }}
        @if($inactive) role="link" aria-disabled="true" @else href="{{ $href }}" @endif>
@else
    <button type="{{ $type }}" {{ $attributes }} @disabled($inactive)>
@endif
    @if($loading)
        <span aria-hidden="true" class="size-4 shrink-0 animate-spin rounded-full border-2 border-current border-r-transparent motion-reduce:animate-none"></span>
        <span>{{ __('design.loading') }}</span>
    @else
        {{ $slot }}
    @endif
@if($href !== null)
    </a>
@else
    </button>
@endif
