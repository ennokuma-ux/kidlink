<?php

namespace App\Games\Actions;

use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Models\User;
use App\Games\Events\GameAssigned;
use Illuminate\Support\Facades\DB;

class AssignGames
{
    // Saves the selected games and signals only newly granted assignments.
    public function execute(User $cdw, ?Student $child, ?string $class, array $slugs): void
    {
        DB::transaction(
            // Serializes direct and class assignment changes by the same CDW.
            function () use ($cdw, $child, $class, $slugs): void {
                User::query()->whereKey($cdw->id)->lockForUpdate()->firstOrFail(['id']);
                $assignments = StudentGameAssignment::query()->where('teacher_id', $cdw->id)
                    ->where('student_id', $child?->id)->where('class_name', $class);
                $current = $assignments->pluck('game_slug')->all();
                $assignments->whereNotIn('game_slug', $slugs)->delete();
                $classGames = $child?->class_name === null ? [] : StudentGameAssignment::query()
                    ->where('teacher_id', $cdw->id)->whereNull('student_id')->where('class_name', $child->class_name)
                    ->pluck('game_slug')->all();

                foreach (array_diff($slugs, $current) as $slug) {
                    $assignment = StudentGameAssignment::create([
                        'teacher_id' => $cdw->id, 'student_id' => $child?->id,
                        'class_name' => $class, 'game_slug' => $slug, 'assigned_by' => $cdw->id,
                    ]);
                    if (! in_array($slug, $classGames, true)) {
                        GameAssigned::dispatch($assignment);
                    }
                }
            }
        );
    }
}
