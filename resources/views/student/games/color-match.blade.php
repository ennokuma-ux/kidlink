@extends('layouts.app')

@php
    $twins = $game === 'color-vision';
    $title = __($twins ? 'game.color_vision_name' : 'game.colors_name');
    $instructions = __($twins ? 'game.instructions_color_vision' : 'game.instructions_colors');
@endphp

@section('title', $title.' - '.$levelData['title'])

@push('styles')
<style>





    .arena {
        width: 100%;
    }

    .board {
        width: min(100%, 520px);
        border: 1px solid rgb(var(--kl-border));
        border-radius: 1.5rem;
        background: rgb(var(--kl-surface));
        padding: 22px;
    }

    /* The square the circles are matched against. */
    .target-square {
        position: absolute;
        left: 50%;
        top: 50%;
        transform: translate(-50%, -50%);
        width: clamp(76px, 24vw, 116px);
        aspect-ratio: 1 / 1;
        border-radius: 10px;
        border: 3px solid rgb(var(--kl-ink) / 0.12);
        box-shadow: 0 8px 24px rgb(var(--kl-ink) / 0.16);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4px;
        font-family: 'Inter', system-ui, sans-serif;
        font-size: clamp(0.8rem, 3.2vw, 1.05rem);
        line-height: 1.15;
        overflow: hidden;
    }

    .board-stage {
        position: relative;
        width: 100%;
        aspect-ratio: 1 / 1;
    }

    .circle {
        --circle-shift: -50%;
        position: absolute;
        transform: translate(var(--circle-shift), var(--circle-shift));
        display: grid;
        place-items: center;
        padding: 2px;
        width: 96px;
        aspect-ratio: 1 / 1;
        border-radius: 50%;
        border: 3px solid rgb(var(--kl-ink) / 0.28);
        box-shadow: 0 6px 16px rgb(var(--kl-ink) / 0.1);
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.2s ease;
        -webkit-user-select: none;
        user-select: none;
        touch-action: manipulation;
    }

    .circle:hover {
        transform: translate(var(--circle-shift), var(--circle-shift)) scale(1.1);
        box-shadow: 0 10px 22px rgb(var(--kl-ink) / 0.16);
    }

    .circle:active {
        transform: translate(var(--circle-shift), var(--circle-shift)) scale(0.95);
    }


    .twins-board .board-stage {
        display: grid;
        justify-items: center;
        gap: 1rem;
        aspect-ratio: auto;
    }

    .twins-board .target-square {
        position: static;
        transform: none;
        border-radius: 50%;
    }

    .twins-board .circle {
        --circle-shift: 0%;
        position: relative;
    }

    .twins-options {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.75rem;
    }

    .paired-circles {
        display: contents;
    }

    @media (max-width: 767px) {
        .board-stage {
            display: grid;
            justify-items: center;
            gap: 1rem;
            aspect-ratio: auto;
        }

        .target-square {
            position: static;
            transform: none;
        }

        .paired-circles {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: .75rem;
        }

        .circle {
            --circle-shift: 0%;
            position: static;
        }
    }

    /* Right and wrong are marked with a glyph and a neutral double ring, never
       with red/green alone. */
    .circle.found {
        border-color: rgb(var(--kl-ink));
        box-shadow: 0 0 0 3px rgb(var(--kl-surface)), 0 0 0 6px rgb(var(--kl-ink));
    }

    .circle.found::after,
    .circle.wrong::after {
        content: '';
        position: absolute;
        right: -7px;
        top: -7px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: 2px solid rgb(var(--kl-surface));
        box-shadow: 0 2px 6px rgb(var(--kl-ink) / 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 900;
        color: rgb(var(--kl-surface));
    }

    .circle.found::after { content: '\2713'; background: rgb(var(--kl-ink)); }
    .circle.wrong::after  { content: '\2718'; background: rgb(var(--kl-on-danger-container)); }

    .circle.correct {
        animation: popIn 0.3s ease;
    }

    @keyframes popIn {
        0% { transform: translate(var(--circle-shift), var(--circle-shift)) scale(0.9); }
        50% { transform: translate(var(--circle-shift), var(--circle-shift)) scale(1.15); }
        100% { transform: translate(var(--circle-shift), var(--circle-shift)) scale(1); }
    }

    .circle.wrong {
        animation: shake 0.4s ease;
        border-color: rgb(var(--kl-ink));
    }

    @keyframes shake {
        0%, 100% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(0); }
        25% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(-8px); }
        50% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(8px); }
        75% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(-5px); }
    }


    .feedback-banner {
        transition: all 0.3s ease;
        font-weight: 700;
    }
