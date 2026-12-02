<?php

namespace App\Games;

final readonly class PracticeSettings extends StageSettings
{
    // Associates a validated practice stage with its localized coach content.
    public function __construct(public string $contentKey, public int $guidedAnswers, array $data)
    {
        parent::__construct($data);
    }
}
