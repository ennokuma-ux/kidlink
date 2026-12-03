<?php

namespace Tests;

use App\Games\GameCatalog;
use App\Models\Student;
use App\Models\StudentGameAssignment;
use App\Modules\SchoolYear\AssessmentTermDates;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Models\SchoolYear;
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

    // Creates an active school year for tests that exercise CDW recording.
    protected function createActiveSchoolYear(): SchoolYear
    {
        $year = SchoolYear::create([
            'label' => '2026-2027',
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-05-31',
            'status' => SchoolYearStatus::Active,
        ]);
        $year->assessmentTerms()->createMany(AssessmentTermDates::defaults($year->starts_on, $year->ends_on));

        return $year;
    }
}
