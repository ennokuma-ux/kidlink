<?php

namespace App\Modules\Enrollment\Enums;

enum ImportRowStatus: string
{
    case Ready = 'ready';
    case Invalid = 'invalid';
    case Imported = 'imported';
    case Failed = 'failed';

    // Returns the localized import status for the preview and summary.
    public function label(): string
    {
        return __('enrollment.csv.statuses.'.$this->value);
    }
}
