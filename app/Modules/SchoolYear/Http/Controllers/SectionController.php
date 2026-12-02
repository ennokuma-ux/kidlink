<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Models\User;
use App\Modules\SchoolYear\Actions\ListEligibleCdws;
use App\Modules\SchoolYear\Actions\ManageSections;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Http\Requests\CdwPickerRequest;
use App\Modules\SchoolYear\Http\Requests\SaveSectionRequest;
use App\Modules\SchoolYear\Models\SchoolYear;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SectionController
{
    // Displays the section form and the current eligible CDW selection.
    public function form(Request $request, CenterSettings $settings, SchoolYear $schoolYear, ?Section $section = null): View
    {
        abort_unless($schoolYear->isEditable(), 403, __('school_year.errors.closed_read_only'));

        $teacherId = filter_var($request->old('teacher_id', $section?->teacher_id), FILTER_VALIDATE_INT);
        $cdw = $teacherId ? User::activeChildDevelopmentWorkers()->find($teacherId) : null;

        return view('admin.school-years.section-form', [
            'year' => $schoolYear,
            'section' => $section,
            'selectedCdw' => $cdw ? ['id' => $cdw->id, 'name' => $cdw->full_name, 'email' => $cdw->email] : null,
            'settings' => $settings->values(),
        ]);
    }

    // Supplies one page of eligible Child Development Workers for the picker.
    public function cdws(CdwPickerRequest $request, SchoolYear $schoolYear, ListEligibleCdws $list): JsonResponse
    {
        abort_unless($schoolYear->isEditable(), 403, __('school_year.errors.closed_read_only'));

        return response()->json($list->execute($request->validated('search') ?? ''));
    }

    // Saves a section and returns to the school-year detail page.
    public function save(SaveSectionRequest $request, ManageSections $action, SchoolYear $schoolYear, ?Section $section = null): RedirectResponse
    {
        $placed = $action->save($request->user(), $schoolYear, $request->validated(), $section);

        $message = $request->boolean('place_matching') && $section === null
            ? trans_choice('hardening.section_saved_and_placed', $placed) : __('school_year.messages.section_saved');

        return $this->toSections($schoolYear, $message);
    }

    // Removes a section and returns to the school-year detail page.
    public function destroy(Request $request, ManageSections $action, SchoolYear $schoolYear, Section $section): RedirectResponse
    {
        $action->delete($request->user(), $schoolYear, $section);

        return $this->toSections($schoolYear, __('school_year.messages.section_deleted'));
    }

    // Returns the administrator to the list of sections for this year.
    private function toSections(SchoolYear $schoolYear, string $message): RedirectResponse
    {
        return redirect()->route('admin.school-years.show', $schoolYear)->withFragment('sections')->with('success', $message);
    }
}
