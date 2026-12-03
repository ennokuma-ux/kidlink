<?php

return [
    'starts_on' => env('KIDLINK_SCHOOL_YEAR_START', '06-01'),
    'ends_on' => env('KIDLINK_SCHOOL_YEAR_END', '05-31'),
    'page_size' => 15,
    'cdw_page_size' => 12,
    'transaction_attempts' => 3,
    'assessment_term_name_length' => 80,
];
