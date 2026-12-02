<?php

namespace App\Modules\Profiling\Enums;

enum StudentAccountSort: string
{
    case Newest = 'newest';
    case Name = 'name';
    case Youngest = 'age_asc';
    case Oldest = 'age_desc';
    case RecentlyEnrolled = 'enrolled';

    // Returns the localized sort option.
    public function label(): string
    {
        return __('profiling.account_sort.'.$this->value);
    }
}
