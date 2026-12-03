@props(['id', 'text' => null])
@if($text !== null)
    <p id="{{ $id }}" data-chart-note {{ $attributes->merge(['class' => 'mt-3 text-sm text-kl-ink-muted']) }}>{{ $text }}</p>
@endif
