<?php

use App\Modules\Expert\Facts\AttendanceFacts;
use App\Modules\Expert\Facts\EccdFacts;
use App\Modules\Expert\Facts\EvaluationScheduleFacts;
use App\Modules\Expert\Facts\GameFacts;

return [
    'providers' => [EccdFacts::class, AttendanceFacts::class, EvaluationScheduleFacts::class, GameFacts::class],
    'attendance' => ['window_school_days' => (int) env('EXPERT_ATTENDANCE_WINDOW', 20)],
    'games' => ['recent_levels' => (int) env('EXPERT_RECENT_LEVELS', 5)],
    'max_passes' => (int) env('EXPERT_MAX_PASSES', 5),
    'chunk_size' => (int) env('EXPERT_CHUNK_SIZE', 100),
    'nightly_at' => env('EXPERT_NIGHTLY_AT', '02:00'),
    'snooze_days' => (int) env('EXPERT_SNOOZE_DAYS', 30),
    'group_item_limit' => (int) env('KIDLINK_EXPERT_GROUP_ITEM_LIMIT', 10),
    'panel_page_size' => (int) env('KIDLINK_EXPERT_PANEL_PAGE_SIZE', 5),
    'page_size' => 15,
    'manual_runs_per_minute' => 1,
    'review_note_max' => 2000,
    'guide_cookie' => 'kl_recommendation_guide',
    'guide_cookie_minutes' => 60 * 24 * 365,
];
