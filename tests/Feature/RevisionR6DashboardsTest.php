<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

final class RevisionR6DashboardsTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Describes every CDW and Super Admin chart and links each chart to its description.
    public function test_staff_dashboards_describe_every_chart(): void
    {
        $worker = $this->account('teacher');
        $this->scoredChild($worker, 'Anna', 92);

        $teacher = $this->actingAs($worker)->get(route('teacher.dashboard', ['scope' => 'all']))->assertOk();
        $this->assertEveryChartIsDescribed($teacher, 4);
        $teacher->assertViewHas('narration', fn (array $narration): bool => str_contains($narration['top'], 'Anna Rivera') && str_contains($narration['top'], 'with 92% average accuracy in '.$this->gameName('letters')));

        $admin = $this->actingAs($this->account('super_admin'))->get(route('admin.analytics.index', ['scope' => 'all']))->assertOk();
        $this->assertEveryChartIsDescribed($admin, 6);
    }

    // Names sections, never children, in the Super Admin's center-wide description.
    public function test_super_admin_description_names_the_section_not_the_child(): void
    {
        $this->scoredChild($this->account('teacher'), 'Anna', 92);

        $this->actingAs($this->account('super_admin'))->get(route('admin.analytics.index', ['scope' => 'all']))->assertOk()
            ->assertViewHas('narration', fn (array $narration): bool => ! str_contains($narration['top'], 'Anna')
                && str_contains($narration['top'], '92%'));
    }

    // Describes a parent's charts with only that parent's child named.
    public function test_parent_dashboard_names_only_their_own_child(): void
    {
        $worker = $this->account('teacher');
        $own = $this->scoredChild($worker, 'Lia', 80);
        $this->scoredChild($worker, 'Anna', 95);
        $parent = $this->account('parent');
        $this->linkGuardian($own, $parent);

        $page = $this->actingAs($parent)->get(route('parent.dashboard'))->assertOk();
        $this->assertEveryChartIsDescribed($page, 3);
        $page->assertViewHas('narration', fn (array $narration): bool => collect($narration)
            ->every(fn (string $text): bool => ! str_contains($text, 'Anna')) && str_contains($narration['score'], 'Lia'));
    }

    // Checks that each described chart points to a description that is on the page.
    private function assertEveryChartIsDescribed(TestResponse $response, int $minimum): void
    {
        $html = $response->getContent();
        preg_match_all('/<canvas id="([A-Za-z]+)" aria-describedby="([A-Za-z-]+)"/', $html, $charts, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual($minimum, count($charts));
        foreach ($charts as [, $chart, $note]) {
            $this->assertSame($chart.'-note', $note);
            $this->assertMatchesRegularExpression('/<p id="'.$note.'" data-chart-note[^>]*>\s*\S/', $html);
        }
    }

    // Looks up a game's display name the way the dashboards do.
    private function gameName(string $slug): string
    {
        return array_column(GameCatalog::all(), 'name', 'slug')[$slug];
    }

    // Creates an active child with one Letters game score at the given accuracy.
    private function scoredChild(User $worker, string $name, int $accuracy): Student
    {
        $child = $this->child($worker, attributes: ['first_name' => $name, 'class_name' => '2-3 years old',
            'date_of_birth' => now()->subMonths(30)->toDateString()]);
        GameScore::create(['student_id' => $child->id, 'game_type' => 'letters', 'level' => 1,
            'score' => $accuracy, 'total' => 100, 'mistakes' => 0, 'percentage' => $accuracy]);

        return $child;
    }
}
