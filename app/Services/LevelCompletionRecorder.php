<?php

namespace App\Services;

use App\Models\GameScore;
use App\Models\Point;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Writes a level result, and only once the level is actually finished.
 *
 * The browser used to be able to hand us any score it liked, which meant a
 * half-played stage, a double-tapped submit button or a retried request could
 * each leave a row behind. Those rows then unlocked the next level and landed in
 * the reports, so points could be farmed by replaying one level.
 */
class LevelCompletionRecorder
{
    // Records a finished stage and awards any points the child has yet to earn.
    public function record(
        Student $student,
        string $gameType,
        int $level,
        int $expectedTotal,
        int $score,
        int $mistakes = 0,
        ?int $timeTaken = null
    ): array {
        if ($score < 0 || $mistakes < 0) {
            throw new InvalidArgumentException('A score cannot be negative.');
        }

        if ($expectedTotal < 1) {
            throw new InvalidArgumentException("Level {$level} of {$gameType} has nothing to answer.");
        }

        if ($score > $expectedTotal) {
            throw new InvalidArgumentException(
                "Reported {$score} of {$expectedTotal} for {$gameType} level {$level}."
            );
        }

        if ($score !== $expectedTotal) {
            return [
                'recorded' => false,
                'completed' => false,
                'improved' => false,
                'score' => $score,
                'total' => $expectedTotal,
                'mistakes' => $mistakes,
                'percentage' => min(100, max(0, $this->percentage($score, $expectedTotal, $mistakes))),
                'final_score' => min(100, max(0, $this->percentage($score, $expectedTotal, $mistakes))),
                'points_earned' => 0,
            ];
        }

        return DB::transaction(
            // Saves the best accuracy and caps replay awards at this level's maximum.
            function () use ($student, $gameType, $level, $expectedTotal, $score, $mistakes, $timeTaken): array {
                $existing = GameScore::where('student_id', $student->id)
                    ->where('game_type', $gameType)
                    ->where('level', $level)
                    ->lockForUpdate()
                    ->first();

                $percentage = $this->percentage($score, $expectedTotal, $mistakes);

                if ($existing) {
                    $previousAccuracy = $this->percentage((int) $existing->score, (int) $existing->total, (int) $existing->mistakes);
                    $improved = $percentage > $previousAccuracy || ($percentage === $previousAccuracy && $score > $existing->score);

                    if ($improved) {
                        $existing->update([
                            'score' => $score,
                            'total' => $expectedTotal,
                            'mistakes' => $mistakes,
                            'percentage' => $percentage,
                            'time_taken' => $timeTaken,
                        ]);
                    }

                    $topUp = 0;
                    $attemptPoints = $this->pointsFor($expectedTotal, $mistakes);
                    $alreadyPaid = (int) Point::where('student_id', $student->id)
                        ->where('game_type', $gameType)
                        ->where('level', $level)
                        ->sum('points_earned');

                    if ($attemptPoints > $alreadyPaid) {
                        $topUp = $attemptPoints - $alreadyPaid;

                        Point::awardPoints(
                            studentId: $student->id,
                            gameType: $gameType,
                            level: $level,
                            points: $topUp,
                            source: 'level_improved',
                            metadata: [
                                'score' => $score,
                                'total' => $expectedTotal,
                                'percentage' => $percentage,
                                'mistakes' => $mistakes,
                                'time_taken' => $timeTaken,
                            ]
                        );
                    }

                    return [
                        'recorded' => $topUp > 0,
                        'completed' => true,
                        'improved' => $improved,
                        'score' => $score,
                        'total' => $expectedTotal,
                        'mistakes' => $mistakes,
                        'percentage' => min(100, max(0, $percentage)),
                        'final_score' => min(100, max(0, $percentage)),
                        'points_earned' => $topUp,
                    ];
                }

                GameScore::create([
                    'student_id' => $student->id,
                    'game_type' => $gameType,
                    'level' => $level,
                    'score' => $score,
                    'total' => $expectedTotal,
                    'mistakes' => $mistakes,
                    'percentage' => $percentage,
                    'time_taken' => $timeTaken,
                ]);

                $pointsEarned = $this->pointsFor($expectedTotal, $mistakes);

                Point::awardPoints(
                    studentId: $student->id,
                    gameType: $gameType,
                    level: $level,
                    points: $pointsEarned,
                    source: 'level_complete',
                    metadata: [
                        'score' => $score,
                        'total' => $expectedTotal,
                        'percentage' => $percentage,
                        'mistakes' => $mistakes,
                        'time_taken' => $timeTaken,
                    ]
                );

                return [
                    'recorded' => true,
                    'completed' => true,
                    'improved' => false,
                    'score' => $score,
                    'total' => $expectedTotal,
                    'mistakes' => $mistakes,
                    'percentage' => min(100, max(0, $percentage)),
                    'final_score' => min(100, max(0, $percentage)),
                    'points_earned' => $pointsEarned,
                ];
            });
    }

    /**
     * The final level score is the accuracy percentage, always between 0 and 100.
     * Every wrong attempt lowers accuracy; there is no bonus that can push the
     * final score above the 100-point maximum.
     */
    private function pointsFor(int $total, int $mistakes): int
    {
        return min(100, max(0, $this->percentage($total, $total, $mistakes)));
    }

    private function percentage(int $score, int $total, int $mistakes): int
    {
        $attempts = $total + $mistakes;

        return $attempts > 0 ? (int) round(($score / $attempts) * 100) : 0;
    }
}
