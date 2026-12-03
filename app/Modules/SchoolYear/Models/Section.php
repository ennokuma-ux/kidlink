<?php

namespace App\Modules\SchoolYear\Models;

use App\Models\Student;
use App\Support\SectionPlacement;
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

    // Shows the section name alongside the age bounds stored on this section.
    public function getDisplayNameAttribute(): string
    {
        return self::formatLabel($this->name, $this->age_min_months, $this->age_max_months);
    }

    // Names a section by its age group, keeping any other name only to tell same-age sections apart.
    public static function formatLabel(string $name, ?int $min, ?int $max): string
    {
        $name = Student::sectionLabel($name);
        if ($min === null || $max === null) {
            return $name;
        }

        $ages = SectionPlacement::ageLabel($min, $max);
        if ($name === $ages) {
            return $ages;
        }

        return SectionPlacement::groupFor($min, $max) === null
            ? __('age_groups.section_with_ages', ['name' => $name, 'ages' => $ages])
            : __('age_groups.section_named', ['ages' => $ages, 'name' => $name]);
    }

    // Uses the shared age-group token when the section's bounds match a configured group.
    public function getColorTokenAttribute(): string
    {
        foreach (SectionPlacement::ranges() as $range) {
            if ($range['min'] === $this->age_min_months && $range['max'] === $this->age_max_months) {
                return \App\Support\RecordColors::token('section', $range['label']);
            }
        }

        return \App\Support\RecordColors::token('section', null);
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
