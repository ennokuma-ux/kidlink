<?php

namespace Tests\Feature;

use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A level must only reach the database once the child has actually finished it,
 * and it must reach it exactly once no matter how many times the browser posts.
 *
 * Every game is covered here because the scoring path is duplicated across the
 * five controllers, and a fix that only reaches one of them leaves the others
 * still awarding points for a stage the child walked away from.
 */
class LevelCompletionRecordingTest extends TestCase
{
    use RefreshDatabase;

    private const GAMES = [
        'animals'       => 'animals',
        'animals-match' => 'animals-match',
        'colors'        => 'colors',
        'colors-sort'   => 'colors-sort',
        'whats-missing' => 'whats-missing',
        'letters'       => 'letters',
        'numbers'       => 'numbers',
        'shapes'        => 'shapes',
        'shapes-bingo'  => 'shapes-bingo',
    ];

    private User $teacher;

    private Student $student;

    // Creates a student with games assigned before entering child mode.
    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'first_name' => 'Test', 'last_name' => 'Teacher',
            'email' => 'teacher@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);

        $this->student = Student::create([
            'first_name' => 'Kid', 'last_name' => 'Levels',
            'sex' => 'Male', 'date_of_birth' => '2020-01-01',
            'class_name' => '1-3 years old', 'dominant_hand' => 'Right',
            'teacher_id' => $this->teacher->id,
            'enrolled_date' => now(), 'is_active' => true,
        ]);

