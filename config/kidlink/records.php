<?php

return [
    'page_size' => (int) env('KIDLINK_RECORDS_PAGE_SIZE', 15),
    'attendance_chart_months' => 6,
    'colors' => [
        'section' => ['younger' => 'section-younger', 'older' => 'section-older'],
        'attendance' => ['Present' => 'success', 'Late' => 'warning-surface', 'Absent' => 'danger', 'Excused' => 'info'],
        'band' => [
            '69 and below' => 'danger', '70 - 79' => 'warning', '80 - 119' => 'info', '120 - 129' => 'success', '130 and above' => 'primary',
            '1 - 3' => 'danger', '4 - 6' => 'warning', '7 - 13' => 'info', '14 - 16' => 'success', '17 - 19' => 'primary',
        ],
        'severity' => ['high' => 'danger', 'medium' => 'warning', 'low' => 'info'],
        'default' => 'record-neutral',
    ],
];
