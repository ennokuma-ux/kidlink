<?php

return [
    'domain_tints' => [
        'gross_motor' => 'success',
        'fine_motor' => 'info',
        'self_help' => 'neutral',
        'receptive' => 'warning',
        'expressive' => 'warning',
        'cognitive' => 'violet',
        'social_emotional' => 'danger',
    ],
    // One distinct progress bar colour per official domain (names understood by x-ui.progress).
    'domain_bar_colors' => [
        'gross_motor' => 'green',
        'fine_motor' => 'blue',
        'self_help' => 'primary',
        'receptive' => 'yellow',
        'expressive' => 'warning',
        'cognitive' => 'purple',
        'social_emotional' => 'red',
    ],
    'page_size' => 20,
    'items_per_page' => (int) env('KIDLINK_ECCD_ITEMS_PER_PAGE', 10),
    'import_chunk_size' => 60,
    'transaction_attempts' => 3,
    'max_detail_length' => 255,
    'max_note_length' => 4000,
    'max_snapshot_count' => 32767,
    'chart' => ['minimum_standard' => 20, 'maximum_standard' => 160, 'standard_step' => 10, 'label_wrap' => 14],
    'score_domain_aliases' => [
        'receptive_language' => 'receptive',
        'expressive_language' => 'expressive',
    ],
    // These structured settings encode the Record 1 administration prose in record-1.json.
    'optional_start_min_months' => 13,
    'stop_after_absences' => 5,
];
