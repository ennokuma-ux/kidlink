<?php

namespace App\Games;

final readonly class LevelSettings extends StageSettings
{
    // Associates a validated scored stage with its level number and tier.
    public function __construct(public int $level, public DifficultyTier $tier, array $data)
    {
        parent::__construct($data);
    }
}
