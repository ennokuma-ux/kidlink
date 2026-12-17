<?php

return [
    'caseload_page_size' => (int) env('KIDLINK_ANALYTICS_CASELOAD_PAGE_SIZE', 10),
    'ranking_page_size' => (int) env('KIDLINK_ANALYTICS_RANKING_PAGE_SIZE', 8),
    'game_accuracy' => [
        'exceeding' => 75,
        'struggling' => 60,
        'labels' => [90 => 'excellent', 75 => 'good', 60 => 'fair', 40 => 'needs_work', 0 => 'critical'],
    ],
    'categories' => ['children', 'cdw', 'system'],
];
