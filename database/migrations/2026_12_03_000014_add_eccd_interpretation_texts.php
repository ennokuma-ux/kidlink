<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Installs the team's explanations alongside the existing official band definitions.
    public function up(): void
    {
        // Associates localized wording with an official band and, for scaled scores, a domain.
        Schema::create('eccd_interpretation_texts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('band_id')->index()->constrained('eccd_interpretation_bands')->restrictOnDelete();
            $table->string('domain_key');
            $table->string('locale')->index();
            $table->text('meaning');
            $table->json('activities');
            $table->unique(['band_id', 'domain_key', 'locale']);
        });

        $data = json_decode(file_get_contents(database_path('data/eccd/interpretation-texts.json')), true, flags: JSON_THROW_ON_ERROR);
        $bands = DB::table('eccd_interpretation_bands')->get(['id', 'type', 'range_label'])->groupBy('type');
        $rows = $this->rows('', $data['standard'], $bands['standard']->pluck('id', 'range_label')->all());
        $scaledIds = $bands['scaled']->pluck('id', 'range_label')->all();
        foreach ($data['domains'] as $key => $domain) {
            array_push($rows, ...$this->rows($key, $domain, $scaledIds));
        }

        foreach (array_chunk($rows, config('kidlink.eccd.import_chunk_size')) as $chunk) {
            DB::table('eccd_interpretation_texts')->insert($chunk);
        }
    }

    // Maps versioned wording to imported band IDs without defining any score thresholds.
    private function rows(string $domain, array $texts, array $ids): array
    {
        $rows = [];
        foreach ($texts as $band => $locales) {
            foreach ($locales as $locale => $text) {
                $rows[] = [
                    'band_id' => $ids[$band], 'domain_key' => $domain, 'locale' => $locale,
                    'meaning' => $text['meaning'], 'activities' => json_encode($text['activities'], JSON_THROW_ON_ERROR),
                ];
            }
        }

        return $rows;
    }

    // Removes only the added wording data and preserves official bands and scores.
    public function down(): void
    {
        Schema::dropIfExists('eccd_interpretation_texts');
    }
};
