<?php

namespace Tests\Feature;

use App\Modules\Notifications\Enums\AnnouncementAudience;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NotificationStorageTest extends TestCase
{
    // Verifies an existing announcement and its comments survive the additive migration and rollback.
    public function test_notification_migration_preserves_legacy_announcement_history(): void
    {
        $original = DB::getDefaultConnection();
        config(['database.connections.notification_schema' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true]]);
        DB::setDefaultConnection('notification_schema');

        try {
            $this->createPreviousSchema();
            $post = DB::table('announcements')->insertGetId(['title' => 'Existing announcement']);
            DB::table('announcement_comments')->insert(['announcement_id' => $post, 'body' => 'Existing reply']);

            $migration = require database_path('migrations/2026_12_03_000006_create_notification_storage.php');
            $migration->up();
            $this->assertSame(AnnouncementAudience::Everyone->value, DB::table('announcements')->where('id', $post)->value('audience'));
            $migration->down();

            $this->assertFalse(Schema::hasTable('notifications'));
            $this->assertFalse(Schema::hasTable('notification_preferences'));
            $this->assertFalse(Schema::hasTable('eccd_due_notices'));
            $this->assertFalse(Schema::hasColumn('announcements', 'audience'));
            $this->assertFalse(Schema::hasColumn('announcements', 'section_id'));
            $this->assertSame('Existing announcement', DB::table('announcements')->where('id', $post)->value('title'));
            $this->assertSame('Existing reply', DB::table('announcement_comments')->where('announcement_id', $post)->value('body'));
        } finally {
            DB::setDefaultConnection($original);
            DB::purge('notification_schema');
        }
    }

    // Creates the pre-notification tables needed to exercise the migration in isolation.
    private function createPreviousSchema(): void
    {
        foreach (['users', 'students', 'sections'] as $table) {
            Schema::create($table, fn (Blueprint $table) => $table->id());
        }

        Schema::create('announcements',
            // Stores an announcement before audiences exist.
            function (Blueprint $table): void {
                $table->id();
                $table->string('title');
            });

        Schema::create('announcement_comments',
            // Represents the existing foreign key whose replies must survive rollback.
            function (Blueprint $table): void {
                $table->id();
                $table->foreignId('announcement_id')->constrained()->restrictOnDelete();
                $table->text('body');
            });
    }
}
