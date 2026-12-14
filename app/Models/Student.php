<?php

namespace App\Models;

use App\Modules\Enrollment\Models\Enrollment;
use App\Modules\Profiling\Enums\Handedness;
use App\Modules\Profiling\Models\Guardian;
use App\Support\SectionPlacement;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory;

    public const UNASSIGNED_SECTION = 'Unassigned';

    /**
     * The handedness a child account can be recorded with. "Not yet
     * established" is the neutral choice for toddlers whose dominant hand is
     * still undecided, and the default when no pick is made. Validation and
     * every form read from here so the list cannot drift between screens.
     */
    public const HANDS = [
        'Right',
        'Left',
        'Both',
        'Not yet established',
    ];

    // Lists localized labels for the stored handedness options.
    public static function handLabels(): array
    {
        return collect(Handedness::cases())->mapWithKeys(fn (Handedness $hand) => [$hand->value => $hand->label()])->all();
    }

    /**
     * The display label for this student's handedness. A value outside the
     * list renders as itself rather than blank, and an empty one falls back
     * to the neutral label so the column never shows nothing at all.
     */
    public function handLabel(): string
    {
        $value = (string) $this->dominant_hand;

        return self::handLabels()[$value] ?? ($value ?: __('student.hand_not_established'));
    }

    // Localizes the standard age groups and preserves custom section names.
    public static function sectionLabel(?string $section): string
    {
        $group = SectionPlacement::ranges()[$section] ?? null;

        return $group === null ? ($section ?: __('age_groups.unassigned')) : __('age_groups.'.$group['label']);
    }

    // Supplies the shared theme color for an age group or an unclassified record.
    public static function colorForSection(?string $section): string
    {
        return config('kidlink.theme.adult')[self::sectionColorToken($section)];
    }

    // Maps legacy class labels to their shared theme token.
    public static function sectionColorToken(?string $section): string
    {
        return \App\Support\RecordColors::token('section', SectionPlacement::ranges()[$section]['label'] ?? null);
    }

    // Picks a birthday near the midpoint of the configured section age range.
    public static function dateOfBirthForSection(?string $section): ?Carbon
    {
        $range = SectionPlacement::ranges()[$section] ?? null;

        return $range ? today()->subMonthsNoOverflow(intdiv($range['min'] + $range['max'], 2)) : null;
    }

    /**
     * Month the school year starts in. A child enrolled from June onwards
     * belongs to the year that begins that calendar year.
     */
    public const ACADEMIC_YEAR_START_MONTH = 6;

    /**
     * The academic year a date falls in, as "2026-2027".
     */
    public static function academicYearFor(?Carbon $date = null): string
    {
        $date ??= now();
        $start = $date->month >= self::ACADEMIC_YEAR_START_MONTH ? $date->year : $date->year - 1;

        return $start.'-'.($start + 1);
    }

    public static function currentAcademicYear(): string
    {
        return self::academicYearFor(now());
    }

    /**
     * Whether a value is a standard academic year (two consecutive years).
     * Academic years may also be custom labels such as "Summer 2026"; those
     * are valid to save but are not "standard".
     */
    public static function isValidAcademicYear(?string $value): bool
    {
        return \App\Support\AcademicYear::normalize($value) !== null;
    }

    /**
     * Years offered in pickers: the previous, current and next school year,
     * plus any year already stored (so an old record is never unselectable),
     * newest first.
     *
     * @param  iterable<string|null>  $existing
     * @return list<string>
     */
    public static function academicYearOptions(iterable $existing = []): array
    {
        $startYear = (int) substr(self::currentAcademicYear(), 0, 4);

        $years = collect([$startYear + 1, $startYear, $startYear - 1])
            ->map(fn ($y) => $y.'-'.($y + 1))
            ->merge(collect($existing)->map(fn ($y) => trim((string) $y))->filter())
            ->unique()
            ->sortDesc()
            ->values();

        // Standard years first (newest first), then custom labels A-Z.
        $standard = $years->filter(fn ($y) => self::isValidAcademicYear($y))->values();
        $custom = $years->reject(fn ($y) => self::isValidAcademicYear($y))->sort()->values();

        return $standard->merge($custom)->all();
    }

    protected $fillable = [
        'first_name',
        'last_name',
        'full_name',
        'sex',
        'date_of_birth',
        'address',
        'dominant_hand',
        'parent_id',
        'teacher_id',
        'user_id',
        'enrolled_date',
        'is_active',
        'father_name',
        'father_contact',
        'mother_name',
        'mother_contact',
        'siblings_count',
        'class_name',
        'academic_year',
        'middle_name',
        'name_extension',
        'nickname',
        'birthplace',
        'birth_registered',
        'religion',
        'ethnicity',
        'address_street',
        'address_barangay',
        'address_city',
        'address_province',
        'address_region',
        'photo_path',
        'photo_consent_at',
        'photo_consent_by',
    ];

    protected $hidden = ['photo_path', 'photo_consent_at', 'photo_consent_by'];

    protected $casts = [
        'color_helper' => 'boolean',
        'date_of_birth' => 'date',
        'enrolled_date' => 'date',
        'is_active' => 'boolean',
        'birth_registered' => 'boolean',
        'photo_consent_at' => 'datetime',
    ];

    // Includes current and previous guardian links for this child.
    public function guardianLinks(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
            ->withPivot('relationship', 'is_primary', 'unlinked_at')->withTimestamps();
    }

    // Lists only the guardians marked primary on an active link.
    public function primaryGuardians(): BelongsToMany
    {
        return $this->guardians()->wherePivot('is_primary', true)->orderBy('guardians.id');
    }

    // Finds the latest locked ECCD evaluation by test date and then ID.
    public function latestFinalizedEvaluation(): HasOne
    {
        return $this->hasOne(\App\Modules\Eccd\Models\EccdEvaluation::class)->ofMany(
            ['tested_on' => 'max', 'id' => 'max'],
            // Excludes draft or reopened evaluations from both ranking steps.
            fn (Builder $evaluations) => $evaluations->finalized(),
        );
    }

    // Lists the child's current guardians.
    public function guardians(): BelongsToMany
    {
        return $this->guardianLinks()->wherePivotNull('unlinked_at');
    }

    // Filters children with a current guardian whose identity and contact are recorded.
    public function scopeWithCompleteGuardian(Builder $query): Builder
    {
        return $query->whereHas('guardians',
            // Ignores legacy guardian rows missing a name, relationship, or contact.
            fn (Builder $guardians) => $guardians->whereRaw("trim(coalesce(guardians.first_name, '')) <> ''")
                ->whereRaw("trim(coalesce(guardians.last_name, '')) <> ''")
                ->whereRaw("trim(coalesce(guardians.contact, '')) <> ''")
                ->whereIn('guardian_student.relationship', array_column(\App\Modules\Profiling\Enums\GuardianRelationship::cases(), 'value'))
        );
    }

    // Looks up the child's placement for the active school year.
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)
            ->where('school_year_id', app(\App\Modules\SchoolYear\ActiveSchoolYear::class)->get()?->id);
    }

    // Displays the eager-loaded current section or the legacy class label.
    public function getSectionDisplayAttribute(): string
    {
        $section = $this->relationLoaded('currentEnrollment') ? $this->currentEnrollment?->section : null;

        return $section?->display_name ?? self::sectionLabel($this->class_name);
    }

    // Supplies the same section token as the teacher dashboard.
    public function getSectionTokenAttribute(): string
    {
        $section = $this->relationLoaded('currentEnrollment') ? $this->currentEnrollment?->section : null;

        return $section?->color_token ?? self::sectionColorToken($this->class_name);
    }

    // Lists the child's intake records across school years.
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    // Includes children linked to this login through a current guardian or a legacy parent association.
    public function scopeForGuardianLogin(Builder $query, int|\Illuminate\Contracts\Database\Query\Expression $userId): Builder
    {
        $normalized = \Illuminate\Support\Facades\DB::table('guardian_student')
            ->join('guardians', 'guardians.id', '=', 'guardian_student.guardian_id')
            ->whereColumn('guardian_student.student_id', 'students.id')->where('guardians.user_id', $userId);
        $legacy = \Illuminate\Support\Facades\DB::table('parent_student as prior_links')
            ->whereColumn('prior_links.student_id', 'students.id')->where('prior_links.parent_id', $userId);

        return $query->where(fn (Builder $children) => $children
            ->whereExists((clone $normalized)->whereNull('guardian_student.unlinked_at')->whereNull('guardians.deleted_at'))
            ->orWhere(fn (Builder $fallback) => $fallback->whereNotExists($normalized)
                ->where(fn (Builder $linked) => $linked->where('students.parent_id', $userId)->orWhereExists($legacy))));
    }

    // Detects a legacy login that would identify more than one child.
    public static function loginIsShared(int $userId): bool
    {
        return self::query()->where('user_id', $userId)->limit(2)->pluck('id')->count() > 1;
    }

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_id');
    }

    public function parents(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_id')
            ->withTimestamps();
    }

    public function teacher(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function attendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function activityAttendances(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ActivityAttendance::class);
    }

    public function eccdRecords(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(EccdRecord::class);
    }

    public function gameScores(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(GameScore::class);
    }

    public function getAgeAttribute(): int
    {
        return $this->date_of_birth?->age ?? 0;
    }

    /**
     * "Below 1" for babies under a year old (their age is 0), otherwise "N yrs".
     * Used by the age filter, the accounts table and the creation forms so a
     * zero is never shown as "0 yrs".
     */
    public static function ageLabel(int $age): string
    {
        return $age < 1 ? __('Below 1') : $age.' '.__('teacher.yrs');
    }

    /**
     * Ages offered in the age filter: below 1 through 5 always, so a filter
     * never silently lacks an age nobody happens to be enrolled at yet, plus
     * any older age already on record.
     *
     * @param  iterable<int>  $existing
     * @return list<int>
     */
    public static function ageFilterOptions(iterable $existing = []): array
    {
        return collect(range(0, 5))->merge($existing)->map(fn ($a) => (int) $a)->unique()->sort()->values()->all();
    }

    public function getNameAttribute(): string
    {
        return $this->full_name ?? "{$this->first_name} {$this->last_name}";
    }
}
