<?php

namespace Tests\Unit;

use App\Modules\Eccd\Services\AssessmentAge;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EccdAgeTest extends TestCase
{
    #[DataProvider('dates')]
    // Computes booklet-style ages without rounding days into months.
    public function test_subtracts_dates_using_thirty_day_months(string $born, string $tested, array $expected, int $total): void
    {
        $age = AssessmentAge::between(CarbonImmutable::parse($born), CarbonImmutable::parse($tested));

        $this->assertSame($expected, [$age->years, $age->months, $age->days]);
        $this->assertSame($total, $age->totalMonths());
    }

    // Covers day borrowing, year borrowing, no rounding, and both booklet cutoffs.
    public static function dates(): array
    {
        return [
            'same day' => ['2026-09-12', '2026-09-12', [0, 0, 0], 0],
            'day borrowing' => ['2025-06-24', '2026-09-08', [1, 2, 14], 14],
            'year borrowing' => ['2025-11-21', '2026-03-15', [0, 3, 24], 3],
            'last day of Record 1' => ['2022-03-15', '2025-04-14', [3, 0, 29], 36],
            'first day of Record 2' => ['2022-03-15', '2025-04-15', [3, 1, 0], 37],
            'last day of Record 2' => ['2020-08-31', '2026-08-30', [5, 11, 29], 71],
            'sixth birthday' => ['2020-08-31', '2026-08-31', [6, 0, 0], 72],
        ];
    }

    // Derives a scheduling boundary using the same day-borrowing rule.
    public function test_finds_the_first_eligible_date_in_a_short_month(): void
    {
        $born = CarbonImmutable::parse('2024-01-31');

        $this->assertSame('2024-03-01', AssessmentAge::reachesMonths($born, 1)->toDateString());
    }
}
