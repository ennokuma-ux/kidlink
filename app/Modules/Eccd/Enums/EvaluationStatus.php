<?php

namespace App\Modules\Eccd\Enums;

enum EvaluationStatus: string
{
    case Draft = 'draft';
    case Finalized = 'finalized';

    // Returns the localized assessment state.
    public function label(): string
    {
        return __('eccd_checklist.'.$this->value);
    }
}
