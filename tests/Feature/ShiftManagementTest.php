<?php

namespace Tests\Feature;

use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);
    }

    public function test_shift_seeder_creates_four_canonical_shifts_idempotently(): void
    {
        $this->assertDatabaseCount('shifts', 4);

        $expectedCodes = ['SHIFT_1', 'SHIFT_2', 'SHIFT_3', 'SHIFT_4'];
        foreach ($expectedCodes as $code) {
            $this->assertDatabaseHas('shifts', [
                'code' => $code,
                'is_active' => true,
            ]);
        }

        // Night shift must be marked as overnight
        $this->assertDatabaseHas('shifts', [
            'code' => 'SHIFT_3',
            'is_overnight' => true,
        ]);

        // Re-seeding must not duplicate rows
        $this->seed(ShiftSeeder::class);
        $this->assertDatabaseCount('shifts', 4);
    }

    public function test_shift_active_scope_filters_out_inactive_shifts(): void
    {
        $inactiveShift = Shift::factory()->inactive()->create([
            'code' => 'SHIFT_INACTIVE',
        ]);

        $activeShifts = Shift::active()->get();

        $this->assertFalse($activeShifts->contains('id', $inactiveShift->id));
        $this->assertCount(4, $activeShifts);
    }

    public function test_operator_cctv_and_supervisor_have_shifts_view_permission(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $this->assertTrue($operator->hasPermissionTo('shifts.view'));
        $this->assertTrue($supervisor->hasPermissionTo('shifts.view'));
        $this->assertTrue($admin->hasPermissionTo('shifts.view'));
        $this->assertTrue($admin->hasPermissionTo('shifts.manage'));

        // Operator CCTV does not manage shift master configuration, whereas Supervisor (Full Admin) can manage shifts
        $this->assertFalse($operator->hasPermissionTo('shifts.manage'));
        $this->assertTrue($supervisor->hasPermissionTo('shifts.manage'));
    }
}
