<?php

namespace App\Modules\SchoolYear\Models;

use App\Modules\SchoolYear\Enums\CalendarDayType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SchoolCalendarDay extends Model
{
    protected $fillable = ['date', 'type', 'title', 'created_by'];

    protected $casts = ['type' => CalendarDayType::class];

    // Selects calendar exceptions that cancel classes.
    public function scopeClosures(Builder $query): Builder
    {
        return $query->whereIn('type', [CalendarDayType::Holiday->value, CalendarDayType::NoClass->value]);
    }
}
