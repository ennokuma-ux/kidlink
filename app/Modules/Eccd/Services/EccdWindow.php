<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Models\EccdInstrument;

final readonly class EccdWindow
{
    // Holds the assessment's printed window and sequence.
    public function __construct(public int $sequence, public int $minMonths, public int $maxMonths) {}

    // Finds the printed window containing the child's age.
    public static function at(EccdInstrument $booklet, int $months): ?self
    {
        foreach ($booklet->assessment_windows as $index => [$min, $max]) {
            if ($months >= $min && $months <= $max) {
                return new self($index + 1, $min, $max);
            }
        }

        return null;
    }
}
