@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.shapes_play_title', ['level' => $level]))

@section('body-class', 'kl-child-shell kl-child-play')
@section('child-shell', '1')

@section('content')
<x-child.game-header game="shapes" :level="$level" :tier="$settings->tier ?? null">
    <x-game-kit game="shapes" :level="$level" :settings="$settings" :total-levels="$totalLevels" />
</x-child.game-header>

{{-- In-game mascot buddy: reacts to correct/wrong/next-stage feedback --}}
<x-mascot buddy side state="start" :size="200" />
<x-tutorial-stage :settings="$settings" game="shapes" />

<main class="mx-auto max-w-[70rem] px-4 py-6 sm:px-6 sm:py-8">
    <div class="kl-child-game kl-child-topic-shapes space-y-6">
        <x-child.round-card :total="$totalRounds" :instruction="__('game.instructions_shapes')" />

        <div id="arena" class="space-y-6">
            <x-child.prompt-card :label="__('child_game.which_block_fits')">
                <div id="board" class="w-full">
                    <div id="holesRow" class="flex min-h-[7.5rem] flex-wrap items-center justify-center gap-4"></div>
                </div>
            </x-child.prompt-card>
            <div id="tray" class="kl-child-card p-5">
                <div id="trayRow" class="flex min-h-20 flex-wrap items-center justify-center gap-4"></div>
            </div>
        </div>

        <p id="feedbackText" class="min-h-6 text-center text-lg font-bold text-kl-ink-muted transition-all" role="status">{{ __('game.instructions_shapes') }}</p>
        <x-child.stage-details game="shapes" :level-data="$levelData" :practice="$practice" :score="$score ?? 0" :mistakes="$mistakes ?? 0" />
    </div>
</main>

<style>
.hole {
    width: 96px;
    height: 96px;
    border-radius: 20px;
    background: var(--hole-tint, rgb(var(--kl-warning-container)));
    border: 3px dashed var(--hole-border, rgb(var(--kl-brand-purple)));
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}
.hole.drag-over {
    transform: scale(1.08);
    box-shadow: 0 0 0 4px rgb(var(--kl-primary) / .3);
}
.hole.filled {
    background: var(--hole-color, rgb(var(--kl-brand-purple)));
    border: 3px solid var(--hole-color, rgb(var(--kl-brand-purple)));
    box-shadow: 0 6px 16px rgba(0,0,0,0.15);
}
.hole .shape-img {
    width: 60px;
    height: 60px;
    object-fit: contain;
    pointer-events: none;
    filter: brightness(0);
}
.hole.filled .shape-img {
    filter: none;
}
.tray-item {
    width: 74px;
    height: 74px;
    border-radius: 18px;
    background: var(--item-tint, rgb(var(--kl-danger-container)));
    border: 2px solid var(--item-border, rgb(var(--kl-brand-red)));
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: grab;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    touch-action: none;
    user-select: none;
}
.tray-item:active {
    cursor: grabbing;
}
.tray-item:hover {
    transform: scale(1.06);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}
