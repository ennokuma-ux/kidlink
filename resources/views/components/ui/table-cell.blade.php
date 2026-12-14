@props(['label', 'mono' => false])
@aware(['monoColumns' => []])

<td {{ $attributes }} role="cell">
    <span class="kl-table-label font-semibold text-kl-ink-muted" aria-hidden="true">{{ $label }}</span>
    <div @class(['min-w-0', 'font-mono' => $mono || in_array($label, $monoColumns, true)])>{{ $slot }}</div>
</td>
