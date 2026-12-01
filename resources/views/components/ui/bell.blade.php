@props(['count' => 0, 'href'])

<a href="{{ $href }}"
   {{ $attributes->class('kl-touch kl-focus relative inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-kl-border bg-kl-surface px-2 text-kl-ink hover:bg-kl-surface-muted') }}
   data-unread-count="{{ $count }}"
   aria-label="{{ trans_choice('design.announcement_bell', $count) }}">
    <svg aria-hidden="true" class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8a6 6 0 0 0-12 0c0 5-3 6-3 8h18c0-2-3-3-3-8M10 20a2 2 0 0 0 4 0"/>
    </svg>
    @if($count > 0)
        <span class="rounded-lg bg-kl-accent px-1.5 py-0.5 text-xs font-bold tabular-nums text-kl-on-accent" aria-hidden="true">{{ $count }}</span>
    @endif
</a>
