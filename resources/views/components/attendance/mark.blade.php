@props(['status', 'count' => null])

<span data-attendance-mark data-color-token="{{ $status->colorToken() }}" {{ $attributes->class(['inline-flex max-w-full items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold', $status->appearance()]) }}>
    <x-icon :name="$status->icon()" class="shrink-0" data-attendance-mark-icon />
    {{ $status->label() }}
    @if($count !== null)
        <span class="font-mono" data-attendance-count-value>{{ $count }}</span>
    @endif
</span>
