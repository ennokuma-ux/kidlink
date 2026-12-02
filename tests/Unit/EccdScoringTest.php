<?php

namespace Tests\Unit;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\ScoreType;
use App\Modules\Eccd\Models\EccdDomain;
use App\Modules\Eccd\Services\EccdScoring;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EccdScoringTest extends TestCase
{
    use RefreshDatabase;

    // Cross-checks inclusive raw and age bounds across all printed score grids.
    public function test_scaled_scores_match_the_verified_cells(): void
    {
        $data = $this->source('scaled-scores');
        $scoring = app(EccdScoring::class);

        foreach ($data['tables'] as $table) {
            $instrument = Instrument::from($table['instrument']);
            $domains = EccdDomain::where('instrument', $instrument->value)->pluck('id', 'key');
            foreach ($table['domains'] as $domain => $cells) {
                $domainId = $domains[config('kidlink.eccd.score_domain_aliases')[$domain] ?? $domain];
                $cell = $cells[intdiv(count($cells), 2)];
                $this->assertSame($cell['scaled'], $scoring->scaled($instrument, $table['age_band']['min_months'], $domainId, $cell['raw_min']));
                $this->assertSame($cell['scaled'], $scoring->scaled($instrument, $table['age_band']['max_months'], $domainId, $cell['raw_max']));
            }
        }

        $this->assertNull($scoring->scaled(Instrument::RecordTwo, 72, $domains['gross_motor'], 0));
    }

    // Confirms published standard scores and preserves the omitted Record 1 sum.
    public function test_standard_scores_follow_printed_rows_and_keep_the_gap(): void
    {
        $scoring = app(EccdScoring::class);
        foreach ($this->source('standard-scores')['tables'] as $table) {
            foreach ($table['rows'] as $row) {
                $this->assertSame($row['standard_score'], $scoring->standard(Instrument::from($table['instrument']), $row['sum_min']));
            }
        }

        $this->assertNull($scoring->standard(Instrument::RecordOne, 111));
        $this->assertSame('Not in the official table', __('eccd_checklist.no_official_score'));
    }

    #[DataProvider('boundaries')]
    // Checks the official wording on both sides of each overall interpretation cutoff.
    public function test_overall_interpretation_boundaries(int $score, int $index): void
    {
        $expected = $this->source('interpretation')['standard_score_bands'][$index];
        $band = app(EccdScoring::class)->interpretation(ScoreType::Standard, $score);

        $this->assertSame($expected['label'], $band->label);
    }

    // Supplies the eight scores immediately adjacent to the published band boundaries.
    public static function boundaries(): array
    {
        return [[69, 0], [70, 1], [79, 1], [80, 2], [119, 2], [120, 3], [129, 3], [130, 4]];
    }

    // Flags either low score and ignores unavailable scores.
    public function test_referral_uses_an_inclusive_threshold_for_either_score(): void
    {
        $scoring = app(EccdScoring::class);
        $this->assertTrue($scoring->needsReferral([7, 6], 80));
        $this->assertTrue($scoring->needsReferral([7, null], 79));
        $this->assertTrue($scoring->needsReferral([3], null));
        $this->assertFalse($scoring->needsReferral([7, 19], 80));
        $this->assertFalse($scoring->needsReferral([null], null));
    }

    // Reads fixture expectations directly from the verified reference JSON.
    private function source(string $name): array
    {
        return json_decode(file_get_contents(database_path('data/eccd/'.$name.'.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
