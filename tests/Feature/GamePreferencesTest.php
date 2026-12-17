<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Models\Student;
use App\Models\User;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

final class GamePreferencesTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    private User $worker;

    private User $login;

    private Student $student;

    private Section $classroom;

    // Places a playable child in the worker's current section with every game assigned.
    protected function setUp(): void
    {
        parent::setUp();

        $year = $this->createActiveSchoolYear();
        $this->worker = $this->account('teacher');
        $this->login = $this->account('student');
        $this->student = $this->child($this->worker, $this->login);
        $this->classroom = $this->section($year, $this->worker);
        $this->student->enrollments()->create([
            'school_year_id' => $year->id,
            'section_id' => $this->classroom->id,
            'enrolled_on' => $year->starts_on,
            'age_months_at_start' => 47,
            'eligibility' => 'eligible',
        ]);
        $this->assignCatalogGames($this->student);
    }

    // Checks the configurable audio payload on every play page, map and child home.
    public function test_each_child_game_surface_uses_configured_audio(): void
    {
        config([
            'kidlink.games.audio.starts_on' => false,
            'kidlink.games.audio.music_volume' => 0.15,
            'kidlink.games.audio.effects_volume' => 0.57,
            'kidlink.games.audio.level_complete_volume' => 0.64,
            'kidlink.games.audio.fade_ms' => 740,
            'kidlink.games.audio.tracks.letters' => 'home',
        ]);
        $this->actingAs($this->login);
        $this->assertAudio($this->get(route('student.home')), 'home');

        foreach (GameCatalog::all() as $game) {
            $prefix = 'student.games.'.$game['slug'].'.';
            $this->assertAudio($this->get(route($prefix.'stage-select')), $game['topic']);
            $this->assertAudio($this->get(route($prefix.'practice')), $game['topic']);
            app(GameProgress::class)->completePractice($this->student, $game['slug']);
            $this->assertAudio($this->get(route($prefix.'play', 1)), $game['topic']);
        }
    }

    // Omits disabled channels from markup and reflects the remaining channel in the button.
    public function test_class_switches_remove_audio_assets_from_child_pages(): void
    {
        $this->actingAs($this->login);
        foreach ([
            [false, true, 'effects', 'music', 'sounds', 'assets/audio/music/'],
            [true, false, 'music', 'effects', 'music', 'assets/audio/games/'],
        ] as [$music, $sounds, $enabled, $disabled, $label, $missingPath]) {
            $this->classroom->update(['game_music' => $music, 'game_sounds' => $sounds]);
            foreach (['student.home', 'student.games.colors.stage-select', 'student.games.colors.practice'] as $route) {
                $page = $this->get(route($route))->assertOk()
                    ->assertSee(__('game_audio.toggle.'.$label))
                    ->assertDontSee($missingPath, false);
                $audio = $this->audioPayload($page);
                $this->assertArrayHasKey($enabled, $audio);
                $this->assertArrayNotHasKey($disabled, $audio);
            }
        }

        $this->classroom->update(['game_music' => false, 'game_sounds' => false]);
        foreach (['student.home', 'student.games.colors.stage-select', 'student.games.colors.practice'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertDontSee('kidlink-audio.js', false)
                ->assertDontSee('id="kidlink-audio-toggle"', false);
        }
    }

    // Verifies section ownership, validation, and the actor and values recorded in the audit log.
    public function test_cdw_and_super_admin_can_save_authorized_class_audio_settings(): void
    {
        $otherWorker = $this->account('teacher');
        $year = $this->classroom->schoolYear;
        $otherClass = $this->section($year, $otherWorker, ['name' => 'Other Classroom']);
        $teacherRoute = route('teacher.settings.section-audio', $this->classroom);
        $adminRoute = route('admin.school-years.sections.update', [$year, $otherClass]);
        $settings = ['game_music' => '0', 'game_sounds' => '1'];

        $this->assertTrue($this->classroom->fresh()->game_music);
        $this->assertTrue($this->classroom->fresh()->game_sounds);
        $this->actingAs($this->worker)->get(route('teacher.settings.index'))->assertOk()
            ->assertSee('Sunflowers')->assertSee(__('game_audio.music'))->assertDontSee('Other Classroom');
        $this->putJson($teacherRoute, ['game_music' => 'invalid'] + $settings)->assertUnprocessable()
            ->assertJsonValidationErrors('game_music');
        $this->putJson(route('teacher.settings.section-audio', $otherClass), $settings)->assertForbidden();
        $this->putJson($adminRoute, $settings)->assertForbidden();
        $this->actingAs($this->account('parent'))->putJson($teacherRoute, $settings)->assertForbidden();

        $this->actingAs($this->worker)->from(route('teacher.settings.index'))
            ->put($teacherRoute, $settings)->assertRedirect(route('teacher.settings.index'));
        $this->assertSectionAudit($this->classroom, $this->worker, false, true);

        $admin = $this->account('super_admin');
        $this->actingAs($admin)->get(route('admin.school-years.sections.edit', [$year, $otherClass]))->assertOk()
            ->assertSee(__('game_audio.sounds'));
        $form = ['name' => $otherClass->name, 'age_min_months' => 40, 'age_max_months' => 59, 'teacher_id' => $otherWorker->id];
        $this->putJson($adminRoute, $form + ['game_sounds' => 'invalid'])->assertUnprocessable()
            ->assertJsonValidationErrors('game_sounds');
        $this->put($adminRoute, $form + ['game_music' => '1', 'game_sounds' => '0'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSectionAudit($otherClass, $admin, true, false);
    }

    // Verifies helper permissions, localized swatches on each game, and unchanged scoring.
    public function test_color_helper_is_enabled_from_the_childs_profile(): void
    {
        $this->assertFalse($this->student->fresh()->color_helper);
        $profile = $this->intake()['child'];
        $route = route('children.update', $this->student);
        $settings = ['color_helper' => '1'] + $profile;

        $this->actingAs($this->account('teacher'))->putJson($route, $settings)->assertForbidden();
        $this->actingAs($this->account('parent'))->putJson($route, $settings)->assertForbidden();
        $this->actingAs($this->worker)->get(route('children.edit', $this->student))->assertOk()
            ->assertSee(__('colors.helper'));
        $this->putJson($route, ['color_helper' => 'invalid'] + $profile)->assertUnprocessable()
            ->assertJsonValidationErrors('color_helper');
        $this->put($route, $settings)->assertRedirect(route('children.show', $this->student));
        $this->assertTrue($this->student->fresh()->color_helper);

        $this->actingAs($this->login)->withSession(['locale' => 'fil']);
        foreach (GameCatalog::gamesForTopic('colors') as $game) {
            $slug = $game['slug'];
            app(GameProgress::class)->completePractice($this->student, $slug);
            $page = $this->get(route("student.games.{$slug}.play", 1))->assertOk();
            $this->assertSame(1, preg_match('/const rounds = (\[.*?\]);/s', $page->getContent(), $match));
            $round = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)[0];
            $swatches = $round['circles'] ?? array_merge($round['tray'], $round['buckets']);
            foreach (isset($round['targetSwatch']) ? [$round['targetSwatch'], ...$swatches] : $swatches as $swatch) {
                $this->assertSame(trans('colors.names.'.$swatch['type'], [], 'fil'), $swatch['name']);
                $this->assertNotEmpty($swatch['pattern']);
            }
            $total = app(GameLevels::class)->level($slug, 1)->totalAnswers();
            $this->postJson(route("student.games.{$slug}.submit", 1), ['score' => $total, 'mistakes' => 1])
                ->assertOk()->assertJson(['total' => $total, 'percentage' => (int) round(100 * $total / ($total + 1)), 'newly_unlocked' => true]);
            $this->postJson(route("student.games.{$slug}.submit", 1), ['score' => $total])
                ->assertOk()->assertJson(['total' => $total, 'newly_unlocked' => false]);
        }

        $this->actingAs($this->account('super_admin'))->put($route, ['color_helper' => '0'] + $profile)
            ->assertRedirect(route('children.show', $this->student));
        $this->assertFalse($this->student->fresh()->color_helper);
    }

    // Displays the new play title in all supported locales and preserves historical scores.
    public function test_color_twins_is_named_in_each_language_and_keeps_its_slug(): void
    {
        app(GameProgress::class)->completePractice($this->student, 'color-vision');
        $this->actingAs($this->login);
        $parent = $this->account('parent');
        $this->linkGuardian($this->student, $parent);
        $this->postJson(route('student.games.color-vision.submit', 1), ['score' => 3])->assertOk();
        foreach (['en' => 'Color Twins', 'fil' => 'Kambal na Kulay', 'hil' => 'Kaluha nga Kolor'] as $locale => $name) {
            $this->withSession(['locale' => $locale]);
            $this->get(route('student.home'))->assertOk()->assertSee($name);
            $this->get(route('student.games.color-vision.stage-select'))->assertOk()->assertSee($name);
            $this->get(route('student.games.color-vision.play', 1))->assertOk()->assertSee($name);
        }
        $this->actingAs($parent)->get(route('parent.results.index', ['child_id' => $this->student->id]))
            ->assertOk()->assertSee('Kaluha nga Kolor');
        $this->get(route('parent.dashboard', ['child_id' => $this->student->id]))
            ->assertOk()->assertSee('Kaluha nga Kolor');
        $this->assertDatabaseHas('game_scores', ['student_id' => $this->student->id, 'game_type' => 'color-vision']);
    }

    // Compares the rendered channel manifest and speaker state with operator configuration.
    private function assertAudio(TestResponse $page, string $topic): void
    {
        $page->assertOk()->assertSee('kidlink-audio.js', false)->assertDontSee('game-audio.js', false)
            ->assertSee('id="kidlink-audio-toggle"', false)->assertSee('aria-pressed="true"', false);
        $audio = $this->audioPayload($page);
        $track = config('kidlink.games.audio.tracks.'.$topic);
        $this->assertSame($topic, $audio['topic']);
        $this->assertStringContainsString('/assets/audio/music/'.$track.'.mp3', $audio['music']['src']);
        $this->assertSame(0.15, $audio['music']['volume']);
        $this->assertSame(740, $audio['music']['fadeMs']);
        $this->assertSame(0.57, $audio['effects']['volume']);
        $this->assertSame(0.64, $audio['effects']['levelCompleteVolume']);
        $this->assertFalse($audio['startsOn']);
    }

    // Returns the audio settings the response provides to the browser.
    private function audioPayload(TestResponse $page): array
    {
        $this->assertSame(1, preg_match('~<script id="kidlink-audio-config" type="application/json">([^<]+)</script>~', $page->getContent(), $match));

        return json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
    }

    // Verifies both persisted switch values and the audit snapshots.
    private function assertSectionAudit(Section $section, User $actor, bool $music, bool $sounds): void
    {
        $this->assertSame($music, $section->fresh()->game_music);
        $this->assertSame($sounds, $section->fresh()->game_sounds);
        $audit = AuditLog::where('action', AuditAction::SectionUpdated)->where('subject_type', Section::class)
            ->where('subject_id', (string) $section->id)->sole();
        $this->assertEquals($actor->id, $audit->user_id);
        $this->assertTrue($audit->before['game_music']);
        $this->assertTrue($audit->before['game_sounds']);
        $this->assertSame($music, $audit->after['game_music']);
        $this->assertSame($sounds, $audit->after['game_sounds']);
    }
}
