@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.animals_match_play_title', ['level' => $level]))

@push('styles')
<style>
    @import url('/css/fonts.css');









    .match-board {
        width: min(94vw, 640px);
        margin: 0 auto;
    }

    .panel {
        background: rgb(var(--kl-surface));
        border: 1px solid rgb(var(--kl-border));
        border-radius: 24px;
        padding: 18px;
        box-shadow: 0 12px 30px rgba(13, 148, 136, 0.08);
    }

    .targets-panel { margin-bottom: 18px; }

    .zone-label {
        font-size: 0.75rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: rgb(var(--kl-child-topic-ink));
        margin-bottom: 12px;
    }

    .targets-row {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        min-height: 120px;
    }

    .match-target {
        width: 92px;
        height: 96px;
        border-radius: 20px;
        background: linear-gradient(160deg, rgb(var(--kl-surface)) 0%, rgb(var(--kl-child-topic-surface)) 100%);
        border: 3px solid rgb(var(--kl-child-topic-border));
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        transition: transform 0.15s ease, border-color 0.2s ease, background 0.2s ease;
        -webkit-user-select: none;
        user-select: none;
    }

    .game-object-icon { width: 1em; height: 1em; object-fit: contain; vertical-align: middle; }
    .match-target .t-image { font-size: 2.6rem; line-height: 1.1; }
    .match-target .t-name { font-size: 0.62rem; font-weight: 800; color: rgb(var(--kl-child-topic-ink)); line-height: 1; }

    .match-target.matched {
        background: rgb(var(--kl-success-container));
        border-color: rgb(var(--kl-brand-green));
        animation: correctPop 0.4s ease;
    }

    .match-target.mismatch { animation: shake 0.4s ease; }

    .tray-panel { min-height: 140px; }

    .tray-row {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        min-height: 110px;
    }

    .tray-chip {
        width: 80px;
        height: 84px;
        border-radius: 18px;
        background: rgb(var(--kl-surface));
        border: 3px solid rgb(var(--kl-child-topic-border));
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 2px;
        cursor: grab;
        touch-action: none;
        transition: transform 0.15s ease, opacity 0.25s ease, box-shadow 0.15s ease;
        -webkit-user-select: none;
        user-select: none;
        box-shadow: 0 6px 14px rgba(13, 148, 136, 0.12);
    }

    .tray-chip .c-image { font-size: 2.2rem; line-height: 1.1; }
    .tray-chip .c-name { font-size: 0.58rem; font-weight: 800; color: rgb(var(--kl-child-topic-ink)); line-height: 1; }

    .tray-chip:hover { transform: scale(1.06); }

    .tray-chip.dragging {
        position: fixed;
        margin: 0;
        z-index: 999;
        pointer-events: none;
        box-shadow: 0 16px 34px rgba(13, 148, 136, 0.35);
        transform: scale(1.12);
        opacity: 0.95;
    }

    .tray-chip.matched {
        opacity: 0;
        pointer-events: none;
    }

    .tray-chip.header-hot .grip {
        background: rgb(var(--kl-warning-container));
    }

    @keyframes correctPop {
        0% { transform: scale(1); }
        40% { transform: scale(1.12); }
        100% { transform: scale(1); }
    }

    @keyframes shake {
        0%, 100% { transform: translateX(0); }
        25% { transform: translateX(-8px); }
        50% { transform: translateX(8px); }
        75% { transform: translateX(-5px); }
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
</style>
@endpush

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="animals-match" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="animals-match" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="animals-match" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-animals space-y-6">
        <section class="kl-child-card kl-child-tint kl-child-topic-border flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap sm:px-6" data-child-match-call>
            <x-mascot :size="52" circle state="happy" class="kl-child-avatar kl-child-topic-border" aria-hidden="true" />
            <p class="min-w-0 flex-1 text-lg font-bold">{{ __('game.instructions_animals_match') }}</p>
            <div class="grid basis-full gap-2 sm:basis-48">
                <span class="kl-child-pill bg-kl-surface text-kl-ink" aria-live="polite">{{ __('game.animals_match_pairs') }} <span id="pairsNum">0</span> / <span id="pairsTotal">{{ $totalPairs }}</span></span>
                <progress id="progressFill" class="kl-child-progress" value="0" max="{{ $totalPairs }}" aria-label="{{ __('child_game.round_progress') }}"></progress>
            </div>
        </section>

        <div class="match-board" id="arena">
            <div class="panel targets-panel">
                <p class="zone-label">{{ __('game.animals_match_targets') }}</p>
                <div class="targets-row" id="targetsRow"></div>
            </div>
            <div class="panel tray-panel">
                <p class="zone-label">{{ __('game.animals_match_tray') }}</p>
                <div class="tray-row" id="trayRow"></div>
            </div>
        </div>

        <p id="feedbackText" class="feedback-banner min-h-6 text-center text-lg font-bold text-kl-ink-muted" role="status">{{ __('game.instructions_animals_match') }}</p>
        <x-child.stage-details game="animals-match" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<div id="nextButtonContainer" style="display:none;"></div>
@endsection

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalPairs = {{ $totalPairs }};
    const level = {{ $level }};

    const L = {
        'instructions_animals_match': @json(__('game.instructions_animals_match')),
        'animals_match_correct': @json(__('game.animals_match_correct')),
        'animals_match_wrong': @json(__('game.animals_match_wrong')),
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

    let matched = 0;
    let currentRound = 0;
    let mistakes = 0;
    let grabbed = null;
    let grabOffsetX = 0;
    let grabOffsetY = 0;
    const startTime = Date.now();

    const targetsRow = document.getElementById('targetsRow');
    const trayRow = document.getElementById('trayRow');
    const feedbackText = document.getElementById('feedbackText');

    const pairsNum = document.getElementById('pairsNum');
    const scoreDisplay = document.getElementById('scoreDisplay');
    const mistakesDisplay = document.getElementById('mistakesDisplay');

    function showCelebration(name) {
        if (window.KidLinkFx) KidLinkFx.celebrate(name);
    }

    function setFeedback(message, color) {
        feedbackText.textContent = message;
        feedbackText.style.color = color || '';
    }

    function updateHUD() {
        pairsNum.textContent = matched;
        document.getElementById('progressFill').value = matched;
        scoreDisplay.textContent = matched;
        mistakesDisplay.textContent = mistakes;
    }

    // Renders a tray piece with its animal picture and name.
    function chipHtml(animal) {
        return `
            <span class="c-image"><img src="${animal.image}" alt="" class="game-object-icon"></span>
            <span class="c-name">${animal.name}</span>`;
    }

    // Draws the next tray and target board while keeping the stage tally.
    function spawnBoard() {
        targetsRow.replaceChildren();
        trayRow.replaceChildren();
        const { targets, tray } = rounds[currentRound];
        targets.forEach((target) => {
            const el = document.createElement('div');
            el.className = 'match-target';
            el.dataset.pair = target.pair;
            el.innerHTML = `
                <span class="t-image"><img src="${target.image}" alt="" class="game-object-icon"></span>
                <span class="t-name">${target.name}</span>`;
            targetsRow.appendChild(el);
        });

        tray.forEach((animal, index) => {
            const el = document.createElement('div');
            el.className = 'tray-chip';
            el.dataset.pair = animal.pair;
            el.dataset.slot = index;
            el.innerHTML = chipHtml(animal);
            el.addEventListener('pointerdown', (e) => startGrab(e, el));
            trayRow.appendChild(el);
        });
    }

    function startGrab(e, chip) {
        if (chip.classList.contains('matched')) return;
        e.preventDefault();

        grabbed = chip;
        const rect = chip.getBoundingClientRect();
        grabOffsetX = e.clientX - rect.left;
        grabOffsetY = e.clientY - rect.top;

        chip.style.left = rect.left + 'px';
        chip.style.top = rect.top + 'px';
        chip.classList.add('dragging');
        document.body.style.touchAction = 'none';
    }

    window.addEventListener('pointermove', (e) => {
        if (!grabbed) return;
        grabbed.style.left = (e.clientX - grabOffsetX) + 'px';
        grabbed.style.top = (e.clientY - grabOffsetY) + 'px';
    });

    // Checks a dropped chip and advances after the last pair on each board.
    window.addEventListener('pointerup', (e) => {
        if (!grabbed) return;

        const chip = grabbed;
        grabbed = null;
        document.body.style.touchAction = '';

        const hit = document.elementFromPoint(e.clientX, e.clientY);
        const target = hit ? hit.closest('.match-target') : null;
        const name = chip.querySelector('.c-name').textContent;

        const matchFound = target && target.dataset.pair === chip.dataset.pair;

        if (matchFound) {
            chip.classList.remove('dragging');
            chip.classList.add('matched');
            target.classList.add('matched');
            matched++;
            window.KidLinkGame.answer(true);
            updateHUD();
            setFeedback(L.animals_match_correct.replace(':name', name), 'rgb(var(--kl-success))');
            showCelebration('star');

            if (matched === totalPairs) {
                setTimeout(finishLevel, KidLinkGame.config.final_answer_pause_ms);
            } else if (matched % rounds[currentRound].targets.length === 0) {
                currentRound++;
                spawnBoard();
            }
            return;
        }

        mistakes++;
        window.KidLinkGame.answer(false);
        updateHUD();
        setFeedback(L.animals_match_wrong.replace(':name', name), 'rgb(var(--kl-danger))');

        if (target) {
            target.classList.add('mismatch');
            setTimeout(() => target.classList.remove('mismatch'), 500);
        }

        chip.classList.add('mismatch');
        setTimeout(() => {
            chip.classList.remove('dragging', 'mismatch');
            chip.style.left = '';
            chip.style.top = '';
        }, 350);
    });

    function finishLevel() {
        setFeedback(L.level_complete_job, 'rgb(var(--kl-success))');
        showCelebration('trophy');

        // The result card shows at once; the score is saved behind it.
        KidLinkGame.finish({ score: matched, total: totalPairs, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        if (grabbed) return null;
        const chip = trayRow.querySelector('.tray-chip:not(.matched)');
        if (!chip) return null;
        const twin = Array.from(targetsRow.querySelectorAll('.match-target:not(.matched)')).find(function (t) {
            return t.dataset.pair === chip.dataset.pair;
        });
        if (!twin) return null;
        return { round: matched, els: [chip, twin], clues: KidLinkGame.clues('drag') };
    });

    spawnBoard();
    updateHUD();
</script>
@endpush
