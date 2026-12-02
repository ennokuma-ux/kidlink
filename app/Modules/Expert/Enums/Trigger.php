<?php

namespace App\Modules\Expert\Enums;

enum Trigger: string
{
    case EvaluationFinalized = 'evaluation_finalized';
    case AttendanceSubmitted = 'attendance_submitted';
    case Nightly = 'nightly';
    case Manual = 'manual';
}
