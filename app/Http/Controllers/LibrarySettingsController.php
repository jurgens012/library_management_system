<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateLibrarySettingsRequest;
use App\Models\CalendarException;
use App\Models\LibrarySetting;
use App\Models\WeeklyOperatingHour;
use App\Services\LibrarySettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LibrarySettingsController extends Controller
{
    public function edit(): View
    {
        $existingHours = WeeklyOperatingHour::query()
            ->orderBy('day_of_week')
            ->orderBy('opens_at')
            ->get()
            ->groupBy('day_of_week');
        $hours = [];

        foreach (range(1, 7) as $dayOfWeek) {
            $dayHours = $existingHours->get($dayOfWeek, collect())->values();

            foreach ([['08:00', '13:00'], ['14:00', '17:00']] as $slot => [$defaultOpen, $defaultClose]) {
                $hour = $dayHours->get($slot);
                $hours[] = [
                    'id' => $hour?->id,
                    'day_of_week' => $dayOfWeek,
                    'opens_at' => $hour === null ? $defaultOpen : substr($hour->opens_at, 0, 5),
                    'closes_at' => $hour === null ? $defaultClose : substr($hour->closes_at, 0, 5),
                    'is_enabled' => $hour?->is_enabled ?? false,
                ];
            }
        }

        return view('settings.edit', [
            'settings' => LibrarySetting::query()->findOrFail(1),
            'hours' => $hours,
            'exceptions' => CalendarException::query()
                ->orderByDesc('exception_date')
                ->orderByDesc('id')
                ->paginate(15),
        ]);
    }

    public function update(UpdateLibrarySettingsRequest $request, LibrarySettingsService $settings): RedirectResponse
    {
        $settings->updateSettings($request->validated(), $request->user());

        return redirect()->route('settings.edit')->with('success', 'Library settings updated.');
    }
}
