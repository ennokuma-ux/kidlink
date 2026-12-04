<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Services\EccdChildProgress;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\Actions\SaveChildProfile;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Http\Requests\ProfileSearchRequest;
use App\Modules\Profiling\Http\Requests\UpdateChildRequest;
use App\Modules\Profiling\Models\ChildPhotoReview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ChildProfileController extends Controller
{
    // Lists the center's child profiles for the Super Admin.
    public function index(ProfileSearchRequest $request, BrowseProfiles $profiles): View
    {
        $search = trim((string) $request->validated('q'));

        return view('profiling.children.index', [
            'students' => $profiles->children($search, filters: $request->validated()),
            'sections' => CdwRecordFilters::activeSections(),
            'search' => $search,
        ]);
    }

    // Lists children in the caller's scope who still need a complete guardian.
    public function needsGuardian(ProfileSearchRequest $request, BrowseProfiles $profiles): View
    {
        $search = trim((string) $request->validated('q'));
        $worker = $request->user()->role === 'teacher' ? $request->user() : null;

        return view('profiling.children.needs-guardian', [
            'students' => $profiles->children($search, $worker, ['needs_guardian' => true] + $request->validated()),
            'sections' => $worker === null ? CdwRecordFilters::activeSections() : CdwRecordFilters::sections($worker->id),
            'search' => $search,
        ]);
    }

    // Shows the authorized child's profile, published progress, and any CDW photo review.
    public function show(Student $student, EccdChildProgress $progress): View
    {
        $pendingReview = request()->user()->role === 'teacher'
            ? ChildPhotoReview::query()->where('student_id', $student->id)->pending()->first()
            : null;

        return view('profiling.children.show', [
            'student' => $student, 'pendingReview' => $pendingReview, 'progress' => $progress->forChild($student),
        ]);
    }

    // Opens the basic profile and consent-based photo forms.
    public function edit(Student $student): View
    {
        return view('profiling.children.edit', ['student' => $student]);
    }

    // Saves the submitted profile fields for this child.
    public function update(UpdateChildRequest $request, Student $student, SaveChildProfile $save): RedirectResponse
    {
        $save->update($student, $request->validated());

        return to_route('children.show', $student)->with('success', __('profiling.saved'));
    }
}
