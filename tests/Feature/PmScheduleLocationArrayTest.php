<?php

namespace Tests\Feature;

use App\Enums\EquipmentType;
use App\Enums\PmFrequency;
use App\Enums\PmScheduleStatus;
use App\Models\Location;
use App\Models\PmSchedule;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PmScheduleLocationArrayTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $operator;

    protected Location $locationWtp;

    protected Location $locationGate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Admin User']);
        $this->admin->assignRole('Admin');

        $this->operator = User::factory()->create(['name' => 'Operator CCTV User']);
        $this->operator->assignRole('Operator CCTV');

        $this->locationWtp = Location::create([
            'name' => 'WTP Area',
            'code' => 'LOC-WTP',
            'is_active' => true,
        ]);

        $this->locationGate = Location::create([
            'name' => 'Main Gate Barrier',
            'code' => 'LOC-GATE',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_pm_schedule_with_editable_locations_and_equipment_types_array(): void
    {
        $response = $this->actingAs($this->admin)->post(route('pm-schedules.store'), [
            'name' => 'PM WTP Routine Maintenance',
            'frequency' => PmFrequency::MONTHLY->value,
            'start_date' => now()->toDateString(),
            'due_days_after_period' => 7,
            'work_instructions' => 'Lakukan pembersihan lensa dan periksa tegangan PoE.',
            'equipment_types' => [
                [
                    'type' => 'camera',
                    'name' => 'Kamera CCTV',
                    'notes' => 'PTZ & Bullet',
                ],
                [
                    'type' => 'switch',
                    'name' => 'Switch Network PoE',
                    'notes' => 'Edge Switch 24p',
                ],
                [
                    'type' => 'other',
                    'name' => 'UPS Backup Unit',
                    'notes' => 'Li-Ion 3000VA',
                ],
            ],
            'locations' => [
                [
                    'location_id' => $this->locationWtp->id,
                    'name' => 'WTP Intake',
                    'zone' => 'Zone 1 - Raw Water',
                    'notes' => '2 Cam PTZ',
                ],
                [
                    'location_id' => $this->locationWtp->id,
                    'name' => 'WTP Clarifier 1 & 2',
                    'zone' => 'Zone 2 - Filtration',
                    'notes' => '4 Cam Bullet',
                ],
                [
                    'location_id' => null,
                    'name' => 'Chemical Dosing Station',
                    'zone' => 'Zone 3 - Indoor',
                    'notes' => '1 Cam Dome Explosion-Proof',
                ],
            ],
        ]);

        $response->assertRedirect();

        $schedule = PmSchedule::where('name', 'PM WTP Routine Maintenance')->first();
        $this->assertNotNull($schedule);

        // Verify Locations Array
        $this->assertCount(3, $schedule->covered_locations);
        $this->assertEquals('WTP Intake', $schedule->covered_locations[0]['name']);
        $this->assertEquals('WTP Clarifier 1 & 2', $schedule->covered_locations[1]['name']);
        $this->assertEquals('Chemical Dosing Station', $schedule->covered_locations[2]['name']);
        $this->assertEquals('WTP Intake (+2 lokasi lain)', $schedule->locations_summary);

        // Verify Equipment Types Array
        $this->assertCount(3, $schedule->covered_equipment_types);
        $this->assertEquals('Kamera CCTV', $schedule->covered_equipment_types[0]['name']);
        $this->assertEquals('Switch Network PoE', $schedule->covered_equipment_types[1]['name']);
        $this->assertEquals('UPS Backup Unit', $schedule->covered_equipment_types[2]['name']);
        $this->assertEquals('Kamera CCTV (+2 tipe lain)', $schedule->equipment_types_summary);
    }

    public function test_admin_can_edit_and_update_pm_schedule_locations_and_equipment_types(): void
    {
        $schedule = PmSchedule::create([
            'name' => 'PM Gate Inspection',
            'equipment_type' => EquipmentType::CAMERA,
            'equipment_types' => [
                [
                    'type' => 'camera',
                    'name' => 'Kamera CCTV',
                    'notes' => 'ANPR',
                ],
            ],
            'frequency' => PmFrequency::WEEKLY,
            'start_date' => now()->toDateString(),
            'locations' => [
                [
                    'location_id' => $this->locationGate->id,
                    'name' => 'Main Gate Inbound',
                    'zone' => 'Lane 1',
                    'notes' => 'ANPR Camera',
                ],
            ],
            'status' => PmScheduleStatus::ACTIVE,
            'created_by' => $this->admin->id,
        ]);

        // Edit page
        $editResponse = $this->actingAs($this->admin)->get(route('pm-schedules.edit', $schedule));
        $editResponse->assertOk();
        $editResponse->assertSee('Main Gate Inbound');
        $editResponse->assertSee('Kamera CCTV');

        // Update schedule with modified locations & multiple equipment types
        $updateResponse = $this->actingAs($this->admin)->put(route('pm-schedules.update', $schedule), [
            'name' => 'PM Gate & Perimeter Inspection',
            'frequency' => PmFrequency::WEEKLY->value,
            'start_date' => now()->toDateString(),
            'due_days_after_period' => 5,
            'work_instructions' => 'Periksa kamera ANPR dan switch distribusi.',
            'equipment_types' => [
                [
                    'type' => 'camera',
                    'name' => 'Kamera CCTV ANPR',
                    'notes' => 'High speed capture',
                ],
                [
                    'type' => 'switch',
                    'name' => 'Industrial Switch',
                    'notes' => 'Outdoor enclosure',
                ],
            ],
            'locations' => [
                [
                    'location_id' => $this->locationGate->id,
                    'name' => 'Main Gate Inbound & Outbound',
                    'zone' => 'Lane 1 & 2',
                    'notes' => '2 ANPR Cameras',
                ],
                [
                    'location_id' => null,
                    'name' => 'Perimeter West Fence',
                    'zone' => 'Zone 4',
                    'notes' => 'Thermal Cam',
                ],
            ],
        ]);

        $updateResponse->assertRedirect(route('pm-schedules.show', $schedule));

        $schedule->refresh();
        $this->assertEquals('PM Gate & Perimeter Inspection', $schedule->name);

        // Verify Locations
        $this->assertCount(2, $schedule->covered_locations);
        $this->assertEquals('Main Gate Inbound & Outbound', $schedule->covered_locations[0]['name']);
        $this->assertEquals('Perimeter West Fence', $schedule->covered_locations[1]['name']);

        // Verify Equipment Types
        $this->assertCount(2, $schedule->covered_equipment_types);
        $this->assertEquals('Kamera CCTV ANPR', $schedule->covered_equipment_types[0]['name']);
        $this->assertEquals('Industrial Switch', $schedule->covered_equipment_types[1]['name']);
        $this->assertEquals('Kamera CCTV ANPR, Industrial Switch', $schedule->equipment_types_summary);
    }

    public function test_locations_and_equipment_types_render_in_views(): void
    {
        $schedule = PmSchedule::create([
            'name' => 'PM Substation Power',
            'equipment_type' => EquipmentType::OTHER,
            'equipment_types' => [
                [
                    'type' => 'switch',
                    'name' => 'Core Switch',
                    'notes' => 'Rack 01',
                ],
                [
                    'type' => 'other',
                    'name' => 'Online UPS 10kVA',
                    'notes' => 'Redundant Power',
                ],
            ],
            'frequency' => PmFrequency::MONTHLY,
            'start_date' => now()->toDateString(),
            'locations' => [
                [
                    'location_id' => null,
                    'name' => 'Substation A',
                    'zone' => 'Switchyard',
                    'notes' => 'UPS & Transformer',
                ],
            ],
            'status' => PmScheduleStatus::ACTIVE,
            'created_by' => $this->admin->id,
        ]);

        $showResponse = $this->actingAs($this->admin)->get(route('pm-schedules.show', $schedule));
        $showResponse->assertOk();
        $showResponse->assertSee('Covered Locations Array');
        $showResponse->assertSee('Substation A');
        $showResponse->assertSee('Covered Equipment Types Array');
        $showResponse->assertSee('Core Switch');
        $showResponse->assertSee('Online UPS 10kVA');

        $indexResponse = $this->actingAs($this->admin)->get(route('pm-schedules.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Substation A');
        $indexResponse->assertSee('Core Switch, Online UPS 10kVA');
    }

    public function test_backward_compatibility_with_single_location_and_equipment_type(): void
    {
        $schedule = PmSchedule::create([
            'name' => 'Legacy PM Schedule',
            'equipment_type' => EquipmentType::SWITCH,
            'equipment_types' => null,
            'location_id' => $this->locationWtp->id,
            'locations' => null,
            'frequency' => PmFrequency::MONTHLY,
            'start_date' => now()->toDateString(),
            'status' => PmScheduleStatus::ACTIVE,
            'created_by' => $this->admin->id,
        ]);

        $this->assertCount(1, $schedule->covered_locations);
        $this->assertEquals('WTP Area', $schedule->covered_locations[0]['name']);
        $this->assertEquals('WTP Area', $schedule->locations_summary);

        $this->assertCount(1, $schedule->covered_equipment_types);
        $this->assertEquals('Switch Network PoE', $schedule->covered_equipment_types[0]['name']);
        $this->assertEquals('Switch Network PoE', $schedule->equipment_types_summary);
    }

    public function test_role_boundary_for_pm_schedules_manage(): void
    {
        // Operator doesn't have pm-schedules.manage
        $response = $this->actingAs($this->operator)->post(route('pm-schedules.store'), [
            'name' => 'Unauthorized Schedule',
            'frequency' => PmFrequency::MONTHLY->value,
            'start_date' => now()->toDateString(),
        ]);

        $response->assertForbidden();
    }
}
