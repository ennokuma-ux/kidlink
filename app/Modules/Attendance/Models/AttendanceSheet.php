<?php

namespace App\Modules\Attendance\Models;

use App\Models\Attendance;
use App\Models\User;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceSheet extends Model
{
    protected $fillable = ['school_year_id', 'section_id', 'date', 'status', 'submitted_at', 'submitted_by'];

    protected $attributes = ['status' => SheetStatus::Draft->value, 'revision' => 1];

    protected $casts = ['date' => 'immutable_date', 'status' => SheetStatus::class, 'submitted_at' => 'immutable_datetime', 'revision' => 'integer'];

    // Finds the section responsible for this sheet.
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    // Finds the CDW who submitted the sheet.
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    // Lists the latest published attendance values for the locked sheet.
    public function records(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    // Lists provisional marks stored separately from published attendance.
    public function draftMarks(): HasMany
    {
        return $this->hasMany(AttendanceDraftMark::class, 'attendance_sheet_id');
    }

    // Selects sheets that have been submitted.
    public function scopeSubmitted(Builder $query): Builder
    {
        return $query->where('status', SheetStatus::Submitted->value);
    }
}
