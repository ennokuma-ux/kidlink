@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.numbers_play_title', ['level' => $level]))
@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="numbers" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="numbers" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="numbers" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-numbers space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('game.instructions_numbers')" />

        <div id="arena" class="space-y-6">
            <x-child.prompt-card :caption="__('game.tap_correct_number')">
                <x-slot:label><span class="question-text" id="questionText">{{ __('game.how_many') }}</span></x-slot:label>
                <div class="objects-grid kl-child-prompt-items" id="objectsGrid"></div>
            </x-child.prompt-card>
            <div id="trayRow" class="kl-child-answer-grid"></div>
        </div>

        <p id="feedbackText" class="min-h-6 text-center font-bold text-kl-ink-muted" role="status">{{ __('game.instructions_numbers') }}</p>
        <x-child.stage-details game="numbers" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<template id="child-answer-template">
    <x-child.answer-tile class="tray-item" :caption="__('child_game.tap_number')" />
</template>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const levelNum = {{ $level }};

    const L = {
        'how_many_x': @json(__('game.how_many_x')),
        'count_then_tap': @json(__('game.count_then_tap')),
        'correct_count': @json(__('game.correct_count')),
        'great_counting': @json(__('game.great_counting')),
        'not_quite': @json(__('game.not_quite')),
        'level_complete_numbers': @json(__('game.level_complete_numbers')),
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
    let counted = 0;

    const questionText = document.getElementById('questionText');
    const objectsGrid = document.getElementById('objectsGrid');
    const trayRow = document.getElementById('trayRow');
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

    // Animates the same picture the child just counted.
    function fruitBurst(el, picture) {
        var rect = el.getBoundingClientRect();
        if (window.KidLinkFx) KidLinkFx.burst(el, 12);
        var bigPop = document.createElement('span');
        bigPop.className = 'fruit-pop';
        bigPop.innerHTML = `<img src="${picture}" alt="" class="game-object-icon">`;
        bigPop.style.fontSize = '2.5rem';
        bigPop.style.left = (rect.left + rect.width / 2) + 'px';
        bigPop.style.top = (rect.top + rect.height / 2) + 'px';
        document.body.appendChild(bigPop);
        setTimeout(function() { bigPop.remove(); }, 700);
    }

    // Draws the countable objects and number tiles for the current prompt.
    function loadRound(roundIndex) {
        var round = rounds[roundIndex];
        playing = true;
        counted = 0;

        questionText.textContent = L.how_many_x.replace(':name', round.name);

        objectsGrid.innerHTML = '';
        for (var i = 0; i < round.target; i++) {
            var el = document.createElement('span');
            el.className = 'object-item';
            el.innerHTML = `<img src="${round.icon}" alt="" class="game-object-icon">`;
            el.style.animationDelay = (i * 0.08) + 's';
            el.dataset.index = i;
            el.addEventListener('pointerdown', function(e) {
                e.preventDefault();
                if (!playing) return;
                if (this.classList.contains('counted')) return;
                this.classList.add('counted');
                counted++;
                fruitBurst(this, round.icon);
            });
            objectsGrid.appendChild(el);
        }

        trayRow.innerHTML = '';
        for (const num of round.options) {
            const tile = answerTemplate.content.firstElementChild.cloneNode(true);
            tile.querySelector('[data-child-answer-glyph]').textContent = num;
            tile.dataset.num = num;
            tile.addEventListener('pointerdown', (event) => handleTap(event, tile, num, round));
            tile.addEventListener('click', (event) => {
                if (event.detail === 0) handleTap(event, tile, num, round);
            });
            trayRow.appendChild(tile);
        }

        updateHUD();
        setFeedback(L.count_then_tap);
    }

    // Checks the selected number against the counted objects.
    function handleTap(e, el, num, round) {
        if (!playing) return;
        if (el.classList.contains('correct')) return;

        e.preventDefault();

        if (num === round.target) {
            playing = false;
            el.classList.add('correct');
            score++;
            window.KidLinkGame.answer(true);
            setFeedback(L.correct_count.replace(':count', num).replace(':name', round.name), 'rgb(var(--kl-success))');
            showCelebration('star');

            setTimeout(function() {
                currentRound++;
                if (currentRound >= totalRounds) {
                    finishLevel();
                } else {
                    setFeedback(L.great_counting, 'rgb(var(--kl-success))');
                    showCelebration('star');
                    setTimeout(function() { loadRound(currentRound); }, 700);
                }
            }, currentRound + 1 >= totalRounds ? 300 : 600);
        } else {
            el.classList.add('wrong');
            mistakes++;
            window.KidLinkGame.answer(false);
            setFeedback(L.not_quite, 'rgb(var(--kl-danger))');
            setTimeout(function() { el.classList.remove('wrong'); }, 500);
        }

        updateHUD();
    }

    // Shows the completion feedback and passes the result to the shared game kit.
    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_numbers, 'rgb(var(--kl-success))');
        KidLinkGame.finish({ score: score, total: totalRounds, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const round = rounds[currentRound];
        if (!round || !playing) return null;
        const left = Array.from(objectsGrid.querySelectorAll('.object-item:not(.counted)'));
        if (left.length) {
            return { round: currentRound + ':count', els: left, clues: KidLinkGame.clues('count', { name: round.name }) };
        }
        const answer = Array.from(trayRow.querySelectorAll('.tray-item')).filter(function (t) {
            return Number(t.dataset.num) === round.target && !t.classList.contains('correct');
        });
        if (!answer.length) return null;
        return { round: currentRound + ':answer', els: answer, clues: KidLinkGame.clues('answer', { answer: round.target }) };
    });

    loadRound(0);
</script>
@endpush
