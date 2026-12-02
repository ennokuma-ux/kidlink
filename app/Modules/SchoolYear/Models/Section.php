<?php

namespace App\Modules\SchoolYear\Models;

use App\Models\User;
use App\Modules\SchoolYear\Enums\SectionSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Section extends Model
{
    protected $fillable = ['name', 'age_min_months', 'age_max_months', 'session', 'capacity', 'teacher_id'];

    protected $casts = [
        'age_min_months' => 'integer',
        'age_max_months' => 'integer',
        'session' => SectionSession::class,
        'capacity' => 'integer',
        'teacher_id' => 'integer',
    ];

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
}
