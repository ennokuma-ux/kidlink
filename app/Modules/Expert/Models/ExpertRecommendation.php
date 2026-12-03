<?php

namespace App\Modules\Expert\Models;

use App\Models\Student;
use App\Models\User;
use App\Modules\Expert\Enums\RecommendationStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExpertRecommendation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'rule_snapshot' => 'array', 'facts_snapshot' => 'array', 'rule_version' => 'integer',
        'severity' => Severity::class, 'status' => RecommendationStatus::class, 'trigger' => Trigger::class,
        'reviewed_at' => 'immutable_datetime', 'resolved_at' => 'immutable_datetime', 'followed_up_at' => 'immutable_datetime',
    ];

    // Finds the child named in this recommendation.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Finds the current rule associated with this historical snapshot.
    public function rule(): BelongsTo
    {
        return $this->belongsTo(ExpertRule::class, 'rule_id');
    }

    // Finds the school year recorded at generation.
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    // Finds the section recorded at generation.
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    // Finds the family-facing message sent for this recommendation.
    public function interventionShare(): HasOne
    {
        return $this->hasOne(InterventionShare::class);
    }

    // Finds the CDW who reviewed this recommendation.
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
