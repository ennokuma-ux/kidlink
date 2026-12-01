<?php

namespace Tests;

use App\Games\GameCatalog;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    // Makes the catalog available to a test child through real game assignments.
    protected function assignCatalogGames(Student $student): void
    {
        foreach (GameCatalog::all() as $game) {
            StudentGameAssignment::create([
                'teacher_id' => $student->teacher_id,
                'student_id' => $student->id,
                'game_slug' => $game['slug'],
                'assigned_by' => $student->teacher_id,
            ]);
        }
    }
}
