<?php

$identity = [
    'navy' => '#182438',
    'orange' => '#ff8555',
];

return [
    'identity' => $identity,
    'adult' => [
        'primary' => $identity['navy'],
        'on-primary' => '#ffffff',
        'accent' => $identity['orange'],
        'on-accent' => $identity['navy'],
        'section-younger' => '#1982c4',
        'section-older' => $identity['orange'],
        'record-neutral' => '#47566a',
        'success' => '#24603f',
        'warning' => '#80520b',
        'warning-surface' => '#fff0b3',
        'danger' => '#a32946',
        'info' => '#195f89',
        'surface' => '#ffffff',
        'surface-muted' => '#f8fafc',
        'ink' => $identity['navy'],
        'ink-muted' => '#47566a',
        'border' => '#69788c',
        'focus' => '#154b90',
    ],
    'child' => [
        'primary' => '#6027a8',
        'on-primary' => '#ffffff',
        'accent' => '#ffd188',
        'on-accent' => '#382447',
        'success' => '#205c42',
        'warning' => '#80500a',
        'warning-surface' => '#fff0b3',
        'danger' => '#a72345',
        'info' => '#075b83',
        'surface' => '#ffffff',
        'surface-muted' => '#f8f5fd',
        'ink' => '#241738',
        'ink-muted' => '#4c3b66',
        'border' => '#75648c',
        'focus' => '#6829aa',
    ],
    'topics' => [
        'letters' => '#ffccad',
        'numbers' => '#bbdefe',
        'colors' => '#f6c6ee',
        'shapes' => '#c9baff',
        'animals' => '#bfe8c7',
    ],
];
