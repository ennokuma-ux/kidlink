@props(['label'])

<td {{ $attributes }} role="cell">
    <span class="kl-table-label font-semibold text-kl-ink-muted" aria-hidden="true">{{ $label }}</span>
    <div class="min-w-0">{{ $slot }}</div>
</td>
