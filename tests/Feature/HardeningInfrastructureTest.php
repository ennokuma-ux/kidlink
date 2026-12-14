<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\Feature\Concerns\CreatesPhaseThreeFixtures;
use Tests\TestCase;

class HardeningInfrastructureTest extends TestCase
{
    use CreatesPhaseThreeFixtures;
    use RefreshDatabase;

    // Refuses demo seeders before resolving a database in a production environment.
    public function test_demo_seeders_refuse_production_and_print_the_reason(): void
    {
        app()->instance('env', 'production');
        DB::shouldReceive('connection')->never();
        $command = Mockery::mock(Command::class);
        $command->shouldReceive('warn')->with(__('hardening.demo_environment'))->twice();

        (new DatabaseSeeder)->setCommand($command)->run();
        (new DemoSeeder)->setCommand($command)->run();
    }

    // Refuses demo data with a non-SQLite default connection in a test environment.
    public function test_demo_seeders_refuse_non_sqlite_and_print_the_reason(): void
    {
        $connection = Mockery::mock(Connection::class);
        $connection->shouldReceive('getDriverName')->twice()->andReturn('pgsql');
        DB::shouldReceive('connection')->twice()->andReturn($connection);
        $command = Mockery::mock(Command::class);
        $command->shouldReceive('warn')->with(__('hardening.demo_driver'))->twice();

        (new DatabaseSeeder)->setCommand($command)->run();
        (new DemoSeeder)->setCommand($command)->run();
    }

    // Permits demo accounts with the dedicated SQLite test connection.
    public function test_demo_accounts_can_be_seeded_in_sqlite_testing(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Demo seeding is intentionally restricted to SQLite.');
        }

        (new DatabaseSeeder)->run();

        $this->assertDatabaseHas('users', ['email' => 'admin@kidlink.test', 'role' => 'super_admin']);
        $this->assertDatabaseHas('users', ['email' => 'parent@kidlink.test', 'role' => 'parent']);
    }

    // Confirms the default runner boots on its own file while preserving the test environment protections.
    public function test_phpunit_uses_file_backed_sqlite_with_isolated_transactions(): void
    {
        $this->assertSame('.env.testing', app()->environmentFile());
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('', env('DATABASE_URL'));
        $this->assertSame('', env('DB_URL'));
        $connection = DB::connection();

        if ($connection->getDriverName() === 'sqlite') {
            $this->assertFileExists($connection->getDatabaseName());
            $this->assertSame(realpath(database_path('testing.sqlite')), realpath($connection->getDatabaseName()));
        }
        $this->assertTrue($connection->getPdo()->inTransaction());
    }

    // Verifies the child profile sidebar link renders a glyph name that the icon stylesheet defines.
    public function test_admin_child_profile_sidebar_icon_exists(): void
    {
        $html = $this->actingAs($this->account('super_admin'))->get(route('admin.dashboard'))->assertOk()->getContent();
        $document = new DOMDocument;
        @$document->loadHTML($html);
        $sidebar = new DOMXPath($document);
        $css = file_get_contents(public_path('css/icons.css'));

        foreach (config('kidlink.navigation.super_admin.items') as $item) {
            $url = route($item['route']);
            $icons = $sidebar->query("//*[@id='app-sidebar']//a[@href='$url']/i");
            $this->assertSame(1, $icons->length);
            $this->assertStringContainsString('ico-'.$item['icon'], $icons->item(0)->getAttribute('class'));
            $this->assertMatchesRegularExpression('/\bico-([a-z-]+)\b/', $icons->item(0)->getAttribute('class'));
            preg_match('/\bico-([a-z-]+)\b/', $icons->item(0)->getAttribute('class'), $icon);
            $rule = '/\.'.preg_quote($icon[0], '/').'\s*\{\s*--ico:\s*url\(\x27([^\x27]+)\x27\)/';
            $this->assertSame(1, preg_match($rule, $css, $mask));
            $this->assertFileExists(public_path('css/'.$mask[1]));
        }
    }

    // Searches all three option lists by page while returning only the account's current selections on edit.
    public function test_admin_account_pickers_paginate_search_and_only_load_current_edit_selections(): void
    {
        config(['kidlink.profiling.account_picker_page_size' => 1, 'kidlink.ui.child_picker_page_size' => 1]);
        $admin = $this->account('super_admin');
        $worker = $this->account('teacher');
        $parent = $this->account('parent');
        $other = $this->account('parent');
        $archived = $this->account('parent');
        $archived->update(['is_active' => false]);
        $kept = $this->child($worker, attributes: ['first_name' => 'Ava', 'last_name' => 'Selected']);
        $extra = $this->child($worker, attributes: ['first_name' => 'Zoe', 'last_name' => 'Unselected']);
        $this->linkGuardian($kept, $parent);

        $this->actingAs($worker)->getJson(route('admin.users.picker', 'parents'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertDontSee($extra->name);
        $this->getJson(route('admin.users.picker', ['kind' => 'children', 'page' => 2]))->assertOk()
            ->assertJsonPath('data.0.id', $extra->id)->assertJsonCount(1, 'data');
        $this->getJson(route('admin.users.picker', ['kind' => 'children', 'q' => 'selected', 'page' => 0]))
            ->assertUnprocessable()->assertJsonValidationErrors('page');
        $this->getJson(route('admin.users.picker', 'parents'))->assertOk()->assertJsonPath('last_page', 2)->assertJsonCount(1, 'data');
        $this->getJson(route('admin.users.picker', ['kind' => 'parents', 'q' => $other->email]))->assertOk()
            ->assertJsonPath('data.0.id', $other->id)->assertJsonCount(1, 'data');
        $this->getJson(route('admin.users.picker', ['kind' => 'parents', 'q' => $archived->email]))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson(route('admin.users.picker', ['kind' => 'cdws', 'q' => $worker->email]))->assertOk()
            ->assertJsonPath('data.0.id', $worker->id);
        $this->getJson(route('admin.users.selections', $parent))->assertOk()
            ->assertJsonPath('choices', [['id' => $kept->id, 'name' => $kept->name]]);
    }
}
