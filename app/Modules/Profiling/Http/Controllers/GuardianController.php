<?php

namespace App\Modules\Profiling\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Modules\Profiling\Actions\BrowseProfiles;
use App\Modules\Profiling\Actions\ManageGuardians;
use App\Modules\Profiling\ChildAccess;
use App\Modules\Profiling\CdwRecordFilters;
use App\Modules\Profiling\Http\Requests\LinkGuardianRequest;
use App\Modules\Profiling\Http\Requests\ProfileSearchRequest;
use App\Modules\Profiling\Http\Requests\SaveGuardianRequest;
use App\Modules\Profiling\Models\Guardian;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GuardianController extends Controller
{
    // Shows the child's current guardians and the available people to link.
    public function index(ProfileSearchRequest $request, Student $student, BrowseProfiles $profiles, ChildAccess $access): View
    {
        $search = trim((string) $request->validated('q'));
        $staff = $request->user();
        $outside = $access->forCdw($staff)->select('students.id');
        $sections = $staff->role === 'teacher' ? CdwRecordFilters::sections($staff->id) : collect();
        $childMatches = CdwRecordFilters::children(Student::query()->whereKey($student->id), $request->validated())->exists();
        $guardians = $student->guardians()->when(! $childMatches,
            fn (Builder $people) => $people->whereRaw('1 = 0'))->select('guardians.*')->with('user:id,email')
            ->when($staff->role === 'teacher', fn ($people) => $people->addSelect([
                'has_other_workers' => Student::forGuardianLogin(DB::raw('guardians.user_id'))
                    ->whereNotIn('students.id', clone $outside)->selectRaw('1')->limit(1),
            ])->withExists([
                'students as has_other_guardian_children' => fn (Builder $children) => $children->whereNotIn('students.id', clone $outside),
            ]))->orderByPivot('is_primary', 'desc')
            ->orderBy('guardians.id')->paginate(CdwRecordFilters::pageSize())->withQueryString();
        $matches = $profiles->guardianChoices($student, $staff, $search);

        return view('profiling.guardians.index', compact('student', 'guardians', 'matches', 'search', 'sections'));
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

    // Connects the selected parent account to this child.
    public function linkAccount(LinkGuardianRequest $request, Student $student, User $user, ManageGuardians $guardians): RedirectResponse
    {
        $guardians->linkAccount($request->user(), $student, $user, $request->validated());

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
