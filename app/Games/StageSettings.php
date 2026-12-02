<?php

namespace App\Games;

abstract readonly class StageSettings
{
    public int $rounds;

    public int $choices;

    public int $correctPerRound;

    public int $distractors;

    public array $itemPool;

    public array $focusItems;

    public bool $lookAlikeDistractors;

    public int $hintAfterSeconds;

    public bool $mascotClue;

    public string $titleKey;

    public string $descriptionKey;

    public ?int $minValue;

    public ?int $maxValue;

    public ?int $sequenceLength;

    public ?int $sequenceStep;

    public ?int $columns;

    // Exposes the validated gameplay and assistance settings for a stage.
    public function __construct(array $data)
    {
        $this->rounds = $data['rounds'];
        $this->choices = $data['choices'];
        $this->correctPerRound = $data['correct_per_round'];
        $this->distractors = $data['distractors'];
        $this->itemPool = $data['item_pool'];
        $this->focusItems = $data['focus_items'];
        $this->lookAlikeDistractors = $data['look_alike_distractors'];
        $this->hintAfterSeconds = $data['hint_after_seconds'];
        $this->mascotClue = $data['mascot_clue'];
        $this->titleKey = $data['title_key'];
        $this->descriptionKey = $data['description_key'];
        $this->minValue = $data['min_value'] ?? null;
        $this->maxValue = $data['max_value'] ?? null;
        $this->sequenceLength = $data['sequence_length'] ?? null;
        $this->sequenceStep = $data['sequence_step'] ?? null;
        $this->columns = $data['columns'] ?? null;
    }

    // Counts the correct responses required to finish this stage.
    public function totalAnswers(): int
    {
        return $this->rounds * $this->correctPerRound;
    }

    // Lists every value available for the stage's number questions.
    public function values(): array
    {
        return range($this->minValue, $this->maxValue);
    }
}
