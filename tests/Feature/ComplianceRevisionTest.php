<?php

namespace Tests\Feature;

use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Modules\Audit\Enums\AuditAction;
use App\Modules\Audit\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class ComplianceRevisionTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    private const INLINE_STYLE_VIEWS = ['components/error-layout.blade.php', 'components/stage-select.blade.php', 'components/theme-tokens.blade.php'];

    private const FILTER_FORMS_WITHOUT_BUTTONS = [
        'components/analytics-scope-bar.blade.php', 'eccd/partials/roster-charts.blade.php', 'eccd/start.blade.php',
        'teacher/dashboard.blade.php', 'teacher/dashboard/partials/scores.blade.php',
    ];

    // Keeps page CSS in shared stylesheets; only generated or standalone views may carry a style block.
    public function test_views_keep_page_styles_in_shared_stylesheets(): void
    {
        $inline = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file) => str_contains($file->getContents(), '<style'))
            ->map(fn ($file) => str_replace('\\', '/', $file->getRelativePathname()))->sort()->values()->all();

        $this->assertSame(self::INLINE_STYLE_VIEWS, $inline);
        $this->assertFileExists(public_path('css/kidlink-pages.css'));
    }

    // Gives every filter or search form the shared Apply and Reset bar.
    public function test_every_filter_form_has_apply_and_reset(): void
    {
        $missing = collect(File::allFiles(resource_path('views')))
            ->filter(fn ($file) => preg_match('/<form[^>]*method="GET"/i', $file->getContents()))
            ->map(fn ($file) => [str_replace('\\', '/', $file->getRelativePathname()), $file->getContents()])
            ->reject(fn (array $view) => in_array($view[0], self::FILTER_FORMS_WITHOUT_BUTTONS, true))
            ->reject(fn (array $view) => str_contains($view[1], '<x-ui.filter-actions'))
            ->map(fn (array $view) => $view[0])->values()->all();

        $this->assertSame([], $missing);
    }

    // Lists each audited field once with its before and after values for the Change History card.
    public function test_audit_change_rows_pair_before_and_after_values(): void
    {
        $log = new AuditLog([
            'action' => AuditAction::cases()[0], 'before' => ['status' => 'pending', 'note' => null],
            'after' => ['status' => 'approved', 'items' => [1, 2]],
        ]);

        $this->assertSame([
            ['field' => 'status', 'before' => 'pending', 'after' => 'approved', 'changed' => true],
            ['field' => 'note', 'before' => '', 'after' => null, 'changed' => false],
            ['field' => 'items', 'before' => null, 'after' => '[1,2]', 'changed' => true],
        ], $log->changeRows());
    }

    // Shows the audit log with the user first and the Change History card instead of an in-row dropdown.
    public function test_audit_log_lists_user_first_with_a_change_history_card(): void
    {
        $admin = $this->account('super_admin');
        AuditLog::create(['user_id' => $admin->id, 'action' => AuditAction::cases()[0], 'subject_type' => 'school_year', 'subject_id' => 7, 'before' => ['a' => 1], 'after' => ['a' => 2]]);

        $this->actingAs($admin)->get(route('admin.audit-logs.index'))->assertOk()
            ->assertSeeInOrder([__('audit.actor'), __('audit.action'), __('audit.created_at'), __('audit.details')])
            ->assertSee('data-audit-change-card', false)->assertSee(__('audit.record', ['id' => 7]))
            ->assertDontSee('<details>', false);
    }

    // Hides Child Mode logins from the default account list but keeps them under the Child role filter.
    public function test_manage_accounts_hides_child_logins_until_filtered(): void
    {
        $admin = $this->account('super_admin');
        $login = $this->account('student');
        $login->update(['first_name' => 'Kiddo', 'email' => 'kid@'.config('kidlink.child_mode.internal_login_domain')]);

        $default = $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->assertNotContains($login->id, $default->viewData('users')->pluck('id')->all());
        $this->assertContains($admin->id, $default->viewData('users')->pluck('id')->all());
        $filtered = $this->get(route('admin.users.index', ['role' => 'student']))->assertOk()->assertSee(__('admin_ui.child_login_no_email'));
        $this->assertSame([$login->id], $filtered->viewData('users')->pluck('id')->all());
    }

    // Puts Log Out last in the sidebar, removes the colour stripe and moves the language switch into Settings.
    public function test_shell_moves_logout_and_language(): void
    {
        $admin = $this->account('super_admin');
        $page = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $html = $page->getContent();
        $sidebar = substr($html, strpos($html, 'id="app-sidebar"'));

        $this->assertStringContainsString('data-sidebar-logout', $sidebar);
        $this->assertStringNotContainsString('data-ui-rainbow', substr($sidebar, 0, strpos($sidebar, '</aside>')));
        $page->assertDontSee('name="locale"', false);
        $this->get(route('admin.center-settings.edit'))->assertOk()->assertSee('data-language-settings', false)->assertSee('name="locale"', false)
            ->assertSee('action="'.route('admin.center-settings.update').'"', false);
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.my-settings'));
    }

    // Opens a game at the current stage with the level map above the board, and shows letters in A-B-C order.
    public function test_game_page_combines_level_map_and_board_with_a_letter_guide(): void
    {
        $worker = $this->account('teacher');
        $child = $this->child($worker);
        $this->assignCatalogGames($child);
        $this->actingAs($worker)->post(route('child-mode.enter', $child));
        app(GameProgress::class)->completePractice($child, 'letters');

        $pool = app(GameLevels::class)->level('letters', 1)->itemPool;
        sort($pool);
        $page = $this->get(route('student.games.letters.stage-select'))->assertOk()
            ->assertSee('data-level-map', false)->assertSee('id="kl-game-board"', false)
            ->assertSee(route('student.games.letters.play', 1).'#kl-game-board', false)
            ->assertSee('id="letterOptions"', false)->assertSee('data-letter-guide', false);
        $page->assertSeeInOrder(array_map(fn (string $letter) => 'data-guide-letter="'.$letter.'"', $pool), false);
    }
}
