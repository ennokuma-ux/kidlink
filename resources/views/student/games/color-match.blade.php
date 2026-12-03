@extends('layouts.app')

@php
    $twins = $game === 'color-vision';
    $accent = $twins ? '#a21caf' : '#ff595e';
    $title = __($twins ? 'game.color_vision_name' : 'game.colors_name');
    $instructions = __($twins ? 'game.instructions_color_vision' : 'game.instructions_colors');
@endphp

@section('title', $title.' - '.$levelData['title'])

@push('styles')
<style>
    @import url('/css/fonts.css');

    * { font-family: 'Nunito', sans-serif; }
    h1, h2, h3, h4 { font-family: 'Fredoka One', cursive; }

    .game-bg {
        background: linear-gradient(135deg, #fff8f0 0%, #ffe9ea 25%, #fff1f1 50%, #ffe9ea 75%, #fff8f0 100%);
        min-height: 100vh;
    }

    .btn-secondary {
        background: white;
        color: #5f6873;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 700;
        border: 1px solid #f1e7cc;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-secondary:hover {
        border-color: #ff595e;
        color: #ff595e;
        background: #fff1f1;
    }

    .round-badge {
        background: #fff1f1;
        color: #e8454a;
        border: 2px solid #ffc9cb;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 800;
    }

    .score-display {
        font-family: 'Fredoka One', cursive;
        font-size: 2rem;
        color: #182438;
    }

    .arena {
        width: min(94vw, 520px);
        margin: 0 auto;
    }

    .board {
        background: white;
        border: 2px solid #ffe9ea;
        border-radius: 28px;
        padding: 22px;
        box-shadow: 0 12px 30px rgba(236, 72, 153, 0.08);
        margin-bottom: 22px;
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
        border: 3px solid rgba(0, 0, 0, 0.12);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.16);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 4px;
        font-family: 'Fredoka One', cursive;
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
        width: clamp(42px, 13vw, 62px);
        aspect-ratio: 1 / 1;
        border-radius: 50%;
        border: 3px solid rgba(0, 0, 0, 0.28);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.1);
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.2s ease;
        -webkit-user-select: none;
        user-select: none;
        touch-action: manipulation;
    }

    .circle:hover {
        transform: translate(var(--circle-shift), var(--circle-shift)) scale(1.1);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.16);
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

    /* Right and wrong are marked with a glyph and a neutral double ring, never
       with red/green alone. */
    .circle.found {
        border-color: #111827;
        box-shadow: 0 0 0 3px #ffffff, 0 0 0 6px #111827;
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
        border: 2px solid white;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 900;
        color: white;
    }

    .circle.found::after { content: '\2713'; background: #111827; }
    .circle.wrong::after  { content: '\2718'; background: #7f1d1d; }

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
        border-color: #111827;
    }

    @keyframes shake {
        0%, 100% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(0); }
        25% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(-8px); }
        50% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(8px); }
        75% { transform: translate(var(--circle-shift), var(--circle-shift)) translateX(-5px); }
    }

    .found-badge {
        background: #f4fae6;
        color: #6fa51c;
        border: 2px solid #bbf7d0;
        padding: 5px 14px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 800;
    }

    .feedback-banner {
        transition: all 0.3s ease;
        font-weight: 700;
    }
</style>
@endpush

@section('content')
{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" :game="$game" />
@if($practice)<span id="scoreDisplay" hidden>0</span><span id="mistakesDisplay" hidden>0</span>@endif

<div class="game-bg p-4 md:p-8">
    <div class="mx-auto max-w-4xl">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold text-[#182438]" style="font-family: 'Fredoka One', cursive;">{{ $twins ? $title : $levelData['title'] }}</h1>
                <p class="text-sm text-[#5f6873] mt-1">@if(!$practice){{ __('game.level_of_total', ['level' => $level, 'total' => $totalLevels]) }} &middot; @endif{{ $levelData['description'] }}</p>
                @unless($practice)<x-game-stage-help :game="$game" />@endunless
            </div>
            <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                <x-game-kit :game="$game" :level="$level" :settings="$settings" :total-levels="$totalLevels" :accent="$accent" />
                <a href="{{ route('student.games.'.$game.'.stage-select') }}" class="btn-secondary">
                    <svg class="w-5 h-5 inline -mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    {{ __('game.back_to_map') }}
                </a>
            </div>
        </div>

<div class="flex flex-wrap items-center justify-center gap-3 mb-6">
            <span class="round-badge">{{ __('game.round') }} <span id="roundNum">1</span> / <span id="roundTotal">{{ $totalRounds }}</span></span>
            <span class="found-badge">{{ __('game.found') }} <span id="foundNum">0</span> {{ __('game.of') }} <span id="foundTotal">0</span></span>
            @unless($practice)
            <div class="bg-white rounded-xl shadow-sm px-5 py-2 border border-[#ffe9ea] flex items-center gap-2">
                <span class="text-[#5f6873] font-semibold text-sm">{{ __('game.score_label') }}</span>
                <span class="score-display" id="scoreDisplay">{{ $score ?? 0 }}</span>
                <span class="text-[#5f6873] font-medium text-sm">/ {{ $levelData['questions'] }}</span>
            </div>
            <span class="inline-flex items-center gap-1.5 bg-white rounded-xl shadow-sm px-5 py-2 border border-[#ffe9ea]">
                <span class="w-2.5 h-2.5 rounded-full bg-[#ff595e]"></span>
                <span class="text-[#5f6873] font-semibold text-sm">{{ __('game.mistakes_label') }}</span>
                <span class="font-bold text-[#182438] text-sm" id="mistakesDisplay">{{ $mistakes ?? 0 }}</span>
            </span>
            @endunless
            <x-color-prompt />
        </div>

        <div class="arena" id="arena">
            <div @class(['board', 'twins-board' => $twins])>
                <div class="board-stage" id="boardStage">
                    <div class="target-square" id="targetSquare" role="img"></div>
                    <div id="answerChoices" @class(['twins-options' => $twins, 'paired-circles' => !$twins])></div>
                </div>
            </div>
        </div>

        <div class="text-center mt-6 min-h-[44px]">
            <p id="feedbackText" role="status" class="feedback-banner text-lg text-[#5f6873]">{{ $instructions }}</p>
        </div>
    </div>
</div>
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
        feedbackText.style.color = color || '#5f6873';
    }

    // Refreshes progress and score after an answer or round change.
    function updateHUD() {
        document.getElementById('scoreDisplay').textContent = score;
        document.getElementById('mistakesDisplay').textContent = mistakes;
        document.getElementById('roundNum').textContent = currentRound + 1;
        document.getElementById('foundNum').textContent = found;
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
        setFeedback(L.instructions_colors, '#5f6873');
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
            window.KidLinkAudio?.correct();
            showCelebration('target');

            if (found >= rounds[currentRound].matchesNeeded) {
                playing = false;
                setFeedback(L.found_all, '#8ac926');
                // Gives the child time to see the answer before advancing.
                setTimeout(() => nextRound(), currentRound + 1 >= totalRounds ? 350 : 1000);
            } else {
                const left = rounds[currentRound].matchesNeeded - found;
                setFeedback(L.more_to_find.replace(':count', left), '#8ac926');
            }
        } else {
            el.classList.add('wrong');
            mistakes++;
            window.KidLinkAudio?.wrong();
            setFeedback(L.wrong_keep_looking, '#ff595e');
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
        setFeedback(L.level_complete_colors, '#e8454a');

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
