<?php

namespace App\Modules\Profiling\Enums;

use Illuminate\Database\Eloquent\Builder;

enum StudentAccountSort: string
{
    case Newest = 'newest';
    case Name = 'name';
    case NameAscending = 'name_asc';
    case NameDescending = 'name_desc';
    case Youngest = 'age_asc';
    case Oldest = 'age_desc';
    case RecentlyEnrolled = 'enrolled';

    // Returns the localized sort option.
    public function label(): string
    {
        return in_array($this, [self::NameAscending, self::NameDescending], true)
            ? __('records.'.$this->value) : __('profiling.account_sort.'.$this->value);
    }

    // Orders scoped child queries without loading the roster into PHP.
    public function apply(Builder $query): Builder
    {
        return match ($this) {
            self::Name => $query->orderBy('students.first_name')->orderBy('students.last_name'),
            self::NameAscending => $query->orderBy('students.last_name')->orderBy('students.first_name'),
            self::NameDescending => $query->orderByDesc('students.last_name')->orderByDesc('students.first_name'),
            self::Youngest => $query->orderByDesc('students.date_of_birth'),
            self::Oldest => $query->orderBy('students.date_of_birth'),
            self::RecentlyEnrolled => $query->orderByRaw('students.enrolled_date DESC NULLS LAST'),
            self::Newest => $query->orderByRaw('students.created_at DESC NULLS LAST'),
        };
    }
}
