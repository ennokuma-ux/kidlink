<?php

namespace Tests\Feature;

use App\Modules\Analytics\Services\ChartNarrator;
use Tests\TestCase;

final class ChartNarratorTest extends TestCase
{
    // Compares the latest month with the previous one and handles missing data.
    public function test_monthly_rate(): void
    {
        $narrator = new ChartNarrator();

        $this->assertSame('Attendance in Nov is 88%. That is up 4 points from Oct.',
            $narrator->monthlyRate([['month' => 'Oct', 'rate' => 84], ['month' => 'Nov', 'rate' => 88]]));
        $this->assertSame('Attendance in Nov is 88%. That is the same as Oct.',
            $narrator->monthlyRate([['month' => 'Oct', 'rate' => 88], ['month' => 'Nov', 'rate' => 88]]));
        $this->assertSame(__('narration.attendance.empty'), $narrator->monthlyRate([['month' => 'Nov', 'rate' => null]]));
    }

    // Names the weekday with the most absences, both days on a tie, and no day when nobody was absent.
    public function test_weekday_absences(): void
    {
        $narrator = new ChartNarrator();
        $days = [['day' => 'Mon', 'absent' => 1], ['day' => 'Tue', 'absent' => 3], ['day' => 'Wed', 'absent' => 0]];

        $this->assertSame('Tue has the most absences (3).', $narrator->weekdayAbsences($days));
        $days[0]['absent'] = 3;
        $this->assertSame('Mon and Tue tie for the most absences (3 each).', $narrator->weekdayAbsences($days));
        $this->assertSame(__('narration.weekday.empty'), $narrator->weekdayAbsences([['day' => 'Mon', 'absent' => 0]]));
    }

    // Names the largest group and handles ties and empty charts.
    public function test_distribution(): void
    {
        $narrator = new ChartNarrator();

        $this->assertSame('The largest group is Sunflowers, with 5 of 8 children.', $narrator->distribution(['Sunflowers' => 5, 'Rainbows' => 3]));
        $this->assertSame('Sunflowers and Rainbows are the largest groups, with 4 of 8 children each.', $narrator->distribution(['Sunflowers' => 4, 'Rainbows' => 4]));
        $this->assertSame(__('narration.distribution.empty'), $narrator->distribution([]));
    }

    // Describes the latest game week and the busiest weeks.
    public function test_weekly_games(): void
    {
        $narrator = new ChartNarrator();
        $weeks = [['week' => 'Nov 3', 'plays' => 12, 'avg_pct' => 70.4], ['week' => 'Nov 10', 'plays' => 12, 'avg_pct' => 81.6]];

        $this->assertSame('In the week of Nov 10, children played 12 levels with 82% average accuracy. The busiest weeks were Nov 3 and Nov 10, with 12 levels each.',
            $narrator->weeklyGames($weeks));
        $this->assertSame(__('narration.games.empty'), $narrator->weeklyGames([['week' => 'Nov 3', 'plays' => 0, 'avg_pct' => null]]));
    }

    // Names the busiest bands and domains for staff and the band of one child for parents.
    public function test_eccd_bands(): void
    {
        $narrator = new ChartNarrator();
        $bands = ['domains' => ['Gross Motor', 'Fine Motor'], 'scaled' => [['label' => '1 - 3', 'data' => [2, 0]], ['label' => '7 - 13', 'data' => [1, 3]]],
            'standard' => ['69 and below' => 1, '80 - 119' => 3]];

        $this->assertSame('Gross Motor has the most children in the 1 - 3 scaled score band (2).', $narrator->scaledBands($bands));
        $this->assertSame('Most assessed children (3 of 4) have a standard score in the 80 - 119 band.', $narrator->standardBands($bands));
        $this->assertSame('Lia\'s latest standard score is in the 80 - 119 band.', $narrator->standardBands($bands, 'Lia'));
        $this->assertSame('Lia\'s score in Gross Motor is in the 1 - 3 scaled score band.', $narrator->scaledBands($bands, 'Lia'));
        $bands['scaled'][0]['data'] = [2, 2];
        $this->assertSame('Gross Motor and Fine Motor tie for the most children in the 1 - 3 scaled score band (2 each).', $narrator->scaledBands($bands));
        $this->assertSame(__('narration.eccd.empty'), $narrator->scaledBands(['domains' => [], 'scaled' => [], 'standard' => []]));
    }

