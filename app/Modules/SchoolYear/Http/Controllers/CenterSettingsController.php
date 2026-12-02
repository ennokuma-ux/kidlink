<?php

namespace App\Modules\SchoolYear\Http\Controllers;

use App\Modules\SchoolYear\Actions\UpdateCenterSettings;
use App\Modules\SchoolYear\CenterSettings;
use App\Modules\SchoolYear\Http\Requests\UpdateCenterSettingsRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CenterSettingsController
{
    // Shows the center settings form with the current values.
    public function edit(CenterSettings $settings): View
    {
        return view('admin.center-settings', ['settings' => $settings->values()]);
    }

    // Saves the center settings and records the administrator's review.
    public function update(UpdateCenterSettingsRequest $request, UpdateCenterSettings $action): RedirectResponse
    {
        $action->execute($request->user(), $request->validated());

        return redirect()->route('admin.center-settings.edit')->with('success', __('school_year.messages.settings_updated'));
    }
}
