<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\Incident;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentToWorkOrderIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $supervisor;

    protected User $engineer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create(['name' => 'Operator CCTV User']);
        $this->operator->assignRole('Operator CCTV');

        $this->supervisor = User::factory()->create(['name' => 'Supervisor User']);
        $this->supervisor->assignRole('Supervisor');

        $this->engineer = User::factory()->create(['name' => 'SRV Engineer User']);
        $this->engineer->assignRole('SRV Engineer');
    }

    public function test_escalating_incident_creates_cm_work_order_and_updates_incident_status(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'severity' => IncidentSeverity::HIGH,
            'title' => 'Core Switch Port PoE Failure',
            'description' => 'Switch Port 24 dropped power, needs hardware replacement.',
        ]);

        $response = $this->actingAs($this->operator)
            ->post(route('incidents.escalate', $incident), [
                'priority' => WorkOrderPriority::HIGH->value,
                'notes' => 'Escalated by Operator on duty to SRV field team.',
            ]);

        $incident->refresh();
        $this->assertSame(IncidentStatus::ESCALATED, $incident->status);
        $this->assertNotNull($incident->escalated_at);

        $workOrder = WorkOrder::where('incident_id', $incident->id)->first();
        $this->assertNotNull($workOrder);
        $this->assertSame('CM', $workOrder->type);
        $this->assertSame(WorkOrderStatus::SUBMITTED, $workOrder->status);
        $this->assertSame(WorkOrderPriority::HIGH, $workOrder->priority);
        $this->assertStringStartsWith('CM-', $workOrder->wo_number);

        $response->assertRedirect(route('incidents.show', $incident));

        // Verify incident event log
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'escalated_to_cm',
            'to_status' => IncidentStatus::ESCALATED->value,
        ]);
    }

    public function test_duplicate_escalation_is_prevented_and_returns_conflict(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'severity' => IncidentSeverity::HIGH,
        ]);

        // First escalation
        $this->actingAs($this->operator)
            ->post(route('incidents.escalate', $incident), [
                'priority' => WorkOrderPriority::HIGH->value,
            ]);

        // Second escalation attempt on already escalated incident (returns 409 Conflict)
        $response = $this->actingAs($this->operator)
            ->postJson(route('incidents.escalate', $incident), [
                'priority' => WorkOrderPriority::HIGH->value,
            ]);

        $response->assertStatus(409);
        $this->assertSame(1, WorkOrder::where('incident_id', $incident->id)->count());
    }

    public function test_escalated_work_order_appears_in_kanban_board_data(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::OPEN]);

        $this->actingAs($this->operator)
            ->post(route('incidents.escalate', $incident), [
                'priority' => WorkOrderPriority::URGENT->value,
            ]);

        $wo = WorkOrder::where('incident_id', $incident->id)->first();

        // Supervisor inspects Kanban data
        $response = $this->actingAs($this->supervisor)
            ->getJson(route('kanban.work-orders'));

        $response->assertOk()
            ->assertJsonPath('data.columns.submitted.items.0.wo_number', $wo->wo_number)
            ->assertJsonPath('data.columns.submitted.items.0.incident_number', $incident->incident_number);
    }

    public function test_completing_work_order_synchronizes_incident_to_resolved(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::OPEN]);

        $this->actingAs($this->operator)
            ->post(route('incidents.escalate', $incident), [
                'priority' => WorkOrderPriority::HIGH->value,
            ]);

        $wo = WorkOrder::where('incident_id', $incident->id)->first();

        // Canonical CM lifecycle: submitted -> assigned -> in_progress -> pending_approval -> completed
        // Step 1: Assign to engineer
        $wo->update(['status' => WorkOrderStatus::ASSIGNED, 'assigned_to' => $this->engineer->id]);

        // Step 2: Start work
        $this->actingAs($this->engineer)
            ->post(route('kanban.transition', $wo), [
                'status' => WorkOrderStatus::IN_PROGRESS->value,
            ]);

        $wo->refresh();
        $this->assertSame(WorkOrderStatus::IN_PROGRESS, $wo->status);

        // Step 3: Engineer requests approval
        $this->actingAs($this->engineer)
            ->post(route('kanban.transition', $wo), [
                'status' => WorkOrderStatus::PENDING_APPROVAL->value,
                'notes' => 'Field repair finished. Requesting verification.',
            ]);

        $wo->refresh();
        $this->assertSame(WorkOrderStatus::PENDING_APPROVAL, $wo->status);

        // Record CM technical diagnosis and repair action before supervisor completes
        $wo->update([
            'diagnosis' => 'PoE adapter dead after power surge.',
            'action_taken' => 'Replaced PoE adapter with tested unit.',
        ]);

        // Step 4: Supervisor completes work order
        $this->actingAs($this->supervisor)
            ->post(route('kanban.transition', $wo), [
                'status' => WorkOrderStatus::COMPLETED->value,
                'notes' => 'Field repair verified. PoE adapter replaced.',
            ]);

        $wo->refresh();
        $incident->refresh();

        $this->assertSame(WorkOrderStatus::COMPLETED, $wo->status);
        $this->assertSame(IncidentStatus::RESOLVED, $incident->status);
        $this->assertNotNull($incident->resolved_at);

        // Verify incident event log
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'resolved_via_work_order',
            'to_status' => IncidentStatus::RESOLVED->value,
        ]);
    }

    public function test_closing_work_order_synchronizes_incident_to_closed(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::RESOLVED]);

        $wo = WorkOrder::create([
            'wo_number' => 'WO-20261027-9999',
            'type' => 'CM',
            'status' => WorkOrderStatus::COMPLETED,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Core Switch Repair',
            'description' => 'Repaired',
            'created_by' => $this->supervisor->id,
            'incident_id' => $incident->id,
            'completed_at' => now(),
        ]);

        // Supervisor closes completed work order
        $this->actingAs($this->supervisor)
            ->post(route('kanban.transition', $wo), [
                'status' => WorkOrderStatus::CLOSED->value,
                'notes' => 'Post-repair verification passed 48h uptime soak.',
            ]);

        $wo->refresh();
        $incident->refresh();

        $this->assertSame(WorkOrderStatus::CLOSED, $wo->status);
        $this->assertSame(IncidentStatus::CLOSED, $incident->status);
        $this->assertNotNull($incident->closed_at);
    }
}
