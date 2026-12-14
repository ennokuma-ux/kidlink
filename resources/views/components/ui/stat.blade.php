@props([
    'label' => null,
    'title' => null,
    'value',
    'detail' => null,
    'subtitle' => null,
    'suffix' => null,
    'icon' => null,
    'variant' => 'info',
    'badgeVariant' => null,
    'mono' => false,
])

<x-ui.card :attributes="$attributes->class('flex h-full flex-col justify-between gap-4')">
    <div class="flex items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="font-semibold text-kl-ink">{{ $title ?? $label }}</p>
            @if($subtitle !== null)
                <p class="mt-1 text-sm text-kl-ink-muted">{{ $subtitle }}</p>
            @endif
        </div>
        @if($icon)
            <x-ui.badge :variant="$variant" class="size-11 shrink-0 justify-center">
                <x-icon :name="$icon" class="size-5" />
            </x-ui.badge>
        @endif
    </div>
    <div>
        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-1">
            <div class="flex min-w-0 flex-wrap items-baseline gap-x-2">
                <p @class(['text-3xl font-semibold tabular-nums tracking-tight text-kl-ink sm:text-4xl', 'font-mono' => $mono])>{{ $value }}</p>
                @if($suffix !== null)
                    <span class="font-mono text-sm text-kl-ink-muted">{{ $suffix }}</span>
                @endif
            </div>
            @isset($badge)
                <x-ui.badge :variant="$badgeVariant ?? $variant">{{ $badge }}</x-ui.badge>
            @endisset
            {{ $action ?? '' }}
        </div>
        @if($detail !== null)
            <p class="mt-1 text-sm text-kl-ink-muted">{{ $detail }}</p>
        @endif
    </div>
</x-ui.card>
