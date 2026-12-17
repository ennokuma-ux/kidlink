@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.letters_play_title', ['level' => $level]))
@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="letters" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="letters" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="letters" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-letters space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('letters.instructions')" />

        <div id="arena" class="space-y-6">
            <x-child.prompt-card :label="__('letters.find_small_matches')">
                <div class="kl-child-letter-prompt kl-child-topic-border mx-auto grid place-items-center rounded-3xl border-2 bg-kl-surface text-kl-ink" id="targetSlot">
                    <span class="target-letter" id="targetLetter">A</span>
                </div>
                <p class="target-label text-xl font-bold sm:text-2xl" id="targetLabel">{{ __('letters.find_small_matches') }}</p>
            </x-child.prompt-card>
            <section class="kl-child-card p-4 sm:p-5" data-letter-guide aria-labelledby="letter-guide-title">
                <h2 id="letter-guide-title" class="flex items-center gap-2 text-base font-bold sm:text-lg"><x-icon name="abc" class="size-5" />{{ __('letters.guide_title') }}</h2>
                <p class="mt-1 text-sm text-kl-ink-muted">{{ __('letters.guide_help') }}</p>
                <ol class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('letters.guide_title') }}">
                    @foreach($alphabet as $letter)
                        <li data-guide-letter="{{ $letter }}" aria-current="false"
                            class="flex min-w-14 items-baseline justify-center gap-0.5 rounded-2xl border-2 border-kl-border bg-kl-surface px-3 py-2 text-2xl font-bold text-kl-ink transition aria-[current=true]:scale-110 aria-[current=true]:border-kl-brand-blue aria-[current=true]:bg-kl-info-container">
                            {{ $letter }}<span class="text-lg text-kl-ink-muted">{{ mb_strtolower($letter) }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
            <div id="letterOptions" class="kl-child-answer-grid"></div>
        </div>

        <p id="feedbackText" class="min-h-6 text-center font-bold text-kl-ink-muted" role="status">{{ __('letters.instructions') }}</p>
        <x-child.stage-details game="letters" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<template id="child-answer-template">
    <x-child.answer-tile class="letter-option" chip-class="chip" glyph-class="letter" :caption="__('child_game.tap_to_match')" />
</template>
<div id="nextButtonContainer" hidden></div>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const totalQuestions = {{ $levelData['questions'] }};

    const L = {
        'find_small_x': @json(__('letters.find_small_x')),
        'tap_all_small': @json(__('letters.tap_all_small')),
        'nice_match': @json(__('game.nice_match')),
        'keep_looking': @json(__('game.keep_looking')),
        'round_complete_next': @json(__('game.round_complete_next')),
        'level_complete_job': @json(__('game.level_complete_job')),
        'level_num_complete': @json(__('game.level_num_complete')),
        'score_line': @json(__('game.score_line')),
        'mistakes_line': @json(__('game.mistakes_line')),
        'points_earned': @json(__('game.points_earned')),
        'back_to_map': @json(__('game.back_to_map')),
        'home': @json(__('game.home')),
        'next_level': @json(__('game.next_level')),
        'score_saved': @json(__('game.score_saved')),
    };

    let currentRound = 0;
    let score = {{ $score ?? 0 }};
    let mistakes = {{ $mistakes ?? 0 }};
    let foundThisRound = 0;
    let playing = false;

    const letterOptions = document.getElementById('letterOptions');
    const feedbackText = document.getElementById('feedbackText');
    const progressFill = document.getElementById('progressFill');
    const answerTemplate = document.getElementById('child-answer-template');

    function showCelebration(name) {
        if (window.KidLinkFx) KidLinkFx.celebrate(name);
    }

    // Updates the visible and announced response to a choice.
    function setFeedback(message, color) {
        feedbackText.textContent = message;
        feedbackText.style.color = color || '';
    }

    // Renders the score, mistakes and progress from the current game state.
    function updateHUD() {
        document.getElementById('scoreDisplay').textContent = score;
        document.getElementById('mistakesDisplay').textContent = mistakes;
        document.getElementById('roundNum').textContent = (currentRound + 1);
        progressFill.value = currentRound + 1;
    }

    // Draws the current uppercase prompt and its lowercase answer tiles.
    function loadRound(roundIndex) {
        const round = rounds[roundIndex];
        foundThisRound = 0;
        playing = true;

        document.getElementById('targetLetter').textContent = round.targetUpper;
        document.querySelectorAll('[data-guide-letter]').forEach(item => item.setAttribute('aria-current', item.dataset.guideLetter === round.targetUpper ? 'true' : 'false'));
        document.getElementById('targetLabel').textContent = L.find_small_x.replace(':letter', round.targetLower);

        letterOptions.innerHTML = '';
        for (const opt of round.options) {
            const el = answerTemplate.content.firstElementChild.cloneNode(true);
            el.dataset.isMatch = opt.isMatch ? '1' : '0';
            el.querySelector('[data-child-answer-glyph]').textContent = opt.char.toLowerCase();
            el.addEventListener('click', function () {
                handleClick(this, opt);
            });
            letterOptions.appendChild(el);
        }

        updateHUD();
        setFeedback(L.tap_all_small);
    }

    // Records a letter choice and advances after the configured matches.
    function handleClick(el, opt) {
        if (!playing) return;

        if (el.classList.contains('matched')) return;

        if (opt.isMatch) {
            el.classList.add('matched');
            score++;
            window.KidLinkGame.answer(true);
            foundThisRound++;
            setFeedback(L.nice_match.replace(':letter', opt.char.toLowerCase()), 'rgb(var(--kl-success))');
            showCelebration('star');

            if (foundThisRound >= rounds[currentRound].matchesNeeded) {
                playing = false;
                setTimeout(() => {
                    nextRound();
                }, currentRound + 1 >= totalRounds ? 350 : 900);
            }
        } else {
            window.KidLinkGame.answer(false);
            if (!el.classList.contains('mistaken')) {
                el.classList.add('mistaken');
                mistakes++;
                setFeedback(L.keep_looking, 'rgb(var(--kl-danger))');
            }
            el.classList.remove('wrong-click');
            void el.offsetWidth;
            el.classList.add('wrong-click');
        }

        updateHUD();
    }

    // Advances to the next prompt after the existing celebration pause.
    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) {
            finishLevel();
            return;
        }
        setFeedback(L.round_complete_next.replace(':number', currentRound + 1), 'rgb(var(--kl-primary))');
        showCelebration('sparkles');
        setTimeout(() => loadRound(currentRound), 700);
    }

    // Shows the completion feedback and passes the result to the shared game kit.
    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_job, 'rgb(var(--kl-success))');
        KidLinkGame.finish({ score: score, total: totalQuestions, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const round = rounds[currentRound];
        if (!round || !playing) return null;
        const matches = Array.from(letterOptions.querySelectorAll('.letter-option[data-is-match="1"]:not(.matched)'));
        if (!matches.length) return null;
        return {
            round: currentRound,
            els: matches,
            cues: [document.getElementById('targetSlot')],
            clues: KidLinkGame.clues('tap', { upper: round.targetUpper, lower: round.targetLower }),
        };
    });

    loadRound(0);
</script>
@endpush
