<?php

namespace App\Http\Controllers\Student\Games;

use App\Games\Actions\SubmitLevel;
use App\Games\GameDefinition;
use App\Games\GameLevels;
use App\Games\GameProgress;
use App\Games\Http\Requests\SubmitGameResultRequest;
use App\Games\PracticeSettings;
use App\Games\StageSettings;
use App\Http\Controllers\Controller;
use App\Support\StageMap;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

abstract class GameStageController extends Controller
{
    protected const GAME = '';

    // Supplies the validated settings and shared progression queries.
    public function __construct(private readonly GameLevels $levels, private readonly GameProgress $progress) {}

    // Shows the map with Practice first and the current scored level, if any.
    public function stageSelect(Request $request): View
    {
        $game = $this->levels->game(static::GAME);
        $progress = $this->progress->forStudent($request->attributes->get('gameStudent'), static::GAME);

        return view('student.games.'.static::GAME.'.stage-select', [
            'currentLevel' => $progress['level'],
            'totalScore' => $progress['score'],
            'levels' => StageMap::levels(static::GAME, $progress['level'], $game->levels),
        ]);
    }

    // Opens a scored level after checking Practice and prior results.
    public function play(Request $request, string $level): View|RedirectResponse
    {
        $game = $this->levels->game(static::GAME);
        $level = (int) $level;
        $settings = $game->levels[$level] ?? abort(404);
        $current = $this->progress->forStudent($request->attributes->get('gameStudent'), static::GAME)['level'];

        if ($level > $current) {
            return redirect()->route('student.games.'.static::GAME.'.stage-select')->with('error', __('games_progress.level_locked'));
        }

        return $this->stage($game, $settings, $level);
    }

    // Opens the replayable coach-led stage.
    public function practice(): View
    {
        $game = $this->levels->game(static::GAME);

        return $this->stage($game, $game->practice, 0);
    }

    // Credits Practice only after the child reaches its server-owned total.
    public function completePractice(SubmitGameResultRequest $request): JsonResponse
    {
        if ($request->integer('score') !== $this->levels->practice(static::GAME)->totalAnswers()) {
            throw ValidationException::withMessages(['score' => __('games_progress.practice_incomplete')]);
        }

        $student = $request->attributes->get('gameStudent');
        $firstCompletion = $this->progress->forStudent($student, static::GAME)['level'] === 0;
        $this->progress->completePractice($student, static::GAME);

        return response()->json(['completed' => true, 'unlocked' => true, 'newly_unlocked' => $firstCompletion]);
    }

    // Saves a completed scored stage through the shared submission action.
    public function submit(SubmitGameResultRequest $request, string $level, SubmitLevel $submit): JsonResponse
    {
        $result = $submit->execute($request->attributes->get('gameStudent'), static::GAME, (int) $level, $request->validated());

        return response()->json(['success' => true] + $result);
    }

    // Returns the server-owned scored total for existing callers.
    public function totalForLevel(int $level): int
    {
        return $this->levels->level(static::GAME, $level)->totalAnswers();
    }

    // Shares the view setup between Practice and scored play.
    private function stage(GameDefinition $game, StageSettings $settings, int $level): View
    {
        return view('student.games.'.static::GAME.'.play', [
            'level' => $level,
            'settings' => $settings,
            'practice' => $settings instanceof PracticeSettings,
            'levelData' => [
                'title' => __($settings->titleKey),
                'description' => __($settings->descriptionKey),
                'questions' => $settings->totalAnswers(),
            ],
            'totalRounds' => $settings->rounds,
            'totalLevels' => count($game->levels),
        ] + $this->gameData($game, $settings));
    }

    // Generates the game-specific prompts from a validated stage.
    abstract protected function gameData(GameDefinition $game, StageSettings $stage): array;
}
