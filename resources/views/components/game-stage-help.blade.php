@props(['game'])

<div class="mt-2 flex flex-wrap gap-3 text-sm font-bold text-[#182438]">
    <a href="{{ route('student.games.'.$game.'.practice') }}" class="underline">{{ __('tutorial_stage.how_to') }}</a>
    <button type="button" id="kl-show-me" class="underline" data-allow-repeat>{{ __('tutorial_stage.show_me') }}</button>
</div>
