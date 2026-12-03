<?php

namespace App\Modules\Analytics\Services;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;

final class ChartNarrator
{
    // Describes a monthly rate line, comparing the latest month with the one before it.
    public function monthlyRate(iterable $rows): string
    {
        $points = $this->rows($rows)->filter(static fn (array $row): bool => $row['rate'] !== null)->values();
        if ($points->isEmpty()) {
            return __('narration.attendance.empty');
        }

        $latest = $points->last();
        $sentence = __('narration.attendance.latest', ['month' => $latest['month'], 'rate' => $this->percent($latest['rate'])]);
        if ($points->count() > 1) {
            $previous = $points->get($points->count() - 2);
            $sentence .= ' '.$this->change($latest['rate'] - $previous['rate'], $previous['month']);
        }

        return $sentence;
    }

    // Names the weekday or weekdays with the most absences.
    public function weekdayAbsences(iterable $rows): string
    {
        $days = $this->rows($rows)->mapWithKeys(static fn (array $row): array => [$row['day'] => (int) ($row['absent'] ?? 0)]);
        if ($days->sum() === 0) {
            return __('narration.weekday.empty');
        }

        [$leaders, $count] = $this->leaders($days);

        return trans_choice('narration.weekday.most', count($leaders), ['days' => $this->list($leaders), 'count' => $count]);
    }

    // Names the largest group in a count chart such as children per age group or section.
    public function distribution(iterable $counts): string
    {
        $groups = collect($counts)->map(static fn ($count): int => (int) $count);
        $total = $groups->sum();
        if ($total === 0) {
            return __('narration.distribution.empty');
        }

        [$leaders, $count] = $this->leaders($groups);

        return trans_choice('narration.distribution.most', count($leaders), ['groups' => $this->list($leaders), 'count' => $count, 'total' => $total]);
    }

    // Describes the latest week of game play and the busiest week in the period.
    public function weeklyGames(iterable $rows): string
    {
        $weeks = $this->rows($rows)->filter(static fn (array $row): bool => (int) ($row['plays'] ?? 0) > 0)->values();
        if ($weeks->isEmpty()) {
            return __('narration.games.empty');
        }

        $latest = $weeks->last();
        $sentence = __('narration.games.latest', ['week' => $latest['week'], 'plays' => (int) $latest['plays'], 'accuracy' => $this->percent($latest['avg_pct'] ?? 0)]);
        [$busiest, $plays] = $this->leaders($weeks->mapWithKeys(static fn (array $row): array => [$row['week'] => (int) $row['plays']]));

        return $sentence.' '.trans_choice('narration.games.busiest', count($busiest), ['weeks' => $this->list($busiest), 'plays' => $plays]);
    }

    // Names the standard score band with the most assessed children, or one child's band.
    public function standardBands(array $bands, ?string $child = null): string
    {
        $counts = collect($bands['standard'] ?? [])->map(static fn ($count): int => (int) $count);
        if ($counts->sum() === 0) {
            return $child === null ? __('narration.eccd.empty') : __('narration.eccd.child_empty', ['child' => $child]);
        }

        [$leaders, $count] = $this->leaders($counts);
        if ($child !== null) {
            return __('narration.eccd.child_standard', ['child' => $child, 'band' => $this->list($leaders)]);
        }

        return trans_choice('narration.eccd.standard', count($leaders), ['bands' => $this->list($leaders), 'count' => $count, 'total' => $counts->sum()]);
    }

    // Names the domain with the most children in the lowest scaled score band, or one child's low domains.
    public function scaledBands(array $bands, ?string $child = null): string
    {
        $lowest = $bands['scaled'][0] ?? null;
        $domains = $bands['domains'] ?? [];
        $assessed = collect($bands['scaled'] ?? [])->sum(static fn (array $band): int => array_sum($band['data']));
        if ($lowest === null || $assessed === 0) {
            return $child === null ? __('narration.eccd.empty') : __('narration.eccd.child_empty', ['child' => $child]);
        }

        $counts = collect($domains)->mapWithKeys(static fn (string $domain, int $index): array => [$domain => (int) ($lowest['data'][$index] ?? 0)]);
        if ($counts->sum() === 0) {
            return $child === null ? __('narration.eccd.scaled_none', ['band' => $lowest['label']])
                : __('narration.eccd.child_scaled_none', ['child' => $child, 'band' => $lowest['label']]);
        }
        if ($child !== null) {
            $low = $counts->filter()->keys()->all();

            return trans_choice('narration.eccd.child_scaled', count($low), ['child' => $child, 'domains' => $this->list($low), 'band' => $lowest['label']]);
        }

        [$leaders, $count] = $this->leaders($counts);

        return trans_choice('narration.eccd.scaled', count($leaders), ['domains' => $this->list($leaders), 'count' => $count, 'band' => $lowest['label']]);
    }

    // Names the top performer in each topic board, preferring the highest score across topics.
    public function topPerformer(iterable $boards, array $topicNames = []): string
    {
        $best = collect($boards)->map(static fn ($board): array => self::plain($board))
            ->filter(static fn (array $board): bool => ! empty($board['rows']))
            ->map(static fn (array $board): array => ['topic' => $board['topic'], 'rows' => collect($board['rows'])->map(static fn ($row): array => self::plain($row))])
            ->sortByDesc(static fn (array $board): int => (int) $board['rows']->max('pct'))->first();
        if ($best === null) {
            return __('narration.top.empty');
        }

        [$leaders, $pct] = $this->leaders($best['rows']->mapWithKeys(static fn (array $row): array => [$row['name'] => (int) $row['pct']]));

        return trans_choice('narration.top.child', count($leaders), ['names' => $this->list($leaders), 'pct' => $this->percent($pct), 'topic' => $topicNames[$best['topic']] ?? $best['topic']]);
    }

