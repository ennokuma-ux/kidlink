@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.animals_play_title', ['level' => $level]))

@push('styles')
<style>
    @import url('/css/fonts.css');







    .progress-bar { height: 10px; background: rgb(var(--kl-surface-muted)); border-radius: 6px; overflow: hidden; }
    .progress-fill {
        height: 100%;
        background: rgb(var(--kl-child-topic-border));
        border-radius: 6px;
        transition: width 0.4s ease;
    }



    .arena {
        width: 100%;
    }

    .board {
        background: rgb(var(--kl-surface));
        border: 1px solid rgb(var(--kl-border));
        border-radius: 28px;
        width: min(100%, 560px);
        padding: 32px 16px;
        margin-bottom: 0;
        text-align: center;
    }

    .game-object-icon { display: block; width: 100%; height: 100%; object-fit: contain; }
    .target-image {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 100%;
        min-height: 112px;
        margin: 0 auto 8px;
        animation: popIn 0.4s ease;
    }
    .target-image img {
        width: 112px;
        height: 112px;
        max-width: 100%;
        object-fit: contain;
        object-position: center;
        margin: 0 auto;
    }

    .target-name {
        font-family: 'Fredoka One', cursive;
        font-size: 1.6rem;
        color: rgb(var(--kl-ink));
    }

    @keyframes popIn {
        0% { transform: scale(0.5); opacity: 0; }
        60% { transform: scale(1.1); }
        100% { transform: scale(1); opacity: 1; }
    }

    .tray {
        background: rgb(var(--kl-surface));
        border: 1px solid rgb(var(--kl-border));
        border-radius: 28px;
        margin-top: 1.5rem;
        padding: 20px 16px;
    }

    #trayRow {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        min-height: 90px;
    }

    .option-btn {
        width: 90px;
        height: 90px;
        border-radius: 20px;
        background: rgb(var(--kl-surface));
        border: 2px solid rgb(var(--kl-border));
        box-shadow: 0 6px 16px rgba(139, 92, 246, 0.08);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.2s ease;
        -webkit-user-select: none;
        user-select: none;
        gap: 2px;
    }

    .option-btn:hover {
        transform: scale(1.06);
        border-color: rgb(var(--kl-child-topic-border));
        box-shadow: 0 10px 22px rgba(139, 92, 246, 0.15);
    }

    .option-btn:active {
        transform: scale(0.97);
    }

    .option-btn .opt-image {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        font-size: 32px;
        line-height: 1.2;
    }

    .option-btn .opt-image img {
        width: 40px;
        height: 40px;
        object-fit: contain;
        object-position: center;
    }

    .option-btn .opt-name {
        font-size: 0.65rem;
        font-weight: 700;
        color: rgb(var(--kl-ink));
        line-height: 1;
    }

    .option-btn.correct {
        background: rgb(var(--kl-success-container));
        border-color: rgb(var(--kl-brand-green));
        animation: correctPop 0.4s ease;
    }

    .option-btn.wrong {
        background: rgb(var(--kl-danger-container));
        border-color: rgb(var(--kl-brand-red));
        animation: shake 0.4s ease;
    }

    @keyframes correctPop {
        0% { transform: scale(1); }
        40% { transform: scale(1.15); }
        100% { transform: scale(1); }
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-9px); }
        50% { transform: translateX(9px); }
        75% { transform: translateX(-6px); }
    }

    .celebration {
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        font-size: 3.5rem;
        z-index: 1000;
        pointer-events: none;
        animation: floatUp 1s ease-out forwards;
    }

    @keyframes floatUp {
        0% { opacity: 0; transform: translate(-50%, -30%) scale(0.6); }
        30% { opacity: 1; transform: translate(-50%, -55%) scale(1.15); }
        100% { opacity: 0; transform: translate(-50%, -120%) scale(1); }
    }

    .overlay-card {
        position: fixed;
        inset: 0;
        background: rgba(24, 36, 56, 0.55);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 900;
        backdrop-filter: blur(3px);
    }

    .overlay-card .card {
        background: rgb(var(--kl-surface));
        border-radius: 24px;
        padding: 40px 48px;
        text-align: center;
        max-width: 420px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.25);
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.9); }
        to { opacity: 1; transform: scale(1); }
    }

    .feedback-banner {
        transition: all 0.3s ease;
        font-weight: 700;
    }

    @media (max-width: 640px) {
        .target-image { min-height: 88px; }
        .target-image img { width: 88px; height: 88px; }
        .option-btn .opt-image { width: 40px; height: 40px; }
        .option-btn .opt-image img { width: 36px; height: 36px; }
    }

    .multiplier-badge {
        background: rgb(var(--kl-warning-container));
        color: rgb(var(--kl-on-warning-container));
        border: 2px solid rgb(var(--kl-brand-yellow));
        padding: 4px 10px;
        border-radius: 14px;
        font-size: 0.7rem;
        font-weight: 800;
    }
