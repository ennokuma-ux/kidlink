<?php

namespace Tests\Feature;

use App\Games\GameCatalog;
use App\Games\GameLevels;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GamePresentationTest extends TestCase
{
    use RefreshDatabase;

    // Opens child mode with public game art available only for assigned games.
    public function test_child_game_surfaces_render_picture_icons_and_light_tokens(): void
    {
        $teacher = User::create([
            'first_name' => 'Ana', 'last_name' => 'Worker', 'email' => 'game-art@test.local',
            'password' => Hash::make('password123'), 'role' => 'teacher', 'is_active' => true,
        ]);
        $student = Student::create([
            'first_name' => 'Mia', 'last_name' => 'Learner',
            'sex' => 'Female', 'date_of_birth' => '2021-02-01', 'class_name' => '3 years to 4 years 11 months',
            'dominant_hand' => 'Right', 'teacher_id' => $teacher->id,
            'enrolled_date' => now(), 'is_active' => true,
        ]);

        $this->actingAs($teacher)->get(route('student.games.numbers.stage-select'))->assertForbidden();
        $this->assignCatalogGames($student);
        $this->actingAs($teacher)->post('/child-mode/enter/'.$student->id)->assertRedirect(route('student.home'));
        $home = $this->get(route('student.home'))->assertOk()->assertSee('data-child-topbar', false);

        foreach (GameCatalog::all() as $game) {
            $image = $game['image'];
            $this->assertFileExists(public_path($image));
            $this->assertLessThanOrEqual(384, max(array_slice(getimagesize(public_path($image)), 0, 2)));
            $home->assertSee($image, false);
            $prefix = 'student.games.'.$game['slug'].'.';
            $map = config('kidlink.games.maps.'.$game['topic']);
            $mapImage = "assets/images/game/topics/{$map}.webp";
            $this->assertFileExists(public_path($mapImage));

            $stage = $this->get(route($prefix.'stage-select'))->assertOk()
                ->assertSee($mapImage, false)
                ->assertSee('ss-page bg-kl-surface-muted', false);
            $usesChildShell = in_array($game['slug'], ['letters', 'numbers', 'whats-missing'], true);
            $this->assertSame($usesChildShell ? 2 : 3, substr_count($stage->getContent(), 'src="'.asset($image).'?v='));
            $stage->assertSee(str_replace('/', '\/', $image), false);

            $this->get(route($prefix.'practice'))->assertOk()->assertSee('data-game-map-link', false)
                ->assertSeeInOrder([__($usesChildShell ? 'child_game.back_to_games' : 'game.back_to_map'), 'window.KidLinkGameConfig'], false)
                ->assertSee($usesChildShell ? 'data-child-round-card' : 'bg-kl-surface-muted', false)
                ->assertSee('background:rgb(var(--kl-surface-muted)', false)
                ->assertSee('KidLinkGame.answer(false)', false)
                ->assertSee('KidLinkGame.answer(true)', false)
                ->assertSee('game-confused.webp', false)
                ->assertSee('game-encourage.webp', false);
        }
    }

    // Keeps the icon-font fallback usable for catalog entries with missing artwork.
    public function test_game_icon_falls_back_to_the_glyph(): void
    {
        $html = Blade::render('<x-game-icon :game="$game" />', [
            'game' => ['icon' => 'calculator', 'image' => 'assets/images/game/missing.webp'],
        ]);

        $this->assertStringContainsString('ico-calculator', $html);
        $this->assertStringNotContainsString('<img', $html);
    }

    // Confirms that a localized tutorial renders the picture-based question and choices.
    public function test_tutorial_draws_the_configured_picture_drill(): void
    {
        foreach (['en', 'fil', 'hil'] as $locale) {
            app()->setLocale($locale);
            $html = Blade::render('<x-game-tutorial game="colors-sort" />');

            $this->assertStringContainsString(__('tutorial.games.colors-sort.question'), $html);
            $this->assertStringContainsString('objects/apple.webp', $html);
            $this->assertStringContainsString('tutorial/cap.webp', $html);
            $this->assertStringContainsString('tutorial/lightbulb.webp', $html);
            $this->assertSame(3, substr_count($html, 'viewBox="0 0 48 48"'));
        }
    }

    // Rejects pictographic characters, including numeric HTML entities, in game sources.
    public function test_game_sources_are_free_of_emoji(): void
    {
        $files = array_merge(
            File::allFiles(resource_path('views/student')),
            File::allFiles(database_path('data/games')),
            glob(resource_path('views/components/*game*.blade.php')),
            glob(resource_path('views/components/*stage*.blade.php')),
            glob(public_path('js/*game*.js')),
            glob(lang_path('*/*game*.php')),
            glob(lang_path('*/tutorial*.php')),
            glob(lang_path('*/transition.php')),
            glob(lang_path('*/mascot.php')),
            [
                resource_path('views/components/child-transition.blade.php'),
                resource_path('views/components/page-loader.blade.php'),
                resource_path('views/components/mascot.blade.php'),
                public_path('js/mascot.js'),
                public_path('js/effects.js'),
            ],
        );

        foreach ($files as $file) {
            $source = html_entity_decode(File::get((string) $file), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertDoesNotMatchRegularExpression('/\p{Extended_Pictographic}/u', $source, (string) $file);
        }
    }

    // Verifies the counting, animal, and audio definitions resolve to local files.
    public function test_game_content_and_audio_assets_exist(): void
    {
        $levels = app(GameLevels::class);
        foreach ($levels->game('numbers')->items as $key => $item) {
            $this->assertFileExists(public_path($item['file']));
            $this->assertNotSame("games_levels.objects.{$key}", __("games_levels.objects.{$key}"));
        }
        foreach (['animals', 'animals-match'] as $slug) {
            foreach ($levels->game($slug)->items as $item) {
                $this->assertFileExists(public_path('assets/images/game/creatures/'.$item['icon'].'.webp'));
            }
        }
        foreach (config('kidlink.games.audio.tracks') as $track) {
            $this->assertFileExists(public_path("assets/audio/music/{$track}.mp3"));
        }
        foreach (config('kidlink.games.audio.effects') as $effect) {
            foreach ((array) $effect as $file) {
                $this->assertFileExists(public_path('assets/audio/games/'.$file));
            }
        }
    }
}
