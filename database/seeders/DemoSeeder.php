<?php

namespace Database\Seeders;

use App\Games\GameCatalog;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Modules\Attendance\Enums\CorrectionStatus;
use App\Modules\Attendance\Enums\SheetStatus;
use App\Modules\Attendance\Events\AttendanceSubmitted;
use App\Modules\Attendance\Events\CorrectionRequested;
use App\Modules\Attendance\Models\AttendanceSheet;
use App\Modules\Eccd\Actions\FinalizeEccdEvaluation;
use App\Modules\Eccd\Actions\SaveEccdDetails;
use App\Modules\Eccd\Enums\Mark;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Models\EccdItem;
use App\Modules\Eccd\Services\EccdChecklist;
use App\Modules\Enrollment\Enums\EnrollmentStatus;
use App\Modules\Expert\Actions\RunExpertSystem;
use App\Modules\Expert\Enums\Trigger;
use App\Modules\Notifications\Actions\SendEccdReminders;
use App\Modules\SchoolYear\Actions\SaveAssessmentTerms;
use App\Modules\SchoolYear\AssessmentTermDates;
use App\Modules\Notifications\Events\AnnouncementPublished;
use App\Games\Events\GameAssigned;
use App\Modules\Profiling\Models\Guardian;
use App\Modules\Profiling\ParentChildLinks;
use App\Modules\SchoolYear\Enums\CalendarDayType;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Enums\SectionSession;
use App\Modules\SchoolYear\Models\CenterSetting;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use App\Support\SectionPlacement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Local demo data for showing KidLink to the team. Never run it against production.
class DemoSeeder extends Seeder
{
    use GuardsDemoDatabase;

    private const ADDRESS = [
        'address_barangay' => 'Igmaya-an',
        'address_city' => 'Don Salvador Benedicto',
        'address_province' => 'Negros Occidental',
        'address_region' => 'Region VI (Western Visayas)',
    ];

    // Children per section: first name, last name, sex, date of birth.
    private const CHILDREN = [
        'younger' => [
            ['Lia', 'Dela Cruz', 'Female', '2023-02-14'], ['Miguel', 'Dela Cruz', 'Male', '2023-03-02'],
            ['Andrea', 'Villanueva', 'Female', '2023-01-20'], ['Paolo', 'Garcia', 'Male', '2023-05-11'],
            ['Bea', 'Ramos', 'Female', '2022-12-30'], ['Nathan', 'Lopez', 'Male', '2024-04-08'],
        ],
        'older' => [
            ['Sofia', 'Mendoza', 'Female', '2021-09-17'], ['Gabriel', 'Torres', 'Male', '2021-11-03'],
            ['Isabel', 'Flores', 'Female', '2021-08-25'], ['Carlo', 'Aquino', 'Male', '2022-01-12'],
            ['Janelle', 'Castro', 'Female', '2021-10-06'], ['Rafael', 'Navarro', 'Male', '2021-12-19'],
        ],
        'morning' => [
            ['Kyla', 'Bautista', 'Female', '2022-04-22'], ['Joshua', 'Reyes', 'Male', '2022-06-14'],
            ['Mae', 'Santiago', 'Female', '2022-03-09'], ['Enzo', 'Domingo', 'Male', '2022-07-27'],
        ],
    ];

