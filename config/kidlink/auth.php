<?php

return [
    'login_max_attempts' => max(1, (int) env('KIDLINK_LOGIN_MAX_ATTEMPTS', 5)),
    'login_decay_seconds' => max(1, (int) env('KIDLINK_LOGIN_DECAY_SECONDS', 60)),
];
