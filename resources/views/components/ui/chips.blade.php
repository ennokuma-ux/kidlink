@props(['items', 'label'])

<nav {{ $attributes->class('flex flex-wrap items-center gap-2') }} aria-label="{{ $label }}">
    @foreach($items as $item)
        <x-ui.button :href="$item['href']" :variant="($item['active'] ?? false) ? ($item['variant'] ?? 'info') : 'secondary'" size="sm"
            :aria-current="($item['active'] ?? false) ? 'page' : null">
            {{ $item['label'] }}
            @isset($item['count'])
                <span class="font-mono">({{ $item['count'] }})</span>
            @endisset
        </x-ui.button>
    @endforeach
</nav>
