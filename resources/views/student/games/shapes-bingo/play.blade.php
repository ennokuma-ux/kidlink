@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.shapes_bingo_play_title', ['level' => $level]))

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Asset::v('css/games/shapes-bingo.css') }}">
@endpush

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="shapes-bingo" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="shapes-bingo" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="shapes-bingo" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-shapes space-y-6">
        <section class="kl-child-card kl-child-tint kl-child-topic-border flex flex-wrap items-center gap-4 p-4 sm:flex-nowrap sm:px-6" data-child-bingo-call>
            <x-mascot :size="52" circle state="happy" class="kl-child-avatar kl-child-topic-border" aria-hidden="true" />
            <div class="caller-shape-wrap">
                <span id="callerShape" class="caller-shape" role="img" aria-label="{{ $calls[0]['name'] ?? '' }}" style="--caller-img: url('{{ $calls[0]['image'] ?? '' }}'); --caller-color: {{ $calls[0]['color'] }}; --shape-scale: {{ $calls[0]['scale'] }};"></span>
            </div>
            <div class="caller-text min-w-0 flex-1">
                <p class="text-sm font-semibold">{{ __('game.shapes_bingo_caller') }}</p>
                <div class="caller-name" id="callerName">{{ $calls[0]['name'] ?? '' }}</div>
                <div class="caller-find" id="callerFind">{{ __('game.shapes_bingo_find', ['name' => $calls[0]['name'] ?? '']) }}</div>
            </div>
            <div class="grid basis-full gap-2 sm:basis-48">
                <span class="kl-child-pill bg-kl-surface text-kl-ink" aria-live="polite">{{ __('game.shapes_bingo_cards') }} <span id="coveredNum">0</span> / <span id="coveredTotal">{{ $totalCells }}</span></span>
                <progress id="progressFill" class="kl-child-progress" value="0" max="{{ $totalCells }}" aria-label="{{ __('child_game.round_progress') }}"></progress>
            </div>
        </section>

        <div id="arena" class="kl-child-card mx-auto max-w-xl p-4 sm:p-6">
            <p class="zone-label">{{ __('game.shapes_bingo_card') }}</p>
            <div class="board-grid" id="boardGrid" style="grid-template-columns: repeat({{ $columns }}, minmax(96px, 1fr));"></div>
        </div>

        <p id="feedbackText" class="feedback-banner min-h-6 text-center text-lg font-bold text-kl-ink-muted" role="status">{{ __('game.instructions_shapes_bingo') }}</p>
        <x-child.stage-details game="shapes-bingo" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<div id="nextButtonContainer" style="display:none;"></div>
@endsection

@push('scripts')
<script>
    const cells = @json($cells);
    const calls = @json($calls);
    const totalCells = {{ $totalCells }};
    const level = {{ $level }};

    const L = {
        'find': @json(__('game.shapes_bingo_find')),
        'correct': @json(__('game.shapes_bingo_correct')),
        'wrong': @json(__('game.shapes_bingo_wrong')),
        'bingo': @json(__('game.shapes_bingo_complete')),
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

    let callIndex = 0;
    let covered = 0;
    let mistakes = 0;
    const startTime = Date.now();

    const boardGrid = document.getElementById('boardGrid');
    const callerShape = document.getElementById('callerShape');
    const callerName = document.getElementById('callerName');
    const callerFind = document.getElementById('callerFind');
    const feedbackText = document.getElementById('feedbackText');

    const coveredNum = document.getElementById('coveredNum');
    const coveredTotal = document.getElementById('coveredTotal');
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
        coveredNum.textContent = covered;
        document.getElementById('progressFill').value = covered;
        scoreDisplay.textContent = covered;
        mistakesDisplay.textContent = mistakes;
    }

    // Shows the next called shape with its configured profile.
    function renderCaller() {
        if (callIndex >= calls.length) {
            callerName.textContent = L.bingo;
            callerFind.textContent = '';
            return;
        }
        const call = calls[callIndex];
        callerShape.style.setProperty('--caller-img', `url("${call.image}")`);
        callerShape.style.setProperty('--caller-color', call.color);
        callerShape.style.setProperty('--shape-scale', call.scale);
        callerShape.setAttribute('aria-label', call.name);
        callerName.textContent = call.name;
        callerFind.textContent = L.find.replace(':name', call.name);
        setFeedback(L.find.replace(':name', call.name), '');
    }

    // Draws the board's shape cells at their configured profiles.
    function spawnBoard() {
        cells.forEach((cell) => {
            const el = document.createElement('button');
            el.type = 'button';
            el.className = 'bingo-cell';
            el.dataset.type = cell.type;
            el.dataset.name = cell.name;
            el.style.setProperty('--shape-color', cell.color);
            el.style.setProperty('--shape-scale', cell.scale);
            el.style.setProperty('--shape-img', `url("${cell.image}")`);
            el.innerHTML = `
                <span class="cell-shape" role="img" aria-label="${cell.name}"></span>
                <span class="cell-name">${cell.name}</span>
                <span class="dab" aria-hidden="true"><i class="ico ico-checkmark-circle" aria-hidden="true"></i></span>`;
            el.addEventListener('click', () => handleTap(el, cell));
            boardGrid.appendChild(el);
        });
    }

    // Checks the selected cell against the current call.
    function handleTap(el, cell) {
        if (el.classList.contains('covered')) return;
        if (callIndex >= calls.length) return;

        const call = calls[callIndex];

        if (cell.type === call.type) {
            el.classList.add('covered');
            covered++;
            window.KidLinkGame.answer(true);
            updateHUD();
            setFeedback(L.correct.replace(':name', call.name), 'rgb(var(--kl-success))');
            showCelebration('star');
            callIndex++;
            renderCaller();

            if (covered === totalCells) {
                setTimeout(finishLevel, KidLinkGame.config.final_answer_pause_ms);
            }
            return;
        }

        mistakes++;
        window.KidLinkGame.answer(false);
        updateHUD();
        setFeedback(L.wrong.replace(':name', call.name), 'rgb(var(--kl-danger))');
        el.classList.add('wrong');
        setTimeout(() => el.classList.remove('wrong'), 450);
    }

    function finishLevel() {
        setFeedback(L.level_complete_job, 'rgb(var(--kl-success))');
        showCelebration('sparkles');

        // The result card shows at once; the score is saved behind it.
        KidLinkGame.finish({ score: covered, total: totalCells, mistakes: mistakes, heading: L.bingo, icon: 'sparkles' });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        const call = calls[callIndex];
        if (!call) return null;
        const matches = Array.from(boardGrid.querySelectorAll('.bingo-cell:not(.covered)')).filter(function (c) {
            return c.dataset.type === call.type;
        });
        if (!matches.length) return null;
        return { round: callIndex, els: matches, cues: [callerShape], clues: KidLinkGame.clues('tap', { name: call.name }) };
    });

    spawnBoard();
    renderCaller();
    updateHUD();
</script>
@endpush
