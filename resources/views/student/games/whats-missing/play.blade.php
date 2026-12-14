@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.whats_missing_play_title', ['level' => $level]))
@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="whats-missing" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="whats-missing" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="whats-missing" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-numbers space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('game.instructions_whats_missing')" />

        <div id="arena" class="space-y-6">
            <x-child.prompt-card :label="__('child_game.look_at_sequence')" :caption="__('child_game.missing_prompt')">
                <div id="sequence" class="kl-child-prompt-items"></div>
            </x-child.prompt-card>
            <div id="choices" class="kl-child-answer-grid"></div>
        </div>

        <p id="feedbackText" class="min-h-6 text-center font-bold text-kl-ink-muted" role="status">{{ __('game.instructions_whats_missing') }}</p>
        <x-child.stage-details game="whats-missing" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<template id="child-answer-template">
    <x-child.answer-tile class="choice-btn" :caption="__('child_game.tap_number')" />
</template>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const totalQuestions = {{ $levelData['questions'] }};
    const levelNum = {{ $level }};

    const L = {
        'instructions_whats_missing': @json(__('game.instructions_whats_missing')),
        'missing_found': @json(__('game.missing_found')),
        'missing_try_again': @json(__('game.missing_try_again')),
        'level_complete_whats_missing': @json(__('game.level_complete_whats_missing')),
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
    let playing = false;

    const sequenceEl = document.getElementById('sequence');
    const choicesEl = document.getElementById('choices');
    const feedbackText = document.getElementById('feedbackText');
    const scoreDisplay = document.getElementById('scoreDisplay');
    const mistakesDisplay = document.getElementById('mistakesDisplay');
    const roundNumEl = document.getElementById('roundNum');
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
        scoreDisplay.textContent = score;
        mistakesDisplay.textContent = mistakes;
        roundNumEl.textContent = currentRound + 1;
        progressFill.value = currentRound + 1;
    }

    // Draws the number sequence and the answer tiles for its gap.
    function loadRound(roundIndex) {
        const round = rounds[roundIndex];
        playing = true;

        sequenceEl.innerHTML = '';
        round.sequence.forEach(function (val, i) {
            const box = document.createElement('div');
            box.className = 'number-box' + (val === null ? ' empty' : '');
            box.dataset.index = i;
            if (val !== null) {
                box.textContent = val;
            }
            sequenceEl.appendChild(box);
        });

        choicesEl.innerHTML = '';
        for (const choice of round.choices) {
            const btn = answerTemplate.content.firstElementChild.cloneNode(true);
            btn.querySelector('[data-child-answer-glyph]').textContent = choice;
            btn.addEventListener('click', function () {
                handleChoice(btn, choice, round);
            });
            choicesEl.appendChild(btn);
        }

        updateHUD();
        setFeedback(L.instructions_whats_missing);
    }

    function revealAnswer(round) {
        const emptyBox = sequenceEl.querySelector('.number-box.empty');
        if (emptyBox) {
            emptyBox.classList.remove('empty');
            emptyBox.classList.add('revealed');
            emptyBox.textContent = round.answer;
        }
    }

    function disableChoices() {
        choicesEl.querySelectorAll('.choice-btn').forEach(function (b) {
            b.disabled = true;
        });
    }

    // Checks the selected number and advances on a match.
    function handleChoice(btn, choice, round) {
        if (!playing) return;

        if (choice === round.answer) {
            playing = false;
            btn.classList.add('correct');
            revealAnswer(round);
            score++;
            window.KidLinkGame.answer(true);
            setFeedback(L.missing_found.replace(':number', round.answer), 'rgb(var(--kl-success))');
            showCelebration('star');
            disableChoices();
            setTimeout(function () {
                nextRound();
            }, currentRound + 1 >= totalRounds ? 350 : 900);
        } else {
            btn.classList.add('wrong');
            mistakes++;
            window.KidLinkGame.answer(false);
            setFeedback(L.missing_try_again, 'rgb(var(--kl-danger))');
            setTimeout(function () {
                btn.classList.remove('wrong');
            }, 500);
            updateHUD();
        }
    }

    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) {
            finishLevel();
            return;
        }
        showCelebration('sparkles');
        setTimeout(function () {
            loadRound(currentRound);
        }, 700);
    }

    // Shows the completion feedback and passes the result to the shared game kit.
    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_whats_missing, 'rgb(var(--kl-success))');
        KidLinkGame.finish({ score: score, total: totalQuestions, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const round = rounds[currentRound];
        if (!round || !playing) return null;
        const right = Array.from(choicesEl.querySelectorAll('.choice-btn')).filter(function (btn) {
            return btn.textContent.trim() === String(round.answer) && !btn.disabled;
        });
        if (!right.length) return null;
        const gap = sequenceEl.querySelector('.number-box.empty');
        return {
            round: currentRound,
            els: right,
            cues: gap ? [gap] : [],
            clues: KidLinkGame.clues('tap', { answer: round.answer }),
        };
    });

    loadRound(0);
</script>
@endpush
