<?php

namespace App\Modules\SchoolYear\Models;

use App\Modules\SchoolYear\Enums\AssessmentTermStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssessmentTerm extends Model
{
    protected $fillable = ['number', 'name', 'starts_on', 'ends_on'];

    protected $casts = ['starts_on' => 'immutable_date:Y-m-d', 'ends_on' => 'immutable_date:Y-m-d'];

    // Identifies the numbered term and any custom name set by staff.
    public function label(): string
    {
        $numbered = __('eccd_terms.term', ['number' => $this->number]);

        return $this->name === null ? $numbered : __('eccd_terms.named_term', ['term' => $numbered, 'name' => $this->name]);
    }

    // Classifies the term using inclusive calendar dates.
    public function statusOn(CarbonInterface $date): AssessmentTermStatus
    {
        $day = $date->toDateString();

        return match (true) {
            $day < $this->starts_on->toDateString() => AssessmentTermStatus::Upcoming,
            $day > $this->ends_on->toDateString() => AssessmentTermStatus::Closed,
            default => AssessmentTermStatus::InProgress,
        };
    }

    // Stores the first day as a plain date so text comparisons on SQLite include it.
    protected function startsOn(): Attribute
    {
        return Attribute::make(set: static fn ($value): ?string => $value === null ? null : CarbonImmutable::parse($value)->toDateString());
    }

    // Stores the last day as a plain date so text comparisons on SQLite include it.
    protected function endsOn(): Attribute
    {
        return Attribute::make(set: static fn ($value): ?string => $value === null ? null : CarbonImmutable::parse($value)->toDateString());
    }

    // Finds the school year that owns the assessment term.
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }
}
