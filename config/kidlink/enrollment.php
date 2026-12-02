<?php

return [
    'page_size' => 15,
    'experience_limit' => 20,
    'notes_limit' => 2000,
    'intake_count_limit' => 32767,
    'backfill_batch_size' => 200,
    'csv_max_kb' => (int) env('KIDLINK_ENROLLMENT_CSV_MAX_KB', 2048),
    'csv_max_rows' => (int) env('KIDLINK_ENROLLMENT_CSV_MAX_ROWS', 1000),
    'csv_preview_hours' => 24,
];
