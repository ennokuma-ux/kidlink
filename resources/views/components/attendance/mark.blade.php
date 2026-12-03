@props(['status'])

<span data-color-token="{{ $status->colorToken() }}" {{ $attributes->class(['inline-flex max-w-full items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-semibold', $status->appearance()]) }}>
    <x-icon :name="$status->icon()" class="shrink-0" />
    {{ $status->label() }}
</span>
