@props(['game' => null])

@php
    $picture = $game['image'] ?? null;
@endphp

<span {{ $attributes->class(['kl-game-icon']) }} aria-hidden="true">
    @if($picture && is_file(public_path($picture)))
        <img src="{{ \App\Support\Asset::v($picture) }}" alt="" class="kl-game-icon__art" decoding="async">
    @else
        <x-icon :name="$game['icon'] ?? 'game-controller'" />
    @endif
</span>
