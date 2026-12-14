<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Eccd\Services\EccdChildProgress;
use App\Modules\Profiling\Actions\ManageGuardians;
use App\Modules\Profiling\Http\Requests\OwnGuardianDetailsRequest;
use App\Modules\Profiling\Models\ChildPhotoReview;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ParentProfileController extends Controller
{
    // Shows a sole linked child's profile or pages a chooser for multiple children.
    public function children(Request $request, EccdChildProgress $progress): View
    {
        $students = Student::forGuardianLogin($request->user()->id)
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(config('kidlink.profiling.page_size'));

        if ($students->total() === 1 && $students->isNotEmpty()) {
            return $this->child($students->first(), $progress);
        }

        return view('parent.children', compact('students'));
    }

    // Shows the linked child's profile, published results, and pending photo status.
    public function child(Student $student, EccdChildProgress $progress): View
    {
        $student->load(['currentEnrollment.schoolYear', 'currentEnrollment.section.teacher', 'teacher']);
        $guardians = $student->guardians()->orderByPivot('is_primary', 'desc')->orderBy('guardians.id')
            ->paginate(config('kidlink.profiling.page_size'), pageName: 'guardians_page')->withQueryString();

        return view('parent.child', [
            'guardians' => $guardians,
            'student' => $student,
            'pendingPhoto' => ChildPhotoReview::query()->where('student_id', $student->id)->pending()->exists(),
            'progress' => $progress->forChild($student),
        ]);
    }

    // Opens the parent login's details without changing the personal name or email.
    public function edit(Request $request): View
    {
        $user = $request->user();
        $guardian = Guardian::withTrashed()->firstOrNew(['user_id' => $user->id], [
            'first_name' => $user->first_name, 'last_name' => $user->last_name, 'contact' => $user->contact,
        ]);
        Gate::authorize('updateOwn', $guardian);

        return view('parent.profile-edit', ['guardian' => $guardian, 'user' => $user]);
    }

    // Saves the details only for the parent associated with the authenticated login.
    public function update(OwnGuardianDetailsRequest $request, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->saveOwnDetails($request->user(), $request->validated());

        return to_route('parent.details.edit')->with('success', __('profiling.guardian_saved'));
    }
}