</style>
@endpush

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header :game="$game" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit :game="$game" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" :game="$game" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-colors space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="$instructions" />

        <div class="flex flex-wrap items-center justify-center gap-3">
            <span class="kl-child-pill kl-child-tint">{{ __('game.found') }} <span id="foundNum">0</span> {{ __('game.of') }} <span id="foundTotal">0</span></span>
            <x-color-prompt />
        </div>

        <div class="arena" id="arena">
            <x-child.prompt-card :label="__('child_game.find_this_color')">
                <div @class(['board', 'twins-board' => $twins])>
                    <div class="board-stage" id="boardStage">
                        <div class="target-square" id="targetSquare" role="img"></div>
                        <div id="answerChoices" @class(['twins-options' => $twins, 'paired-circles' => !$twins])></div>
                    </div>
                </div>
            </x-child.prompt-card>
        </div>

        <p id="feedbackText" role="status" class="feedback-banner min-h-6 text-center text-lg font-bold text-kl-ink-muted">{{ $instructions }}</p>
        <x-child.stage-details :game="$game" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const totalQuestions = {{ $levelData['questions'] }};

    const L = {
        'instructions_colors': @json($instructions),
        'found_all': @json(__('game.found_all')),
        'more_to_find': @json(__('game.more_to_find')),
        'wrong_keep_looking': @json(__('game.wrong_keep_looking')),
        'level_complete_colors': @json(__($twins ? 'game.level_complete_color_vision' : 'game.level_complete_colors')),
    };

    let currentRound = 0;
    let score = {{ $score ?? 0 }};
    let mistakes = {{ $mistakes ?? 0 }};
    let found = 0;
    let playing = false;

    const boardStage = document.getElementById('boardStage');
    const targetSquare = document.getElementById('targetSquare');
    const feedbackText = document.getElementById('feedbackText');
    const answerChoices = document.getElementById('answerChoices');
    const twins = @json($twins);

    // Celebrates a match with the shared game effect.
    function showCelebration(name) {
        if (window.KidLinkFx) KidLinkFx.celebrate(name);
    }

    // Displays the latest instruction or answer feedback.
    function setFeedback(message, color) {
        feedbackText.textContent = message;
        feedbackText.style.color = color || '';
    }

    // Refreshes progress and score after an answer or round change.
    function updateHUD() {
        document.getElementById('scoreDisplay').textContent = score;
        document.getElementById('mistakesDisplay').textContent = mistakes;
        document.getElementById('roundNum').textContent = currentRound + 1;
        document.getElementById('foundNum').textContent = found;
        document.getElementById('progressFill').value = currentRound + 1;
    }

    // Draws the target and answer circles for the next round.
    function loadRound(roundIndex) {
        const round = rounds[roundIndex];
        playing = true;
        found = 0;

        targetSquare.replaceChildren();
        targetSquare.style.backgroundColor = round.targetHex;
        KidLinkColors.decorate(targetSquare, round.targetSwatch);
        KidLinkColors.setPrompt(round.targetSwatch);
        document.getElementById('foundTotal').textContent = round.matchesNeeded;
        answerChoices.replaceChildren();

        // Adds one native answer button and places it on the matching board.
        round.circles.forEach((circle, index) => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'circle kl-focus';
            el.style.backgroundColor = circle.hex;
            KidLinkColors.decorate(el, circle);

            if (!twins) {
                const angle = (2 * Math.PI * index / round.circles.length) - (Math.PI / 2);
                el.style.left = (50 + 34 * Math.cos(angle)) + '%';
                el.style.top = (50 + 34 * Math.sin(angle)) + '%';
            }

            // Checks the chosen circle on pointer or keyboard activation.
            el.addEventListener('click', () => handleTap(el, circle));
            answerChoices.appendChild(el);
        });

        updateHUD();
        setFeedback(L.instructions_colors);
    }

    // Checks a circle against the target and counts each answer the same way in either game.
    function handleTap(el, circle) {
        if (!playing) return;
        if (el.classList.contains('found')) return;

        if (circle.isMatch) {
            el.classList.add('found');
            el.classList.add('correct');
            found++;
            score++;
            window.KidLinkGame.answer(true);
            showCelebration('target');

            if (found >= rounds[currentRound].matchesNeeded) {
                playing = false;
                setFeedback(L.found_all, 'rgb(var(--kl-success))');
                // Gives the child time to see the answer before advancing.
                setTimeout(() => nextRound(), currentRound + 1 >= totalRounds ? 350 : 1000);
            } else {
                const left = rounds[currentRound].matchesNeeded - found;
                setFeedback(L.more_to_find.replace(':count', left), 'rgb(var(--kl-success))');
            }
        } else {
            el.classList.add('wrong');
            mistakes++;
            window.KidLinkGame.answer(false);
            setFeedback(L.wrong_keep_looking, 'rgb(var(--kl-danger))');
            // Clears the retry animation before the child tries again.
            setTimeout(() => el.classList.remove('wrong'), 400);
        }
        updateHUD();
    }

    // Advances to the next round or opens the result card.
    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) {
            finishLevel();
            return;
        }
        showCelebration('color-palette');
        // Allows the transition effect to clear before drawing again.
        setTimeout(() => loadRound(currentRound), 300);
    }

    // Sends the final answer counts to the shared completion flow.
    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_colors, 'rgb(var(--kl-success))');

        KidLinkGame.finish({ score: score, total: totalQuestions, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const round = rounds[currentRound];
        if (!round || !playing) return null;
        // Keeps only matching circles that are still available.
        const matches = Array.from(boardStage.querySelectorAll('.circle')).filter(function (el, i) {
            return round.circles[i] && round.circles[i].isMatch && !el.classList.contains('found');
        });
        if (!matches.length) return null;
        return {
            round: currentRound,
            els: matches,
            cues: [targetSquare],
            clues: KidLinkGame.clues('tap', { name: round.targetName }),
        };
    });

    loadRound(0);
</script>
@endpush
