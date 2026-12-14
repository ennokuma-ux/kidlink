@props(['game'])

@php
    $content = trans('tutorial.games.'.$game);
    $ui = trans('tutorial.ui');
    $drill = config("kidlink.games.tutorial.drills.{$game}");
    $palette = app(\App\Games\GameLevels::class)->game('colors')->items;
    $valid = is_array($content) && is_array($ui) && is_array($drill);
@endphp

@if($valid)
<div
    x-data="gameTutorial(@js($game), @js($drill['answer']))"
    x-init="init()"
    @keydown.escape.window="close()"
>
    {{-- Always-available entry point, styled like a stage chip --}}
    <button type="button" @click="show()"
            class="fixed top-16 sm:top-20 right-3 sm:right-4 z-[60] inline-flex items-center gap-2 rounded-full bg-kl-surface border-4 border-kl-brand-yellow px-3 py-2 sm:px-5 sm:py-3 text-sm sm:text-base font-bold text-kl-ink shadow-lg hover:scale-105 transition"
            style="font-family: 'Inter', system-ui, sans-serif;">
        <img src="{{ asset('assets/images/game/tutorial/cap.webp') }}" alt="" class="size-7 object-contain"> {{ $ui['button'] }}
    </button>

    <div x-show="open" x-cloak style="display:none;" class="fixed inset-0 z-[100] flex items-center justify-center bg-kl-surface-muted/95 p-4"
         role="dialog" aria-modal="true" aria-label="{{ $ui['title'] }}">
        <div class="relative w-full max-w-lg rounded-3xl bg-kl-surface p-5 sm:p-8 text-center max-h-[92vh] overflow-y-auto shadow-2xl border-4 border-kl-brand-yellow"
             x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">

            <button type="button" @click="close()" class="absolute top-3 right-4 text-3xl text-kl-ink-muted hover:text-kl-ink" aria-label="{{ $ui['close'] }}">&times;</button>

            <div class="flex justify-center -mt-2 mb-2">
                <x-mascot state="happy" :size="120" />
            </div>

            <p class="text-xs font-semibold uppercase tracking-wide text-kl-ink-muted mb-1"
               x-text="@js($ui['step_of']).replace(':current', step + 1).replace(':total', 3)"></p>
            <h2 class="text-2xl font-bold text-kl-ink mb-4" style="font-family: 'Inter', system-ui, sans-serif;">{{ $content['name'] }}</h2>

            {{-- Step 1: the goal --}}
            <div x-show="step === 0">
                <p class="text-lg text-kl-ink-muted leading-relaxed">{{ $content['goal'] }}</p>
            </div>

            {{-- Step 2: unscored practice --}}
            <div x-show="step === 1">
                <p class="mb-2 text-sm text-kl-ink-muted">{{ $ui['try_it'] }}</p>
                <p class="text-xl font-bold text-kl-ink mb-4">{{ $content['question'] }}</p>
                @if(!empty($drill['prompt']))
                    <div class="mb-4 flex justify-center gap-2 text-3xl font-bold text-kl-ink">
                        @foreach($drill['prompt'] as $symbol)
                            <x-game-tutorial-picture :symbol="$symbol" :palette="$palette" />
                        @endforeach
                    </div>
                @endif
                <div class="flex flex-wrap justify-center gap-3">
                    @foreach($drill['options'] as $index => $symbol)
                        <button type="button" @click="choose({{ $index }})" :disabled="solved"
                                class="grid size-[72px] place-items-center rounded-2xl border-4 text-3xl font-bold transition"
                                :class="{
                                    'border-kl-success bg-kl-success/10 scale-110': solved && {{ $index }} === answer,
                                    'border-kl-danger bg-kl-danger/10': wrongIndex === {{ $index }},
                                    'border-kl-border/40 bg-kl-surface hover:border-kl-primary': !(solved && {{ $index }} === answer) && wrongIndex !== {{ $index }}
                                }">
                            <x-game-tutorial-picture :symbol="$symbol" :palette="$palette" />
                        </button>
                    @endforeach
                </div>
                <p class="mt-4 h-6 font-semibold" :class="solved ? 'text-kl-success' : 'text-kl-danger'"
                   x-text="solved ? @js($ui['correct']) : (wrongIndex !== null ? @js($ui['wrong']) : '')"></p>
            </div>

            {{-- Step 3: ready --}}
            <div x-show="step === 2">
                <p class="text-xl font-bold text-kl-ink mb-2">{{ $ui['ready_title'] }}</p>
                <p class="text-kl-ink-muted mb-3">{{ $ui['ready_text'] }}</p>
                <p class="flex items-center gap-2 rounded-xl bg-kl-surface-muted px-4 py-3 text-sm text-kl-ink-muted">
                    <img src="{{ asset('assets/images/game/tutorial/lightbulb.webp') }}" alt="" class="size-9 shrink-0 object-contain">
                    {{ $content['tip'] }}
                </p>
            </div>

            <div class="mt-6 flex items-center justify-between gap-3">
                <button type="button" @click="back()" x-show="step > 0" class="px-5 py-3 rounded-xl border border-kl-border-soft text-kl-ink-muted font-semibold hover:bg-kl-table-head">{{ $ui['back'] }}</button>
                <span x-show="step === 0" class="w-1"></span>
                <button type="button" @click="next()" :disabled="step === 1 && !solved"
                        class="ml-auto px-8 py-3 rounded-xl bg-kl-primary text-kl-on-primary font-bold text-lg hover:bg-kl-on-info-container transition disabled:opacity-40 disabled:cursor-not-allowed"
                        x-text="step === 2 ? @js($ui['start']) : @js($ui['next'])"></button>
            </div>
            <button type="button" @click="close()" x-show="step < 2" class="mt-3 text-sm text-kl-ink-muted hover:text-kl-ink">{{ $ui['skip'] }}</button>
        </div>
    </div>
</div>

<script>
if (typeof window.gameTutorial !== 'function') {
// Runs the three steps of the unscored tutorial.
window.gameTutorial = function gameTutorial(game, answer) {
    const key = 'kidlink_tutorial_seen_' + game;
    return {
        open: false, step: 0, solved: false, wrongIndex: null, answer: answer,
        init() {
            let seen = false;
            try { seen = localStorage.getItem(key) === '1'; } catch (e) {}
            if (!seen) this.show();
        },
        show() { this.step = 0; this.solved = false; this.wrongIndex = null; this.open = true; },
        close() {
            if (!this.open) return;
            this.open = false;
            try { localStorage.setItem(key, '1'); } catch (e) {}
        },
        // Checks a response against the same drill data used to render its pictures.
        choose(index) {
            if (this.solved) return;
            if (index === this.answer) { this.solved = true; this.wrongIndex = null; }
            else { this.wrongIndex = index; setTimeout(() => { if (!this.solved) this.wrongIndex = null; }, 700); }
        },
        next() { if (this.step === 2) return this.close(); if (this.step === 1 && !this.solved) return; this.step++; },
        back() { if (this.step > 0) this.step--; },
    };
};
}
</script>
@endif