    // Names only the section of the top performer for views that must not name children.
    public function topSection(iterable $rows): string
    {
        $top = $this->rows($rows)->sortByDesc(static fn (array $row): int => (int) ($row['avg_pct'] ?? 0))->first();
        if ($top === null) {
            return __('narration.top.empty');
        }

        $section = $top['class_name'] ?? null;

        return $section === null || $section === ''
            ? __('narration.top.unassigned', ['pct' => $this->percent($top['avg_pct'])])
            : __('narration.top.section', ['section' => $section, 'pct' => $this->percent($top['avg_pct'])]);
    }

    // Describes one child's latest average score and its change from the previous session.
    public function scoreTrend(iterable $rows, string $child): string
    {
        $points = $this->rows($rows)->values();
        if ($points->isEmpty()) {
            return __('narration.score.empty', ['child' => $child]);
        }

        $latest = (float) $points->last()['avg_score'];
        $sentence = __('narration.score.latest', ['child' => $child, 'score' => $this->percent($latest)]);
        if ($points->count() > 1) {
            $sentence .= ' '.$this->change($latest - (float) $points->get($points->count() - 2)['avg_score']);
        }

        return $sentence;
    }

    // Names one child's strongest area and the area with the most room to grow.
    public function areas(iterable $scores, string $child): string
    {
        $areas = collect($scores)->map(static fn ($score): float => (float) $score);
        if ($areas->isEmpty()) {
            return __('narration.areas.empty', ['child' => $child]);
        }

        [$best, $high] = $this->leaders($areas);
        $low = $areas->min();
        $weak = $areas->filter(static fn (float $score): bool => $score === $low)->keys()->all();
        if ($high === $low) {
            return __('narration.areas.even', ['child' => $child, 'score' => $this->percent($high)]);
        }

        return __('narration.areas.spread', ['child' => $child, 'best' => $this->list($best), 'high' => $this->percent($high),
            'weak' => $this->list($weak), 'low' => $this->percent($low)]);
    }

    // Names the game with the best accuracy and the most played game.
    public function gameScores(iterable $rows, array $names, ?string $child = null): string
    {
        $games = $this->rows($rows)->filter(static fn (array $row): bool => (int) ($row['plays'] ?? 0) > 0)
            ->mapWithKeys(static fn (array $row): array => [$names[$row['game_type']] ?? $row['game_type'] => $row]);
        if ($games->isEmpty()) {
            return $child === null ? __('narration.games.empty') : __('narration.score.empty', ['child' => $child]);
        }

        [$best, $pct] = $this->leaders($games->map(static fn (array $row): int => (int) round((float) $row['avg_pct'])));
        [$most, $plays] = $this->leaders($games->map(static fn (array $row): int => (int) $row['plays']));

        return trans_choice('narration.game_scores.best', count($best), ['games' => $this->list($best), 'pct' => $this->percent($pct)])
            .' '.trans_choice('narration.game_scores.most', count($most), ['games' => $this->list($most), 'plays' => $plays]);
    }

    // Describes one child's attendance in the latest week shown.
    public function weeklyAttendance(iterable $rows, string $child): string
    {
        $weeks = $this->rows($rows)->values();
        if ($weeks->isEmpty()) {
            return __('narration.child_attendance.empty', ['child' => $child]);
        }

        $latest = $weeks->last();

        return __('narration.child_attendance.latest', ['child' => $child, 'week' => $latest['week'],
            'present' => (int) ($latest['present'] ?? 0), 'late' => (int) ($latest['late'] ?? 0), 'absent' => (int) ($latest['absent'] ?? 0)]);
    }

    // Describes new accounts in the latest month of the growth chart.
    public function roleGrowth(iterable $rows): string
    {
        $months = $this->rows($rows)->values();
        if ($months->isEmpty()) {
            return __('narration.growth.empty');
        }

        $latest = $months->last();

        return __('narration.growth.latest', ['month' => $latest['month'], 'students' => (int) ($latest['students'] ?? 0),
            'parents' => (int) ($latest['parents'] ?? 0), 'teachers' => (int) ($latest['teachers'] ?? 0)]);
    }

    // Converts chart rows given as arrays, models, or plain objects into plain arrays.
    private function rows(iterable $rows): Collection
    {
        return collect($rows)->map(static fn ($row): array => self::plain($row));
    }

    // Converts one row into a plain array without exposing model internals.
    private static function plain(mixed $row): array
    {
        return $row instanceof Arrayable ? $row->toArray() : (array) $row;
    }

    // Returns every key that shares the highest value, and that value.
    private function leaders(Collection $values): array
    {
        $top = $values->max();

        return [$values->filter(static fn ($value): bool => $value === $top)->keys()->map(static fn ($key): string => (string) $key)->all(), $top];
    }

    // Joins names into a readable list such as "A, B and C".
    private function list(array $items): string
    {
        if (count($items) < 2) {
            return (string) ($items[0] ?? '');
        }

        $last = array_pop($items);

        return __('narration.list', ['items' => implode(', ', $items), 'last' => $last]);
    }

    // Formats a percentage the same way in every description.
    private function percent(float|int|string $value): string
    {
        return round((float) $value).'%';
    }

    // Describes the change from the previous value in whole points.
    private function change(float $difference, ?string $previous = null): string
    {
        $points = (int) round(abs($difference));
        $key = match (true) {
            $points === 0 => 'same',
            $difference > 0 => 'up',
            default => 'down',
        };

        return $previous === null
            ? __('narration.change.'.$key, ['points' => $points])
            : __('narration.change.'.$key.'_from', ['points' => $points, 'previous' => $previous]);
    }
}
