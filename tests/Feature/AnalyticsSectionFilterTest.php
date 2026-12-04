<?php

namespace Tests\Feature;

use App\Models\GameScore;
use App\Models\Student;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class AnalyticsSectionFilterTest extends TestCase
{
    use CreatesEccdFixtures;
    use RefreshDatabase;

    private User $teacher;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->teacher = User::create([
            'first_name' => 'Teach', 'last_name' => 'Er',
            'email' => 'teacher@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);

        $this->admin = User::create([
            'first_name' => 'Super', 'last_name' => 'Admin',
            'email' => 'admin@test.local', 'password' => Hash::make('password123'),
            'role' => 'super_admin', 'is_active' => true,
        ]);
    }

    // Creates a child with game progress and a finalized domain result.
    private function makeStudent(string $first, string $last, string $section, int $accuracy, ?User $teacher = null): Student
    {
        $student = Student::create([
            'first_name' => $first, 'last_name' => $last, 'sex' => 'Female',
            'date_of_birth' => Student::dateOfBirthForSection($section),
            'class_name' => $section, 'teacher_id' => ($teacher ?? $this->teacher)->id,
            'is_active' => true, 'enrolled_date' => now()->subMonths(2),
        ]);

        GameScore::create([
            'student_id' => $student->id, 'game_type' => 'letters', 'level' => 1,
            'score' => $accuracy, 'total' => 100, 'mistakes' => 0,
            'percentage' => $accuracy,
        ]);

        $this->storedEccdDomain($student, 'Fine Motor', raw: 0);

        return $student;
    }

    // Uses distinct theme colors for both age groups and the shared neutral token elsewhere.
    public function test_each_section_has_its_own_colour_and_unknown_values_stay_neutral(): void
    {
        $colors = array_map([Student::class, 'colorForSection'], array_keys(\App\Support\SectionPlacement::ranges()));
        $this->assertCount(count($colors), array_unique($colors), 'every section needs a distinct colour');

        foreach (array_keys(\App\Support\SectionPlacement::ranges()) as $section) {
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', Student::colorForSection($section));
        }

        $this->assertSame(config('kidlink.theme.adult.record-neutral'), Student::colorForSection(null));
        $this->assertSame(config('kidlink.theme.adult.record-neutral'), Student::colorForSection('Toddlers'));
        $this->assertSame(Student::UNASSIGNED_SECTION, Student::sectionLabel(null));
    }

    // Shows the section picker, section colors, and the cohort sort control.
    public function test_teacher_analytics_offers_the_filter_controls_and_coloured_legend(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics');

        $response->assertOk()
            ->assertViewIs('teacher.analytics-select')
            ->assertSee(route('teacher.dashboard', ['section' => '2-3 years old']))
            ->assertSee(route('teacher.dashboard', ['section' => '3 years to 4 years 11 months']))
            ->assertSee('background-color: '.Student::colorForSection('2-3 years old'), false)
            ->assertSee('background-color: '.Student::colorForSection('3 years to 4 years 11 months'), false);

        $this->get('/teacher/analytics?scope=all')->assertOk()->assertSee('name="sort"', false);
    }

    // Limits analytics and the age distribution to the selected section.
    public function test_teacher_section_filter_narrows_the_whole_page(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $all = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all');
        $filtered = $this->actingAs($this->teacher)->get('/teacher/analytics?section=' . urlencode('2-3 years old'));

        $this->assertSame(2, $all->viewData('summary')['students']);
        $this->assertSame(1, $filtered->viewData('summary')['students']);

        $this->assertSame(2, array_sum($all->viewData('ageDistribution')));
        $this->assertSame(1, array_sum($filtered->viewData('ageDistribution')));

        $this->assertSame('2-3 years old', $filtered->viewData('section'));
        $this->assertSame(2, $filtered->viewData('totalStudents'));
    }

    // Checks that teacher only sections they actually have are offered.
    public function test_teacher_only_sections_they_actually_have_are_offered()
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics');

        $this->assertSame(['2-3 years old'], $response->viewData('availableSections'));
    }

    // Ignores an unknown section when the whole cohort is selected.
    public function test_unknown_section_falls_back_to_every_student(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all&section=nursery');

        $response->assertOk();
        $this->assertSame('', $response->viewData('section'));
        $this->assertSame(2, $response->viewData('summary')['students']);
    }

    // Checks that section order and alphabetical order produce different rankings.
    public function test_teacher_students_can_be_sorted_by_section_then_name(): void
    {
        $this->makeStudent('Bea', 'Young', '3 years to 4 years 11 months', 40);
        $this->makeStudent('Cara', 'Young', '2-3 years old', 40);
        $this->makeStudent('Ana', 'Young', '2-3 years old', 40);

        $bySection = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all&sort=section');
        $byName = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all&sort=name');
        $byPerformance = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all&sort=performance');

        $this->assertSame(['Ana Young', 'Cara Young', 'Bea Young'], array_column($bySection->viewData('scoreRows'), 'name'));
        $this->assertSame(['Ana Young', 'Bea Young', 'Cara Young'], array_column($byName->viewData('scoreRows'), 'name'));
        $this->assertSame('performance', $byPerformance->viewData('sort'));
        $this->assertCount(3, $byPerformance->viewData('scoreRows'));
    }

    // Checks that legend counts every section even while filtering.
    public function test_legend_counts_every_section_even_while_filtering()
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $filtered = $this->actingAs($this->teacher)->get('/teacher/analytics?section=' . urlencode('2-3 years old'));

        $legend = collect($filtered->viewData('sectionLegend'))->keyBy('label');

        $this->assertSame(1, $legend['2-3 years old']['total']);
        $this->assertSame(1, $legend['3 years to 4 years 11 months']['total']);
        $this->assertSame(Student::colorForSection('3 years to 4 years 11 months'), $legend['3 years to 4 years 11 months']['color']);
    }

    // Keeps legacy unassigned students in the cohort with a neutral color.
    public function test_unassigned_students_get_the_neutral_colour_and_sort_last(): void
    {
        $legacy = Student::create([
            'first_name' => 'Old', 'last_name' => 'Row', 'sex' => 'Female',
            'date_of_birth' => now()->subYears(4), 'class_name' => null,
            'teacher_id' => $this->teacher->id, 'is_active' => true, 'enrolled_date' => now(),
        ]);

        GameScore::create([
            'student_id' => $legacy->id, 'game_type' => 'letters', 'level' => 1,
            'score' => 40, 'total' => 100, 'mistakes' => 0,
        ]);
        $this->storedEccdDomain($legacy, 'Fine Motor', raw: 0);

        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all');

        $legend = collect($response->viewData('sectionLegend'))->keyBy('label');

        $this->assertTrue($legend->has(Student::UNASSIGNED_SECTION));
        $this->assertSame(config('kidlink.theme.adult.record-neutral'), $legend[Student::UNASSIGNED_SECTION]['color']);

        $names = array_column($response->viewData('scoreRows'), 'name');
        $this->assertSame('Old Row', end($names));
    }

    // Shows the Super Admin a section picker and cohort sorting.
    public function test_admin_analytics_offers_the_filter_controls(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        $response = $this->actingAs($this->admin)->get('/admin/analytics');

        $response->assertOk()
            ->assertViewIs('admin.analytics-select')
            ->assertSee(route('admin.analytics.index', ['section' => '2-3 years old']))
            ->assertSee(__('age_groups.younger'));

        $this->get('/admin/analytics?scope=all')->assertOk()->assertSee('name="sort"', false);
    }

    // Keeps the weekly chart, description, and legend together beside the attendance table.
    public function test_admin_weekly_attendance_groups_the_chart_and_legend_in_one_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/analytics?scope=all')->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $chartColumn = '//canvas[@id="weeklyBreakdownChart"]/../..';

        $this->assertSame(1, (int) $xpath->evaluate('count('.$chartColumn.'/*[@id="weeklyBreakdownChart-note"])'));
        $this->assertGreaterThan(0, (int) $xpath->evaluate('count('.$chartColumn.'//*[@data-attendance-mark])'));
        $this->assertSame(1, (int) $xpath->evaluate('count('.$chartColumn.'/following-sibling::*[1]/table)'));
    }

    // Scopes the ranking to one section and keeps the center-wide class counts.
    public function test_admin_section_filter_narrows_the_student_tables(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 90);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $all = $this->actingAs($this->admin)->get('/admin/analytics?scope=all');
        $filtered = $this->actingAs($this->admin)->get('/admin/analytics?section=' . urlencode('3 years to 4 years 11 months'));

        $this->assertCount(2, $all->viewData('topStudents'));
        $this->assertSame(['Ben Cruz'], $filtered->viewData('topStudents')->pluck('name')->all());
        $this->assertSame(['Ben Cruz'], $filtered->viewData('needsSupport')->pluck('name')->all());

        $sections = collect($filtered->viewData('classDistribution'))->keyBy('class_name');
        $this->assertCount(2, $sections);
        $this->assertSame(1, $sections[__('age_groups.younger')]['total']);
        $this->assertSame(1, $sections[__('age_groups.older')]['total']);
    }

    // Orders the Super Admin leaderboard by section when requested.
    public function test_admin_top_students_are_grouped_by_section(): void
    {
        $this->makeStudent('Zoe', 'Young', '2-3 years old', 95);
        $this->makeStudent('Ana', 'Young', '3 years to 4 years 11 months', 60);

        $response = $this->actingAs($this->admin)->get('/admin/analytics?scope=all&sort=section');

        $this->assertSame(['Zoe Young', 'Ana Young'], $response->viewData('topStudents')->pluck('name')->all());
    }

    // Orders the Super Admin leaderboard alphabetically across sections.
    public function test_admin_sort_by_name_ignores_section_grouping(): void
    {
        $this->makeStudent('Zoe', 'Young', '2-3 years old', 95);
        $this->makeStudent('Ana', 'Young', '3 years to 4 years 11 months', 60);

        $response = $this->actingAs($this->admin)->get('/admin/analytics?scope=all&sort=name');

        $this->assertSame(['Ana Young', 'Zoe Young'], $response->viewData('topStudents')->pluck('name')->all());
    }

    // Keeps the canonical section colors in the Super Admin breakdown.
    public function test_admin_class_breakdown_carries_section_colours(): void
    {
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $rows = collect($this->actingAs($this->admin)->get('/admin/analytics?scope=all')->viewData('classDistribution'))
            ->keyBy('class_name');

        $this->assertSame(Student::colorForSection('2-3 years old'), $rows[__('age_groups.younger')]['color']);
        $this->assertSame(Student::colorForSection('3 years to 4 years 11 months'), $rows[__('age_groups.older')]['color']);
        $this->assertNotSame($rows[__('age_groups.younger')]['color'], $rows[__('age_groups.older')]['color']);
    }

    // Prevents a CDW from filtering analytics to another CDW's section.
    public function test_teacher_cannot_filter_analytics_to_another_teachers_section(): void
    {
        $other = User::create([
            'first_name' => 'Other', 'last_name' => 'Teacher',
            'email' => 'other@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);

        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40, $other);

        $this->assertSame(
            ['2-3 years old'],
            $this->actingAs($this->teacher)->get('/teacher/analytics')->viewData('availableSections')
        );

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all&section=' . urlencode('3 years to 4 years 11 months'));
        $this->assertSame('', $response->viewData('section'));
        $this->assertSame(1, $response->viewData('summary')['students']);
    }

    // Orders both game rankings by accuracy across pages when that sort is selected.
    public function test_admin_accuracy_sort_applies_before_pagination(): void
    {
        config(['kidlink.analytics.ranking_page_size' => 1]);
        $this->makeStudent('Ana', 'Young', '2-3 years old', 60);
        $this->makeStudent('Zoe', 'Young', '3 years to 4 years 11 months', 95);

        $first = $this->actingAs($this->admin)->get('/admin/analytics?scope=all&sort=performance')->assertOk();
        $second = $this->get('/admin/analytics?scope=all&sort=performance&top_page=2&support_page=2')->assertOk();

        $this->assertSame(['Zoe Young'], $first->viewData('topStudents')->pluck('name')->all());
        $this->assertSame(['Ana Young'], $second->viewData('topStudents')->pluck('name')->all());
        $this->assertSame(['Ana Young'], $first->viewData('needsSupport')->pluck('name')->all());
        $this->assertSame(['Zoe Young'], $second->viewData('needsSupport')->pluck('name')->all());
        $this->assertSame($first->viewData('narration')['top'], $second->viewData('narration')['top']);
    }

    // Offers individual analytics for the CDW's available child.
    public function test_teacher_analytics_offers_a_student_filter(): void
    {
        $student = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $response = $this->actingAs($this->teacher)->get('/teacher/analytics')
            ->assertOk()
            ->assertViewIs('teacher.analytics-select')
            ->assertSee(__('analytics.scope_individual_title'))
            ->assertSee('student='.$student->id, false)
            ->assertSee('Ana Reyes');

        $this->assertSame([$student->id], $response->viewData('allStudents')->modelKeys());
    }

    // Scopes performance and recommendations to the selected child.
    public function test_teacher_student_filter_narrows_every_figure_to_that_child(): void
    {
        $ana = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 90);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?student=' . $ana->id);

        $response->assertOk();
        $this->assertSame($ana->id, $response->viewData('selectedStudent')->id);
        $this->assertSame(1, $response->viewData('summary')['students']);

        $this->assertSame(90, $response->viewData('summary')['avg_game_pct']);
        $this->assertSame(1, $response->viewData('summary')['games_played']);

        $this->assertSame([], $response->viewData('ageDistribution'));

        $this->assertCount(0, $response->viewData('recommendations'));
        $this->assertSame([$ana->id], $response->viewData('missingRecords')->getCollection()->pluck('id')->all());
    }

    // Omits class standings and leaderboards from the individual view.
    public function test_teacher_individual_view_hides_class_wide_blocks(): void
    {
        $ana = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?student=' . $ana->id);

        $response->assertOk()
            ->assertSee('Ana Reyes')
            ->assertDontSee('data-standings>', false);

        $this->assertSame([], $response->viewData('topicStandings'));
        $this->assertSame([], $response->viewData('topicLeaderboards'));
    }

    // Switches attendance analytics between seven days and the selected month's weeks.
    public function test_attendance_period_can_be_switched_to_a_month_or_another_week(): void
    {
        $ana = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        $week = $this->actingAs($this->teacher)->get('/teacher/analytics?student=' . $ana->id . '&att_mode=week&att_date=2026-03-11');
        $week->assertOk()->assertSee('att_mode=month', false);
        $this->assertSame('week', $week->viewData('attendancePeriod')['mode']);
        $this->assertCount(7, $week->viewData('weeklyBreakdown'));
        $this->assertSame('2026-03-09', $week->viewData('weeklyBreakdown')[0]['date']);

        $month = $this->actingAs($this->teacher)->get('/teacher/analytics?student=' . $ana->id . '&att_mode=month&att_date=2026-02-10');
        $this->assertSame('month', $month->viewData('attendancePeriod')['mode']);
        $rows = $month->viewData('weeklyBreakdown');
        $this->assertCount(5, $rows);
        $this->assertSame('2026-02-01', $rows[0]['date']);
        $this->assertSame('2026-02-28', $rows[4]['end']);

        $bad = $this->actingAs($this->teacher)->get('/teacher/analytics?student=' . $ana->id . '&att_mode=year&att_date=nope');
        $this->assertSame('week', $bad->viewData('attendancePeriod')['mode']);
        $this->assertCount(7, $bad->viewData('weeklyBreakdown'));
    }

    // Keeps the cohort scoped to the CDW when given a foreign student ID.
    public function test_teacher_cannot_scope_analytics_to_another_teachers_student(): void
    {
        $other = User::create([
            'first_name' => 'Other', 'last_name' => 'Teacher',
            'email' => 'other@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);

        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $notMine = $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40, $other);

        $response = $this->actingAs($this->teacher)
            ->get('/teacher/analytics?scope=all&student=' . $notMine->id);

        $response->assertOk();
        $this->assertNull($response->viewData('selectedStudent'));
        $this->assertSame(1, $response->viewData('summary')['students']);
    }

    // Checks that teacher student filter composes with the section filter.
    public function test_teacher_student_filter_composes_with_the_section_filter()
    {
        $ana = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);
        $ben = $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $mismatch = $this->actingAs($this->teacher)->get(
            '/teacher/analytics?section=' . urlencode('2-3 years old') . '&student=' . $ben->id
        );
        $this->assertNull($mismatch->viewData('selectedStudent'));

        $match = $this->actingAs($this->teacher)->get(
            '/teacher/analytics?section=' . urlencode('2-3 years old') . '&student=' . $ana->id
        );
        $this->assertSame($ana->id, $match->viewData('selectedStudent')->id);
    }

    // Excludes an archived child from the individual scope.
    public function test_archived_students_cannot_be_selected(): void
    {
        $archived = $this->makeStudent('Old', 'Row', '2-3 years old', 40);
        $archived->update(['is_active' => false]);
        $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        $response = $this->actingAs($this->teacher)
            ->get('/teacher/analytics?scope=all&student=' . $archived->id);

        $response->assertOk();
        $this->assertSame(1, $response->viewData('summary')['students']);
        $this->assertNull($response->viewData('selectedStudent'));
    }

    // Scopes the Super Admin view to one child and keeps the center-wide class counts.
    public function test_admin_analytics_scopes_to_a_single_student(): void
    {
        $ana = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 90);
        $this->makeStudent('Ben', 'Cruz', '3 years to 4 years 11 months', 40);

        $response = $this->actingAs($this->admin)->get('/admin/analytics?student=' . $ana->id);

        $response->assertOk()
            ->assertSee('name="student"', false)
            ->assertSee(__('analytics.scope_viewing_student', ['name' => 'Ana Reyes']));

        $this->assertSame($ana->id, $response->viewData('selectedStudent')->id);
        $this->assertSame(1, $response->viewData('summary')['students']);

        $sections = collect($response->viewData('classDistribution'))->keyBy('class_name');
        $this->assertCount(2, $sections);
        $this->assertSame(1, $sections[__('age_groups.younger')]['total']);
        $this->assertSame(1, $sections[__('age_groups.older')]['total']);
    }

    // Returns to the active-student picker for archived and unknown student IDs.
    public function test_admin_cannot_scope_analytics_to_an_unknown_or_archived_student(): void
    {
        $archived = $this->makeStudent('Old', 'Row', '2-3 years old', 90);
        $archived->update(['is_active' => false]);
        $active = $this->makeStudent('Ana', 'Reyes', '2-3 years old', 40);

        foreach ([$archived->id, 999999] as $id) {
            $response = $this->actingAs($this->admin)->get('/admin/analytics?student='.$id);
            $response->assertOk()->assertViewIs('admin.analytics-select');
            $this->assertSame([$active->id], $response->viewData('allStudents')->modelKeys());
        }
    }
}
