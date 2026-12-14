@props(['title' => null, 'subtitle' => null])

<div {{ $attributes->class('flex flex-wrap items-center justify-between gap-4') }}>
    @if($title !== null || $subtitle !== null)
        <div class="min-w-0">
            @if($title !== null)
                <h2 class="text-xl font-semibold tracking-tight text-kl-ink sm:text-2xl">{{ $title }}</h2>
            @endif
            @if($subtitle !== null)
                <p class="mt-1 max-w-prose text-sm leading-relaxed text-kl-ink-muted">{{ $subtitle }}</p>
            @endif
        </div>
    @endif
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
