<?php

namespace Database\Seeders;

use App\Models\LibrarySetting;
use App\Models\WeeklyOperatingHour;
use Illuminate\Database\Seeder;

class LibrarySettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        LibrarySetting::query()->firstOrCreate(
            ['id' => 1],
            [
                'library_timezone' => 'Africa/Nairobi',
                'fine_restriction_enabled' => false,
                'fine_restriction_threshold' => null,
                'version' => 1,
            ],
        );

        foreach ([1, 2, 3, 4, 5] as $weekday) {
            foreach ([['08:00:00', '13:00:00'], ['14:00:00', '17:00:00']] as [$opensAt, $closesAt]) {
                WeeklyOperatingHour::query()->firstOrCreate(
                    [
                        'day_of_week' => $weekday,
                        'opens_at' => $opensAt,
                    ],
                    [
                        'closes_at' => $closesAt,
                        'is_enabled' => true,
                    ],
                );
            }
        }
    }
}
