<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    /**
     * Canonical 4 fixed shifts for 24/7 surveillance control room operations.
     *
     * @var list<array{
     *     code: string,
     *     name: string,
     *     start_time: string,
     *     end_time: string,
     *     is_overnight: bool,
     *     is_active: bool,
     *     description: string
     * }>
     */
    private const SHIFTS = [
        [
            'code' => 'SHIFT_1',
            'name' => 'Shift 1 — Pagi',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_overnight' => false,
            'is_active' => true,
            'description' => 'Jam kerja pagi hari (07:00 - 15:00 WIB). Verifikasi visual awal dan koordinasi harian.',
        ],
        [
            'code' => 'SHIFT_2',
            'name' => 'Shift 2 — Siang/Sore',
            'start_time' => '15:00:00',
            'end_time' => '23:00:00',
            'is_overnight' => false,
            'is_active' => true,
            'description' => 'Jam kerja siang hingga petang (15:00 - 23:00 WIB). Pemantauan aktivitas sore dan perimeter malam.',
        ],
        [
            'code' => 'SHIFT_3',
            'name' => 'Shift 3 — Malam',
            'start_time' => '23:00:00',
            'end_time' => '07:00:00',
            'is_overnight' => true,
            'is_active' => true,
            'description' => 'Jam kerja malam lintas hari (23:00 - 07:00 WIB). Pengawasan perimeter malam dan gerbang 24 jam.',
        ],
        [
            'code' => 'SHIFT_4',
            'name' => 'Shift 4 — Standby / Relief',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_overnight' => false,
            'is_active' => true,
            'description' => 'Regu cadangan, bantuan khusus, dan dukungan rotasi dinas (08:00 - 17:00 WIB).',
        ],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::SHIFTS as $shiftData) {
            Shift::updateOrCreate(
                ['code' => $shiftData['code']],
                $shiftData
            );
        }
    }
}
