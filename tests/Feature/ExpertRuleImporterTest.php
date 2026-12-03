<?php

namespace Tests\Feature;

use App\Modules\Expert\Models\ExpertRule;
use App\Modules\Expert\Services\ExpertRuleImporter;
use App\Modules\Expert\Services\RuleBaseDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ExpertRuleImporterTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('invalidDefinitions')]
    // Checks invalid definitions before the importer can change any stored rules.
    public function test_invalid_rule_is_rejected(string $mutation, string $message): void
    {
        $importer = app(ExpertRuleImporter::class);
        $rules = $importer->read();
        match ($mutation) {
            'fact' => $rules[0]['when']['all'][0]['fact'] = 'wrong.fact',
            'operator' => $rules[0]['when']['all'][0]['op'] = 'approximately',
            'duplicate' => $rules[1]['code'] = $rules[0]['code'],
            'dimension' => $rules[0]['per'] = 'topic',
            'severity' => $rules[0]['severity'] = 'urgent',
            'category' => $rules[0]['category'] = 'unknown',
        };

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);
        $this->sync($rules, $importer);
    }

    // Lists invalid values the JSON importer must reject.
    public static function invalidDefinitions(): array
    {
        return [
            ['fact', 'unknown condition fact'], ['operator', 'unknown operator'], ['duplicate', 'duplicate code'],
            ['dimension', 'does not support per'], ['severity', 'unknown severity'], ['category', 'unknown category'],
        ];
    }

    // Bumps the version for a changed rule and preserves operator activation on repeat sync.
    public function test_rule_versions_update_and_repeat_sync_is_idempotent(): void
    {
        $importer = app(ExpertRuleImporter::class);
        $rules = $importer->read();
        $rule = ExpertRule::where('code', $rules[0]['code'])->sole();
        $rule->update(['active' => false]);
        $rules[0]['then']['recommend']['en'] .= ' Keep a copy of the plan.';
        $this->assertSame(11, $this->sync($rules, $importer));
        $this->assertSame(2, $rule->refresh()->version);
        $this->assertFalse($rule->active);

        $this->sync($rules, $importer);
        $this->assertSame(2, $rule->refresh()->version);
        $this->artisan('kidlink:expert-sync')->assertSuccessful();
    }

    // Verifies that down restores legacy data and that up can import the rules again.
    public function test_migration_rollback_restores_original_table(): void
    {
        DB::table('legacy_expert_recommendations')->insert(['title' => 'Old', 'message' => 'Preserved']);
        $migration = require database_path('migrations/2026_12_03_000005_create_expert_system.php');
        $files = array_filter(glob(database_path('migrations/*.php')), fn (string $path) => basename($path) > '2026_12_03_000005_create_expert_system.php');
        rsort($files);
        $later = array_map(fn (string $path) => require $path, $files);
        foreach ($later as $step) {
            $step->down();
        }
        $migration->down();

        $this->assertFalse(Schema::hasTable('expert_rules'));
        $this->assertFalse(Schema::hasTable('legacy_expert_recommendations'));
        $this->assertSame('Preserved', DB::table('expert_recommendations')->where('title', 'Old')->value('message'));

        $migration->up();
        foreach (array_reverse($later) as $step) {
            $step->up();
        }
        $this->assertDatabaseCount('expert_rules', 11);
        $this->assertDatabaseHas('legacy_expert_recommendations', ['message' => 'Preserved']);
    }

    // Compares the tracked Appendix L document with the exact generated text.
    public function test_rule_base_document_matches_the_json(): void
    {
        $document = app(RuleBaseDocument::class)->render(app(ExpertRuleImporter::class)->read());

        $this->assertSame($document, str_replace("\r\n", "\n", file_get_contents(base_path('docs/expert-system/rule-base.md'))));
    }

    // Imports an isolated test file and removes it after the assertion.
    private function sync(array $rules, ExpertRuleImporter $importer): int
    {
        $path = tempnam(sys_get_temp_dir(), 'kidlink-rules-');
        try {
            file_put_contents($path, json_encode($rules, JSON_THROW_ON_ERROR));

            return $importer->sync($path);
        } finally {
            unlink($path);
        }
    }
}
