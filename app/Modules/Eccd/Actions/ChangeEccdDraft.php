<?php

namespace App\Modules\Eccd\Actions;

use App\Models\Student;
use App\Models\User;
use App\Modules\Eccd\Models\EccdEvaluation;
use App\Modules\Eccd\Services\EccdSchoolYear;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ChangeEccdDraft
{
    // Receives the service that checks and locks the active year.
    public function __construct(private EccdSchoolYear $years) {}

    // Serializes edits to one evaluation and checks the version seen by the CDW.
    public function execute(User $actor, EccdEvaluation $evaluation, ?int $revision, Closure $change): mixed
    {
        // Applies a change only if assignment, school year, and draft status still allow it.
        return DB::transaction(function () use ($actor, $evaluation, $revision, $change): mixed {
            $this->years->lock($evaluation->school_year_id);
            $student = Student::query()->sharedLock()->findOrFail($evaluation->student_id);
            $draft = EccdEvaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $draft->setRelation('student', $student);
            Gate::forUser($actor)->authorize('update', $draft);

            if ($revision !== null && $draft->revision !== $revision) {
                throw ValidationException::withMessages(['revision' => __('eccd_checklist.errors.stale_draft')]);
            }

            $result = $change($draft);
            $draft->increment('revision');

            return $result;
        }, config('kidlink.eccd.transaction_attempts'));
    }
}
