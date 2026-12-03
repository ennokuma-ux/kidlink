<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class GamePracticeProgressionTest extends TestCase
{
    use RefreshDatabase;

    private Student $child;

    private User $cdw;

    // Enters child mode with access to every game and an empty progress history.
    protected function setUp(): void
    {
        parent::setUp();

        $this->cdw = User::create([
            'first_name' => 'Ana', 'last_name' => 'Worker',
            'email' => 'ana@kidlink.test', 'password' => Hash::make('practice-secret'),
            'role' => 'teacher', 'is_active' => true,
        ]);
        $this->child = Student::create([
            'first_name' => 'Mia', 'last_name' => 'Learner',
            'sex' => 'Female', 'date_of_birth' => '2021-02-01', 'class_name' => '4-5 years old',
            'dominant_hand' => 'Right', 'teacher_id' => $this->cdw->id,
            'enrolled_date' => now(), 'is_active' => true,
        ]);

        $this->assignCatalogGames($this->child);
        $this->actingAs($this->cdw)->post(route('child-mode.enter', $this->child))
            ->assertRedirect(route('student.home'));
    }

    // Verifies the Practice gate and rendered difficulty payloads for all ten games.
    public function test_every_game_ships_practice_and_data_driven_scored_play(): void
    {
        $levels = app(GameLevels::class);
        foreach (GameCatalog::all() as $entry) {
            $slug = $entry['slug'];
            $name = "student.games.{$slug}.";
            $practice = $levels->practice($slug);
            $start = route($name.'practice');
            $map = route($name.'stage-select');
            $first = route($name.'play', ['level' => 1]);

            $this->get($first)->assertRedirect($map);
            $this->postJson(route($name.'submit', ['level' => 1]), ['score' => 1])->assertForbidden();

            $practicePage = $this->get($start)->assertOk()
                ->assertSee('id="kl-tut-intro"', false)
                ->assertSee('id="kl-tut-bar"', false)
                ->assertSee('id="kl-tut-hand"', false)
                ->assertSee('id="kl-tut-show"', false);
            $this->assertPayload($slug, $practicePage->getContent(), $practice->rounds, $practice->choices);

            $this->postJson(route($name.'practice.complete'), ['score' => $practice->totalAnswers()])
                ->assertOk()->assertJson(['completed' => true, 'unlocked' => true]);
            $this->assertDatabaseCount('game_scores', 0);
            $this->assertDatabaseCount('points', 0);

            $controller = app('router')->getRoutes()->getByName($name.'play')->getControllerClass();
            $this->assertFalse(method_exists($controller, 'roundsForLevel'));

            foreach ([1, 8] as $number) {
                if ($number === 8) {
                    $this->storeScore($slug, 7);
                }

                $stage = $levels->level($slug, $number);
                $response = $this->get(route($name.'play', ['level' => $number]))->assertOk()
                    ->assertDontSee('id="kl-tut-intro"', false)
                    ->assertDontSee('id="kl-tut-bar"', false)
                    ->assertSee(__('tutorial_stage.how_to'))
                    ->assertSee('href="'.$start.'"', false)
                    ->assertSee('id="kl-show-me"', false);
                $this->assertPayload($slug, $response->getContent(), $stage->rounds, $stage->choices);
                $this->assertStringContainsString('"hint_after_seconds":'.$stage->hintAfterSeconds, $response->getContent());
                $this->assertStringContainsString('"mascot_clue":'.json_encode($stage->mascotClue), $response->getContent());
            }

            GameScore::where('student_id', $this->child->id)->where('game_type', $slug)->delete();
        }
    }

    // Checks that retries and replays stay out of the scored and points histories.
    public function test_practice_completion_is_replayable_and_tracks_first_and_last_dates(): void
    {
        $url = route('student.games.numbers.practice.complete');
        $total = app(GameLevels::class)->practice('numbers')->totalAnswers();
        $this->postJson($url, ['score' => $total - 1, 'total' => $total - 1])->assertUnprocessable()->assertJsonValidationErrors('score');
        $this->assertDatabaseCount('game_practice_completions', 0);

        $this->freezeTime();
        $first = now()->toDateTimeString();
        $this->postJson($url, ['score' => $total, 'student_id' => 99999])->assertOk();
        $this->travel(1)->days();
        $last = now()->toDateTimeString();
        $this->get(route('student.games.numbers.practice'))->assertOk();
        $this->postJson($url, ['score' => $total])->assertOk();

        $this->assertDatabaseHas('game_practice_completions', [
            'student_id' => $this->child->id, 'game_slug' => 'numbers',
            'first_completed_at' => $first, 'last_completed_at' => $last, 'times_completed' => 2,
        ]);
        $this->assertDatabaseCount('game_scores', 0);
        $this->assertDatabaseCount('points', 0);
    }

    // Enforces identical assignment and role checks on both Practice routes.
    public function test_practice_requires_a_student_with_the_game_assigned(): void
    {
        $start = route('student.games.numbers.practice');
        $complete = route('student.games.numbers.practice.complete');
        StudentGameAssignment::where('student_id', $this->child->id)->where('game_slug', 'numbers')->delete();

        $this->get($start)->assertRedirect(route('student.home'));
        $this->postJson($complete, ['score' => 2])->assertForbidden();
        $this->actingAs($this->cdw)->get($start)->assertForbidden();
        $this->postJson($complete, ['score' => 2])->assertForbidden();
        $this->assertDatabaseCount('game_practice_completions', 0);
    }

    // Verifies the backfill uses any prior score and keeps score history on rollback.
    public function test_migration_credits_prior_scores_without_altering_them(): void
    {
        $this->storeScore('numbers', 1, 0, 3);
        $this->storeScore('numbers', 2, 0, 3);
        $migration = require database_path('migrations/2026_12_03_000007_create_game_practice_completions.php');
        $migration->down();
        $this->assertDatabaseCount('game_scores', 2);
        $migration->up();

        $this->assertDatabaseHas('game_practice_completions', [
            'student_id' => $this->child->id,
            'game_slug' => 'numbers',
            'times_completed' => 1,
        ]);
        $this->assertDatabaseCount('game_practice_completions', 1);
        $this->assertDatabaseCount('game_scores', 2);
        $this->get(route('student.games.numbers.play', ['level' => 1]))->assertOk();
    }

    // Checks the 59 and 60 percent boundary and the unchanged accuracy-based award.
    public function test_accuracy_gates_the_next_level_and_points_keep_the_existing_formula(): void
    {
        $this->storeScore('shapes', 5);
        $total = app(GameLevels::class)->level('shapes', 6)->totalAnswers();
        $submit = route('student.games.shapes.submit', ['level' => 6]);
        $next = route('student.games.shapes.play', ['level' => 7]);

        $this->postJson($submit, ['score' => $total, 'mistakes' => 21])->assertOk()
            ->assertJson(['unlocked' => false, 'percentage' => 59, 'points_earned' => 59]);
        $this->get($next)->assertRedirect(route('student.games.shapes.stage-select'));
        $this->postJson($submit, ['score' => $total, 'mistakes' => 20])->assertOk()
            ->assertJson(['unlocked' => true, 'percentage' => 60, 'points_earned' => 1]);
        $this->get($next)->assertOk();
        $this->postJson($submit, ['score' => $total, 'mistakes' => 100])->assertOk()
            ->assertJson(['unlocked' => true, 'points_earned' => 0]);
    }

    // Retains access to a previously played stage after modern rules are applied.
    public function test_an_already_played_level_remains_open_with_legacy_inaccurate_scores(): void
    {
        $this->storeScore('letters', 7, 1, 9);
        $this->get(route('student.games.letters.play', ['level' => 7]))->assertOk();
        $this->get(route('student.games.letters.play', ['level' => 8]))->assertRedirect(route('student.games.letters.stage-select'));
        $this->postJson(route('student.score.save'), ['type' => 'numbers', 'level' => 1, 'score' => 3])->assertForbidden();
    }

    // Preserves a qualifying historical score when a longer replay has lower accuracy.
    public function test_a_longer_level_cannot_replace_a_better_legacy_accuracy(): void
    {
        $this->storeScore('numbers', 1, 1, 1);
        $total = app(GameLevels::class)->level('numbers', 1)->totalAnswers();

        $this->postJson(route('student.games.numbers.submit', ['level' => 1]), ['score' => $total, 'mistakes' => 5])
            ->assertOk()->assertJson(['unlocked' => true, 'improved' => false]);
        $this->assertDatabaseHas('game_scores', [
            'student_id' => $this->child->id, 'game_type' => 'numbers', 'level' => 1, 'score' => 1, 'total' => 1,
        ]);
        $this->get(route('student.games.numbers.play', ['level' => 2]))->assertOk();
    }

    // Verifies that Practice appears first and all eight level labels include a tier.
    public function test_the_map_places_the_tutorial_badge_only_on_the_first_node(): void
    {
        $response = $this->get(route('student.games.numbers.stage-select'))->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $nodes = $xpath->query('//*[@data-stage]');

        $this->assertCount(9, $nodes);
        $this->assertSame('0', $nodes[0]->getAttribute('data-stage'));
        $this->assertSame('step', $nodes[0]->getAttribute('aria-current'));
        $this->assertStringContainsString('Practice', $nodes[0]->textContent);
        $this->assertCount(1, $xpath->query('.//*[contains(@class, "ico-graduation-cap")]', $nodes[0]));
        $this->assertCount(1, $xpath->query('//*[@data-stage]//*[contains(@class, "ico-graduation-cap")]'));

        foreach (app(GameLevels::class)->game('numbers')->levels as $number => $settings) {
            $this->assertSame((string) $number, $nodes[$number]->getAttribute('data-stage'));
            $badge = $xpath->query('.//*[contains(@class, "ss-label")]', $nodes[$number])->item(0);
            $this->assertStringContainsString(ucfirst($settings->tier->value), $badge->textContent);
            $this->assertStringContainsString('is-'.$settings->tier->value, $badge->getAttribute('class'));
            $this->assertCount(1, $xpath->query('.//i', $badge));
        }
    }

    // Shows the current tier on the assignment page and the selected child's progress panel.
    public function test_cdw_sees_the_current_level_and_tier_on_both_screens(): void
    {
        $this->storeScore('numbers', 3);
        $this->actingAs($this->cdw)->get(route('teacher.game-assignments.index', ['individual' => 1]))->assertOk()
            ->assertSee('Level 4 (Medium)');
        $this->get(route('teacher.dashboard.partial', ['name' => 'levels', 'level_student' => $this->child->id]))
            ->assertOk()->assertSee('Level 4 (Medium)');

        $otherCdw = User::create([
            'first_name' => 'Bea', 'last_name' => 'Worker',
            'email' => 'bea@kidlink.test', 'password' => Hash::make('practice-secret'),
            'role' => 'teacher', 'is_active' => true,
        ]);
        $this->actingAs($otherCdw)->get(route('teacher.game-assignments.index', ['individual' => 1]))
            ->assertOk()->assertDontSee('Mia Learner')->assertDontSee('Level 4 (Medium)');
        $this->get(route('teacher.dashboard.partial', ['name' => 'levels', 'level_student' => $this->child->id]))
            ->assertOk()->assertDontSee('Level 4 (Medium)');
    }

    // Stores a historical result while deliberately leaving its percentage column stale.
    private function storeScore(string $slug, int $level, int $score = 1, int $total = 1): void
    {
        DB::table('game_scores')->insert([
            'student_id' => $this->child->id,
            'game_type' => $slug, 'level' => $level, 'score' => $score, 'total' => $total,
            'percentage' => 100, 'mistakes' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // Reads the actual question JSON and checks how many choices each prompt receives.
    private function assertPayload(string $slug, string $html, int $rounds, int $choices): void
    {
        if ($slug === 'shapes-bingo') {
            $this->assertCount($rounds, $this->payload($html, 'calls'));
            $this->assertCount($choices, $this->payload($html, 'cells'));

            return;
        }

        $prompts = $this->payload($html, 'rounds');
        $this->assertCount($rounds, $prompts, $slug);
        $key = match ($slug) {
            'animals-match' => 'targets',
            'colors', 'color-vision' => 'circles',
            'colors-sort' => 'buckets',
            'shapes' => 'holes',
            'whats-missing' => 'choices',
            default => 'options',
        };
        foreach ($prompts as $prompt) {
            $this->assertCount($choices, $prompt[$key], $slug);
        }
    }

    // Extracts a JSON constant from the play page.
    private function payload(string $html, string $name): array
    {
        $this->assertSame(1, preg_match('/const '.preg_quote($name, '/').' = (\[.*?\]);/s', $html, $matches));

        return json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
    }
}
