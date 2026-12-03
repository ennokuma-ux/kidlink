<?php

use App\Models\Student;

return [
    'sections' => [
        Student::SECTION_YOUNGER => ['min' => 24, 'max' => 47],
        Student::SECTION_OLDER => ['min' => 48, 'max' => 59],
    ],
    'chart' => [
        'age_two' => ['min' => 24, 'max' => 35],
        'age_three' => ['min' => 36, 'max' => 47],
        'age_four' => ['min' => 48, 'max' => 59],
    ],
];
