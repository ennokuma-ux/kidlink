<?php

return [
    'roles' => ['parent', 'teacher'],
    'exit_attempts' => max(1, (int) env('KIDLINK_CHILD_MODE_EXIT_ATTEMPTS', 5)),
    'exit_decay_seconds' => max(1, (int) env('KIDLINK_CHILD_MODE_EXIT_DECAY_SECONDS', 60)),
    'internal_login_domain' => 'students.kidlink.invalid',
    'internal_password_length' => 32,
];
