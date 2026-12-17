<?php

namespace Tests\Feature;

use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ChildGameShellTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Counts direct and class assignments once and hides games assigned to another CDW's class.
    public function test_picker_lists_only_assigned_games_with_topic_counts_and_highest_saved_level(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker, $this->account('student'), ['class_name' => 'Sunshine Room']);
        $other = $this->child($this->account('teacher'), attributes: ['class_name' => $child->class_name]);
        $this->assign($child, 'numbers');
        $this->assign($child, 'numbers', wholeClass: true);
        $this->assign($child, 'whats-missing', wholeClass: true);
        $this->assign($child, 'color-vision');
        $this->assign($other, 'letters', wholeClass: true);
        $this->score($child, 'numbers', 3, 4, now());
        $this->score($child, 'numbers', 1, 7, now());
        $this->score($other, 'numbers', 8, 5, now());

        $this->actingAs($worker)->get(route('student.home'))->assertForbidden();
        $this->post(route('child-mode.enter', $child))->assertRedirect(route('student.home'));
        $page = $this->get(route('student.home'))->assertOk()
            ->assertSee('Hi, Mia!')->assertSee('Sunshine Room')->assertSee('>MR</span>', false)
            ->assertSee('All 3 games')->assertSee('Numbers (2)')->assertSee('Colors (1)')
            ->assertSee('Level 3')->assertSee('data-child-game-level="3"', false)->assertSee('New')->assertSee('Color Twins')
            ->assertSee('href="'.route('child-mode.exit-form').'"', false);

        foreach (['all' => 3, 'letters' => 0, 'numbers' => 2, 'colors' => 1, 'shapes' => 0, 'animals' => 0] as $topic => $count) {
            $page->assertSee('data-child-category="'.$topic.'" data-count="'.$count.'"', false);
        }
        foreach (['numbers', 'whats-missing', 'color-vision'] as $slug) {
            $page->assertSee('data-child-game="'.$slug.'"', false)
                ->assertSee('href="'.route('student.games.'.$slug.'.stage-select').'"', false);
        }
        $page->assertDontSee('data-child-game="letters"', false)
            ->assertDontSee('href="'.route('student.games.letters.stage-select').'"', false)
            ->assertDontSee('Level 8');
        $this->get(route('student.games.letters.stage-select'))->assertRedirect(route('student.home'));

        $child->update(['photo_path' => 'private/mia.webp', 'photo_consent_at' => now(), 'photo_consent_by' => $worker->id]);
        $this->get(route('student.home'))->assertOk()->assertSee('src="'.route('children.photo', $child).'"', false)
            ->assertDontSee('private/mia.webp');
    }

    // Sums only the child's own point awards inside the current local day, not raw game scores.
    public function test_daily_points_follow_the_child_and_local_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 10:00:00', config('app.timezone')));
        $worker = $this->account('teacher');
        $child = $this->child($worker, $this->account('student'));
        $other = $this->child($this->account('teacher'));
        $today = now()->startOfDay();

        $this->actingAs($child->user)->get(route('student.home'))->assertOk()->assertSee('0 points today');
        $this->award($child, 'letters', 9, $today->copy()->subSecond());
        $this->award($child, 'letters', 4, $today);
        $this->award($child, 'numbers', 3, $today->copy()->endOfDay());
        $this->award($child, 'numbers', 11, $today->copy()->addDay());
        $this->award($other, 'numbers', 8, $today);
        $this->score($child, 'numbers', 1, 50, $today);

        $this->get(route('student.home'))->assertOk()->assertSee('7 points today');
        $this->getJson(route('student.stats'))->assertOk()->assertJsonPath('points_today', 7);
    }

    // Renders the shared map and play shell with the hooks kept and no adult exit on game pages.
    public function test_first_three_games_render_shell_with_routes_and_game_hooks(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $this->assignCatalogGames($child);
        $this->actingAs($worker)->post(route('child-mode.enter', $child))->assertRedirect(route('student.home'));
        $exit = 'href="'.route('child-mode.exit-form').'"';

        foreach ([
            'letters' => ['id="letterOptions"', 'dataset.isMatch', 'data-is-match="1"'],
            'numbers' => ['id="objectsGrid"', 'dataset.index', 'dataset.num', 'id="trayRow"'],
            'whats-missing' => ['id="sequence"', 'dataset.index', 'id="choices"', 'choice-btn'],
        ] as $slug => $hooks) {
            $prefix = 'student.games.'.$slug.'.';
            $stage = route($prefix.'stage-select');
            $level = app(GameLevels::class)->level($slug, 1);

            $this->get($stage)->assertOk()->assertSee('data-child-game-header', false)->assertDontSee($exit, false)
                ->assertSee('href="'.route('student.home').'"', false)->assertSee('data-stage="0"', false);

            $practice = $this->get(route($prefix.'practice'))->assertOk()
                ->assertSee('id="kl-tut-intro"', false)->assertSee('data-child-answer-tile', false);
            foreach ($hooks as $hook) {
                $practice->assertSee($hook, false);
            }

            $this->postJson(route($prefix.'practice.complete'), ['score' => app(GameLevels::class)->practice($slug)->totalAnswers()])
                ->assertOk();
            $page = $this->get(route($prefix.'play', 1))->assertOk()
                ->assertDontSee($exit, false)->assertSee('data-level-map', false)->assertSee('#kl-game-board', false)
                ->assertSee('data-game-map-link', false)->assertSee('ico-'.$level->tier->icon(), false)
                ->assertSee('data-child-round-card', false)->assertSee('id="roundNum"', false)->assertSee('id="roundTotal"', false)
                ->assertSee('<progress id="progressFill"', false)->assertSee('data-child-prompt-card', false)
                ->assertSee('data-child-answer-tile', false)->assertSee('data-child-answer-glyph', false);
            foreach ($hooks as $hook) {
                $page->assertSee($hook, false);
            }
        }
    }

    // Renders the remaining seven games in the shared shell with their board hooks and no adult exit.
    public function test_remaining_games_render_shell_with_board_hooks(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $this->assignCatalogGames($child);
        $this->actingAs($worker)->post(route('child-mode.enter', $child))->assertRedirect(route('student.home'));
        $exit = 'href="'.route('child-mode.exit-form').'"';

        foreach ([
            'colors' => ['data-child-round-card', 'id="boardStage"', 'id="targetSquare"', 'id="answerChoices"', 'id="foundNum"', 'Identify the Color'],
            'color-vision' => ['data-child-round-card', 'id="boardStage"', 'twins-board', 'id="answerChoices"', 'Color Twins'],
            'colors-sort' => ['data-child-round-card', 'id="trayRow"', 'id="bucketsRow"', 'Put the Color in the Bucket'],
            'shapes' => ['data-child-round-card', 'id="holesRow"', 'id="trayRow"', 'Shape in the Hole'],
            'shapes-bingo' => ['data-child-bingo-call', 'id="callerShape"', 'id="boardGrid"', 'id="coveredNum"', 'Shape Bingo'],
            'animals' => ['data-child-round-card', 'id="targetImage"', 'id="trayRow"', 'Name the Animals'],
            'animals-match' => ['data-child-match-call', 'id="targetsRow"', 'id="trayRow"', 'id="pairsNum"', 'Match the Animals'],
        ] as $slug => $hooks) {
            $stage = route('student.games.'.$slug.'.stage-select');
            $this->get($stage)->assertOk()->assertSee('data-child-game-header', false)
                ->assertSee('href="'.route('student.home').'"', false)->assertDontSee($exit, false);

            app(GameProgress::class)->completePractice($child, $slug);
            $page = $this->get(route('student.games.'.$slug.'.play', 1))->assertOk()
                ->assertSee('kl-child-play', false)->assertSee('data-child-game-header', false)
                ->assertSee('data-level-map', false)->assertDontSee($exit, false)
                ->assertSee('<progress id="progressFill"', false)->assertSee('id="feedbackText"', false)
                ->assertSee('id="scoreDisplay"', false)->assertSee('id="mistakesDisplay"', false);
            foreach ($hooks as $hook) {
                $page->assertSee($hook, false);
            }
        }

        $this->get(route('child-mode.exit-form'))->assertOk()->assertSee('data-child-exit-header', false)
            ->assertSee('type="password"', false)->assertSee('href="'.route('student.home').'"', false);
    }

    // Assigns a game directly or through the child's CDW and class.
    private function assign(Student $child, string $slug, bool $wholeClass = false): void
    {
        StudentGameAssignment::create([
            'teacher_id' => $child->teacher_id,
            'student_id' => $wholeClass ? null : $child->id,
            'class_name' => $wholeClass ? $child->class_name : null,
            'game_slug' => $slug,
            'assigned_by' => $child->teacher_id,
        ]);
    }

    // Places a point award on a specific side of a day boundary.
    private function award(Student $child, string $slug, int $points, Carbon $awarded): void
    {
        $record = new Point(['student_id' => $child->id, 'game_type' => $slug, 'level' => 1, 'points_earned' => $points,
            'total_points' => $points, 'source' => 'level_complete']);
        $record->created_at = $awarded;
        $record->save();
    }

    // Places a historical score on a specific side of a day boundary.
    private function score(Student $child, string $slug, int $level, int $score, Carbon $saved): void
    {
        $record = new GameScore(['student_id' => $child->id, 'game_type' => $slug, 'level' => $level, 'score' => $score, 'total' => $score]);
        $record->created_at = $saved;
        $record->save();
    }
}
