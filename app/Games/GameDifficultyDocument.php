<?php

namespace App\Games;

final class GameDifficultyDocument
{
    // Renders the published difficulty tables from the same settings used in play.
    public function render(GameLevels $levels): string
    {
        $lines = [
            '# Game difficulty',
            '',
            'Generated from database/data/games by the kidlink:games-doc command.',
            '',
            'Practice is coach-led and unscored. Scored levels unlock at the game accuracy threshold, which defaults to 60%. The hint delay measures inactivity, with no time limit for answering.',
            '',
            'For drag games, choices count the destinations on a board. In Shape Bingo they count the initial card cells, and each call is a round. Distractors count wrong options for a single placement or call in those games.',
            '',
            'The Record 2 references describe related skills. Number games reinforce one-to-one matching through counting and sequencing. Animal recognition and color matching can support naming with a Child Development Worker (CDW). Color Check practices visual discrimination. A game result does not record an ECCD checklist observation.',
            '',
        ];

        foreach (GameCatalog::all() as $entry) {
            $game = $levels->game($entry['slug']);
            $references = [];
            foreach ($game->eccdItems as $reference) {
                $references[] = ucfirst($reference['domain']).' '.$reference['item'];
            }
            $items = implode(', ', $references);

            $lines[] = '## '.$entry['name'];
            $lines[] = '';
            $lines[] = '| Stage | Tier | Rounds | Choices | Correct per round | Distractors | Range or pool | Look-alikes | Hint (s) | Mascot clue | Record 2 items |';
            $lines[] = '| --- | --- | ---: | ---: | ---: | ---: | --- | --- | ---: | --- | --- |';
            $lines[] = $this->row('Practice', 'Easy', $game->practice, $items);
            foreach ($game->levels as $level) {
                $lines[] = $this->row((string) $level->level, ucfirst($level->tier->value), $level, $items);
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    // Formats one stage and the corresponding range or pool for the guide.
    private function row(string $name, string $tier, StageSettings $stage, string $items): string
    {
        $range = $stage->minValue === null
            ? count($stage->itemPool).' items'
            : "{$stage->minValue}-{$stage->maxValue}";

        if ($stage->sequenceLength !== null) {
            $range .= ", {$stage->sequenceLength} slots, step {$stage->sequenceStep}";
        }
        if ($stage->columns !== null) {
            $range .= ", {$stage->columns} columns";
        }
        if ($stage->minValue !== null && $stage->itemPool !== []) {
            $range .= ', '.count($stage->itemPool).' plate types';
        }

        return '| '.implode(' | ', [
            $name, $tier, $stage->rounds, $stage->choices, $stage->correctPerRound, $stage->distractors, $range,
            $stage->lookAlikeDistractors ? 'Yes' : 'No', $stage->hintAfterSeconds, $stage->mascotClue ? 'Yes' : 'No', $items,
        ]).' |';
    }
}
