<?php

return [
    'roster_page_size' => 20,
    'section_page_size' => 15,
    'history_page_size' => 20,
    'report_page_size' => 35,
    'print_row_limit' => (int) env('KIDLINK_ATTENDANCE_PRINT_ROWS', 200),
    'snapshot_chunk_size' => 200,
    'excused_proof_required' => env('KIDLINK_ATTENDANCE_EXCUSED_PROOF_REQUIRED', true),
    'proof_max_kb' => (int) env('KIDLINK_ATTENDANCE_PROOF_MAX_KB', 4096),
    'reason_limit' => 1000,
    'search_limit' => 120,
    'parent_history_months' => 6,
];
