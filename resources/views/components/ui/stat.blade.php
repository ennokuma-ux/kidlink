@props(['label', 'value', 'detail' => null, 'icon' => null])

<x-ui.card {{ $attributes }}>
    <div class="flex items-center gap-2 text-sm font-semibold text-kl-ink-muted">
        @if($icon)
            <x-icon :name="$icon" />
        @endif
        <span>{{ $label }}</span>
    </div>
    <p class="mt-1 text-3xl font-bold tabular-nums text-kl-ink">{{ $value }}</p>
    @if($detail)
        <p class="mt-1 text-sm text-kl-ink-muted">{{ $detail }}</p>
    @endif
</x-ui.card>