</style>
@endpush

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="animals" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="animals" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="animals" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-animals space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('game.instructions_animals')" />

        <div class="arena" id="arena">
            <x-child.prompt-card :label="__('child_game.animal_clue')">
                <div class="board">
                    <div id="targetImage" class="target-image"></div>
                    <div id="targetName" class="target-name"></div>
                </div>
            </x-child.prompt-card>
            <div class="tray">
                <div id="trayRow"></div>
            </div>
        </div>

        <p id="feedbackText" class="feedback-banner min-h-6 text-center text-lg font-bold text-kl-ink-muted" role="status">{{ __('game.instructions_animals') }}</p>
        <x-child.stage-details game="animals" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<div id="nextButtonContainer" style="display:none;"></div>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const level = {{ $level }};

    const L = {
        'instructions_animals': @json(__('game.instructions_animals')),
        'animals_correct': @json(__('game.animals_correct')),
        'animals_wrong': @json(__('game.animals_wrong')),
        'round_coming_up': @json(__('game.round_coming_up')),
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
    let playing = false;

    const targetImage = document.getElementById('targetImage');
    const targetName = document.getElementById('targetName');
    const trayRow = document.getElementById('trayRow');
    const feedbackText = document.getElementById('feedbackText');

    function showCelebration(name) {
        if (window.KidLinkFx) KidLinkFx.celebrate(name);
    }

    function setFeedback(message, color) {
        feedbackText.textContent = message;
        feedbackText.style.color = color || '';
    }

    function updateHUD() {
        document.getElementById('scoreDisplay').textContent = score;
        document.getElementById('mistakesDisplay').textContent = mistakes;
        document.getElementById('roundNum').textContent = (currentRound + 1);
        document.getElementById('progressFill').value = currentRound + 1;
    }

    // Shows the current animal picture and the answer options.
    function loadRound(roundIndex) {
        const round = rounds[roundIndex];
        playing = true;

        targetImage.innerHTML = `<img src="${round.targetImage}" alt="" class="game-object-icon">`;
        targetImage.style.animation = 'none';
        void targetImage.offsetWidth;
        targetImage.style.animation = 'popIn 0.4s ease';

        targetName.textContent = round.targetName;

        trayRow.innerHTML = '';
        round.options.forEach((option) => {
            const btn = document.createElement('div');
            btn.className = 'option-btn';
            btn.dataset.type = option.type;
            btn.innerHTML = `
                <span class="opt-image"><img src="${option.image}" alt="" class="game-object-icon"></span>
                <span class="opt-name">${option.name}</span>
            `;
            btn.addEventListener('pointerdown', function (e) {
                e.preventDefault();
                if (!playing || btn.classList.contains('correct') || btn.classList.contains('wrong')) return;
                handleChoice(btn, option);
            });
            trayRow.appendChild(btn);
        });

        updateHUD();
        setFeedback(L.instructions_animals);
    }

    // Checks the selected animal against the prompt.
    function handleChoice(btn, option) {
        playing = false;

        if (option.isMatch) {
            btn.classList.add('correct');
            score++;
            window.KidLinkGame.answer(true);
            setFeedback(L.animals_correct.replace(':name', option.name), 'rgb(var(--kl-success))');
            showCelebration('star');
            updateHUD();
            setTimeout(() => {
                nextRound();
            }, currentRound + 1 >= totalRounds ? 300 : 600);
        } else {
            btn.classList.add('wrong');
            mistakes++;
            window.KidLinkGame.answer(false);
            setFeedback(L.animals_wrong.replace(':name', option.name), 'rgb(var(--kl-danger))');
            updateHUD();
            setTimeout(() => {
                btn.classList.remove('wrong');
                playing = true;
            }, 500);
        }
    }

    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) {
            finishLevel();
            return;
        }
        setFeedback(L.round_coming_up.replace(':number', currentRound + 1), '');
        showCelebration('sparkles');
        setTimeout(() => loadRound(currentRound), 500);
    }

    function finishLevel() {
        playing = false;
        showCelebration('trophy');
        setFeedback(L.level_complete_job, '');

        // The result card shows at once; the score is saved behind it.
        KidLinkGame.finish({ score: score, total: totalRounds, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const round = rounds[currentRound];
        if (!round || !playing) return null;
        const right = Array.from(trayRow.querySelectorAll('.option-btn')).filter(function (btn, i) {
            return round.options[i] && round.options[i].isMatch && !btn.classList.contains('correct');
        });
        if (!right.length) return null;
        return {
            round: currentRound,
            els: right,
            cues: [document.getElementById('targetImage')],
            clues: KidLinkGame.clues('tap', { name: round.targetName }),
        };
    });

    loadRound(0);
</script>
@endpush
