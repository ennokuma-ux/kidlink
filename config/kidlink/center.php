<?php

return [
    'defaults' => [
        'notify_guardians_attendance' => true,
        'center_name' => env('KIDLINK_CENTER_NAME', 'KidLink Child Development Center'),
        'barangay' => env('KIDLINK_CENTER_BARANGAY', ''),
        'municipality' => env('KIDLINK_CENTER_MUNICIPALITY', ''),
        'province' => env('KIDLINK_CENTER_PROVINCE', ''),
        'region' => env('KIDLINK_CENTER_REGION', ''),
        'enrollment_age_min_months' => (int) env('KIDLINK_ENROLLMENT_AGE_MIN_MONTHS', 24),
        'enrollment_age_max_months' => (int) env('KIDLINK_ENROLLMENT_AGE_MAX_MONTHS', 59),
        'attendance_late_cutoff' => env('KIDLINK_ATTENDANCE_LATE_CUTOFF', '08:30'),
        'attendance_grace_days' => (int) env('KIDLINK_ATTENDANCE_GRACE_DAYS', 0),
    ],
];
