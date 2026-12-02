<?php

return [
    'fanout_chunk' => (int) env('NOTIFICATIONS_FANOUT_CHUNK', 200),
    'page_size' => (int) env('NOTIFICATIONS_PAGE_SIZE', 20),
    'panel_size' => 10,
    'poll_seconds' => (int) env('NOTIFICATIONS_POLL_SECONDS', 60),
    'eccd_due_at' => env('NOTIFICATIONS_ECCD_DUE_AT', '06:30'),
    'retention_days' => (int) env('NOTIFICATIONS_RETENTION_DAYS', 180),
    'official_rules' => ['ECCD-01', 'ECCD-02', 'ECCD-03', 'ECCD-04'],
    'staff_roles' => ['super_admin', 'admin', 'teacher'],
    'moderator_roles' => ['super_admin', 'admin'],
    'allowed_routes' => [
        'announcements.show',
        'parent.attendance.index',
        'parent.milestones.index',
        'admin.attendance.corrections.index',
        'teacher.attendance.corrections.show',
        'children.eccd.show',
        'teacher.recommendations.index',
        'admin.recommendations.index',
        'teacher.accounts.index',
        'admin.school-years.show',
        'teacher.dashboard',
        'announcements.index',
        'student.game.show',
    ],
];