.tray-item.dragging { opacity: 0.25; transform: scale(0.9); }
.tray-item.used { opacity: 0.2; pointer-events: none; transform: scale(0.8); }
.tray-item.wrong { animation: shake 0.4s ease; }
.tray-item .shape-img {
    width: 44px;
    height: 44px;
    object-fit: contain;
    pointer-events: none;
    filter: brightness(0);
}
.drag-ghost {
    position: fixed;
    z-index: 1000;
    width: 84px;
    height: 84px;
    border-radius: 20px;
    background: var(--ghost-bg, rgb(var(--kl-danger-container)));
    border: 2px solid var(--ghost-border, rgb(var(--kl-brand-red)));
    box-shadow: 0 12px 32px rgba(0,0,0,0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    transform: translate(-50%, -50%);
}
.drag-ghost .shape-img { width: 50px; height: 50px; object-fit: contain; pointer-events: none; }
.celebration {
    position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%);
    font-size: 3.5rem; z-index: 1000; pointer-events: none;
    animation: floatUp 1s ease-out forwards;
}
@keyframes floatUp {
    0% { opacity: 0; transform: translate(-50%, -30%) scale(0.6); }
    30% { opacity: 1; transform: translate(-50%, -55%) scale(1.15); }
    100% { opacity: 0; transform: translate(-50%, -120%) scale(1); }
}
@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-9px); }
    50% { transform: translateX(9px); }
    75% { transform: translateX(-6px); }
}
.overlay-card {
    position: fixed; inset: 0; background: rgba(0,0,0,0.4);
    display: flex; align-items: center; justify-content: center;
    z-index: 900; backdrop-filter: blur(4px);
}
.overlay-card .card {
    background: rgb(var(--kl-surface)); border-radius: 24px; padding: 40px 48px;
    text-align: center; max-width: 400px; box-shadow: 0 24px 60px rgba(0,0,0,0.25);
}
</style>

