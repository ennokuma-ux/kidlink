@props(['value', 'suffix' => '%'])

@if(is_null($value))
    <span class="text-kl-ink-muted" title="{{ __('ui.no_data') }}">-</span>
@else
    <span @class([
        'font-bold',
        'text-kl-danger' => $value < 50,
        'text-kl-warning' => $value >= 50 && $value < 75,
        'text-kl-success' => $value >= 75,
    ])>{{ $value }}{{ $suffix }}</span>
@endif