    // Builds the whole demo: accounts, school years, sections, children, attendance, and announcements.
    public function run(): void
    {
        if (! $this->maySeedDemoData()) {
            return;
        }

        if (! User::where('email', 'admin@kidlink.test')->exists()) {
            $this->call(DatabaseSeeder::class);
        }

        $admin = $this->rename('admin@kidlink.test', 'Elena', 'Gonzales');
        $maria = $this->rename('teacher@kidlink.test', 'Maria', 'Santos');
        $parent = $this->rename('parent@kidlink.test', 'Ana', 'Dela Cruz');
        $jose = User::firstOrCreate(['email' => 'cdw2@kidlink.test'], [
            'first_name' => 'Jose', 'last_name' => 'Reyes', 'role' => 'teacher', 'is_active' => true,
            'password' => Hash::make('password'),
        ]);

        $this->centerSettings();
        $year = $this->schoolYears($admin);
        $ranges = SectionPlacement::ranges();
        [$younger, $older] = array_values($ranges);
        [$youngerName, $olderName] = array_keys($ranges);
        $sections = [
            'younger' => $this->section($year, $youngerName, $younger['min'], $younger['max'], SectionSession::Morning, $maria),
            'older' => $this->section($year, $olderName, $older['min'], $older['max'], SectionSession::Afternoon, $maria),
            'morning' => $this->section($year, 'Morning', $older['min'], $older['max'], SectionSession::Morning, $jose),
        ];

        $children = [];
        foreach (self::CHILDREN as $sectionName => $rows) {
            foreach ($rows as $index => $row) {
                $children[$sectionName][] = $this->child($row, $sections[$sectionName], $year, $index);
            }
        }

        $lia = $children['younger'][0];
        $this->childLogin($lia);
        $this->linkParent($parent, [$lia, $children['younger'][1]]);
        $this->attendanceHistory($year, $sections['younger'], $children['younger'], $maria, $admin, true);
        $this->attendanceHistory($year, $sections['older'], $children['older'], $maria, $admin);
        $this->assignGames($maria, array_merge($children['younger'], $children['older']));
        $this->announcements($admin, $maria);
        $this->expertDemo($year, $maria, $lia, $children['younger'][1], $children['younger'][2]);
        app(RunExpertSystem::class)->execute(Trigger::Manual);
        app(SendEccdReminders::class)->execute();
    }

    // Links Lia to a dedicated Child Mode login so she can receive her own notifications.
    private function childLogin(Student $child): void
    {
        $login = User::firstOrCreate(['email' => 'lia@kidlink.test'], [
            'first_name' => $child->first_name, 'last_name' => $child->last_name,
            'role' => 'student', 'is_active' => true, 'password' => Hash::make('password'),
        ]);
        $child->update(['user_id' => $login->id]);
    }

    // Gives a seeded account a realistic name so screens read naturally.
    private function rename(string $email, string $first, string $last): User
    {
        $user = User::where('email', $email)->firstOrFail();
        $user->update(['first_name' => $first, 'last_name' => $last]);

        return $user;
    }

    // Fills the center profile with the Igmaya-an Child Development Center details.
    private function centerSettings(): void
    {
        $values = ['center_name' => 'Igmaya-an Child Development Center', 'barangay' => 'Igmaya-an',
            'municipality' => 'Don Salvador Benedicto', 'province' => 'Negros Occidental', 'region' => 'Region VI (Western Visayas)'];

        foreach ($values as $key => $value) {
            if ($setting = CenterSetting::query()->find($key)) {
                $setting->value = $value;
                $setting->save();
            }
        }
    }

    // Creates last year (closed) and this year (active) with the national holidays as calendar exceptions.
    private function schoolYears(User $admin): SchoolYear
    {
        $prior = SchoolYear::updateOrCreate(['label' => '2025-2026'], [
            'starts_on' => '2025-06-01', 'ends_on' => '2026-05-31', 'status' => SchoolYearStatus::Closed,
            'activated_at' => '2025-06-01 08:00', 'activated_by' => $admin->id,
            'closed_at' => '2026-05-31 17:00', 'closed_by' => $admin->id,
        ]);
        foreach (AssessmentTermDates::defaults($prior->starts_on, $prior->ends_on) as $dates) {
            $prior->assessmentTerms()->firstOrCreate(['number' => $dates['number']], $dates);
        }
        SchoolYear::where('status', SchoolYearStatus::Active)->where('label', '!=', '2026-2027')->update(['status' => SchoolYearStatus::Closed]);
        $year = SchoolYear::updateOrCreate(['label' => '2026-2027'], [
            'starts_on' => '2026-06-01', 'ends_on' => '2027-05-31', 'status' => SchoolYearStatus::Active,
            'activated_at' => '2026-06-01 08:00', 'activated_by' => $admin->id,
        ]);
        app(SaveAssessmentTerms::class)->execute($admin, $year, [
            ['starts_on' => '2026-06-01', 'ends_on' => '2026-08-31'],
            ['starts_on' => '2026-09-01', 'ends_on' => '2026-11-30'],
            ['starts_on' => '2026-12-01', 'ends_on' => '2027-05-31'],
        ]);

        $days = [
            ['2026-11-02', CalendarDayType::NoClass, "All Souls' Day"],
            ['2026-11-30', CalendarDayType::Holiday, 'Bonifacio Day'],
            ['2026-12-08', CalendarDayType::Holiday, 'Feast of the Immaculate Conception'],
            ['2026-12-11', CalendarDayType::Event, 'Family Day program'],
            ['2026-12-24', CalendarDayType::Holiday, 'Christmas Eve'],
            ['2026-12-25', CalendarDayType::Holiday, 'Christmas Day'],
            ['2026-12-30', CalendarDayType::Holiday, 'Rizal Day'],
        ];
        foreach ($days as [$date, $type, $title]) {
            $year->calendarDays()->firstOrCreate(['date' => $date, 'title' => $title], ['type' => $type, 'created_by' => $admin->id]);
        }

        return $year;
    }

