<?php

namespace App\Services;

use App\Enums\CalendarExceptionKind;
use App\Models\CalendarException;
use App\Models\LibrarySetting;
use App\Models\User;
use App\Models\WeeklyOperatingHour;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibrarySettingsService
{
    public function updateSettings(array $data, User $actor): LibrarySetting
    {
        if ($data['fine_restriction_enabled'] && $data['fine_restriction_threshold'] === null) {
            throw ValidationException::withMessages([
                'fine_restriction_threshold' => 'A threshold is required before fine restrictions can be enabled.',
            ]);
        }

        return DB::transaction(function () use ($data, $actor): LibrarySetting {
            $settings = LibrarySetting::query()->lockForUpdate()->findOrFail(1);
            $settings->fill([
                'library_timezone' => $data['library_timezone'],
                'fine_restriction_enabled' => $data['fine_restriction_enabled'],
                'fine_restriction_threshold' => $data['fine_restriction_threshold'],
                'updated_by' => $actor->getKey(),
                'version' => $settings->version + 1,
            ]);
            $settings->save();

            return $settings->refresh();
        });
    }

    /**
     * @param  list<array{id?: ?int, day_of_week: int, opens_at: string, closes_at: string, is_enabled: bool}>  $hours
     */
    public function updateOperatingHours(array $hours, User $actor): void
    {
        $seen = [];
        $seenIds = [];
        $enabledByDay = [];

        foreach ($hours as $hour) {
            if (isset($hour['id'])) {
                if (isset($seenIds[$hour['id']])) {
                    throw ValidationException::withMessages([
                        'hours' => 'An operating interval may only be submitted once.',
                    ]);
                }

                $seenIds[$hour['id']] = true;
            }

            $key = $hour['day_of_week'].'|'.$hour['opens_at'];

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'hours' => 'Each operating interval must have a unique weekday and opening time.',
                ]);
            }

            $seen[$key] = true;

            if (! $hour['is_enabled']) {
                continue;
            }

            if ($hour['opens_at'] >= $hour['closes_at']) {
                throw ValidationException::withMessages([
                    'hours' => 'An operating interval must close after it opens.',
                ]);
            }

            $enabledByDay[$hour['day_of_week']][] = [$hour['opens_at'], $hour['closes_at']];
        }

        foreach ($enabledByDay as $intervals) {
            usort($intervals, static fn (array $first, array $second): int => $first[0] <=> $second[0]);

            for ($index = 1; $index < count($intervals); $index++) {
                if ($intervals[$index][0] < $intervals[$index - 1][1]) {
                    throw ValidationException::withMessages([
                        'hours' => 'Operating intervals on the same day cannot overlap.',
                    ]);
                }
            }
        }

        if ($enabledByDay === []) {
            throw ValidationException::withMessages([
                'hours' => 'At least one weekly operating interval must remain active.',
            ]);
        }

        DB::transaction(function () use ($hours, $actor): void {
            $settings = LibrarySetting::query()->lockForUpdate()->findOrFail(1);
            $existingHours = WeeklyOperatingHour::query()->lockForUpdate()->get()->keyBy('id');
            WeeklyOperatingHour::query()->update(['is_enabled' => false]);

            foreach ($hours as $hour) {
                $opensAt = strlen($hour['opens_at']) === 5 ? $hour['opens_at'].':00' : $hour['opens_at'];
                $closesAt = strlen($hour['closes_at']) === 5 ? $hour['closes_at'].':00' : $hour['closes_at'];
                $record = isset($hour['id']) ? $existingHours->get($hour['id']) : new WeeklyOperatingHour;

                if (isset($hour['id']) && $record === null) {
                    throw ValidationException::withMessages([
                        'hours' => 'An operating interval no longer exists. Reload the settings page and try again.',
                    ]);
                }

                $openingOwner = $existingHours->first(
                    fn (WeeklyOperatingHour $existing): bool => $existing->day_of_week === (int) $hour['day_of_week']
                        && substr($existing->opens_at, 0, 5) === substr($opensAt, 0, 5),
                );

                if ($openingOwner !== null && $openingOwner->getKey() !== $record->getKey()) {
                    throw ValidationException::withMessages([
                        'hours' => 'An opening time is already assigned to another interval. Change that interval first.',
                    ]);
                }

                $record->fill([
                    'day_of_week' => $hour['day_of_week'],
                    'opens_at' => $opensAt,
                    'closes_at' => $closesAt,
                    'is_enabled' => $hour['is_enabled'],
                ]);
                $record->save();
            }

            $settings->version++;
            $settings->updated_by = $actor->getKey();
            $settings->save();
        });
    }

    /**
     * @param  array{exception_date: string, kind: string, opens_at?: ?string, closes_at?: ?string, label?: ?string}  $data
     */
    public function createCalendarException(array $data, User $actor): CalendarException
    {
        return DB::transaction(function () use ($data, $actor): CalendarException {
            $settings = LibrarySetting::query()->lockForUpdate()->findOrFail(1);
            $kind = CalendarExceptionKind::from($data['kind']);
            $sameDate = CalendarException::query()
                ->whereDate('exception_date', $data['exception_date'])
                ->where('is_active', true);

            if ($kind === CalendarExceptionKind::Holiday) {
                if ($sameDate->exists()) {
                    throw ValidationException::withMessages([
                        'exception_date' => 'A full-day holiday cannot overlap another active calendar exception.',
                    ]);
                }
            } elseif ($sameDate->where('kind', CalendarExceptionKind::Holiday->value)->exists()) {
                throw ValidationException::withMessages([
                    'exception_date' => 'A holiday already closes the library on this date.',
                ]);
            }

            if ($kind !== CalendarExceptionKind::Holiday) {
                $opensAt = strlen($data['opens_at']) === 5 ? $data['opens_at'].':00' : $data['opens_at'];
                $closesAt = strlen($data['closes_at']) === 5 ? $data['closes_at'].':00' : $data['closes_at'];

                if ($opensAt >= $closesAt) {
                    throw ValidationException::withMessages([
                        'closes_at' => 'The closing time must be later than the opening time.',
                    ]);
                }

                $overlaps = CalendarException::query()
                    ->whereDate('exception_date', $data['exception_date'])
                    ->where('kind', $kind->value)
                    ->where('is_active', true)
                    ->where('opens_at', '<', $closesAt)
                    ->where('closes_at', '>', $opensAt)
                    ->exists();

                if ($overlaps) {
                    throw ValidationException::withMessages([
                        'opens_at' => 'This interval overlaps an active exception of the same type.',
                    ]);
                }

                $data['opens_at'] = $opensAt;
                $data['closes_at'] = $closesAt;
            }

            $exception = CalendarException::query()->create([
                'exception_date' => $data['exception_date'],
                'kind' => $kind,
                'opens_at' => $data['opens_at'] ?? null,
                'closes_at' => $data['closes_at'] ?? null,
                'label' => $data['label'] ?? null,
                'is_active' => true,
            ]);

            $settings->version++;
            $settings->updated_by = $actor->getKey();
            $settings->save();

            return $exception;
        });
    }

    public function deactivateCalendarException(CalendarException $exception, User $actor): void
    {
        DB::transaction(function () use ($exception, $actor): void {
            $settings = LibrarySetting::query()->lockForUpdate()->findOrFail(1);
            $exception = CalendarException::query()->lockForUpdate()->findOrFail($exception->getKey());

            if (! $exception->is_active) {
                throw ValidationException::withMessages([
                    'calendar_exception' => 'This calendar exception is already inactive.',
                ]);
            }

            $exception->is_active = false;
            $exception->save();

            $settings->version++;
            $settings->updated_by = $actor->getKey();
            $settings->save();
        });
    }
}
