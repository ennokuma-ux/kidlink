<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        return view('teacher.settings', compact('user'));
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
