<?php

namespace App\Modules\Profiling\Models;

use App\Models\Student;
use App\Modules\Profiling\Enums\PhotoReviewStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildPhotoReview extends Model
{
    protected $fillable = ['student_id', 'requested_by', 'path', 'status', 'consented_at', 'reviewed_by', 'reviewed_at', 'reason'];

    protected $casts = [
        'status' => PhotoReviewStatus::class,
        'consented_at' => 'immutable_datetime',
        'reviewed_at' => 'immutable_datetime',
    ];

    // Finds the child whose parent requested a new photo.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Limits a query to reviews that still need a decision.
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PhotoReviewStatus::Pending->value);
    }
}
