@props(['label', 'value', 'max' => 100, 'color' => 'green', 'valueLabel' => null])

@php
    $max = max(1, $max);
    $value = min($max, max(0, $value));
    $appearance = match ($color) {
        'section-younger' => '[--kl-progress:var(--kl-section-younger)]',
        'section-older' => '[--kl-progress:var(--kl-section-older)]',
        'record-neutral' => '[--kl-progress:var(--kl-record-neutral)]',
        'red' => '[--kl-progress:var(--kl-brand-red)]',
        'yellow' => '[--kl-progress:var(--kl-brand-yellow)]',
        'blue' => '[--kl-progress:var(--kl-brand-blue)]',
        'purple' => '[--kl-progress:var(--kl-brand-purple)]',
        'primary' => '[--kl-progress:var(--kl-primary)]',
        'warning' => '[--kl-progress:var(--kl-warning)]',
        'letters' => '[--kl-progress:var(--kl-topic-letters)]',
        'numbers' => '[--kl-progress:var(--kl-topic-numbers)]',
        'colors' => '[--kl-progress:var(--kl-topic-colors)]',
        'shapes' => '[--kl-progress:var(--kl-topic-shapes)]',
        'animals' => '[--kl-progress:var(--kl-topic-animals)]',
        default => '[--kl-progress:var(--kl-brand-green)]',
    };
@endphp

<div {{ $attributes->class('space-y-1.5') }}>
    <div class="flex flex-wrap items-baseline justify-between gap-x-2 text-sm">
        <span class="font-semibold text-kl-ink">{{ $label }}</span>
        <span @class(['text-kl-ink-muted', 'font-mono' => $valueLabel === null])>{{ $valueLabel ?? __('design.progress_percent', ['value' => round($value / $max * 100, 1)]) }}</span>
    </div>
    <progress @class(['kl-progress block h-4 w-full overflow-hidden rounded-full bg-kl-info-container', $appearance])
        value="{{ $value }}" max="{{ $max }}" aria-label="{{ $label }}" @if($valueLabel !== null) aria-valuetext="{{ $valueLabel }}" @endif></progress>
</div>
