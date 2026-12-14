@props(['variant' => 'info', 'dismissible' => false])

@php
    [$appearance, $icon] = match ($variant) {
        'success' => ['border-kl-brand-green bg-kl-success-container text-kl-on-success-container', 'checkmark-circle'],
        'warning' => ['border-kl-brand-yellow bg-kl-warning-container text-kl-on-warning-container', 'flag'],
        'danger' => ['border-kl-danger bg-kl-danger-container text-kl-on-danger-container', 'close-circle'],
        default => ['border-kl-brand-blue bg-kl-info-container text-kl-on-info-container', 'lightbulb'],
    };
@endphp

<div {{ $attributes->class(['flex items-start gap-3 rounded-2xl border p-3', $appearance]) }}
     @if($dismissible) x-data="{ shown: true }" x-show="shown" @endif>
    <div class="flex flex-1 items-start gap-2" role="{{ $variant === 'danger' ? 'alert' : 'status' }}">
        <x-icon :name="$icon" class="mt-0.5 shrink-0 text-lg" />
        <div class="min-w-0 text-sm leading-relaxed">
            <strong class="sr-only">{{ __('design.alert_types.'.$variant) }}. </strong>
            {{ $slot }}
        </div>
    </div>
    @if($dismissible)
        <button type="button" class="kl-touch kl-focus -my-1.5 inline-flex shrink-0 items-center justify-center rounded-full hover:bg-kl-surface/70"
                aria-label="{{ __('design.dismiss') }}" @click="shown = false">
            <span aria-hidden="true" class="text-xl">&times;</span>
        </button>
    @endif
</div>
