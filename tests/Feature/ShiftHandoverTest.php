<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\ShiftHandoverStatus;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\ShiftHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShiftHandoverTest extends TestCase
{
    use RefreshDatabase;

    protected User $outgoingOperator;

    protected User $incomingOperator;

    protected Shift $shift1;

    protected Shift $shift2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->outgoingOperator = User::factory()->create(['name' => 'Operator A']);
        $this->outgoingOperator->assignRole('Operator CCTV');

        $this->incomingOperator = User::factory()->create(['name' => 'Operator B']);
        $this->incomingOperator->assignRole('Operator CCTV');

        $this->shift1 = Shift::where('code', 'SHIFT_1')->first();
        $this->shift2 = Shift::where('code', 'SHIFT_2')->first();
    }

    public function test_outgoing_operator_can_create_draft_handover(): void
    {
        $payload = [
            'shift_date' => now()->format('Y-m-d'),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'checklist' => [
                'control_room_cleanliness' => '1',
                'monitor_wall_operational' => '1',
                'storage_servers_status' => '1',
            ],
            'outgoing_notes' => 'All camera feeds checked. Perimeter sensor in Zone B triggered once (false alarm).',
        ];

        $response = $this->actingAs($this->outgoingOperator)
            ->post(route('handovers.store'), $payload);

        $handover = ShiftHandover::first();
        $this->assertNotNull($handover);

        $response->assertRedirect(route('handovers.show', $handover));
        $this->assertSame(ShiftHandoverStatus::DRAFT, $handover->status);
        $this->assertSame($this->outgoingOperator->id, $handover->outgoing_operator_id);
        $this->assertStringStartsWith('SHO-', $handover->handover_number);
    }

    public function test_submitting_handover_freezes_snapshot_of_open_incidents(): void
    {
        // Create 2 open incidents and 1 resolved incident
        $openInc1 = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'severity' => IncidentSeverity::HIGH,
        ]);
        $openInc2 = Incident::factory()->create([
            'status' => IncidentStatus::INVESTIGATING,
            'severity' => IncidentSeverity::MEDIUM,
        ]);
        $resolvedInc = Incident::factory()->create([
            'status' => IncidentStatus::RESOLVED,
        ]);

        $handover = ShiftHandover::create([
            'handover_number' => 'SHO-20261027-0001',
            'shift_date' => now()->toDateString(),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'outgoing_operator_id' => $this->outgoingOperator->id,
            'status' => ShiftHandoverStatus::DRAFT,
        ]);

        $this->actingAs($this->outgoingOperator)
            ->post(route('handovers.submit', $handover))
            ->assertRedirect();

        $handover->refresh();
        $this->assertSame(ShiftHandoverStatus::SUBMITTED, $handover->status);
        $this->assertNotNull($handover->submitted_at);

        // Verify only open/investigating incidents are captured in the snapshot
        $this->assertDatabaseHas('shift_handover_incidents', [
            'shift_handover_id' => $handover->id,
            'incident_id' => $openInc1->id,
            'status_snapshot' => IncidentStatus::OPEN->value,
            'severity_snapshot' => IncidentSeverity::HIGH->value,
        ]);

        $this->assertDatabaseHas('shift_handover_incidents', [
            'shift_handover_id' => $handover->id,
            'incident_id' => $openInc2->id,
            'status_snapshot' => IncidentStatus::INVESTIGATING->value,
        ]);

        $this->assertDatabaseMissing('shift_handover_incidents', [
            'shift_handover_id' => $handover->id,
            'incident_id' => $resolvedInc->id,
        ]);
    }

    public function test_incoming_operator_can_accept_and_verify_submitted_handover(): void
    {
        $handover = ShiftHandover::create([
            'handover_number' => 'SHO-20261027-0002',
            'shift_date' => now()->toDateString(),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'outgoing_operator_id' => $this->outgoingOperator->id,
            'status' => ShiftHandoverStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->incomingOperator)
            ->post(route('handovers.accept', $handover), [
                'notes' => 'Received custody. All monitor displays verified.',
            ])
            ->assertRedirect();

        $handover->refresh();
        $this->assertSame(ShiftHandoverStatus::ACCEPTED, $handover->status);
        $this->assertSame($this->incomingOperator->id, $handover->incoming_operator_id);
        $this->assertNotNull($handover->accepted_at);
        $this->assertStringContainsString('Received custody. All monitor displays verified.', (string) $handover->notes);
    }

    public function test_segregation_of_duties_prevents_outgoing_operator_from_accepting_own_handover(): void
    {
        $handover = ShiftHandover::create([
            'handover_number' => 'SHO-20261027-0003',
            'shift_date' => now()->toDateString(),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'outgoing_operator_id' => $this->outgoingOperator->id,
            'status' => ShiftHandoverStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        // Outgoing operator attempts to self-accept via web request (redirects back with session error)
        $response = $this->actingAs($this->outgoingOperator)
            ->post(route('handovers.accept', $handover), [
                'notes' => 'Self accepting',
            ]);

        $response->assertRedirect()->assertSessionHas('error');

        // Outgoing operator attempts to self-accept via JSON request (returns 422 Unprocessable)
        $this->actingAs($this->outgoingOperator)
            ->postJson(route('handovers.accept', $handover), [
                'notes' => 'Self accepting JSON',
            ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'business_rule_violation');

        $handover->refresh();
        $this->assertSame(ShiftHandoverStatus::SUBMITTED, $handover->status);
        $this->assertNull($handover->accepted_at);
    }

    public function test_incoming_operator_can_reject_handover_with_mandatory_remarks(): void
    {
        $handover = ShiftHandover::create([
            'handover_number' => 'SHO-20261027-0004',
            'shift_date' => now()->toDateString(),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'outgoing_operator_id' => $this->outgoingOperator->id,
            'status' => ShiftHandoverStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->incomingOperator)
            ->post(route('handovers.reject', $handover), [
                'reason' => 'Perimeter wall monitor #4 is blank and not noted in log.',
            ])
            ->assertRedirect();

        $handover->refresh();
        $this->assertSame(ShiftHandoverStatus::REJECTED, $handover->status);
        $this->assertSame('Perimeter wall monitor #4 is blank and not noted in log.', $handover->rejection_reason);
    }

    public function test_team_level_segregation_of_duties_prevents_outgoing_team_members_from_accepting_handover(): void
    {
        $this->seed(ShiftTeamSeeder::class);

        $teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();
        $teamC = ShiftTeam::where('code', 'TEAM_C')->firstOrFail();

        $teammateInTeamA = User::factory()->create(['name' => 'Operator A2']);
        $teammateInTeamA->assignRole('Operator CCTV');

        $operatorInTeamC = User::factory()->create(['name' => 'Operator C']);
        $operatorInTeamC->assignRole('Operator CCTV');

        ShiftOfficer::create([
            'shift_team_id' => $teamA->id,
            'user_id' => $this->outgoingOperator->id,
            'name' => 'Officer A1',
            'employee_code' => 'OP-A1',
        ]);
        ShiftOfficer::create([
            'shift_team_id' => $teamA->id,
            'user_id' => $teammateInTeamA->id,
            'name' => 'Officer A2',
            'employee_code' => 'OP-A2',
        ]);
        ShiftOfficer::create([
            'shift_team_id' => $teamB->id,
            'user_id' => $this->incomingOperator->id,
            'name' => 'Officer B1',
            'employee_code' => 'OP-B1',
        ]);
        ShiftOfficer::create([
            'shift_team_id' => $teamC->id,
            'user_id' => $operatorInTeamC->id,
            'name' => 'Officer C1',
            'employee_code' => 'OP-C1',
        ]);

        $handover = ShiftHandover::create([
            'handover_number' => 'SHO-20261027-0005',
            'shift_date' => now()->toDateString(),
            'from_shift_id' => $this->shift1->id,
            'to_shift_id' => $this->shift2->id,
            'outgoing_operator_id' => $this->outgoingOperator->id,
            'outgoing_team_id' => $teamA->id,
            'incoming_team_id' => $teamB->id,
            'status' => ShiftHandoverStatus::SUBMITTED,
            'submitted_at' => now(),
        ]);

        // 1. Another operator from Team A (creating team) CANNOT accept Team A's handover
        $this->actingAs($teammateInTeamA)
            ->postJson(route('handovers.accept', $handover), ['notes' => 'Teammate in Team A trying to accept'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'business_rule_violation');

        // 2. An operator from Team C (not the designated target Team B) CANNOT accept
        $this->actingAs($operatorInTeamC)
            ->postJson(route('handovers.accept', $handover), ['notes' => 'Wrong team trying to accept'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'business_rule_violation');

        // 3. Operator from Team B (designated target team) CAN accept
        $this->actingAs($this->incomingOperator)
            ->postJson(route('handovers.accept', $handover), ['notes' => 'Accepted by Team B'])
            ->assertOk();

        $handover->refresh();
        $this->assertSame(ShiftHandoverStatus::ACCEPTED, $handover->status);
        $this->assertSame($this->incomingOperator->id, $handover->incoming_operator_id);
    }
}
