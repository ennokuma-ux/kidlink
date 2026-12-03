<?php

namespace App\Modules\Enrollment;

use App\Modules\Enrollment\Enums\Breastfeeding;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Enums\Participation;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EnrollmentRules
{
    // Rejects an enrollment date outside the inclusive bounds of its school year.
    public static function requireDateInYear(SchoolYear $year, ?string $date, string $prefix = ''): void
    {
        if ($date !== null && ! $year->containsDate($date)) {
            throw ValidationException::withMessages([$prefix.'enrolled_on' => __('hardening.enrollment_date', [
                'start' => $year->starts_on,
                'end' => $year->ends_on,
            ])]);
        }
    }

    // Checks the posted age group against the configured groups.
    public static function ageGroupRule(): array
    {
        return ['nullable', Rule::in(array_keys(\App\Support\SectionPlacement::ranges()))];
    }

    // Rejects a posted age group that disagrees with the computed calendar-month age.
    public static function requireMatchingAgeGroup(?string $group, int $months, string $prefix = ''): void
    {
        if ($group !== null && $group !== \App\Support\SectionPlacement::forMonths($months)) {
            throw ValidationException::withMessages([$prefix.'age_group' => __('records.age_mismatch')]);
        }
    }

    // Validates school-year intake and service fields for both web forms and CSV rows.
    public static function rules(string $prefix = ''): array
    {
        $notes = ['nullable', 'string', 'max:'.config('kidlink.enrollment.notes_limit')];
        $text = ['nullable', 'string', 'max:'.config('kidlink.profiling.text_limit')];
        $count = ['nullable', 'integer', 'min:0', 'max:'.config('kidlink.enrollment.intake_count_limit')];
        $date = ['nullable', 'date_format:Y-m-d'];
        $boolean = ['nullable', 'boolean'];
        $experience = $prefix.'past_eccd_experience.*';
        $reasonStatuses = collect(EnrollmentStatus::cases())
            ->filter(fn (EnrollmentStatus $status) => $status->requiresReason())->pluck('value')->implode(',');

        $rules = [
            'section_id' => ['nullable', 'integer'],
            'age_group' => self::ageGroupRule(),
            'session' => ['nullable', Rule::enum(SectionSession::class)],
            'enrolled_on' => $date,
            'status' => ['nullable', Rule::enum(EnrollmentStatus::class)],
            'status_reason' => [...$notes, 'required_if:'.$prefix.'status,'.$reasonStatuses],
            'eligibility_reason' => $notes,
            'participation' => ['nullable', Rule::enum(Participation::class)],
            'participation_amount' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'past_eccd_experience' => ['nullable', 'array', 'list', 'max:'.config('kidlink.enrollment.experience_limit')],
            'past_eccd_experience.*' => ['array:service_type,service,from,to'],
            'past_eccd_experience.*.service_type' => $text,
            'past_eccd_experience.*.service' => [...$text, 'required_with:'.$experience.'.service_type,'.$experience.'.from,'.$experience.'.to'],
            'past_eccd_experience.*.from' => $date,
            'past_eccd_experience.*.to' => [...$date, 'after_or_equal:'.$experience.'.from'],
            'birth_order' => ['nullable', 'integer', 'min:1', 'max:'.config('kidlink.enrollment.intake_count_limit')],
            'siblings_count' => $count,
            'facility_name' => $text,
            'facility_region' => $text,
            'facility_province' => $text,
            'facility_city' => $text,
            'facility_barangay' => $text,
            'facility_street' => $text,
            'service_provider' => $text,
            'breastfeeding' => ['nullable', Rule::enum(Breastfeeding::class)],
            'breastfeeding_months' => $count,
            'supplementary_feeding' => $boolean,
            'supplementary_feeding_days' => $count,
            'has_disability' => $boolean,
            'disability' => $notes,
            'disability_cause' => $notes,
            'referred_for_disability' => $boolean,
            'disability_referral_details' => $notes,
            'listahanan' => $boolean,
            'pantawid_beneficiary' => $boolean,
            'pantawid_household_id' => $text,
        ];

        return collect($rules)->mapWithKeys(fn (array $rule, string $field) => [$prefix.$field => $rule])->all();
    }

    // Maps intake attributes to the labels that appear on enrollment screens.
    public static function attributes(string $prefix = ''): array
    {
        return collect(array_keys(self::rules()))
            ->filter(fn (string $field) => $field !== 'past_eccd_experience.*')
            ->mapWithKeys(fn (string $field) => [$prefix.$field => __('enrollment.fields.'.str_replace('past_eccd_experience.*.', '', $field))])
            ->all();
    }

    // Validates the section and enum filters on the school year enrollment list.
    public static function filters(): array
    {
        return [
            'section_id' => ['nullable', 'integer'],
            'age_group' => self::ageGroupRule(),
            'status' => ['nullable', Rule::enum(EnrollmentStatus::class)],
            'eligibility' => ['nullable', Rule::enum(Eligibility::class)],
        ];
    }
}
