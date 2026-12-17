@extends('layouts.app')

@section('title', $practice ? __('games_progress.practice') : __('game.animals_play_title', ['level' => $level]))

@push('styles')
<link rel="stylesheet" href="{{ \App\Support\Asset::v('css/games/animals.css') }}">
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
