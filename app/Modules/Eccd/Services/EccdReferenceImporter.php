<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\ScoreType;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class EccdReferenceImporter
{
    private ?array $changes = null;

    // Upserts the official sources in dependency order and records their original bytes' hashes.
    public function sync(bool $trackMigration = false): void
    {
        // Commits the reference data and its source versions together.
        DB::transaction(function () use ($trackMigration): void {
            foreach ($this->sources() as $file) {
                $this->load($file, $trackMigration);
            }
        });
    }

    // Restores the pre-import state of the rows touched by the deployment migration.
    public function rollbackMigration(): void
    {
        // Rolls back each source in reverse dependency order as one operation.
        DB::transaction(function (): void {
            $versions = DB::table('eccd_reference_versions')->whereNotNull('migration_changes')->get()->keyBy('file');

            foreach (array_reverse($this->sources()) as $file) {
                $version = $versions->get($file);
                if ($version === null) {
                    continue;
                }

                $journal = json_decode($version->migration_changes, true, flags: JSON_THROW_ON_ERROR);
                foreach (array_reverse($journal['tables'], true) as $table => $changes) {
                    foreach (array_chunk($changes['inserted'], config('kidlink.eccd.import_chunk_size')) as $ids) {
                        DB::table($table)->whereIn('id', $ids)->delete();
                    }

                    $this->write($table, $changes['previous'], ['id']);
                }

                $row = DB::table('eccd_reference_versions')->where('id', $version->id);
                if ($journal['version'] === null) {
                    $row->delete();
                } else {
                    $row->update($journal['version']);
                }
            }
        });
    }

    // Lists the sources in the order required by their foreign keys.
    private function sources(): array
    {
        // Converts booklet codes into the corresponding versioned source names.
        $booklets = array_map(static fn (Instrument $instrument): string => $instrument->value.'.json', Instrument::cases());

        return [...$booklets, 'scaled-scores.json', 'standard-scores.json', 'interpretation.json',
            'sociodemographic-profile.json', 'examiner-notes.json', 'scoring.json'];
    }

    // Loads one source and preserves the original rollback journal during later syncs.
    private function load(string $file, bool $trackMigration): void
    {
        $contents = file_get_contents(database_path('data/eccd/'.$file));
        $hash = hash('sha256', $contents);
        $version = DB::table('eccd_reference_versions')->where('file', $file);
        $previous = $version->first(['sha256', 'metadata', 'migration_changes']);
        if (! $trackMigration && $previous?->sha256 === $hash) {
            return;
        }

        $data = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        $track = $trackMigration && $previous?->migration_changes === null;
        $this->changes = $track ? [] : null;

        $omitted = match ($file) {
            'record-1.json', 'record-2.json' => $this->booklet($data),
            'scaled-scores.json' => $this->scaledScores($data['tables']),
            'standard-scores.json' => $this->standardScores($data['tables']),
            'interpretation.json' => $this->interpretations($data),
            default => [],
        };

        $fields = [
            'sha256' => $hash,
            'metadata' => json_encode(Arr::except($data, $omitted), JSON_THROW_ON_ERROR),
        ];

        if ($track) {
            $fields['migration_changes'] = json_encode([
                'tables' => $this->changes,
                'version' => $previous === null ? null : (array) $previous,
            ], JSON_THROW_ON_ERROR);
        }

        $this->changes = null;
        DB::table('eccd_reference_versions')->upsert([['file' => $file, ...$fields]], ['file'], array_keys($fields));
    }

    // Loads a booklet, its ordered domains, and every numbered item.
    private function booklet(array $booklet): array
    {
        $instrument = $booklet['instrument'];
        $this->upsert('eccd_instruments', [[
            'code' => $instrument,
            'title' => $booklet['title'],
            'source' => $booklet['source'],
            'edition' => $booklet['edition'],
            'age_min_months' => $booklet['age_range_months']['min'],
            'age_max_months' => $booklet['age_range_months']['max'],
            'max_evaluations' => $booklet['max_evaluations'],
            'assessment_windows' => json_encode($booklet['assessment_windows_months'] ?? [], JSON_THROW_ON_ERROR),
            'rules' => json_encode($booklet['rules'], JSON_THROW_ON_ERROR),
        ]], ['code']);

        $domains = [];
        foreach ($booklet['domains'] as $position => $domain) {
            $domains[] = [
                'instrument' => $instrument,
                'key' => $domain['key'],
                'name' => $domain['name'],
                'position' => $position + 1,
                'item_count' => count($domain['items']),
            ];
        }

        $this->upsert('eccd_domains', $domains, ['instrument', 'key']);
        $domainIds = DB::table('eccd_domains')->where('instrument', $instrument)->pluck('id', 'key');
        $items = [];
        foreach ($booklet['domains'] as $domain) {
            foreach ($domain['items'] as $item) {
                $items[] = ['instrument' => $instrument, 'domain_id' => $domainIds[$domain['key']], ...$item];
            }
        }

        $this->upsert('eccd_items', $items, ['domain_id', 'number']);

        return ['domains'];
    }

    // Loads the printed raw-score intervals for each age band and domain.
    private function scaledScores(array $tables): array
    {
        $domains = DB::table('eccd_domains')->get()->groupBy('instrument');
        $rows = [];
        foreach ($tables as $table) {
            $instrument = $table['instrument'];
            $domainIds = $domains[$instrument]->pluck('id', 'key');
            foreach ($table['domains'] as $key => $scores) {
                foreach ($scores as $score) {
                    $rows[] = [
                        'instrument' => $instrument,
                        'domain_id' => $domainIds[config('kidlink.eccd.score_domain_aliases')[$key] ?? $key],
                        'age_min_months' => $table['age_band']['min_months'],
                        'age_max_months' => $table['age_band']['max_months'],
                        'source_page' => $table['source_page'],
                        ...$score,
                    ];
                }
            }
        }

        $this->upsert('eccd_scaled_scores', $rows, ['instrument', 'age_min_months', 'age_max_months', 'domain_id', 'scaled']);

        return ['tables'];
    }

    // Loads the standard-score table for each instrument without adding missing sums.
    private function standardScores(array $tables): array
    {
        $rows = [];
        foreach ($tables as $table) {
            foreach ($table['rows'] as $score) {
                $rows[] = ['instrument' => $table['instrument'], 'source_page' => $table['source_page'], ...$score];
            }
        }

        $this->upsert('eccd_standard_scores', $rows, ['instrument', 'sum_min', 'sum_max']);

        return ['tables'];
    }

    // Loads both official interpretation scales including their monitoring intervals.
    private function interpretations(array $data): array
    {
        $groups = [];
        $rows = [];
        foreach (ScoreType::cases() as $type) {
            $group = $type->value.'_score_bands';
            $groups[] = $group;
            foreach ($data[$group] as $band) {
                $rows[] = ['type' => $type->value, 'monitor_after_months' => null, ...$band];
            }
        }

        $this->upsert('eccd_interpretation_bands', $rows, ['type', 'range_label']);

        return $groups;
    }

    // Upserts one reference table and journals original rows only during the migration.
    private function upsert(string $table, array $rows, array $keys): void
    {
        if ($this->changes === null) {
            $this->write($table, $rows, $keys);

            return;
        }

        $before = $this->keyedRows($table, $keys);
        $this->write($table, $rows, $keys);
        $after = $this->keyedRows($table, $keys);
        $changes = ['inserted' => [], 'previous' => []];

        foreach ($rows as $row) {
            $key = $this->naturalKey($row, $keys);
            if (! isset($before[$key])) {
                $changes['inserted'][] = $after[$key]['id'];
            } elseif ($before[$key] !== $after[$key]) {
                $changes['previous'][] = $before[$key];
            }
        }

        $this->changes[$table] = $changes;
    }

    // Writes bounded batches that also fit SQLite's parameter limits.
    private function write(string $table, array $rows, array $keys): void
    {
        foreach (array_chunk($rows, config('kidlink.eccd.import_chunk_size')) as $batch) {
            DB::table($table)->upsert($batch, $keys, array_diff(array_keys($batch[0]), $keys));
        }
    }

    // Indexes the small official reference table by its natural key for migration rollback.
    private function keyedRows(string $table, array $keys): array
    {
        $rows = [];
        foreach (DB::table($table)->get() as $row) {
            $rows[$this->naturalKey((array) $row, $keys)] = (array) $row;
        }

        return $rows;
    }

    // Uses the same key for imported values and values returned by the database.
    private function naturalKey(array $row, array $keys): string
    {
        $values = [];
        foreach ($keys as $key) {
            $values[] = (string) $row[$key];
        }

        return json_encode($values, JSON_THROW_ON_ERROR);
    }
}
