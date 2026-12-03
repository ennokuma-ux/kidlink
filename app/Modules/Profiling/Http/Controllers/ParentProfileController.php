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
    // Lists the authenticated parent's linked children with paging.
    public function children(Request $request): View
    {
        $students = Student::forGuardianLogin($request->user()->id)
            ->orderBy('last_name')->orderBy('first_name')->orderBy('id')->paginate(config('kidlink.profiling.page_size'));

        return view('profiling.children.index', ['students' => $students, 'search' => '']);
    }

    // Shows the linked child's profile, published results, and pending photo status.
    public function child(Student $student, EccdChildProgress $progress): View
    {
        return view('profiling.children.show', [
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

        return view('profiling.guardians.own', ['guardian' => $guardian]);
    }

    // Saves the details only for the parent associated with the authenticated login.
    public function update(OwnGuardianDetailsRequest $request, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->saveOwnDetails($request->user(), $request->validated());

        return to_route('parent.details.edit')->with('success', __('profiling.guardian_saved'));
    }
}
