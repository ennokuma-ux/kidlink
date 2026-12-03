<?php

namespace Tests\Feature;

use App\Modules\Eccd\Services\EccdReferenceImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EccdReferenceImporterTest extends TestCase
{
    use RefreshDatabase;

    // Checks the official booklet counts and fingerprints independently of the wording migration.
    public function test_deployment_imports_the_official_booklets(): void
    {
        foreach (['record-1' => 115, 'record-2' => 109] as $instrument => $total) {
            $file = database_path('data/eccd/'.$instrument.'.json');
            $booklet = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            $domains = DB::table('eccd_domains')->where('instrument', $instrument)->orderBy('position')->get();
            $counts = DB::table('eccd_items')->where('instrument', $instrument)
                ->groupBy('domain_id')->selectRaw('domain_id, COUNT(*) as total')->pluck('total', 'domain_id');
            $this->assertSame($total, $counts->sum());
            $this->assertSame(array_column($booklet['domains'], 'key'), $domains->pluck('key')->all());

            foreach ($booklet['domains'] as $index => $domain) {
                $this->assertSame(count($domain['items']), $counts[$domains[$index]->id]);
                $this->assertSame(count($domain['items']), $domains[$index]->item_count);
            }
        }

        $this->assertDatabaseCount('eccd_scaled_scores', 735);
        $this->assertDatabaseCount('eccd_standard_scores', 161);
        $this->assertDatabaseCount('eccd_interpretation_bands', 10);
        $this->assertDatabaseCount('eccd_reference_versions', 8);
        foreach (glob(database_path('data/eccd/*.json')) as $file) {
            if (basename($file) === 'interpretation-texts.json') {
                continue;
            }
            $this->assertDatabaseHas('eccd_reference_versions', ['file' => basename($file), 'sha256' => hash_file('sha256', $file)]);
        }
    }

    // Verifies that upserts preserve the exact reference row values and their identifiers.
    public function test_sync_is_idempotent(): void
    {
        $tables = ['eccd_instruments', 'eccd_domains', 'eccd_items', 'eccd_scaled_scores',
            'eccd_standard_scores', 'eccd_interpretation_bands', 'eccd_reference_versions'];
        $before = $this->snapshot($tables);

        app(EccdReferenceImporter::class)->sync();

        $this->assertSame($before, $this->snapshot($tables));
    }

    // Rolls back the dependent wording before testing the older official reference migration.
    public function test_migration_down_only_reverses_its_import(): void
    {
        $migration = require database_path('migrations/2026_12_02_000014_import_eccd_reference.php');
        $wording = require database_path('migrations/2026_12_03_000014_add_eccd_interpretation_texts.php');
        $wording->down();
        $outside = [
            'type' => 'scaled', 'range_label' => 'Separate reference', 'label' => 'Unaffected',
            'source_page' => 1, 'printed_page' => 1,
        ];
        DB::table('eccd_interpretation_bands')->insert($outside);
        $migration->down();
        $this->assertDatabaseCount('eccd_items', 0);
        $this->assertDatabaseCount('eccd_reference_versions', 0);
        $this->assertDatabaseHas('eccd_interpretation_bands', $outside);

        $previous = array_replace($outside, ['range_label' => '1 - 3', 'label' => 'Prior wording']);
        DB::table('eccd_interpretation_bands')->insert($previous);
        $migration->up();
        $this->assertDatabaseMissing('eccd_interpretation_bands', $previous);
        $migration->down();

        $this->assertDatabaseHas('eccd_interpretation_bands', $outside);
        $this->assertDatabaseHas('eccd_interpretation_bands', $previous);
        $this->assertDatabaseCount('eccd_interpretation_bands', 2);
        $this->assertDatabaseCount('eccd_scaled_scores', 0);
        $this->assertDatabaseCount('eccd_standard_scores', 0);
        $this->assertDatabaseCount('eccd_domains', 0);
        $this->assertDatabaseCount('eccd_instruments', 0);

        $migration->up();
        $wording->up();
    }

    // Captures all small reference tables in stable identifier order.
    private function snapshot(array $tables): string
    {
        $rows = [];
        foreach ($tables as $table) {
            $rows[$table] = DB::table($table)->orderBy('id')->get();
        }

        return json_encode($rows, JSON_THROW_ON_ERROR);
    }
}
