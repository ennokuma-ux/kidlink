<?php

namespace App\Modules\SchoolYear\Models;

use App\Models\Student;
use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\Enums\SectionSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['name', 'age_min_months', 'age_max_months', 'session', 'capacity', 'teacher_id', 'game_music', 'game_sounds'];

    protected $attributes = ['game_music' => true, 'game_sounds' => true];

    protected $casts = [
        'age_min_months' => 'integer',
        'age_max_months' => 'integer',
        'session' => SectionSession::class,
        'capacity' => 'integer',
        'teacher_id' => 'integer',
        'game_music' => 'boolean',
        'game_sounds' => 'boolean',
    ];

    // Shows standard age bands in the current language and preserves custom names.
    public function getDisplayNameAttribute(): string
    {
        return Student::sectionLabel($this->name);
    }

    // Finds the school year to which this section belongs.
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    // Returns the assigned CDW, including archived accounts for historical display.
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    // Returns the assigned CDW only while the account is eligible for assignment.
    public function activeTeacher(): BelongsTo
    {
        return $this->teacher()->activeChildDevelopmentWorkers();
    }

    // Lists placements assigned to this section.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // Lists the section's attendance sheets, including drafts.
    public function attendanceSheets(): HasMany
    {
        return $this->hasMany(AttendanceSheet::class);
    }

    // Lists ECCD evaluations that reference this section.
    public function evaluations(): HasMany
    {
        return $this->hasMany(EccdEvaluation::class);
    }
}
