<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\Actions\ManageGuardians;
use App\Modules\Profiling\Http\Requests\LinkGuardianRequest;
use App\Modules\Profiling\Http\Requests\ProfileSearchRequest;
use App\Modules\Profiling\Http\Requests\SaveGuardianRequest;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuardianController extends Controller
{
    // Shows the child's guardians and allows an in-scope search for existing guardian records.
    public function index(ProfileSearchRequest $request, Student $student, BrowseProfiles $profiles): View
    {
        $search = trim((string) $request->validated('q'));
        $staff = $request->user();
        $guardians = $student->guardians()->with('user:id,email')
            ->when($staff->role === 'teacher', fn (Builder $people) => $people->withExists([
                'students as has_other_workers' => fn (Builder $children) => $children->where(
                    fn (Builder $assignments) => $assignments->where('students.teacher_id', '<>', $staff->id)
                        ->orWhereNull('students.teacher_id')
                ),
            ]))->orderByPivot('is_primary', 'desc')
            ->orderBy('guardians.id')->paginate(config('kidlink.profiling.page_size'))->withQueryString();
        $matches = $search === '' ? null : $profiles->guardianChoices($student, $staff, $search);

        return view('profiling.guardians.index', compact('student', 'guardians', 'matches', 'search'));
    }

    // Opens the form for creating a guardian for this child.
    public function create(Student $student): View
    {
        return view('profiling.guardians.edit', ['student' => $student, 'guardian' => null]);
    }

    // Adds a guardian and their relationship to the child.
    public function store(SaveGuardianRequest $request, Student $student, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->add($student, $request->validated(), actor: $request->user());

        return to_route('children.guardians.index', $student)->with('success', __('profiling.guardian_saved'));
    }

    // Opens the form for modifying the connected adult's details.
    public function edit(Student $student, Guardian $guardian): View
    {
        $link = $student->guardians()->whereKey($guardian->id)->firstOrFail()->pivot;

        return view('profiling.guardians.edit', compact('student', 'guardian', 'link'));
    }

    // Updates the guardian and the relationship to this child.
    public function update(SaveGuardianRequest $request, Student $student, Guardian $guardian, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->update($request->user(), $student, $guardian, $request->validated());

        return to_route('children.guardians.index', $student)->with('success', __('profiling.guardian_saved'));
    }

    // Connects a guardian already known to the center to another child.
    public function link(LinkGuardianRequest $request, Student $student, Guardian $guardian, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->link($request->user(), $student, $guardian, $request->validated());

        return to_route('children.guardians.index', $student)->with('success', __('profiling.guardian_saved'));
    }

    // Ends this relationship without archiving the adult's other relationships.
    public function unlink(Request $request, Student $student, Guardian $guardian, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->unlink($request->user(), $student, $guardian);

        return to_route('children.guardians.index', $student)->with('success', __('profiling.guardian_unlinked'));
    }

    // Archives a guardian after staff authorization.
    public function destroy(Request $request, Student $student, Guardian $guardian, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->archive($request->user(), $student, $guardian);

        return to_route('children.guardians.index', $student)->with('success', __('profiling.guardian_archived'));
    }
}