    // Creates or updates one section of the active year with its assigned CDW.
    private function section(SchoolYear $year, string $name, int $min, int $max, SectionSession $session, User $cdw): Section
    {
        return $year->sections()->updateOrCreate(['name' => $name], [
            'age_min_months' => $min, 'age_max_months' => $max, 'session' => $session, 'capacity' => 20, 'teacher_id' => $cdw->id,
        ]);
    }

    // Creates a child with a basic profile, two guardians, and a continuing enrollment in the section.
    private function child(array $row, Section $section, SchoolYear $year, int $index): Student
    {
        [$first, $last, $sex, $born] = $row;
        $student = Student::firstOrCreate(['first_name' => $first, 'last_name' => $last], self::ADDRESS + [
            'sex' => $sex, 'date_of_birth' => $born, 'teacher_id' => $section->teacher_id, 'is_active' => true,
            'class_name' => $section->name,
            'academic_year' => $year->label, 'enrolled_date' => '2026-06-01',
            'dominant_hand' => $index % 5 === 3 ? 'Left' : 'Right', 'nickname' => $first,
            'address_street' => 'Purok '.(($index % 4) + 1),
        ]);

        if (Student::query()->whereKey($student->id)->withCompleteGuardian()->doesntExist()) {
            $this->guardian($student, 'mother', $index, true);
            $this->guardian($student, 'father', $index, false);
        }

        $ageMonths = CarbonImmutable::parse($born)->diffInMonths(CarbonImmutable::parse($year->starts_on));
        $student->enrollments()->firstOrCreate(['school_year_id' => $year->id], [
            'section_id' => $section->id, 'session' => $section->session, 'enrolled_on' => '2026-06-01',
            'age_months_at_start' => (int) $ageMonths, 'eligibility' => 'eligible', 'status' => EnrollmentStatus::Continuing,
        ]);

        return $student;
    }

    // Adds a mother or father with occupation and education taken from the official option lists.
    private function guardian(Student $student, string $relationship, int $index, bool $primary): void
    {
        $mother = $relationship === 'mother';
        $guardian = Guardian::create([
            'first_name' => $mother ? ['Rosa', 'Liza', 'Grace', 'Joy', 'Carmen', 'Nora'][$index % 6] : ['Ramon', 'Edgar', 'Danilo', 'Arnel', 'Felix', 'Rodel'][$index % 6],
            'last_name' => $student->last_name,
            'date_of_birth' => $mother ? (1990 + $index % 6).'-04-12' : (1987 + $index % 6).'-09-03',
            'occupation' => $mother ? ['Vendor', 'Teacher', 'Farmer', 'Seamstress', 'Barangay health worker', 'Homemaker'][$index % 6] : ['Farmer', 'Driver', 'Carpenter', 'Fisherman', 'OFW seafarer', 'Security guard'][$index % 6],
            'occupational_status' => $mother && $index % 6 === 5 ? 'unemployed' : 'employed',
            'educational_attainment' => ['high_school_graduate', 'college_graduate', 'elementary_graduate', 'technical_vocational_graduate'][$index % 4],
            'contact' => '0917'.str_pad((string) (1234500 + $index * 7 + ($mother ? 0 : 3)), 7, '0', STR_PAD_LEFT),
        ]);
        app(ParentChildLinks::class)->linkGuardian($student, $guardian, ['relationship' => $relationship, 'is_primary' => $primary]);
    }

    // Links the parent login to two siblings through one shared mother record and the parent access pivot.
    private function linkParent(User $parent, array $children): void
    {
        DB::transaction(function () use ($parent, $children): void {
            $links = app(ParentChildLinks::class);
            $shared = $children[0]->guardians()->wherePivot('relationship', 'mother')->firstOrFail();
            $shared->update(['user_id' => $parent->id, 'first_name' => 'Ana', 'last_name' => 'Dela Cruz']);

            foreach ($children as $child) {
                $own = $child->guardians()->wherePivot('relationship', 'mother')->first();
                if ($own && $own->isNot($shared)) {
                    $links->unlinkGuardian($child, $own);
                    $own->delete();
                }
                $links->linkGuardian($child, $shared, ['relationship' => 'mother', 'is_primary' => true]);
            }
        });
    }

