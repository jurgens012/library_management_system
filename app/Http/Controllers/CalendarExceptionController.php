<?php

namespace App\Http\Controllers;

use App\Http\Requests\DeactivateCalendarExceptionRequest;
use App\Http\Requests\StoreCalendarExceptionRequest;
use App\Models\CalendarException;
use App\Services\LibrarySettingsService;
use Illuminate\Http\RedirectResponse;

class CalendarExceptionController extends Controller
{
    public function store(
        StoreCalendarExceptionRequest $request,
        LibrarySettingsService $settings,
    ): RedirectResponse {
        $settings->createCalendarException($request->validated(), $request->user());

        return redirect()->route('settings.edit')->with('success', 'Calendar exception added.');
    }

    public function deactivate(
        DeactivateCalendarExceptionRequest $request,
        CalendarException $calendarException,
        LibrarySettingsService $settings,
    ): RedirectResponse {
        $settings->deactivateCalendarException($calendarException, $request->user());

        return redirect()->route('settings.edit')->with('success', 'Calendar exception deactivated.');
    }
}
