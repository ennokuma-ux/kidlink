<?php

return [
    'assignment_page_size' => 20,
    'unlock_min_accuracy' => (int) env('KIDLINK_GAMES_UNLOCK_MIN_ACCURACY', 60),
    'audio' => [
        'section_page_size' => 15,
        'starts_on' => (bool) env('KIDLINK_GAME_SOUND_ON', true),
        'music_volume' => (float) env('KIDLINK_GAME_MUSIC_VOLUME', 0.18),
        'effects_volume' => (float) env('KIDLINK_GAME_EFFECTS_VOLUME', 0.55),
        'level_complete_volume' => (float) env('KIDLINK_GAME_COMPLETE_VOLUME', 0.5),
        'fade_ms' => (int) env('KIDLINK_GAME_MUSIC_FADE_MS', 900),
        'tracks' => [
            'letters' => 'picnic',
            'numbers' => 'adventure',
            'colors' => 'happy-clappy',
            'shapes' => 'activity',
            'animals' => 'home',
            'home' => 'home',
        ],
        'effects' => [
            'correct' => ['cheer-1.mp3', 'cheer-2.mp3'],
            'wrong' => 'mistake.mp3',
            'levelComplete' => 'level-complete.wav',
        ],
        'tones' => [
            'tap' => ['notes' => [523], 'seconds' => 0.07, 'gain' => 0.09],
            'unlock' => ['notes' => [523, 659, 784], 'seconds' => 0.12, 'gain' => 0.13],
        ],
    ],
];
