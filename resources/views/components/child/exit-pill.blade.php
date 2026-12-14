@props(['label'])

<x-ui.button :href="route('child-mode.exit-form')" variant="danger" size="sm" data-child-exit>
    <x-child.exit-icon /> {{ $label }}
</x-ui.button>
