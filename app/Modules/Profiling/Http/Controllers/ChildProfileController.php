<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\Actions\SaveChildProfile;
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

        return view('profiling.children.index', ['students' => $profiles->children($search), 'search' => $search]);
    }

    // Lists children in the caller's scope who still need a complete guardian.
    public function needsGuardian(ProfileSearchRequest $request, BrowseProfiles $profiles): View
    {
        $search = trim((string) $request->validated('q'));
        $worker = $request->user()->role === 'teacher' ? $request->user() : null;

        return view('profiling.children.needs-guardian', [
            'students' => $profiles->children($search, $worker, ['needs_guardian' => true] + $request->validated()),
            'sections' => $worker === null ? collect() : \App\Modules\Profiling\CdwRecordFilters::sections($worker->id),
            'search' => $search,
        ]);
    }

    // Shows the profile and links the assigned CDW to any pending photo review.
    public function show(Student $student): View
    {
        $pendingReview = request()->user()->role === 'teacher'
            ? ChildPhotoReview::query()->where('student_id', $student->id)->pending()->first()
            : null;

        return view('profiling.children.show', compact('student', 'pendingReview'));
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
