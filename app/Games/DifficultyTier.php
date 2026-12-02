<?php

namespace App\Games;

enum DifficultyTier: string
{
    case Easy = 'easy';
    case Medium = 'medium';
    case Hard = 'hard';

    // Returns the icon shown beside the translated badge label.
    public function icon(): string
    {
        return match ($this) {
            self::Easy => 'star',
            self::Medium => 'lightbulb',
            self::Hard => 'trophy',
        };
    }
}
