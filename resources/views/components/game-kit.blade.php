@props(['game', 'level', 'settings', 'totalLevels'])

@php
    $prefix = 'student.games.'.$game.'.';
    $practice = $settings instanceof \App\Games\PracticeSettings;
    $config = [
        'game' => $game,
        'level' => $level,
        'practice' => $practice,
        'final_answer_pause_ms' => config('kidlink.games.final_answer_pause_ms'),
        'hint_after_seconds' => $settings->hintAfterSeconds,
        'mascot_clue' => $settings->mascotClue,
        'urls' => [
            'stage' => route($prefix.'stage-select'),
            'home' => route('student.home'),
            'next' => $level < $totalLevels ? route($prefix.'play', ['level' => $level + 1]) : null,
            'submit' => $practice ? route($prefix.'practice.complete') : route($prefix.'submit', ['level' => $level]),
        ],
        'text' => [
            'level_num_complete' => __('game.level_num_complete'),
            'score_line' => __('game.score_line'),
            'mistakes_line' => __('game.mistakes_line'),
            'points_earned' => __('game.points_earned'),
            'back_to_map' => __('game.back_to_map'),
            'home' => __('game.home'),
            'next_level' => __($practice ? 'games_progress.start_level_one' : 'game.next_level'),
            'buddy_hint' => __('gamekit.buddy_hint'),
            'finish' => trans('gamekit.finish'),
            'saving_practice' => __('games_progress.saving_practice'),
            'practice_complete' => __('games_progress.practice_complete'),
            'retry_to_unlock' => __('games_progress.retry_to_unlock'),
            'play_again' => __('games_progress.play_again'),
            'final_score' => __('games_progress.final_score'),
            'save_unavailable' => __('games_progress.save_unavailable'),
        ],
        'hints' => trans('gamekit.hints.'.$game),
    ];
@endphp

<x-game-audio :topic="\App\Games\GameCatalog::game($game)['topic']" />

<script>
    window.KidLinkGameConfig = @json($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
</script>
<script src="{{ \App\Support\Asset::v('js/kidlink-game.js') }}"></script>
