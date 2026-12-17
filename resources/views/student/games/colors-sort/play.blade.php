@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.color_sort_stage_title', ['level' => $level]))

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="colors-sort" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="colors-sort" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="colors-sort" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-colors space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('game.instructions_colors_sort')" />

        <div class="flex justify-center"><x-color-prompt prompt="sort" /></div>

        <div id="arena" class="space-y-6">
            <x-child.prompt-card :label="__('child_game.which_bucket')">
                <div id="tray" class="w-full">
                    <div id="trayRow" class="flex min-h-20 flex-wrap items-center justify-center gap-4"></div>
                </div>
            </x-child.prompt-card>
            <div id="board" class="kl-child-card p-6">
                <div id="bucketsRow" class="flex min-h-[7.5rem] flex-wrap items-end justify-center gap-4"></div>
            </div>
        </div>

        <p id="feedbackText" class="min-h-6 text-center text-lg font-bold text-kl-ink-muted transition-all" role="status">{{ __('game.instructions_colors_sort') }}</p>
        <x-child.stage-details game="colors-sort" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<link rel="stylesheet" href="{{ \App\Support\Asset::v('css/games/colors-sort.css') }}">

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const totalQuestions = {{ $levelData['questions'] }};
    const levelNum = {{ $level }};

    const L = {
        'drag_into_bucket': @json(__('game.drag_into_bucket')),
        'paint_fits': @json(__('game.paint_fits')),
        'paint_wrong_bucket': @json(__('game.paint_wrong_bucket')),
        'drop_in_bucket': @json(__('game.drop_in_bucket')),
        'level_complete_colors_sort': @json(__('game.level_complete_colors_sort')),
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
    let filledThisRound = 0;
    let bucketsThisRound = 0;
    let playing = false;

    const bucketsRow = document.getElementById('bucketsRow');
    const trayRow = document.getElementById('trayRow');
    const feedbackText = document.getElementById('feedbackText');
    let dragPointer = null;

    // Blends each bucket color with white before a drop fills it.
    function tint(hex, amount) {
        const n = parseInt(hex.replace('#', ''), 16);
        const r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
        return 'rgb(' + Math.round(r + (255 - r) * amount) + ',' + Math.round(g + (255 - g) * amount) + ',' + Math.round(b + (255 - b) * amount) + ')';
    }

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
        document.getElementById('roundNum').textContent = currentRound + 1;
        document.getElementById('progressFill').value = currentRound + 1;
    }

    // Renders the buckets and paint drops for the current round.
    function loadRound(roundIndex) {
        const round = rounds[roundIndex];
        filledThisRound = 0;
        bucketsThisRound = round.buckets.length;
        playing = true;

        bucketsRow.innerHTML = '';
        // Renders one bucket with the same swatch as its paint drop.
        round.buckets.forEach(function (bucket, i) {
            const el = document.createElement('div');
            el.className = 'bucket';
            el.dataset.type = bucket.type;
            el.dataset.index = i;
            el.style.setProperty('--bucket-tint', tint(bucket.hex, 0.82));
            el.style.setProperty('--bucket-border', bucket.hex);
            KidLinkColors.decorate(el, bucket);
            bucketsRow.appendChild(el);
        });

        trayRow.innerHTML = '';
        // Renders one draggable paint drop for each bucket.
        round.tray.forEach(function (item, i) {
            const el = document.createElement('div');
            el.className = 'tray-item';
            el.dataset.type = item.type;
            el.dataset.index = i;
            el.style.setProperty('--item-color', item.hex);
            KidLinkColors.decorate(el, item);
            // Starts dragging this particular paint drop.
            el.addEventListener('pointerdown', function (e) { startDrag(e, el, item); });
            trayRow.appendChild(el);
        });

        updateHUD();
        KidLinkColors.setPrompt(round.tray[0]);
        setFeedback(L.drag_into_bucket, '');
    }

    // Tracks one paint drop until the matching pointer is released or canceled.
    function startDrag(e, itemEl, item) {
        if (!playing || dragPointer !== null || itemEl.classList.contains('used')) return;
        e.preventDefault();
        dragPointer = e.pointerId;
        KidLinkColors.setPrompt(item);
        itemEl.classList.add('dragging');

        const ghost = document.createElement('div');
        ghost.className = 'drag-ghost';
        ghost.style.setProperty('--ghost-bg', item.hex);
        KidLinkColors.decorate(ghost, item);
        ghost.setAttribute('aria-hidden', 'true');
        document.body.appendChild(ghost);

        // Moves the drag preview and highlights the available bucket under it.
        function onMove(e2) {
            if (e2.pointerId !== dragPointer) return;
            ghost.style.left = e2.clientX + 'px';
            ghost.style.top = e2.clientY + 'px';
            const under = document.elementFromPoint(e2.clientX, e2.clientY);
            clearHighlights();
            const bucket = under ? under.closest('.bucket') : null;
            if (bucket && !bucket.classList.contains('filled')) {
                bucket.classList.add('drag-over');
            }
        }

        // Removes the drag highlight from any previously hovered bucket.
        function clearHighlights() {
            // Resets the appearance of each highlighted bucket.
            document.querySelectorAll('.bucket.drag-over').forEach((bucket) => bucket.classList.remove('drag-over'));
        }

        // Applies the drop result and refreshes the current prompt.
        function onUp(e2) {
            if (e2.pointerId !== dragPointer) return;
            endDrag();
            const under = document.elementFromPoint(e2.clientX, e2.clientY);
            const bucket = under ? under.closest('.bucket') : null;

            if (bucket && bucket.dataset.type === item.type && !bucket.classList.contains('filled')) {
                bucket.style.setProperty('--bucket-color', item.hex);
                bucket.classList.add('filled');
                itemEl.classList.add('used');
                score++;
                window.KidLinkGame.answer(true);
                filledThisRound++;
                setFeedback(L.paint_fits.replace(':name', item.name), 'rgb(var(--kl-success))');
                showCelebration('color-palette');
                if (filledThisRound >= bucketsThisRound) {
                    playing = false;
                    // Lets the final match remain visible before moving on.
                    setTimeout(nextRound, currentRound + 1 >= totalRounds ? 350 : 900);
                }
            } else if (bucket) {
                void itemEl.offsetWidth;
                itemEl.classList.add('wrong');
                mistakes++;
                window.KidLinkGame.answer(false);
                setFeedback(L.paint_wrong_bucket, 'rgb(var(--kl-danger))');
                // Clears the retry animation without changing the drop.
                setTimeout(() => itemEl.classList.remove('wrong'), 500);
            } else {
                setFeedback(L.drop_in_bucket, '');
            }

            const next = trayRow.querySelector('.tray-item:not(.used)');
            KidLinkColors.setPrompt(next ? rounds[currentRound].tray[next.dataset.index] : null);
            updateHUD();
        }

        // Returns a canceled drag to the tray without checking an answer.
        function onCancel(event) {
            if (event.pointerId === dragPointer) endDrag();
        }

        // Restores the board and releases the active pointer listeners.
        function endDrag() {
            dragPointer = null;
            itemEl.classList.remove('dragging');
            clearHighlights();
            ghost.remove();
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            window.removeEventListener('pointercancel', onCancel);
        }

        ghost.style.left = e.clientX + 'px';
        ghost.style.top = e.clientY + 'px';
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', onCancel);
    }

    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) { finishLevel(); return; }
        showCelebration('party-popper');
        setTimeout(function () { loadRound(currentRound); }, 700);
    }

    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_colors_sort, 'rgb(var(--kl-success))');

        // The result card shows at once; the score is saved behind it.
        KidLinkGame.finish({ score: score, total: totalQuestions, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        if (!playing) return null;
        const item = trayRow.querySelector('.tray-item:not(.used)');
        if (!item) return null;
        const bucket = Array.from(bucketsRow.querySelectorAll('.bucket:not(.filled)')).find(function (b) {
            return b.dataset.type === item.dataset.type;
        });
        if (!bucket) return null;
        return { round: currentRound + ':' + item.dataset.index, els: [item, bucket], clues: KidLinkGame.clues('drag') };
    });

    loadRound(0);
</script>
@endpush
@endsection
