<?php

return [
    'announcement_roles' => ['super_admin', 'admin', 'teacher', 'parent'],
    'child_picker_page_size' => 12,
    'child_picker_query_limit' => 255,
    'account_request_page_size' => 15,
    'review_notes_limit' => 1000,
    'creatable_account_roles' => ['teacher', 'parent', 'student'],
    'contact_limit' => 255,
    'password_min_length' => 8,
    'student_home_refresh_ms' => 10000,
    'sign_in_options' => [
        'super_admin' => ['label' => 'sidebar.super_admin', 'portal' => 'sidebar.admin_portal', 'icon' => 'lock-closed'],
        'cdw' => ['label' => 'login.cdw', 'portal' => 'sidebar.teacher_portal', 'icon' => 'graduation-cap', 'accessible_label' => 'sidebar.teacher'],
        'parent' => ['label' => 'admin_ui.parent', 'portal' => 'sidebar.parent_portal', 'icon' => 'people'],
    ],
];
