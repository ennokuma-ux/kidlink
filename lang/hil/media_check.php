<?php

// TODO translate
return [
    'description' => 'Check that the private media disk can write, read and delete an object',
    'ok' => 'OK :step',
    'failed' => 'FAILED :step. :reason',
    'target' => 'Disk :disk, bucket :bucket, endpoint host :host',
    'unset' => '(not set)',
    'steps' => [
        'resolve' => 'Resolve private disk',
        'write' => 'Write private object',
        'exists' => 'Confirm object exists',
        'read' => 'Read and compare object',
        'delete' => 'Delete object',
        'gone' => 'Confirm object is gone',
    ],
    'failures' => [
        'write' => 'Storage refused the write.',
        'exists' => 'The object was missing after the write.',
        'write_incomplete' => 'The write failed, so this check was skipped.',
        'read' => 'The object could not be read or its bytes differed.',
        'exists_incomplete' => 'The object was not confirmed, so this check was skipped.',
        'delete' => 'Storage refused the deletion.',
        'gone' => 'The object still exists after deletion.',
    ],
];
