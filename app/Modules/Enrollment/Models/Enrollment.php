<?php

namespace App\Modules\Enrollment\Models;

use App\Models\Student;
use App\Modules\Enrollment\Enums\Breastfeeding;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Enums\Participation;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $fillable = [
        'student_id', 'school_year_id', 'section_id', 'session', 'enrolled_on', 'status', 'status_reason',
        'participation', 'participation_amount', 'past_eccd_experience', 'age_months_at_start', 'eligibility',
        'eligibility_reason', 'birth_order', 'siblings_count', 'facility_name', 'facility_region', 'facility_province',
        'facility_city', 'facility_barangay', 'facility_street', 'service_provider', 'breastfeeding', 'breastfeeding_months',
        'supplementary_feeding', 'supplementary_feeding_days', 'has_disability', 'disability', 'disability_cause',
        'referred_for_disability', 'disability_referral_details', 'listahanan', 'pantawid_beneficiary', 'pantawid_household_id',
    ];

    protected $casts = [
        'session' => SectionSession::class,
        'enrolled_on' => 'date',
        'status' => EnrollmentStatus::class,
        'participation' => Participation::class,
        'participation_amount' => 'decimal:2',
        'past_eccd_experience' => 'array',
        'age_months_at_start' => 'integer',
        'eligibility' => Eligibility::class,
        'breastfeeding' => Breastfeeding::class,
        'supplementary_feeding' => 'boolean',
        'has_disability' => 'boolean',
        'referred_for_disability' => 'boolean',
        'listahanan' => 'boolean',
        'pantawid_beneficiary' => 'boolean',
    ];

    // Finds the child whose intake was recorded.
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    // Finds the school year associated with the record.
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    // Finds the year-specific section if the child has a placement.
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    // Loads the section suggested by the unplaced enrollment query.
    public function suggestedSection(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'suggested_section_id');
    }
}
