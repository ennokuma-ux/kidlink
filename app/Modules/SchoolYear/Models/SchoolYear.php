<?php

namespace App\Modules\SchoolYear\Models;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class SchoolYear extends Model
{
    protected $fillable = ['label', 'starts_on', 'ends_on', 'status', 'activated_at', 'activated_by', 'closed_at', 'closed_by'];

    protected $casts = [
        'status' => SchoolYearStatus::class,
        'activated_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => SchoolYearStatus::Draft->value,
        'activated_at' => null,
        'activated_by' => null,
        'closed_at' => null,
        'closed_by' => null,
    ];

    protected $hidden = ['legacy_imported'];

    // Lists sections in this school year.
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    // Lists calendar exceptions in this school year.
    public function calendarDays(): HasMany
    {
        return $this->hasMany(SchoolCalendarDay::class);
    }

    // Lists the school's ECCD assessment terms in their numbered order.
    public function assessmentTerms(): HasMany
    {
        return $this->hasMany(AssessmentTerm::class)->orderBy('number');
    }

    // Lists the enrollment records held under this school year.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // Tests whether a date falls within the year, including both endpoints.
    public function containsDate(string $date): bool
    {
        return $this->starts_on <= $date && $date <= $this->ends_on;
    }

    // Applies the weekday schedule and any closures recorded for the date.
    public function isSchoolDay(CarbonInterface $date): bool
    {
        return $this->isScheduledWeekday($date)
            && $this->calendarDays()->where('date', $date->toDateString())->closures()->doesntExist();
    }

    // Checks the year boundaries and ordinary weekday schedule without querying exceptions.
    public function isScheduledWeekday(CarbonInterface $date): bool
    {
        return $this->containsDate($date->toDateString()) && $date->isoWeekday() <= CarbonInterface::FRIDAY;
    }

    // Reports whether the year's sections and calendar can be changed.
    public function isEditable(): bool
    {
        return $this->status !== SchoolYearStatus::Closed;
    }

    // Locks the latest year state before a section or calendar change.
    public function lockForEdits(): self
    {
        $year = self::query()->lockForUpdate()->findOrFail($this->getKey());

        if (! $year->isEditable()) {
            throw ValidationException::withMessages(['school_year' => __('school_year.errors.closed_read_only')]);
        }

        return $year;
    }
}
