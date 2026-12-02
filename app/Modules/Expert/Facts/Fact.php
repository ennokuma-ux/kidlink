<?php

namespace App\Modules\Expert\Facts;

final readonly class Fact
{
    // Couples a value to its evidence and the extra text fields it can supply.
    public function __construct(
        public mixed $value,
        public array $evidence,
        public mixed $key = null,
        public array $tokens = [],
        public array $derivedFrom = [],
    ) {}

    // Saves the explanation without including transient formatting state.
    public function snapshot(): array
    {
        return ['value' => $this->value, 'evidence' => $this->evidence, 'derived_from' => $this->derivedFrom];
    }
}
