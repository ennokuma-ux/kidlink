<?php

namespace Tests\Feature;

use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\CreatesEccdFixtures;
use Tests\TestCase;

class AnalyticsCategoryScoreTest extends TestCase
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

    private function makeStudent(string $first, string $section): Student
    {
        return Student::create([
            'first_name' => $first, 'last_name' => 'Test', 'sex' => 'Female',
            'date_of_birth' => Student::dateOfBirthForSection($section),
            'class_name' => $section, 'teacher_id' => $this->teacher->id,
            'is_active' => true, 'enrolled_date' => now(),
        ]);
    }

    private function play(Student $student, string $game, int $score, int $total = 100): void
    {
        GameScore::create([
            'student_id' => $student->id, 'game_type' => $game, 'level' => 1,
            'score' => $score, 'total' => $total, 'mistakes' => 0,
        ]);
    }

    // Checks that each game gets its own score instead of one blend.
    public function test_each_game_gets_its_own_score_instead_of_one_blend()
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 90);
        $this->play($student, 'shapes', 40);
        $this->play($student, 'numbers', 65);

        $row = app(AnalyticsService::class)->studentCategoryBreakdown([$student->id])[0];

        $this->assertSame(90, $row['games']['letters']);
        $this->assertSame(40, $row['games']['shapes']);
        $this->assertSame(65, $row['games']['numbers']);

        $this->assertNull($row['games']['colors']);
        $this->assertNull($row['games']['animals']);

        $this->assertSame(65, $row['game_overall']);
    }

    // Uses each finalized scaled score and the stored standard score.
    public function test_each_eccd_domain_gets_its_own_score(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $evaluation = $this->storedEccdEvaluation($student, ['standard_score' => 88]);
        $this->storedEccdDomain($student, 'Fine Motor', raw: 3, scaled: 5, evaluation: $evaluation);
        $this->storedEccdDomain($student, 'Cognitive', raw: 16, scaled: 11, evaluation: $evaluation);
        $this->storedEccdDomain($student, 'Self-Help', scaled: 15, evaluation: $evaluation);

        $row = app(AnalyticsService::class)->studentCategoryBreakdown([$student->id])[0];

        $this->assertSame(5, $row['domains']['Fine Motor']);
        $this->assertSame(11, $row['domains']['Cognitive']);
        $this->assertSame(15, $row['domains']['Self-Help']);
        $this->assertNull($row['domains']['Gross Motor']);

        $this->assertSame(88, $row['domain_overall']);
    }

    // Checks that category breakdown carries the section.
    public function test_category_breakdown_carries_the_section()
    {
        $younger = $this->makeStudent('Ana', '2-3 years old');
        $older = $this->makeStudent('Ben', '3 years to 4 years 11 months');

        $rows = collect(app(AnalyticsService::class)->studentCategoryBreakdown([$younger->id, $older->id]))
            ->keyBy('name');

        $this->assertSame('2-3 years old', $rows['Ana Test']['class_name']);
        $this->assertSame('3 years to 4 years 11 months', $rows['Ben Test']['class_name']);
    }

    // Checks that section rollup averages the same category scores.
    public function test_section_rollup_averages_the_same_category_scores()
    {
        $a = $this->makeStudent('Ana', '2-3 years old');
        $b = $this->makeStudent('Ben', '2-3 years old');
        $c = $this->makeStudent('Cara', '3 years to 4 years 11 months');

        $this->play($a, 'letters', 80);
        $this->play($b, 'letters', 60);
        $this->play($c, 'letters', 30);

        $rows = collect(app(AnalyticsService::class)->sectionScoreBreakdown([$a->id, $b->id, $c->id]))
            ->keyBy('label');

        $this->assertSame(2, $rows['2-3 years old']['students']);
        $this->assertSame(70, $rows['2-3 years old']['game_pct']);
        $this->assertSame(30, $rows['3 years to 4 years 11 months']['game_pct']);
        $this->assertNull($rows['2-3 years old']['domain_pct']);

        $this->assertSame(Student::colorForSection('2-3 years old'), $rows['2-3 years old']['color']);
    }

    // Displays the score table's game and ECCD category columns.
    public function test_teacher_page_renders_a_column_per_category(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 90);
        $this->play($student, 'shapes', 40);
        $this->storedEccdDomain($student, 'Cognitive', raw: 16);

        $html = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all')->getContent();

        foreach (AnalyticsService::GAME_TYPES as $game) {
            $this->assertStringContainsString('>' . ucfirst($game) . '</th>', $html);
        }
        foreach (AnalyticsService::ECCD_DOMAINS as $domain) {
            $short = AnalyticsService::ECCD_DOMAIN_SHORT[$domain];
            $this->assertStringContainsString('title="' . $domain . '">' . $short . '</th>', $html);
        }

        $this->assertStringContainsString('Score by Category, Per Student', $html);

        $this->assertStringContainsString('Shapes', $html);
        $this->assertStringContainsString('90%', $html);
        $this->assertStringContainsString('40%', $html);
    }

    // Limits the paginated score rows to the selected section.
    public function test_teacher_section_filter_narrows_the_category_table(): void
    {
        $younger = $this->makeStudent('Ana', '2-3 years old');
        $older = $this->makeStudent('Ben', '3 years to 4 years 11 months');
        $this->play($younger, 'letters', 90);
        $this->play($older, 'letters', 30);

        $all = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all')->assertOk();
        $this->assertCount(2, $all->viewData('scoreRows'));
        $this->assertSame(2, $all->viewData('scorePager')->total());

        $filtered = $this->get('/teacher/analytics?section='.urlencode('2-3 years old'))->assertOk();
        $this->assertSame(['Ana Test'], array_column($filtered->viewData('scoreRows'), 'name'));
        $this->assertSame(1, $filtered->viewData('scorePager')->total());
    }

    // Scopes the selected child's scores and missing records to the same child.
    public function test_teacher_individual_scores_limit_the_missing_records_panel(): void
    {
        $ana = $this->makeStudent('Ana', '2-3 years old');
        $ben = $this->makeStudent('Ben', '2-3 years old');
        $cara = $this->makeStudent('Cara', '3 years to 4 years 11 months');
        $this->play($ana, 'letters', 90);
        $this->play($ben, 'letters', 60);
        $this->play($cara, 'letters', 30);

        $selected = $this->actingAs($this->teacher)
            ->get('/teacher/analytics?student=' . $ana->id);

        $selected->assertOk();
        $this->assertSame($ana->id, $selected->viewData('selectedStudent')->id);
        $this->assertSame([$ana->id], array_column($selected->viewData('scoreRows'), 'student_id'));
        $this->assertSame([$ana->id], $selected->viewData('missingRecords')->getCollection()->pluck('id')->all());
        $this->assertCount(0, $selected->viewData('recommendations'));
    }

    // Keeps the Super Admin class rollups global and scopes missing records to the selected child.
    public function test_selecting_one_student_leaves_the_admin_rollups_on_the_whole_cohort(): void
    {
        $ana = $this->makeStudent('Ana', '2-3 years old');
        $ben = $this->makeStudent('Ben', '2-3 years old');
        $cara = $this->makeStudent('Cara', '3 years to 4 years 11 months');
        $this->play($ana, 'letters', 90);
        $this->play($ben, 'letters', 60);
        $this->play($cara, 'letters', 30);

        $selected = $this->actingAs($this->admin)
            ->get('/admin/analytics?student=' . $ana->id);

        $this->assertSame($ana->id, $selected->viewData('selectedStudent')->id);

        $sections = collect($selected->viewData('sectionScores'))->keyBy('label');
        $this->assertCount(2, $sections);
        $this->assertSame(2, $sections['2-3 years old']['students']);
        $this->assertSame(1, $sections['3 years to 4 years 11 months']['students']);

        $this->assertSame([$ana->id], $selected->viewData('missingRecords')->getCollection()->pluck('id')->all());
    }

    // Shows per-game accuracy in both Super Admin ranking tables.
    public function test_admin_leaderboards_carry_per_game_scores(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 95);
        $this->play($student, 'colors', 35);

        $rows = $this->actingAs($this->admin)->get('/admin/analytics?scope=all')->viewData('topStudents');

        $this->assertCount(1, $rows);
        $this->assertSame(95, $rows[0]['games']['letters']);
        $this->assertSame(35, $rows[0]['games']['colors']);
        $this->assertNull($rows[0]['games']['shapes']);

        $support = $this->actingAs($this->admin)->get('/admin/analytics?scope=all')->viewData('needsSupport');
        $this->assertSame(35, $support[0]['games']['colors']);
    }

    // Sums individual awards instead of the running balance per game.
    public function test_total_points_are_summed_per_student_and_per_game(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');

        Point::awardPoints($student->id, 'letters', 1, 100, 'level_complete');
        Point::awardPoints($student->id, 'letters', 2, 80, 'level_complete');
        Point::awardPoints($student->id, 'shapes', 1, 45, 'level_complete');

        $row = app(AnalyticsService::class)->studentCategoryBreakdown([$student->id])[0];

        $this->assertSame(180, $row['points']['letters']);
        $this->assertSame(45, $row['points']['shapes']);
        $this->assertNull($row['points']['numbers']);
        $this->assertSame(225, $row['total_points']);
        $this->assertSame(3, $row['awards']);
    }

    // Checks that students without points report zero not null.
    public function test_students_without_points_report_zero_not_null()
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 90);

        $row = app(AnalyticsService::class)->studentCategoryBreakdown([$student->id])[0];

        $this->assertSame(0, $row['total_points']);
        $this->assertNull($row['points']['letters']);
    }

    // Aggregates capped awards into per-section point totals and averages.
    public function test_section_rollup_aggregates_points(): void
    {
        $a = $this->makeStudent('Ana', '2-3 years old');
        $b = $this->makeStudent('Ben', '2-3 years old');
        $c = $this->makeStudent('Cara', '3 years to 4 years 11 months');

        Point::awardPoints($a->id, 'letters', 1, 100, 'level_complete');
        Point::awardPoints($b->id, 'letters', 1, 80, 'level_complete');
        Point::awardPoints($c->id, 'letters', 1, 50, 'level_complete');

        $rows = collect(app(AnalyticsService::class)->sectionScoreBreakdown([$a->id, $b->id, $c->id]))
            ->keyBy('label');

        $this->assertSame(180, $rows['2-3 years old']['total_points']);
        $this->assertSame(90, $rows['2-3 years old']['avg_points']);
        $this->assertSame(50, $rows['3 years to 4 years 11 months']['total_points']);
    }

    // Averages points across children with awards in the section.
    public function test_section_rollup_ignores_students_who_earned_nothing_in_the_average(): void
    {
        $a = $this->makeStudent('Ana', '2-3 years old');
        $b = $this->makeStudent('Ben', '2-3 years old');
        $this->play($a, 'letters', 80);
        $this->play($b, 'letters', 60);

        Point::awardPoints($a->id, 'letters', 1, 90, 'level_complete');

        $rows = collect(app(AnalyticsService::class)->sectionScoreBreakdown([$a->id, $b->id]))
            ->keyBy('label');

        $this->assertSame(90, $rows['2-3 years old']['avg_points']);
        $this->assertSame(90, $rows['2-3 years old']['total_points']);
    }

    // Displays each game's points and the formatted sum of all awards.
    public function test_teacher_page_shows_individual_total_scores(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 90);
        for ($level = 1; $level <= 8; $level++) {
            Point::awardPoints($student->id, 'letters', $level, 100, 'level_complete');
            Point::awardPoints($student->id, 'colors', $level, 50, 'level_complete');
        }

        $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all')
            ->assertOk()
            ->assertSee(__('analytics.th_points_earned'))
            ->assertSee(__('analytics.th_total_pts'))
            ->assertSee('>800</span>', false)
            ->assertSee('>400</span>', false)
            ->assertSee('>1,200</span>', false);
    }

    // Shows the awarded points in the Super Admin leaderboard data and table.
    public function test_admin_leaderboards_show_points(): void
    {
        $student = $this->makeStudent('Ana', '2-3 years old');
        $this->play($student, 'letters', 95);
        Point::awardPoints($student->id, 'letters', 1, 83, 'level_complete');

        $rows = $this->actingAs($this->admin)->get('/admin/analytics?scope=all')->viewData('topStudents');

        $this->assertSame(83, $rows[0]['total_points']);

        $html = $this->actingAs($this->admin)->get('/admin/analytics?scope=all')->getContent();
        $this->assertMatchesRegularExpression('/<td\s+role="cell">\s*<span[^>]*>[^<]*<\/span>\s*<div class="min-w-0 font-mono">83<\/div>/', $html);
    }

    // Shows an empty score paginator when the CDW has no enrolled children.
    public function test_empty_cohort_produces_no_category_rows(): void
    {
        $response = $this->actingAs($this->teacher)->get('/teacher/analytics?scope=all');

        $response->assertOk();
        $this->assertSame([], $response->viewData('scoreRows'));
        $this->assertSame(0, $response->viewData('scorePager')->total());
    }
}
