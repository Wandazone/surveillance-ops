<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use Illuminate\Database\Seeder;

class WarehouseSeeder extends Seeder
{
    public function run(): void
    {
        Warehouse::firstOrCreate(
            ['code' => 'MAIN-WH'],
            [
                'name' => 'Main Operational Warehouse',
                'type' => 'usable',
                'description' => 'Main store for operational equipment, parts, and consumable stock.',
                'is_active' => true,
            ]
        );

        Warehouse::firstOrCreate(
            ['code' => 'DMG-WH'],
            [
                'name' => 'Damaged Goods Warehouse',
                'type' => 'damaged',
                'description' => 'Secure holding area for failed/removed equipment awaiting inspection or disposal.',
                'is_active' => true,
            ]
        );

        Warehouse::firstOrCreate(
            ['code' => 'REP-WH'],
            [
                'name' => 'Repair & Maintenance Workshop',
                'type' => 'repair',
                'description' => 'Technical workshop for in-house equipment diagnosis and repair.',
                'is_active' => true,
            ]
        );
    }
}