    // Submits sheets for the last ten school days, with one approved and one pending correction.
    private function attendanceHistory(SchoolYear $year, Section $section, array $children, User $cdw, User $admin, bool $withStreak = false): void
    {
        $exceptions = $year->calendarDays()->whereIn('type', [CalendarDayType::Holiday, CalendarDayType::NoClass])->pluck('date')
            // Normalizes database dates for the calendar walk.
            ->map(fn ($date) => CarbonImmutable::parse($date)->toDateString())->all();
        $day = CarbonImmutable::today()->min(CarbonImmutable::parse($year->ends_on));
        $schoolDays = [];
        while (count($schoolDays) < 10 && $day->toDateString() >= $year->starts_on) {
            if ($day->isWeekday() && ! in_array($day->toDateString(), $exceptions, true)) {
                $schoolDays[] = $day;
            }
            $day = $day->subDay();
        }

        foreach (array_reverse($schoolDays) as $dayIndex => $date) {
            $sheet = AttendanceSheet::firstOrCreate(['section_id' => $section->id, 'date' => $date->toDateString()], [
                'school_year_id' => $year->id, 'status' => SheetStatus::Submitted,
                'submitted_at' => $date->setTime(9, 15), 'submitted_by' => $cdw->id,
            ]);
            foreach ($children as $childIndex => $child) {
                [$status, $arrival, $reason] = $withStreak && $childIndex === 0 && $dayIndex >= count($schoolDays) - 3
                    ? ['Absent', null, null] : $this->mark($dayIndex, $childIndex);
                Attendance::firstOrCreate(['student_id' => $child->id, 'date' => $date->toDateString()], [
                    'status' => $status, 'arrival_time' => $arrival, 'reason' => $reason,
                    'marked_by' => $cdw->id, 'attendance_sheet_id' => $sheet->id,
                ]);
            }
        }

        if ($withStreak && $schoolDays !== []) {
            $published = AttendanceSheet::query()->where('section_id', $section->id)
                ->whereDate('date', $schoolDays[0])->firstOrFail();
            AttendanceSubmitted::dispatch($published);
        }

        if (count($schoolDays) >= 6) {
            $this->corrections($children, $schoolDays, $cdw, $admin);
        }
    }

    // Shows a completed series, a third term due, and a missed second term in the demo.
    private function expertDemo(SchoolYear $year, User $cdw, Student $complete, Student $due, Student $overdue): void
    {
        $cohorts = [1 => [$complete, $due, $overdue], 2 => [$complete, $due], 3 => [$complete]];
        foreach ($year->assessmentTerms as $term) {
            $date = $term->starts_on;
            if ($date->lte(CarbonImmutable::today())) {
                foreach ($cohorts[$term->number] as $child) {
                    $this->demoAssessment($term->id, $cdw, $child, $date, $child->is($complete));
                }
            }
        }
    }

    // Creates a real checklist draft and lets the official finalization action convert its marks.
    private function demoAssessment(int $termId, User $cdw, Student $child, CarbonImmutable $date, bool $low): void
    {
        $draft = EccdEvaluation::query()->where('student_id', $child->id)->where('assessment_term_id', $termId)->first();
        if ($draft?->finalized_at !== null) {
            return;
        }

        $draft ??= app(SaveEccdDetails::class)->start($cdw, $child, [
            'term_id' => $termId, 'tested_on' => $date->toDateString(), 'place' => 'Igmaya-an Child Development Center',
            'siblings_count' => 1, 'birth_order' => 1, 'presently_studying' => true,
            'school_name' => 'Igmaya-an Child Development Center',
        ]);
        $targets = DB::table('eccd_scaled_scores')->where('instrument', $draft->instrument->value)
            ->where('age_min_months', '<=', $draft->age_total_months)->where('age_max_months', '>=', $draft->age_total_months)
            ->whereBetween('scaled', [1, 13])->orderBy('raw_min')->get()->groupBy('domain_id');
        $items = EccdItem::query()->where('instrument', $draft->instrument->value)->with('domain')
            ->orderBy('number')->orderBy('id')->get()->groupBy('domain_id');
        $marks = [];
        foreach ($items as $domainId => $domainItems) {
            $target = $low && $domainItems->first()->domain->key === 'gross_motor' ? 1 : 9;
            $raw = $targets[$domainId]->firstWhere('scaled', '>=', $target)->raw_min;
            foreach ($domainItems->values() as $index => $item) {
                $present = $index < $raw;
                $marks[] = ['evaluation_id' => $draft->id, 'item_id' => $item->id,
                    'mark' => $present ? Mark::Present->value : Mark::Absent->value,
                    'comment' => $present ? null : 'Skill was not yet demonstrated during the demo observation.'];
            }
        }

        DB::table('eccd_evaluation_items')->upsert($marks, ['evaluation_id', 'item_id'], ['mark', 'comment']);
        app(FinalizeEccdEvaluation::class)->execute($cdw, $draft, app(EccdChecklist::class)->token($draft->refresh()));
    }

