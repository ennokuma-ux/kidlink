@props(['symbol', 'palette'])

@php
    $picture = config('kidlink.games.tutorial.pictures')[$symbol] ?? null;
    $basket = str_ends_with($symbol, '-basket');
    $color = $basket ? substr($symbol, 0, -7) : $symbol;
@endphp

@if($picture)
    <img src="{{ asset('assets/images/game/'.$picture[0]) }}" alt="{{ __($picture[1]) }}" class="size-10 object-contain">
@elseif(isset($palette[$color]))
    <svg class="size-10" viewBox="0 0 48 48" style="color: {{ $palette[$color]['hex'] }}" role="img"
        aria-label="{{ __($basket ? 'tutorial.objects.basket' : 'tutorial.objects.swatch', ['color' => __('colors.names.'.$color)]) }}">
        @if($basket)
            <path d="M6 16h36l-5 24H11L6 16Zm9-1 5-8m13 8-5-8" fill="currentColor" stroke="currentColor" stroke-linecap="round" stroke-width="4"/>
        @else
            <circle cx="24" cy="24" r="19" fill="currentColor"/>
        @endif
    </svg>
@else
    <span>{{ $symbol }}</span>
@endif
