<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Models\Attendance;
use App\Models\Student;
use App\Modules\Attendance\Models\AttendanceCorrection;
use App\Modules\Attendance\Models\AttendanceDraftMark;
use App\Modules\Profiling\ChildPhotoStorage;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceProofController
{
    // Uses the configured private media disk for all attendance proof responses.
    public function __construct(private ChildPhotoStorage $media) {}

    // Shows proof from a draft mark to authorized staff.
    public function draft(AttendanceDraftMark $mark): StreamedResponse
    {
        return $this->show($mark->student, $mark->proof_path);
    }

    // Shows the evidence attached to the submitted mark.
    public function record(Attendance $attendance): StreamedResponse
    {
        return $this->show($attendance->student, $attendance->proof_path);
    }

    // Shows the proposed or original evidence preserved in a correction.
    public function correction(AttendanceCorrection $correction, string $version): StreamedResponse
    {
        return $this->show($correction->attendance->student, $version === 'original' ? $correction->from_proof_path : $correction->proof_path);
    }

    // Checks the child's current staff access before looking up the private file.
    private function show(Student $student, ?string $path): StreamedResponse
    {
        Gate::authorize('view', $student);

        return ($path === null ? null : $this->media->image($path)) ?? abort(404);
    }
}