    // Picks a believable status pattern: mostly present, some late, a few absent or excused.
    private function mark(int $dayIndex, int $childIndex): array
    {
        $seed = ($dayIndex * 7 + $childIndex * 3) % 20;

        return match (true) {
            $seed === 4 || $seed === 11 => ['Late', '08:'.(40 + $childIndex).':00', null],
            $seed === 7 => ['Absent', null, null],
            $seed === 15 => ['Excused', null, 'Fever, parent informed the CDW'],
            default => ['Present', null, null],
        };
    }

    // Adds one correction the Super Admin already approved and one waiting in the queue.
    private function corrections(array $children, array $schoolDays, User $cdw, User $admin): void
    {
        $approved = Attendance::where('student_id', $children[2]->id)->whereDate('date', $schoolDays[5]->toDateString())->first();
        if ($approved && $approved->corrections()->doesntExist()) {
            $approved->corrections()->create([
                'requested_by' => $cdw->id, 'from_status' => 'Absent', 'to_status' => 'Present',
                'reason' => 'The child arrived with her grandmother after the sheet was submitted.',
                'status' => CorrectionStatus::Approved, 'reviewed_by' => $admin->id,
                'reviewed_at' => $schoolDays[5]->setTime(14, 0), 'review_note' => 'Confirmed with the guardian.',
            ]);
            $approved->update(['status' => 'Present', 'corrected_at' => $schoolDays[5]->setTime(14, 0)]);
        }

        $pending = Attendance::where('student_id', $children[0]->id)->whereDate('date', $schoolDays[0]->toDateString())->first();
        if ($pending) {
            $request = $pending->corrections()->firstOrCreate(['status' => CorrectionStatus::Pending], [
                'requested_by' => $cdw->id, 'from_status' => $pending->status, 'to_status' => 'Excused',
                'reason' => 'The parent sent a medical certificate for this day.',
            ]);
            CorrectionRequested::dispatch($request);
        }
    }

    // Assigns every catalog game to the CDW's children so Child Mode has something to play.
    private function assignGames(User $cdw, array $children): void
    {
        $games = GameCatalog::all();
        $featured = array_key_first($games);
        foreach ($children as $child) {
            foreach ($games as $key => $game) {
                $assignment = StudentGameAssignment::firstOrCreate(
                    ['teacher_id' => $cdw->id, 'student_id' => $child->id, 'game_slug' => $game['slug']],
                    ['assigned_by' => $cdw->id],
                );
                if ($key === $featured && $child->user_id !== null) {
                    GameAssigned::dispatch($assignment);
                }
            }
        }
    }

    // Posts two announcements so the notification bell has something to show.
    private function announcements(User $admin, User $cdw): void
    {
        $welcome = Announcement::firstOrCreate(['title' => 'Welcome to School Year 2026-2027'], [
            'author_id' => $admin->id, 'is_pinned' => true, 'pinned_at' => now(),
            'body' => 'Classes run Monday to Friday. Please check the school calendar for holidays and the Family Day program on December 11.',
        ]);
        $familyDay = Announcement::firstOrCreate(['title' => 'Family Day on December 11'], [
            'author_id' => $cdw->id, 'tag' => 'urgent',
            'body' => 'Please bring a packed snack and wear something comfortable. Parents are welcome to join the games.',
        ]);
        AnnouncementPublished::dispatch($welcome);
        AnnouncementPublished::dispatch($familyDay);
    }
}
