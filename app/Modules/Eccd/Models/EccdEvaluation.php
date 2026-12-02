<?php

namespace App\Modules\Eccd\Models;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Enums\EvaluationStatus;
use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\StartPoint;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EccdEvaluation extends Model
{
    protected $fillable = [
        'student_id', 'school_year_id', 'enrollment_id', 'section_id', 'instrument', 'sequence', 'window_min_months',
        'window_max_months', 'tested_on', 'age_years', 'age_months', 'age_days', 'age_total_months', 'examiner_id',
        'examiner_name', 'place', 'start_point', 'status', 'revision', 'finalized_at', 'finalized_by',
        'siblings_count', 'birth_order', 'presently_studying', 'school_name', 'examiner_notes',
        'sum_scaled', 'standard_score', 'interpretation_band', 'needs_referral',
    ];

    protected $casts = [
        'instrument' => Instrument::class,
        'start_point' => StartPoint::class,
        'status' => EvaluationStatus::class,
        'tested_on' => 'immutable_date',
        'finalized_at' => 'immutable_datetime',
        'presently_studying' => 'boolean',
        'examiner_notes' => 'array',
        'needs_referral' => 'boolean',
    ];

    // Limits a query to assessments that are published and locked.
    public function scopeFinalized(Builder $query): Builder
    {
        return $query->where('status', EvaluationStatus::Finalized->value);
    }

    // Finds the child who was assessed.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Finds the saved account while retaining the printed examiner name if it is removed.
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    // Finds the official overall interpretation saved on finalization.
    public function interpretation(): BelongsTo
    {
        return $this->belongsTo(EccdInterpretationBand::class, 'interpretation_band');
    }

    // Finds the marks and corresponding comments in this evaluation.
    public function marks(): HasMany
    {
        return $this->hasMany(EccdEvaluationItem::class, 'evaluation_id');
    }

    // Finds the published domain results for this evaluation.
    public function scores(): HasMany
    {
        return $this->hasMany(EccdDomainScore::class, 'evaluation_id');
    }
}