    // Names the top performer, shares the top spot on a tie, and names only the section for center-wide views.
    public function test_top_performer_and_section(): void
    {
        $narrator = new ChartNarrator();
        $boards = [['topic' => 'Letters', 'rows' => [['name' => 'Anna Cruz', 'pct' => 92], ['name' => 'Ben Reyes', 'pct' => 80]]],
            ['topic' => 'Colors', 'rows' => [['name' => 'Ben Reyes', 'pct' => 85]]]];

        $this->assertSame('The top performing student is Anna Cruz with 92% average accuracy in Letters.', $narrator->topPerformer($boards));
        $boards[0]['rows'][1]['pct'] = 92;
        $this->assertSame('Anna Cruz and Ben Reyes share the top spot with 92% average accuracy in Letters.', $narrator->topPerformer($boards));
        $this->assertSame(__('narration.top.empty'), $narrator->topPerformer([]));

        $section = $narrator->topSection([['name' => 'Anna Cruz', 'class_name' => 'Sunflowers', 'avg_pct' => 92]]);
        $this->assertSame('The top performing child is in Sunflowers, with 92% average accuracy.', $section);
        $this->assertStringNotContainsString('Anna', $section);
    }

    // Describes one child's scores, areas, games, and attendance using only that child's name.
    public function test_child_charts(): void
    {
        $narrator = new ChartNarrator();

        $this->assertSame('Lia\'s latest average score is 75%. That is down 5 points from the previous one.',
            $narrator->scoreTrend([['date' => '2026-11-01', 'avg_score' => 80], ['date' => '2026-11-08', 'avg_score' => 75]], 'Lia'));
        $this->assertSame('Lia is strongest in Letters (90%) and has the most room to grow in Shapes (60%).',
            $narrator->areas(['Letters' => 90, 'Colors' => 70, 'Shapes' => 60], 'Lia'));
        $this->assertSame('Lia scores the same in every area (70%).', $narrator->areas(['Letters' => 70, 'Colors' => 70], 'Lia'));
        $this->assertSame('The best accuracy is in Letters (90%). Letters and Colors are played the most (4 sessions each).',
            $narrator->gameScores([['game_type' => 'letters', 'avg_pct' => 90, 'plays' => 4], ['game_type' => 'colors', 'avg_pct' => 60, 'plays' => 4]],
                ['letters' => 'Letters', 'colors' => 'Colors'], 'Lia'));
        $this->assertSame('In the week of Nov 10, Lia\'s attendance was: present 4, late 1, absent 0.',
            $narrator->weeklyAttendance([['week' => 'Nov 10', 'present' => 4, 'late' => 1, 'absent' => 0]], 'Lia'));
        $this->assertSame(__('narration.score.empty', ['child' => 'Lia']), $narrator->scoreTrend([], 'Lia'));
        $this->assertSame(__('narration.areas.empty', ['child' => 'Lia']), $narrator->areas([], 'Lia'));
    }

    // Describes the newest month of account growth and an empty period.
    public function test_role_growth(): void
    {
        $narrator = new ChartNarrator();

        $this->assertSame('New accounts in Nov: children 5, parents 4, CDWs 1.',
            $narrator->roleGrowth([['month' => 'Nov', 'students' => 5, 'parents' => 4, 'teachers' => 1]]));
        $this->assertSame(__('narration.growth.empty'), $narrator->roleGrowth([]));
    }
}
