<?php

namespace Tests\Feature;

use App\Games\GameProgress;
use App\Models\GameScore;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The colors game is a square in the middle surrounded by circles: the child has
 * to select every circle that shares the square's colour. These tests pin down
 * that contract so the round data and the view cannot drift apart again.
 */
class ColorsGameFormatTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private Student $student;

    // Creates an assigned child who has completed the game\'s Practice stage.
    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::create([
            'first_name' => 'Test', 'last_name' => 'Teacher',
            'email' => 'teacher@test.local', 'password' => Hash::make('password123'),
            'role' => 'teacher', 'is_active' => true,
        ]);

        $this->student = Student::create([
            'first_name' => 'Kid', 'last_name' => 'Colors',
            'sex' => 'Male', 'date_of_birth' => '2020-01-01',
            'class_name' => '1-3 years old', 'dominant_hand' => 'Right',
            'teacher_id' => $this->teacher->id,
            'enrolled_date' => now(), 'is_active' => true,
        ]);

        $this->assignCatalogGames($this->student);
        app(GameProgress::class)->completePractice($this->student, 'colors');
        $this->actingAs($this->teacher)->post('/child-mode/enter/'.$this->student->id)
            ->assertRedirect(route('student.home'));
    }

    /**
     * Levels are gated behind progress, so clear everything before $level.
     *
     * Tests that walk several levels in a loop call this repeatedly for the same
     * early levels, and a stage can only be recorded once, so the row is left
     * alone if it is already there.
     */
    private function unlockThrough(int $level): void
    {
        for ($done = 1; $done < $level; $done++) {
            GameScore::firstOrCreate(
                [
                    'student_id' => $this->student->id,
                    'game_type' => 'colors',
                    'level' => $done,
                ],
                [
                    'score' => 3, 'total' => 3,
                    'mistakes' => 0, 'percentage' => 100,
                    'time_taken' => 20,
                ]
            );
        }
    }

    /**
     * The round payload the page ships to the browser, so the assertions describe
     * what the child actually plays rather than what the controller returned.
     */
    private function roundsForLevel(int $level): array
    {
        $this->unlockThrough($level);

        $html = $this->get("/student/games/colors/play/{$level}")->assertOk()->getContent();

        preg_match('/const rounds = (\[.*?\]);/s', $html, $m);
        $this->assertNotEmpty($m[1] ?? null, 'The play page did not ship any round data.');

        return json_decode($m[1], true);
    }

    public function test_every_round_asks_the_child_to_select_all_matching_circles()
    {
        foreach ([1, 4, 8] as $level) {
            foreach ($this->roundsForLevel($level) as $index => $round) {
                $where = "level {$level} round {$index}";

                $this->assertArrayHasKey('circles', $round, "{$where} has no circles.");
                $this->assertArrayHasKey('matchesNeeded', $round, "{$where} has no match count.");
                $this->assertArrayNotHasKey(
                    'options',
                    $round,
                    "{$where} still carries the old single-tap options."
                );

                $matches = array_values(array_filter($round['circles'], fn ($c) => $c['isMatch']));

                $this->assertCount(
                    $round['matchesNeeded'],
                    $matches,
                    "{$where} does not flag exactly as many circles as it asks for."
                );
                $this->assertGreaterThan(
                    0,
                    $round['matchesNeeded'],
                    "{$where} asks for nothing, so the round cannot be failed."
                );
                $this->assertLessThan(
                    count($round['circles']),
                    $round['matchesNeeded'],
                    "{$where} has no wrong circle to choose from."
                );

                foreach ($matches as $match) {
                    $this->assertSame(
                        $round['target'],
                        $match['type'],
                        "{$where} flags a circle that is not the square's colour."
                    );
                }

                foreach ($round['circles'] as $circle) {
                    if (! $circle['isMatch']) {
                        $this->assertNotSame(
                            $round['target'],
                            $circle['type'],
                            "{$where} hides an unmarked circle of the target colour."
                        );
                    }
                }
            }
        }
    }

    public function test_the_score_denominator_equals_the_circles_the_child_must_find()
    {
        foreach ([1, 5, 8] as $level) {
            $this->unlockThrough($level);

            $html = $this->get("/student/games/colors/play/{$level}")->assertOk()->getContent();

            preg_match('/const rounds = (\[.*?\]);/s', $html, $m);
            preg_match('/const totalQuestions = (\d+);/', $html, $q);
            preg_match('/const totalRounds = (\d+);/', $html, $r);

            $rounds = json_decode($m[1], true);

            $this->assertSame(
                array_sum(array_column($rounds, 'matchesNeeded')),
                (int) $q[1],
                "Level {$level} scores out of the wrong number."
            );
            $this->assertCount((int) $r[1], $rounds, "Level {$level} round count is off.");
        }
    }

    // Verifies the Colors board has no elements from the old single-tap layout.
    public function test_the_play_page_no_longer_uses_the_single_tap_tray(): void
    {
        $html = $this->get('/student/games/colors/play/1')->assertOk()->getContent();

        $this->assertStringContainsString('class="target-square"', $html);
        $this->assertStringContainsString('id="boardStage"', $html);
        $this->assertStringContainsString('Tap every circle that matches the square!', $html);

        $document = new \DOMDocument();
        $this->assertTrue($document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING));
        $this->assertNull($document->getElementById('trayRow'));

        $xpath = new \DOMXPath($document);
        foreach (['color-swatch', 'target-circle'] as $class) {
            $nodes = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]');
            $this->assertCount(0, $nodes, "Found the old {$class} element on the Colors board.");
        }
    }

    public function test_higher_levels_ask_the_child_to_find_more_circles()
    {
        $levelOne = $this->roundsForLevel(1)[0];
        $levelEight = $this->roundsForLevel(8)[0];

        $this->assertGreaterThan(
            $levelOne['matchesNeeded'],
            $levelEight['matchesNeeded'],
            'The hardest level should ask for more matches than the first.'
        );
        $this->assertGreaterThan(
            count($levelOne['circles']),
            count($levelEight['circles']),
            'The hardest level should have more circles around the square.'
        );
    }

    // Verifies that the rendered swatches use the shared palette, including Firebrick red.
    public function test_every_color_comes_from_the_shared_palette(): void
    {
        $palette = app(\App\Games\GameLevels::class)->game('colors')->items;
        $this->assertSame('#B22222', $palette['red']['hex']);
        foreach ([1, 5, 7, 8] as $level) {
            foreach ($this->roundsForLevel($level) as $round) {
                $this->assertSame($palette[$round['target']]['hex'], $round['targetHex']);
                foreach ($round['circles'] as $circle) {
                    $this->assertSame($palette[$circle['type']]['hex'], $circle['hex']);
                }
            }
        }
    }

    public function test_the_old_red_green_palette_is_gone()
    {
        // Blue #3b82f6 and purple #a855f7 were literally the same colour to a
        // deuteranope (deltaE 0), so a child could not tell them apart at all.
        // #D55E00 is Okabe-Ito's own red, but it was too close to the orange here.
        $banned = ['#EF4444', '#22C55E', '#3B82F6', '#A855F7', '#EC4899', '#A16207', '#D55E00'];

        $seen = [];
        foreach ([1, 5, 8] as $level) {
            foreach ($this->roundsForLevel($level) as $round) {
                foreach ($round['circles'] as $circle) {
                    $seen[] = strtoupper($circle['hex']);
                }
            }
        }

        $this->assertSame(
            [],
            array_values(array_intersect($seen, $banned)),
            'A colour from the old palette crept back in.'
        );
    }

    // Checks that speech stays available when the visual helper is off.
    public function test_every_color_carries_a_localized_name_and_read_aloud_is_available(): void
    {
        foreach ($this->roundsForLevel(1) as $round) {
            $this->assertSame(__('colors.names.'.$round['target']), $round['targetName']);
            $this->assertArrayNotHasKey('pattern', $round['targetSwatch']);
            foreach ($round['circles'] as $circle) {
                $this->assertSame(__('colors.names.'.$circle['type']), $circle['name']);
                $this->assertArrayNotHasKey('pattern', $circle);
            }
        }

        $this->get('/student/games/colors/play/1')->assertOk()->assertSee('id="color-prompt"', false);
    }
}
