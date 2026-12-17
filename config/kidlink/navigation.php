<?php

use App\Support\Navigation\PendingAccountRequests;
use App\Support\Navigation\PendingCorrections;
use App\Support\Navigation\PendingRecommendations;
use App\Support\Navigation\UnreadAnnouncements;

$announcements = [
    'label' => 'nav.announcements',
    'route' => 'announcements.index',
    'icon' => 'megaphone',
    'active' => ['announcements.*'],
];

return [
    'super_admin' => [
        'portal' => 'sidebar.admin_portal',
        'items' => [
            ['label' => 'nav.dashboard', 'route' => 'admin.dashboard', 'icon' => 'grid', 'active' => ['admin.dashboard']],
            ['label' => 'school_year.years', 'route' => 'admin.school-years.index', 'icon' => 'calendar', 'active' => ['admin.school-years.*']],
            ['label' => 'profiling.children', 'route' => 'admin.children.index', 'icon' => 'person', 'active' => ['admin.children.*', 'children.*', 'admin.eccd.*', 'eccd.evaluations.*']],
            ['label' => 'audit.title', 'route' => 'admin.audit-logs.index', 'icon' => 'file-tray-stacked', 'active' => ['admin.audit-logs.*']],
            ['label' => 'attendance.corrections_title', 'route' => 'admin.attendance.corrections.index', 'icon' => 'notepad', 'active' => ['admin.attendance.corrections.*'], 'badge' => PendingCorrections::class],
            ['label' => 'attendance.reports_title', 'route' => 'admin.attendance.reports.daily', 'icon' => 'clipboard', 'active' => ['admin.attendance.reports.*']],
            ['label' => 'expert.title', 'route' => 'admin.recommendations.index', 'icon' => 'lightbulb', 'active' => ['admin.recommendations.*', 'recommendations.guide']],
            ['label' => 'expert.rule_base', 'route' => 'admin.expert.rules', 'icon' => 'list', 'active' => ['admin.expert.*']],
            ['label' => 'nav.system_analytics', 'route' => 'admin.analytics.index', 'icon' => 'calculator', 'active' => ['admin.analytics.*']],
            ['label' => 'nav.manage_users', 'route' => 'admin.users.index', 'icon' => 'people', 'active' => ['admin.users.*']],
            ['label' => 'nav.account_requests', 'route' => 'admin.account-requests.index', 'icon' => 'add-circle', 'active' => ['admin.account-requests.*'], 'badge' => PendingAccountRequests::class, 'badge_tone' => 'yellow'],
            $announcements,
            ['label' => 'school_year.settings', 'route' => 'admin.center-settings.edit', 'icon' => 'settings', 'active' => ['admin.center-settings.*']],
            ['label' => 'nav.my_settings', 'route' => 'admin.my-settings', 'icon' => 'person', 'active' => ['admin.my-settings']],
        ],
    ],
    'teacher' => [
        'portal' => 'sidebar.teacher_portal',
        'items' => [
            ['label' => 'nav.dashboard', 'route' => 'teacher.dashboard', 'icon' => 'grid', 'active' => ['teacher.dashboard*', 'teacher.analytics.*']],
            ['label' => 'nav.accounts', 'route' => 'teacher.accounts.index', 'icon' => 'people', 'active' => ['teacher.accounts.*', 'teacher.account-requests.*', 'children.show', 'children.edit', 'children.update', 'children.enrollments.*', 'children.guardians.*', 'children.needs-guardian']],
            ['label' => 'nav.attendance', 'route' => 'teacher.attendance.index', 'icon' => 'calendar', 'active' => ['teacher.attendance.*', 'children.attendance']],
            ['label' => 'nav.eccd', 'route' => 'teacher.eccd.index', 'icon' => 'checkmark-circle', 'active' => ['teacher.eccd.*', 'children.eccd', 'children.eccd.*', 'eccd.evaluations.*']],
            ['label' => 'expert.title', 'route' => 'teacher.recommendations.index', 'icon' => 'lightbulb', 'active' => ['teacher.recommendations.*', 'recommendations.guide'], 'badge' => PendingRecommendations::class],
            ['label' => 'nav.game_assignments', 'route' => 'teacher.game-assignments.index', 'icon' => 'game-controller', 'active' => ['teacher.game-assignments.*']],
            ['label' => 'nav.activities', 'route' => 'teacher.activities.index', 'icon' => 'notepad', 'active' => ['teacher.activities.*']],
            $announcements,
            ['label' => 'nav.settings', 'route' => 'teacher.settings.index', 'icon' => 'settings', 'active' => ['teacher.settings.*', 'notifications.settings.*']],
        ],
    ],
    'parent' => [
        'portal' => 'sidebar.parent_portal',
        'items' => [
            ['label' => 'nav.dashboard', 'route' => 'parent.dashboard', 'icon' => 'grid', 'active' => ['parent.dashboard', 'parent.analytics.*']],
            ['label' => 'profiling.my_child', 'route' => 'parent.children.index', 'icon' => 'person', 'active' => ['parent.children.*', 'parent.interventions.*']],
            ['label' => 'profiling.my_details', 'route' => 'parent.details.edit', 'icon' => 'notepad', 'active' => ['parent.details.*', 'parent.password.*']],
            ['label' => 'nav.results', 'route' => 'parent.results.index', 'icon' => 'clipboard', 'active' => ['parent.results.*']],
            ['label' => 'nav.milestones', 'route' => 'parent.milestones.index', 'icon' => 'trophy', 'active' => ['parent.milestones.*']],
            ['label' => 'nav.attendance', 'route' => 'parent.attendance.index', 'icon' => 'calendar', 'active' => ['parent.attendance.*']],
            $announcements + ['badge' => UnreadAnnouncements::class, 'badge_label' => 'sidebar.unread_count'],
            ['label' => 'nav.settings', 'route' => 'notifications.settings.edit', 'icon' => 'settings', 'active' => ['notifications.settings.*']],
        ],
    ],
    'admin' => ['portal' => 'sidebar.legacy_admin_portal', 'items' => [$announcements]],
];
