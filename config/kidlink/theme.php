<?php

$identity = [
    'navy' => '#0b1c30',
    'orange' => '#ffca3a',
];

$brand = [
    'red' => '#ff595e',
    'yellow' => $identity['orange'],
    'green' => '#8ac926',
    'blue' => '#1982c4',
    'purple' => '#6a4c93',
];

$palette = [
    'primary' => '#006399',
    'on-primary' => '#ffffff',
    'accent' => '#e8f2ff',
    'on-accent' => '#003352',
    'section-younger' => $brand['blue'],
    'section-older' => $brand['purple'],
    'record-neutral' => '#5a687b',
    'success' => '#3a6600',
    'warning' => '#7a5900',
    'warning-surface' => '#ffefd2',
    'danger' => '#b3261e',
    'info' => '#006399',
    'background' => '#f7faff',
    'surface' => '#ffffff',
    'surface-muted' => '#eff5ff',
    'table-head' => '#eff5ff',
    'ink' => $identity['navy'],
    'ink-muted' => '#38485d',
    'border' => '#bfc7d2',
    'border-soft' => '#d4d9e0',
    'focus' => '#006399',
    'print-ink' => '#000000',
    'info-container' => '#e8f2ff',
    'on-info-container' => '#003352',
    'success-container' => '#d3ff95',
    'on-success-container' => '#213600',
    'warning-container' => '#ffefd2',
    'on-warning-container' => '#3e2e00',
    'danger-container' => '#ffedeb',
    'on-danger-container' => '#680010',
    'violet-container' => '#f8edff',
    'on-violet-container' => '#3e2065',
];

return [
    'identity' => $identity,
    'brand' => $brand,
    'adult' => $palette,
    'child' => $palette,
    'topics' => [
        'letters' => '#ffccad',
        'numbers' => '#bbdefe',
        'colors' => '#f6c6ee',
        'shapes' => '#c9baff',
        'animals' => '#bfe8c7',
    ],
];
