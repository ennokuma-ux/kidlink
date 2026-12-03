<?php

namespace App\Modules\Enrollment\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\RecordAudit;
use App\Modules\Enrollment\AgeAtSchoolStart;
use App\Modules\Enrollment\EnrollmentPlacement;
use App\Modules\Enrollment\EnrollmentRules;
use App\Modules\Enrollment\Enums\Eligibility;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\SchoolYear\ActiveSchoolYear;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EnrollChild
{
    // Receives the services used to plan, place, and audit a school-year intake.
    public function __construct(
        private ActiveSchoolYear $activeYear,
        private CenterSettings $settings,
        private EnrollmentPlacement $placement,
        private RecordAudit $audit,
    ) {}

    // Finds the active year and requires a new request when its intake year has closed.
    public function requireActive(?int $yearId = null): SchoolYear
    {
        $year = $this->activeYear->get();
        if ($year === null || ($yearId !== null && (int) $year->id !== $yearId)) {
            throw ValidationException::withMessages(['school_year' => __('enrollment.errors.active_year')]);
        }

        return $year;
    }

    // Creates the child's one enrollment in the active school year.
    public function execute(User $actor, Student $student, array $data, ?int $yearId = null, ?int $teacherId = null, string $prefix = ''): Enrollment
    {
        $year = $this->requireActive($yearId);

        return DB::transaction(function () use ($actor, $student, $data, $year, $teacherId, $prefix): Enrollment {
            $lockedYear = SchoolYear::query()->lockForUpdate()->findOrFail($year->id);
            if ($lockedYear->status !== SchoolYearStatus::Active) {
                throw ValidationException::withMessages(['school_year' => __('enrollment.errors.active_year')]);
            }

            return $this->persist($actor, $student, $lockedYear, $data, $teacherId, $prefix, $this->settings->values());
        }, config('kidlink.school_year.transaction_attempts'));
    }

    // Creates an intake for the Super Admin's verified CSV row with the target year locked.
    public function import(User $actor, Student $student, SchoolYear $year, array $data, array $settings): Enrollment
    {
        Gate::forUser($actor)->authorize('viewAny', Enrollment::class);
        $this->validateImportYear($year);
        $data['enrolled_on'] ??= $year->starts_on;

        return $this->persist($actor, $student, $year, $data, null, 'enrollment.', $settings);
    }

    // Allows imports into an active or historical year already recorded in KidLink.
    public function validateImportYear(SchoolYear $year): void
    {
        if ($year->status === SchoolYearStatus::Draft && $year->ends_on >= today()->toDateString()) {
            throw ValidationException::withMessages(['school_year' => __('enrollment.errors.import_year')]);
        }
    }

    // Computes the eligibility warning and resolves the year-specific placement before writing.
    public function prepare(SchoolYear $year, string $birthDate, array $data, ?int $teacherId, string $prefix = '', ?array $settings = null): array
    {
        EnrollmentRules::requireDateInYear($year, $data['enrolled_on'] ?? null, $prefix);
        $settings ??= $this->settings->values();
        $range = $this->settings->enrollmentAgeRangeMonths($settings);
        $age = AgeAtSchoolStart::months($birthDate, $year->starts_on);
        EnrollmentRules::requireMatchingAgeGroup($data['age_group'] ?? null, $age, $prefix);
        $eligibility = AgeAtSchoolStart::eligibility($birthDate, $year->starts_on, ...$range);

        if ($eligibility !== Eligibility::Eligible && blank($data['eligibility_reason'] ?? null)) {
            throw ValidationException::withMessages([
                $prefix.'eligibility_reason' => __('enrollment.errors.eligibility_reason', ['age' => $age, 'min' => $range[0], 'max' => $range[1]]),
            ]);
        }

        $section = $this->placement->section($year, $age, $data, $teacherId, $prefix);

        return $this->facility($settings, $data) + [
            'age_months_at_start' => $age,
            'eligibility' => $eligibility,
            'section_id' => $section?->id,
            'session' => $section?->session?->value ?? ($data['session'] ?? null),
        ];
    }

    // Locks the child, protects the unique school-year record, and persists validated details.
    private function persist(User $actor, Student $student, SchoolYear $year, array $data, ?int $teacherId, string $prefix, array $settings): Enrollment
    {
        $child = Student::query()->lockForUpdate()->findOrFail($student->id);
        Gate::forUser($actor)->authorize('create', [Enrollment::class, $child]);
        $this->requireGuardian($child);

        if ($child->enrollments()->where('school_year_id', $year->id)->exists()) {
            throw ValidationException::withMessages(['school_year' => __('enrollment.errors.already_enrolled')]);
        }

        $teacherId ??= $actor->role === 'teacher' ? $actor->id : null;
        $data['enrolled_on'] ??= today()->toDateString();
        $plan = $this->prepare($year, $child->date_of_birth->toDateString(), $data, $teacherId, $prefix, $settings);
        $data['past_eccd_experience'] = array_values(array_filter($data['past_eccd_experience'] ?? [],
            fn (array $item) => filled($item['service'] ?? null)));
        $status = EnrollmentStatus::from($data['status'] ?? EnrollmentStatus::Continuing->value);
        if ($status->requiresReason() && blank($data['status_reason'] ?? null)) {
            throw ValidationException::withMessages([$prefix.'status_reason' => __('enrollment.errors.status_reason')]);
        }
        $data['status'] = $status;

        $enrollment = $child->enrollments()->create($plan + Arr::except($data, ['section_name', 'age_group']) + ['school_year_id' => $year->id]);
        $enrollment->load('section.teacher');
        $provider = ($enrollment->section?->teacher ?? $child->teacher)?->full_name;
        if ($enrollment->service_provider === null && $provider !== null) {
            $enrollment->update(['service_provider' => mb_substr($provider, 0, config('kidlink.profiling.text_limit'))]);
        }

        if ($year->status === SchoolYearStatus::Active) {
            $this->syncCurrentPlacement($child, $year, $enrollment);
        }

        if ($enrollment->status->requiresReason()) {
            $this->audit->record($actor, AuditAction::EnrollmentStatusChanged, Enrollment::class, $enrollment->id,
                null, $enrollment->only(['status', 'status_reason']));
        }

        return $enrollment;
    }

    // Requires a complete current guardian before a child can enter a school year.
    public function requireGuardian(Student $child): void
    {
        if (Student::query()->whereKey($child->id)->withCompleteGuardian()->doesntExist()) {
            throw ValidationException::withMessages(['guardians' => __('records.guardian_required')]);
        }
    }

    // Keeps the active-year projection used by existing attendance and account screens up to date.
    public function syncCurrentPlacement(Student $student, SchoolYear $year, Enrollment $enrollment): void
    {
        $student->update([
            'teacher_id' => $enrollment->section === null ? $student->teacher_id : $enrollment->section->teacher_id,
            'class_name' => $enrollment->section?->name,
            'academic_year' => $year->label,
            'enrolled_date' => $enrollment->enrolled_on,
            'siblings_count' => $enrollment->siblings_count ?? $student->siblings_count,
        ]);
    }

    // Uses center settings to fill any blank facility fields on a new intake snapshot.
    private function facility(array $settings, array $data): array
    {
        return [
            'facility_name' => $data['facility_name'] ?? $settings['center_name'],
            'facility_region' => $data['facility_region'] ?? ($settings['region'] ?: null),
            'facility_province' => $data['facility_province'] ?? ($settings['province'] ?: null),
            'facility_city' => $data['facility_city'] ?? ($settings['municipality'] ?: null),
            'facility_barangay' => $data['facility_barangay'] ?? ($settings['barangay'] ?: null),
        ];
    }
}
