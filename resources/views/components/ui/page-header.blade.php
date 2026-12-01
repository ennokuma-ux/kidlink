@props(['title', 'subtitle' => null])

<div {{ $attributes->class('flex flex-wrap items-start justify-between gap-4') }}>
    <div class="min-w-0">
        <h2 class="text-xl font-bold text-kl-ink sm:text-2xl">{{ $title }}</h2>
        @if($subtitle)
            <p class="mt-1 max-w-prose text-sm leading-relaxed text-kl-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
