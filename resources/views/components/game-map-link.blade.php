@props(['game'])

<x-ui.button :href="route('student.games.'.$game.'.stage-select')" variant="secondary" data-game-map-link>
    <x-icon name="arrow-forward" class="rotate-180" />
    {{ __('game.back_to_map') }}
</x-ui.button>