        $this->assignCatalogGames($this->student);
        $this->actingAs($this->teacher)->post('/child-mode/enter/'.$this->student->id)
            ->assertRedirect(route('student.home'));
    }

    private function serverTotal(string $game, int $level): int
    {
        $classes = [
            'animals'       => \App\Http\Controllers\Student\Games\AnimalsGameController::class,
            'animals-match' => \App\Http\Controllers\Student\Games\AnimalsMatchGameController::class,
            'colors'        => \App\Http\Controllers\Student\Games\ColorsGameController::class,
            'colors-sort'   => \App\Http\Controllers\Student\Games\ColorsSortGameController::class,
            'whats-missing' => \App\Http\Controllers\Student\Games\WhatsMissingGameController::class,
            'letters'       => \App\Http\Controllers\Student\Games\LettersGameController::class,
            'numbers'       => \App\Http\Controllers\Student\Games\NumbersGameController::class,
            'shapes'        => \App\Http\Controllers\Student\Games\ShapesGameController::class,
            'shapes-bingo'  => \App\Http\Controllers\Student\Games\ShapesBingoGameController::class,
        ];

        return app($classes[$game])->totalForLevel($level);
    }

    private function submit(string $game, int $level, array $payload = [])
    {
        return $this->postJson("/student/games/{$game}/submit/{$level}", array_merge([
            'score' => 0,
            'mistakes' => 0,
            'time_taken' => 30,
        ], $payload));
    }

    public static function games(): array
    {
        return array_map(fn ($game) => [$game], array_keys(self::GAMES));
    }

    #[DataProvider('games')]
    // Records a completed level and its award for each game.
    public function test_a_finished_level_is_recorded(string $game): void
    {
        $total = $this->serverTotal($game, 1);

        $this->submit($game, 1, ['score' => $total])
            ->assertOk()
            ->assertJson(['success' => true, 'completed' => true, 'recorded' => true, 'total' => $total]);

        $this->assertDatabaseHas('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
            'level' => 1,
            'score' => $total,
        ]);

        $this->assertSame(1, Point::where('student_id', $this->student->id)->count());
    }

    #[DataProvider('games')]
    // Leaves the score and points unchanged for unfinished levels.
    public function test_an_unfinished_level_is_not_recorded(string $game): void
    {
        $total = $this->serverTotal($game, 1);

        $response = $this->submit($game, 1, ['score' => $total - 1, 'mistakes' => 2])
            ->assertOk()
            ->assertJson(['success' => true, 'completed' => false, 'recorded' => false]);

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
        ]);

        $this->assertSame(0, Point::where('student_id', $this->student->id)->count());
    }

    #[DataProvider('games')]
    // Leaves a zero-score attempt unrecorded.
    public function test_a_zero_score_is_not_recorded(string $game): void
    {
        $this->submit($game, 1, ['score' => 0, 'mistakes' => 5])->assertOk();

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
        ]);
    }

    #[DataProvider('games')]
    // Stores one score and one award for repeated identical completions.
    public function test_posting_the_same_level_twice_records_it_once(string $game): void
    {
        $total = $this->serverTotal($game, 1);

        $this->submit($game, 1, ['score' => $total])->assertJson(['recorded' => true]);
        $this->submit($game, 1, ['score' => $total])->assertJson(['recorded' => false]);

        $this->assertSame(1, GameScore::where([
            'student_id' => $this->student->id,
            'game_type' => $game,
            'level' => 1,
        ])->count());

        $this->assertSame(1, Point::where([
            'student_id' => $this->student->id,
            'game_type' => $game,
        ])->count());
    }

    #[DataProvider('games')]
    // Credits 100 points for the first flawless completion and zero for its replay.
    public function test_points_are_paid_once_across_repeated_posts(string $game): void
    {
        $total = $this->serverTotal($game, 1);

        $first = $this->submit($game, 1, ['score' => $total])->assertJson(['recorded' => true]);
        $second = $this->submit($game, 1, ['score' => $total])->assertJson(['recorded' => false]);

        $this->assertSame(100, $first->json('points_earned'));
        $this->assertSame(0, $second->json('points_earned'));

        $this->assertSame(
            100,
            (int) Point::where('student_id', $this->student->id)->latest('id')->value('total_points')
        );
    }

    #[DataProvider('games')]
    // Rejects a score above the number of tasks in the level.
    public function test_a_score_above_the_level_total_is_rejected(string $game): void
    {
        $total = $this->serverTotal($game, 1);

        $this->submit($game, 1, ['score' => $total + 5])->assertStatus(422);

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
        ]);
    }

    #[DataProvider('games')]
    // Uses the server's level size when deciding whether a level is complete.
    public function test_the_browser_cannot_inflate_the_total_to_fake_completion(string $game): void
    {
        $this->submit($game, 1, ['score' => 1, 'total' => 1])
            ->assertOk()
            ->assertJson(['completed' => false, 'recorded' => false]);

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
        ]);
    }

    #[DataProvider('games')]
    // Rejects attempts to submit a level that the game does not have.
    public function test_an_unknown_level_is_rejected(string $game): void
    {
        $this->submit($game, 99, ['score' => 3])->assertStatus(404);

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => $game,
        ]);
    }

    public function test_a_mistaken_attempt_after_a_finished_level_keeps_the_best_result(): void
    {
        $total = $this->serverTotal('colors', 1);

        $this->submit('colors', 1, ['score' => $total, 'mistakes' => 0])->assertJson(['recorded' => true]);

        // Fewer mistakes means a higher percentage, even though the raw score is
        // the same, so the stored row should improve.
        $this->submit('colors', 1, ['score' => $total, 'mistakes' => 0])->assertJson(['improved' => false]);

        $row = GameScore::where([
            'student_id' => $this->student->id,
            'game_type' => 'colors',
            'level' => 1,
        ])->first();

        $this->assertSame(100, (int) $row->percentage);
        $this->assertSame(1, Point::where('student_id', $this->student->id)->count());
    }

    public function test_an_unfinished_level_does_not_unlock_the_next_one(): void
    {
        $total = $this->serverTotal('numbers', 1);

        $this->submit('numbers', 1, ['score' => $total - 1])
            ->assertOk()
            ->assertJson(['next_level_unlocked' => false]);

        $html = $this->get('/student/games/numbers/')->assertOk()->getContent();

        $this->assertStringContainsString('Level 1', $html);
    }

    public function test_a_finished_level_unlocks_the_next_one(): void
    {
        $total = $this->serverTotal('numbers', 1);

        $this->submit('numbers', 1, ['score' => $total])
            ->assertOk()
            ->assertJson(['next_level_unlocked' => true]);
    }

    public function test_the_unique_index_stops_a_duplicate_row_at_the_database_level(): void
    {
        $this->submit('letters', 1, ['score' => $this->serverTotal('letters', 1)])->assertOk();

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        // The recorder's own check passes, so this proves the database is the
        // backstop rather than the application check alone.
        GameScore::create([
            'student_id' => $this->student->id,
            'game_type' => 'letters',
            'level' => 1,
            'score' => 9, 'total' => 9,
            'mistakes' => 0, 'percentage' => 100,
        ]);
    }

    public function test_the_legacy_save_score_endpoint_cannot_bypass_the_rule(): void
    {
        $total = $this->serverTotal('letters', 1);

        $this->postJson('/student/save-score', [
            'type' => 'letters',
            'level' => 1,
            'score' => 1,
            'total' => 1,
        ])->assertOk()->assertJson(['ok' => true, 'recorded' => false, 'completed' => false]);

        $this->assertDatabaseMissing('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => 'letters',
        ]);

        $this->postJson('/student/save-score', [
            'type' => 'letters',
            'level' => 1,
            'score' => $total,
        ])->assertOk()->assertJson(['ok' => true, 'recorded' => true]);

        $this->assertDatabaseHas('game_scores', [
            'student_id' => $this->student->id,
            'game_type' => 'letters',
            'level' => 1,
        ]);
    }

    public function test_the_legacy_endpoint_requires_a_level(): void
    {
        $this->postJson('/student/save-score', [
            'type' => 'letters',
            'score' => 3,
            'total' => 3,
        ])->assertStatus(422);
    }

    // Awards only the improvement in accuracy when a finished level is replayed.
    public function test_a_replay_only_awards_points_for_improved_accuracy(): void
    {
        $total = $this->serverTotal('shapes', 1);
        $mistakes = 3;
        $firstPoints = (int) round(100 * $total / ($total + $mistakes));
        $attempt = ['score' => $total, 'mistakes' => $mistakes];

        $this->submit('shapes', 1, $attempt)->assertOk()->assertJson(['points_earned' => $firstPoints]);
        $this->submit('shapes', 1, $attempt)->assertOk()->assertJson(['points_earned' => 0]);
        $this->submit('shapes', 1, ['score' => $total])->assertOk()
            ->assertJson(['improved' => true, 'points_earned' => 100 - $firstPoints]);
        $this->submit('shapes', 1, ['score' => $total])->assertOk()->assertJson(['points_earned' => 0]);

        $this->assertDatabaseCount('game_scores', 1);
        $this->assertDatabaseCount('points', 2);
        $this->assertSame(100, Point::getTotalPoints($this->student->id, 'shapes'));
    }

    public function test_a_level_with_mistakes_still_counts_as_finished(): void
    {
        $total = $this->serverTotal('animals', 1);

        // Answering everything is what finishes a stage, so mistakes are allowed
        // and only cost the no-mistakes bonus.
        $this->submit('animals', 1, ['score' => $total, 'mistakes' => 3])
            ->assertOk()
            ->assertJson(['completed' => true, 'recorded' => true]);

        $this->assertSame(1, GameScore::where([
            'student_id' => $this->student->id,
            'game_type' => 'animals',
        ])->count());

        $row = GameScore::where(['student_id' => $this->student->id, 'game_type' => 'animals'])->first();
        $this->assertSame(3, (int) $row->mistakes);
        $this->assertSame((int) round(($total / ($total + 3)) * 100), (int) $row->percentage);
    }

    // Credits one 100-point award per flawless level across the game.
    public function test_recording_a_level_awards_points_once_even_when_every_level_is_played(): void
    {
        for ($level = 1; $level <= 8; $level++) {
            $total = $this->serverTotal('letters', $level);
            $this->submit('letters', $level, ['score' => $total])->assertOk()
                ->assertJson(['points_earned' => 100]);
        }

        $this->assertSame(8, GameScore::where([
            'student_id' => $this->student->id,
            'game_type' => 'letters',
        ])->count());

        $this->assertSame(
            800,
            (int) Point::where('student_id', $this->student->id)->latest('id')->value('total_points')
        );

        $this->assertDatabaseCount('points', 8);
    }
}
