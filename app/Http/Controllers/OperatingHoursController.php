<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateWeeklyOperatingHoursRequest;
use App\Services\LibrarySettingsService;
use Illuminate\Http\RedirectResponse;

class OperatingHoursController extends Controller
{
    public function update(
        UpdateWeeklyOperatingHoursRequest $request,
        LibrarySettingsService $settings,
    ): RedirectResponse {
        $settings->updateOperatingHours($request->validated('hours'), $request->user());

        return redirect()->route('settings.edit')->with('success', 'Weekly operating hours updated.');
    }
}
