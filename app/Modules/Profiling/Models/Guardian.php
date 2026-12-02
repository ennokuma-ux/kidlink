<?php

namespace App\Modules\Profiling\Models;

use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Enums\EducationalAttainment;
use App\Modules\Profiling\Enums\OccupationalStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Guardian extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'first_name', 'last_name', 'middle_name', 'date_of_birth',
        'occupation', 'occupational_status', 'educational_attainment', 'contact',
        'address_street', 'address_barangay', 'address_city', 'address_province', 'address_region',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'occupational_status' => OccupationalStatus::class,
        'educational_attainment' => EducationalAttainment::class,
    ];

    // Finds the optional parent login for this person.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Lists the children with a current link to this guardian.
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardian_student')->wherePivotNull('unlinked_at');
    }

    // Computes age from the date of birth when known.
    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    // Combines the guardian's recorded name parts.
    public function getNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->middle_name, $this->last_name])));
    }
}
