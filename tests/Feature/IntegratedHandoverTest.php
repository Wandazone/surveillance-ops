<?php

namespace Tests\Feature;

use App\Enums\FootageRequestStatus;
use App\Enums\IncidentStatus;
use App\Enums\IntegratedHandoverStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\FootageRequest;
use App\Models\HandoverOwnershipTransfer;
use App\Models\Incident;
use App\Models\IntegratedHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\IntegratedHandoverService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IntegratedHandoverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);
    }

    public function test_one_current_schedule_creates_one_handover_with_previous_and_next_schedule(): void
    {
        $actor = User::factory()->create();
        $actor->assignRole('Supervisor');
        $teams = ShiftTeam::orderBy('id')->get();
        $schedules = collect([0, 1, 2])->map(function (int $index) use ($teams, $actor): ShiftSchedule {
            $team = $teams[$index];
            $officer = ShiftOfficer::create(['shift_team_id' => $team->id, 'name' => "Officer {$index}", 'employee_code' => "IHO-{$index}"]);

            return ShiftSchedule::create(['shift_date' => '2026-11-10', 'shift_team_id' => $team->id, 'shift_officer_id' => $officer->id, 'scheduled_take_time' => sprintf('2026-11-10 %02d:00:00', $index + 7), 'scheduled_end_time' => sprintf('2026-11-10 %02d:00:00', $index + 8), 'created_by' => $actor->id]);
        });

        $service = app(IntegratedHandoverService::class);
        $handover = $service->getForSchedule($schedules[1], $actor);
        $same = $service->getForSchedule($schedules[1], $actor);

        $this->assertSame($handover->id, $same->id);
        $this->assertSame($schedules[0]->id, $handover->previous_schedule_id);
        $this->assertSame($schedules[2]->id, $handover->next_schedule_id);
        $this->assertSame(1, IntegratedHandover::count());
    }

    public function test_ready_then_take_over_records_actual_time_and_prevents_duplicate_takeover(): void
    {
        $actor = User::factory()->create();
        $actor->assignRole('Supervisor');
        $team = ShiftTeam::firstOrFail();
        // Identity must come from the officer master linked to the account.
        $officer = ShiftOfficer::create(['shift_team_id' => $team->id, 'user_id' => $actor->id, 'name' => 'Takeover Officer', 'employee_code' => 'IHO-TAKE']);
        $schedule = ShiftSchedule::create(['shift_date' => '2026-11-11', 'shift_team_id' => $team->id, 'shift_officer_id' => $officer->id, 'scheduled_take_time' => '2026-11-11 07:00:00', 'scheduled_end_time' => '2026-11-11 15:00:00', 'created_by' => $actor->id]);
        $service = app(IntegratedHandoverService::class);
        $handover = $service->getForSchedule($schedule, $actor);
        $service->ready($handover, $actor);
        $taken = $service->takeOver($handover->fresh(), $actor);

        $this->assertSame(IntegratedHandoverStatus::ACKNOWLEDGED, $taken->status);
        $this->assertNotNull($taken->actual_take_time);
        $this->assertSame('active', $schedule->fresh()->status);
        $this->expectException(BusinessRuleViolation::class);
        $service->takeOver($taken, $actor);
    }

    public function test_take_over_transfers_operational_responsibility_without_changing_technical_assignment(): void
    {
        $actor = $this->supervisor();
        $engineer = User::factory()->create();
        $engineer->assignRole('SRV Engineer');
        [$previous, $current] = $this->buildChain($actor);
        $incident = Incident::factory()->create(['status' => IncidentStatus::OPEN]);
        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-IHO-001', 'type' => 'CM', 'status' => WorkOrderStatus::ASSIGNED,
            'priority' => WorkOrderPriority::MEDIUM, 'title' => 'Handover WO', 'description' => 'Test',
            'incident_id' => $incident->id, 'created_by' => $actor->id, 'assigned_to' => $engineer->id,
        ]);
        $service = app(IntegratedHandoverService::class);
        $handover = $service->getForSchedule($current, $actor);
        $service->ready($handover, $actor);
        $service->takeOver($handover->fresh(), $actor);

        $incident->refresh();
        $workOrder->refresh();
        $this->assertSame($current->shift_officer_id, $incident->operational_officer_id);
        $this->assertSame($current->shift_team_id, $incident->operational_team_id);
        $this->assertSame($engineer->id, $workOrder->assigned_to);
        $this->assertSame(WorkOrderStatus::ASSIGNED, $workOrder->status);
        $this->assertSame($current->shift_officer_id, $workOrder->operational_officer_id);
        $this->assertDatabaseHas('handover_ownership_transfers', ['integrated_handover_id' => $handover->id, 'transferable_id' => $incident->id, 'actor_id' => $actor->id]);
        $this->assertDatabaseHas('handover_ownership_transfers', ['integrated_handover_id' => $handover->id, 'transferable_id' => $workOrder->id]);
        $this->assertDatabaseHas('incident_events', ['incident_id' => $incident->id, 'event_type' => 'operational_handover']);
        $this->assertDatabaseHas('work_order_events', ['work_order_id' => $workOrder->id, 'event_type' => 'operational_handover']);
        $this->assertSame(2, HandoverOwnershipTransfer::where('integrated_handover_id', $handover->id)->count());
        $this->assertDatabaseHas('handover_ownership_transfers', [
            'integrated_handover_id' => $handover->id,
            'transferable_type' => $incident->getMorphClass(),
            'transferable_id' => $incident->id,
            'previous_team_id' => $previous->shift_team_id,
            'previous_officer_id' => $previous->shift_officer_id,
            'new_team_id' => $current->shift_team_id,
            'new_officer_id' => $current->shift_officer_id,
        ]);
        $this->assertNotNull(HandoverOwnershipTransfer::where('transferable_id', $incident->id)->firstOrFail()->transferred_at);
        $this->assertSame(IncidentStatus::OPEN, $incident->status);
    }

    public function test_completed_incident_and_work_order_are_excluded_from_outstanding(): void
    {
        $actor = $this->supervisor();
        [, $current] = $this->buildChain($actor);
        $openIncident = Incident::factory()->create(['status' => IncidentStatus::INVESTIGATING]);
        $closedIncident = Incident::factory()->create(['status' => IncidentStatus::CLOSED]);
        $activeWorkOrder = WorkOrder::create(['wo_number' => 'WO-IHO-002', 'type' => 'CM', 'status' => WorkOrderStatus::IN_PROGRESS, 'priority' => WorkOrderPriority::MEDIUM, 'title' => 'Active WO', 'description' => 'Test', 'created_by' => $actor->id]);
        $closedWorkOrder = WorkOrder::create(['wo_number' => 'WO-IHO-003', 'type' => 'CM', 'status' => WorkOrderStatus::CLOSED, 'priority' => WorkOrderPriority::MEDIUM, 'title' => 'Closed WO', 'description' => 'Test', 'created_by' => $actor->id]);
        $pendingFootage = FootageRequest::create([
            'request_number' => 'FR-20261102-0091', 'requester_type' => 'internal', 'requester_name' => 'Budi Santoso',
            'contact_number' => '0812345678', 'footage_start_at' => now()->subHours(2), 'footage_end_at' => now()->subHour(),
            'purpose' => 'Investigate theft', 'description' => 'Camera corridor 1', 'status' => FootageRequestStatus::SUBMITTED,
        ]);
        $completedFootage = FootageRequest::create([
            'request_number' => 'FR-20261102-0092', 'requester_type' => 'internal', 'requester_name' => 'Andi Wijaya',
            'contact_number' => '0812345679', 'footage_start_at' => now()->subHours(5), 'footage_end_at' => now()->subHours(4),
            'purpose' => 'Past incident', 'description' => 'Lobby gate', 'status' => FootageRequestStatus::COMPLETED,
        ]);

        $service = app(IntegratedHandoverService::class);
        $handover = $service->getForSchedule($current, $actor);
        $service->ready($handover, $actor);
        $service->takeOver($handover->fresh(), $actor);
        $outstanding = $service->outstanding();
        $this->assertTrue($outstanding['incidents']->contains('id', $openIncident->id));
        $this->assertFalse($outstanding['incidents']->contains('id', $closedIncident->id));
        $this->assertTrue($outstanding['work_orders']->contains('id', $activeWorkOrder->id));
        $this->assertFalse($outstanding['work_orders']->contains('id', $closedWorkOrder->id));
        $this->assertTrue($outstanding['footage_requests']->contains('id', $pendingFootage->id));
        $this->assertFalse($outstanding['footage_requests']->contains('id', $completedFootage->id));
        $this->assertNull($closedIncident->fresh()->operational_officer_id);
        $this->assertNull($closedWorkOrder->fresh()->operational_officer_id);
        $this->assertSame($current->shift_team_id, $pendingFootage->fresh()->operational_team_id);
        $this->assertSame($current->shift_officer_id, $pendingFootage->fresh()->operational_officer_id);
        $this->assertNull($completedFootage->fresh()->operational_officer_id);
    }

    private function supervisor(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Supervisor');

        return $user;
    }

    /** @return array{0: ShiftSchedule, 1: ShiftSchedule} */
    private function buildChain(?User $actor = null): array
    {
        $actor ??= $this->supervisor();
        $teams = ShiftTeam::orderBy('id')->take(2)->get()->values();
        $schedules = collect([0, 1])->map(function (int $index) use ($teams, $actor): ShiftSchedule {
            $team = $teams[$index];
            // The receiving officer is the account that will perform the takeover.
            $officer = ShiftOfficer::create([
                'shift_team_id' => $team->id,
                'name' => "Chain Officer {$index}",
                'employee_code' => "CHN-{$index}",
                'user_id' => $index === 1 ? $actor->id : null,
            ]);

            return ShiftSchedule::create(['shift_date' => '2026-12-0'.($index + 1), 'shift_team_id' => $team->id, 'shift_officer_id' => $officer->id, 'scheduled_take_time' => sprintf('2026-12-0%d 07:00:00', $index + 1), 'scheduled_end_time' => sprintf('2026-12-0%d 15:00:00', $index + 1), 'created_by' => $actor->id]);
        });

        return [$schedules[0], $schedules[1]];
    }
}
