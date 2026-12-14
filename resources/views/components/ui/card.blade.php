@props(['title' => null, 'subtitle' => null])

<div {{ $attributes->class('min-w-0 rounded-3xl border border-kl-border-soft bg-kl-surface p-4 text-kl-ink sm:p-7') }}>
    @if($title !== null || $subtitle !== null || isset($actions))
        <x-ui.page-header :title="$title" :subtitle="$subtitle" class="mb-5">
            @isset($actions)
                <x-slot:actions>{{ $actions }}</x-slot:actions>
            @endisset
        </x-ui.page-header>
    @endif
    {{ $slot }}
</div>
