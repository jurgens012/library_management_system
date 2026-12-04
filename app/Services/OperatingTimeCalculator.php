<?php

namespace App\Services;

use App\Enums\CalendarExceptionKind;
use App\Models\CalendarException;
use App\Models\LibrarySetting;
use App\Models\WeeklyOperatingHour;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Validation\ValidationException;

class OperatingTimeCalculator
{
    public function minutesBetween(DateTimeInterface $start, DateTimeInterface $end): int
    {
        return intdiv($this->secondsBetween($start, $end), 60);
    }

    public function secondsBetween(DateTimeInterface $start, DateTimeInterface $end): int
    {
        $settings = LibrarySetting::query()->findOrFail(1);
        $startAt = CarbonImmutable::instance($start)->utc();
        $endAt = CarbonImmutable::instance($end)->utc();

        if ($endAt->lessThanOrEqualTo($startAt)) {
            return 0;
        }

        $localStart = $startAt->setTimezone($settings->library_timezone);
        $localEnd = $endAt->setTimezone($settings->library_timezone);
        $seconds = 0;

        for ($day = $localStart->startOfDay(); $day->lessThanOrEqualTo($localEnd->startOfDay()); $day = $day->addDay()) {
            foreach ($this->intervalsForDay($day) as [$opensAt, $closesAt]) {
                $from = max($startAt->getTimestamp(), $opensAt->utc()->getTimestamp());
                $to = min($endAt->getTimestamp(), $closesAt->utc()->getTimestamp());

                if ($to > $from) {
                    $seconds += $to - $from;
                }
            }
        }

        return $seconds;
    }

    public function addMinutes(DateTimeInterface $start, int $minutes): CarbonImmutable
    {
        if ($minutes < 0) {
            throw new \InvalidArgumentException('Operating minutes cannot be negative.');
        }

        $cursor = CarbonImmutable::instance($start)->utc();
        $remainingSeconds = $minutes * 60;

        if ($remainingSeconds === 0) {
            return $cursor;
        }

        $settings = LibrarySetting::query()->findOrFail(1);

        for ($dayOffset = 0; $dayOffset < 3660; $dayOffset++) {
            $localDay = $cursor->setTimezone($settings->library_timezone)->startOfDay()->addDays($dayOffset);

            foreach ($this->intervalsForDay($localDay) as [$opensAt, $closesAt]) {
                $openTimestamp = $opensAt->utc()->getTimestamp();
                $closeTimestamp = $closesAt->utc()->getTimestamp();
                $windowStart = max($cursor->getTimestamp(), $openTimestamp);
                $availableSeconds = $closeTimestamp - $windowStart;

                if ($availableSeconds <= 0) {
                    continue;
                }

                if ($remainingSeconds <= $availableSeconds) {
                    return $cursor->setTimestamp($windowStart + $remainingSeconds)->utc();
                }

                $remainingSeconds -= $availableSeconds;
            }
        }

        throw ValidationException::withMessages([
            'operating_hours' => 'Operating time could not be calculated. Check that the library has active operating hours.',
        ]);
    }

    /**
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function intervalsForDay(CarbonImmutable $localDay): array
    {
        $exceptions = CalendarException::query()
            ->whereDate('exception_date', $localDay->format('Y-m-d'))
            ->where('is_active', true)
            ->get();

        if ($exceptions->contains('kind', CalendarExceptionKind::Holiday)) {
            return [];
        }

        $overrides = $exceptions->where('kind', CalendarExceptionKind::OpeningOverride);
        $baseIntervals = [];

        $hours = WeeklyOperatingHour::query()
            ->where('day_of_week', $localDay->dayOfWeekIso)
            ->where('is_enabled', true)
            ->orderBy('opens_at')
            ->get();

        foreach ($hours as $hour) {
            $baseIntervals[] = [
                $localDay->setTimeFromTimeString($hour->opens_at),
                $localDay->setTimeFromTimeString($hour->closes_at),
            ];
        }

        foreach ($overrides as $exception) {
            $baseIntervals[] = [
                $localDay->setTimeFromTimeString($exception->opens_at),
                $localDay->setTimeFromTimeString($exception->closes_at),
            ];
        }

        $baseIntervals = $this->mergeIntervals($baseIntervals);
        $closures = $exceptions
            ->where('kind', CalendarExceptionKind::Closure)
            ->map(fn (CalendarException $exception): array => [
                $localDay->setTimeFromTimeString($exception->opens_at),
                $localDay->setTimeFromTimeString($exception->closes_at),
            ])
            ->all();

        foreach ($closures as [$closureStart, $closureEnd]) {
            $remainingIntervals = [];

            foreach ($baseIntervals as [$intervalStart, $intervalEnd]) {
                if ($closureEnd->lessThanOrEqualTo($intervalStart) || $closureStart->greaterThanOrEqualTo($intervalEnd)) {
                    $remainingIntervals[] = [$intervalStart, $intervalEnd];

                    continue;
                }

                if ($closureStart->greaterThan($intervalStart)) {
                    $remainingIntervals[] = [$intervalStart, $closureStart];
                }

                if ($closureEnd->lessThan($intervalEnd)) {
                    $remainingIntervals[] = [$closureEnd, $intervalEnd];
                }
            }

            $baseIntervals = $remainingIntervals;
        }

        return $baseIntervals;
    }

    /**
     * @param  list<array{0: CarbonImmutable, 1: CarbonImmutable}>  $intervals
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable}>
     */
    private function mergeIntervals(array $intervals): array
    {
        usort($intervals, static fn (array $first, array $second): int => $first[0] <=> $second[0]);
        $merged = [];

        foreach ($intervals as [$start, $end]) {
            $lastIndex = count($merged) - 1;

            if ($lastIndex >= 0 && $start->lessThanOrEqualTo($merged[$lastIndex][1])) {
                if ($end->greaterThan($merged[$lastIndex][1])) {
                    $merged[$lastIndex][1] = $end;
                }

                continue;
            }

            $merged[] = [$start, $end];
        }

        return $merged;
    }
}
