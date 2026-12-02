<?php

namespace App\Modules\Expert\Facts;

final class FactCatalog
{
    public const DEFINITIONS = [
        'eccd.domain.scaled_score' => ['domain', 'number'],
        'eccd.domain.band' => ['domain', 'string'],
        'eccd.domain.monitor_months' => ['domain', 'number'],
        'eccd.domain.drop' => ['domain', 'number'],
        'eccd.domain.low_persisted' => ['domain', 'bool'],
        'eccd.standard.score' => [null, 'number'],
        'eccd.standard.band' => [null, 'string'],
        'eccd.standard.monitor_months' => [null, 'number'],
        'eccd.standard.low_persisted' => [null, 'bool'],
        'eccd.supervisor_report' => [null, 'bool'],
        'attendance.consecutive_absences' => [null, 'number'],
        'attendance.rate' => [null, 'number'],
        'attendance.marked_days' => [null, 'number'],
        'attendance.late_count' => [null, 'number'],
        'evaluation.days_overdue' => [null, 'number'],
        'game.topic.accuracy' => ['topic', 'number'],
        'game.topic.levels' => ['topic', 'number'],
    ];

    public const DERIVED = ['eccd.supervisor_report'];
}