@push('scripts')
<script>
    const rounds = @json($rounds);
    const totalRounds = {{ $totalRounds }};
    const totalQuestions = {{ $levelData['questions'] }};
    const assetBase = @json(asset(''));
    const levelNum = {{ $level }};

    const L = {
        'drag_into_hole': @json(__('game.drag_into_hole')),
        'shape_fits': @json(__('game.shape_fits')),
        'shape_doesnt_fit': @json(__('game.shape_doesnt_fit')),
        'drop_shape': @json(__('game.drop_shape')),
        'level_complete_shapes': @json(__('game.level_complete_shapes')),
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
    let holesThisRound = 0;
    let playing = false;

    var holesRow = document.getElementById('holesRow');
    var trayRow = document.getElementById('trayRow');
    var feedbackText = document.getElementById('feedbackText');

    function tint(hex, amount) {
        var n = parseInt(hex.replace('#', ''), 16);
        var r = (n >> 16) & 255, g = (n >> 8) & 255, b = n & 255;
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

    // Draws the configured shape profiles on a tray and matching board.
    function loadRound(roundIndex) {
        var round = rounds[roundIndex];
        filledThisRound = 0;
        holesThisRound = round.holes.length;
        playing = true;

        holesRow.innerHTML = '';
        round.holes.forEach(function(hole, i) {
            var el = document.createElement('div');
            el.className = 'hole';
            el.dataset.type = hole.type;
            el.dataset.index = i;
            el.style.setProperty('--hole-color', hole.color);
            el.style.setProperty('--hole-tint', tint(hole.color, 0.75));
            el.style.setProperty('--hole-border', tint(hole.color, 0.4));
            var img = document.createElement('img');
            img.className = 'shape-img';
            img.src = assetBase + hole.image;
            img.alt = hole.name;
            img.style.scale = '1 ' + hole.scale;
            el.appendChild(img);
            holesRow.appendChild(el);
        });

        trayRow.innerHTML = '';
        round.tray.forEach(function(item, i) {
            var el = document.createElement('div');
            el.className = 'tray-item';
            el.dataset.type = item.type;
            el.dataset.index = i;
            el.style.setProperty('--item-tint', tint(item.color, 0.8));
            el.style.setProperty('--item-border', tint(item.color, 0.5));
            var img = document.createElement('img');
            img.className = 'shape-img';
            img.src = assetBase + item.image;
            img.alt = item.name;
            img.style.scale = '1 ' + item.scale;
            el.appendChild(img);
            el.addEventListener('pointerdown', function(e) { startDrag(e, el, item); });
            trayRow.appendChild(el);
        });

        updateHUD();
        setFeedback(L.drag_into_hole, '');
    }

    // Moves the selected piece using a ghost that matches its shape profile.
    function startDrag(e, itemEl, item) {
        if (!playing || itemEl.classList.contains('used')) return;
        e.preventDefault();
        itemEl.classList.add('dragging');

        var ghost = document.createElement('div');
        ghost.className = 'drag-ghost';
        ghost.style.setProperty('--ghost-bg', tint(item.color, 0.8));
        ghost.style.setProperty('--ghost-border', item.color);
        var gImg = document.createElement('img');
        gImg.className = 'shape-img';
        gImg.style.filter = 'none';
        gImg.src = assetBase + item.image;
        gImg.alt = item.name;
        gImg.style.scale = '1 ' + item.scale;
        ghost.appendChild(gImg);
        document.body.appendChild(ghost);

        function onMove(e2) {
            ghost.style.left = e2.clientX + 'px';
            ghost.style.top = e2.clientY + 'px';
            var under = document.elementFromPoint(e2.clientX, e2.clientY);
            document.querySelectorAll('.hole.drag-over').forEach(function(h) { h.classList.remove('drag-over'); });
            var hole = under ? under.closest('.hole') : null;
            if (hole && !hole.classList.contains('filled')) {
                hole.classList.add('drag-over');
            }
        }

        // Checks the dragged piece against its destination.
        function onUp(e2) {
            itemEl.classList.remove('dragging');
            document.querySelectorAll('.hole.drag-over').forEach(function(h) { h.classList.remove('drag-over'); });
            var under = document.elementFromPoint(e2.clientX, e2.clientY);
            var hole = under ? under.closest('.hole') : null;

            if (hole && hole.dataset.type === item.type && !hole.classList.contains('filled')) {
                hole.style.setProperty('--hole-color', item.color);
                hole.classList.add('filled');
                itemEl.classList.add('used');
                score++;
                window.KidLinkGame.answer(true);
                filledThisRound++;
                setFeedback(L.shape_fits.replace(':name', item.name), 'rgb(var(--kl-success))');
                showCelebration('star');
                if (filledThisRound >= holesThisRound) {
                    playing = false;
                    setTimeout(function() { nextRound(); }, currentRound + 1 >= totalRounds ? 350 : 900);
                }
            } else if (hole) {
                void itemEl.offsetWidth;
                itemEl.classList.add('wrong');
                mistakes++;
                window.KidLinkGame.answer(false);
                setFeedback(L.shape_doesnt_fit, 'rgb(var(--kl-danger))');
                setTimeout(function() { itemEl.classList.remove('wrong'); }, 500);
            } else {
                setFeedback(L.drop_shape, '');
            }

            ghost.remove();
            window.removeEventListener('pointermove', onMove);
            window.removeEventListener('pointerup', onUp);
            updateHUD();
        }

        ghost.style.left = e.clientX + 'px';
        ghost.style.top = e.clientY + 'px';
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
    }

    function nextRound() {
        currentRound++;
        if (currentRound >= totalRounds) { finishLevel(); return; }
        showCelebration('sparkles');
        setTimeout(function() { loadRound(currentRound); }, 700);
    }

    function finishLevel() {
        showCelebration('sparkles');
        setFeedback(L.level_complete_shapes, 'rgb(var(--kl-success))');

        // The result card shows at once; the score is saved behind it.
        KidLinkGame.finish({ score: score, total: totalQuestions, mistakes: mistakes });
    }

    // Identifies the current targets for the shared hint controls.
    KidLinkGame.hints(function () {
        if (!playing) return null;
        const item = trayRow.querySelector('.tray-item:not(.used)');
        if (!item) return null;
        const hole = Array.from(holesRow.querySelectorAll('.hole:not(.filled)')).find(function (h) {
            return h.dataset.type === item.dataset.type;
        });
        if (!hole) return null;
        return { round: currentRound + ':' + item.dataset.index, els: [item, hole], clues: KidLinkGame.clues('drag') };
    });

    loadRound(0);
</script>
@endpush
@endsection
