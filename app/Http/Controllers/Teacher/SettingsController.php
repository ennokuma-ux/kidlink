<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Modules\SchoolYear\Actions\ManageSections;
use App\Modules\SchoolYear\Enums\SchoolYearStatus;
use App\Modules\SchoolYear\Http\Requests\SaveSectionAudioRequest;
use App\Modules\SchoolYear\Models\Section;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    // Shows the worker's profile and a page of their editable class audio settings.
    public function index(Request $request): View
    {
        $user = $request->user();
        $sections = Section::query()->where('teacher_id', $user->id)
            ->whereRelation('schoolYear', 'status', '!=', SchoolYearStatus::Closed->value)
            ->with('schoolYear:id,label')
            ->orderBy('id')
            ->paginate(config('kidlink.games.audio.section_page_size'));

        return view('teacher.settings', compact('user', 'sections'));
    }

    // Saves the class audio switches and returns to the teacher's settings.
    public function updateSectionAudio(SaveSectionAudioRequest $request, Section $section, ManageSections $sections): RedirectResponse
    {
        $sections->updateAudio($request->user(), $section, $request->validated());

        return back()->with('success', __('game_audio.saved'));
    }

    // Updates the signed-in CDW's contact number.
    public function updateProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'contact' => ['nullable', 'string', 'max:'.config('kidlink.ui.contact_limit')],
        ]);

        $request->user()->update(['contact' => $validated['contact'] ?? null]);

        return redirect()->route('teacher.settings.index')->with('success', __('design.contact_saved'));
    }

    // Changes the signed-in CDW's password after checking their current password.
    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'min:'.config('kidlink.ui.password_min_length'), 'confirmed'],
        ]);

        auth()->user()->update(['password' => Hash::make($request->password)]);

        return redirect()->route('teacher.settings.index')->with('success', __('design.password_saved'));
    }
}
