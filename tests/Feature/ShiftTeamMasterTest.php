<?php

namespace Tests\Feature;

use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftTeamMasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);
    }

    public function test_seeder_creates_canonical_teams_a_to_d_idempotently(): void
    {
        $this->assertDatabaseCount('shift_teams', 4);

        foreach (['TEAM_A', 'TEAM_B', 'TEAM_C', 'TEAM_D'] as $code) {
            $this->assertDatabaseHas('shift_teams', ['code' => $code, 'is_active' => true]);
        }

        $this->seed(ShiftTeamSeeder::class);
        $this->assertDatabaseCount('shift_teams', 4);
    }

    public function test_team_identity_is_numeric_id_not_the_team_name(): void
    {
        $team = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();

        $this->assertIsInt($team->id);
        $this->assertSame('Team A', $team->name);
        $this->assertSame((string) $team->id, (string) $team->getKey());
    }

    public function test_officer_is_linked_to_team_by_foreign_key(): void
    {
        $team = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();

        $officer = ShiftOfficer::create([
            'shift_team_id' => $team->id,
            'name' => 'Petugas Uji B',
            'employee_code' => 'EMP-B-001',
        ]);

        $this->assertSame($team->id, $officer->team->id);
        $this->assertTrue($team->officers()->whereKey($officer->id)->exists());
    }

    public function test_officer_can_be_deactivated_and_reactivated_without_deleting_history(): void
    {
        $team = ShiftTeam::where('code', 'TEAM_C')->firstOrFail();

        $officer = ShiftOfficer::create([
            'shift_team_id' => $team->id,
            'name' => 'Petugas Uji C',
            'employee_code' => 'EMP-C-001',
            'is_active' => true,
        ]);

        $officer->update(['is_active' => false]);
        $this->assertFalse($officer->fresh()->is_active);
        $this->assertDatabaseHas('shift_officers', ['id' => $officer->id]);

        $officer->update(['is_active' => true]);
        $this->assertTrue($officer->fresh()->is_active);
        $this->assertSame(1, ShiftOfficer::where('employee_code', 'EMP-C-001')->count());
    }

    public function test_supervisor_can_manage_officers_through_http_endpoints(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $team = ShiftTeam::where('code', 'TEAM_D')->firstOrFail();

        $this->actingAs($supervisor)
            ->post(route('shift-teams.officers.store'), [
                'shift_team_id' => $team->id,
                'name' => 'Petugas Baru D',
                'employee_code' => 'EMP-D-001',
            ])
            ->assertRedirect();

        $officer = ShiftOfficer::where('employee_code', 'EMP-D-001')->firstOrFail();
        $this->assertSame($team->id, $officer->shift_team_id);
        $this->assertTrue($officer->is_active);

        $this->actingAs($supervisor)
            ->patch(route('shift-teams.officers.toggle', $officer))
            ->assertRedirect();

        $this->assertFalse($officer->fresh()->is_active);
    }

    public function test_user_without_management_permission_cannot_change_officer_master(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $team = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();

        $this->actingAs($operator)
            ->post(route('shift-teams.officers.store'), [
                'shift_team_id' => $team->id,
                'name' => 'Petugas Tidak Berwenang',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('shift_officers', ['name' => 'Petugas Tidak Berwenang']);
    }

    public function test_officer_requires_existing_team_and_rejects_duplicate_employee_code(): void
    {
        $supervisor = User::factory()->create();
        $supervisor->assignRole('Supervisor');

        $team = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();

        $this->actingAs($supervisor)
            ->post(route('shift-teams.officers.store'), [
                'shift_team_id' => 999999,
                'name' => 'Team Tidak Ditemukan',
            ])
            ->assertSessionHasErrors('shift_team_id');

        ShiftOfficer::create([
            'shift_team_id' => $team->id,
            'name' => 'Petugas Duplikat',
            'employee_code' => 'EMP-A-999',
        ]);

        $this->actingAs($supervisor)
            ->post(route('shift-teams.officers.store'), [
                'shift_team_id' => $team->id,
                'name' => 'Petugas Duplikat Lain',
                'employee_code' => 'EMP-A-999',
            ])
            ->assertSessionHasErrors('employee_code');
    }

    public function test_operator_can_view_but_not_modify_team_master(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Shift Teams &amp; Petugas')
            ->assertDontSee('Shift Roster')
            ->assertSee('HandOver Shift');

        $this->actingAs($operator)
            ->get(route('shift-teams.index'))
            ->assertOk()
            ->assertSee('Team A');
    }

    public function test_technician_does_not_see_shift_administration_in_sidebar(): void
    {
        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Shift Teams &amp; Petugas')
            ->assertDontSee('Shift Roster')
            ->assertDontSee('HandOver Shift');
    }
}
