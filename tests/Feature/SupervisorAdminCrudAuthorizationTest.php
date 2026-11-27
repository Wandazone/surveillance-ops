<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\EquipmentType;
use App\Enums\InventoryMovementType;
use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketSourceType;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\StockBalance;
use App\Models\TechnicianTicket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WarehouseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupervisorAdminCrudAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $supervisor;

    protected User $technicianA;

    protected User $technicianB;

    protected User $operator;

    protected Location $location;

    protected Asset $asset;

    protected Warehouse $warehouse;

    protected Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(WarehouseSeeder::class);

        $this->admin = User::factory()->create(['name' => 'Admin User']);
        $this->admin->assignRole('Admin');

        $this->supervisor = User::factory()->create(['name' => 'Supervisor User']);
        $this->supervisor->assignRole('Supervisor');

        $this->technicianA = User::factory()->create(['name' => 'Teknisi A']);
        $this->technicianA->assignRole('Technician');

        $this->technicianB = User::factory()->create(['name' => 'Teknisi B']);
        $this->technicianB->assignRole('Technician');

        $this->operator = User::factory()->create(['name' => 'Operator User']);
        $this->operator->assignRole('Operator CCTV');

        $this->location = Location::create([
            'name' => 'Control Room Main Gate',
            'code' => 'LOC-CG01',
            'is_active' => true,
        ]);

        $this->asset = Asset::create([
            'asset_tag' => 'AST-CAM-001',
            'name' => 'Main Gate PTZ Camera',
            'equipment_type' => EquipmentType::CAMERA,
            'location_id' => $this->location->id,
            'status' => AssetStatus::OPERATIONAL,
        ]);

        $this->warehouse = Warehouse::where('type', 'usable')->firstOrFail();

        $this->item = Item::create([
            'code' => 'ITM-RJ45',
            'name' => 'RJ45 Cat6 Connector',
            'item_type' => 'consumable',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        StockBalance::create([
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->item->id,
            'quantity' => 10,
            'reserved_quantity' => 0,
        ]);
    }

    public function test_supervisor_can_correct_operator_ticket_input_with_audit_trail(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00101',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Mistyped Camera Location Issue',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Operator reported blur image.',
            'status' => TechnicianTicketStatus::OPEN,
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
        ]);

        $response = $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Corrected title, elevated priority to High, and updated description after supervisor verification',
                'title' => 'Main Gate Camera 01 Optical Blur & Fogging',
                'category' => 'camera',
                'priority' => 'high',
                'status' => 'open',
                'impact' => 'high',
                'description' => 'Detailed verification shows severe lens fogging affecting perimeter surveillance.',
                'location_id' => $this->location->id,
                'asset_id' => $this->asset->id,
            ]);

        $response->assertRedirect(route('technician-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('Main Gate Camera 01 Optical Blur & Fogging', $ticket->title);
        $this->assertSame(TechnicianTicketPriority::HIGH, $ticket->priority);

        // Verify immutable audit event was stored with diff and reason
        $event = TicketEvent::where('ticket_id', $ticket->id)
            ->where('event_type', 'corrected')
            ->first();

        $this->assertNotNull($event);
        $this->assertSame($this->supervisor->id, $event->actor_id);
        $this->assertSame('Corrected title, elevated priority to High, and updated description after supervisor verification', $event->metadata['correction_reason']);
        $this->assertSame('Mistyped Camera Location Issue', $event->metadata['old_values']['title']);
        $this->assertSame('Main Gate Camera 01 Optical Blur & Fogging', $event->metadata['new_values']['title']);
        $this->assertSame('low', $event->metadata['old_values']['priority']);
        $this->assertSame('high', $event->metadata['new_values']['priority']);
    }

    public function test_supervisor_can_correct_technician_repair_log_and_diagnosis(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00102',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technicianA->id,
            'title' => 'PTZ Camera Offline',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Offline feed.',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'diagnosis' => 'Initial check: maybe power adapter dead',
            'action_taken' => 'Swapped cable',
        ]);

        $response = $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Supervisor corrected diagnosis and repair log to reflect switch PoE port failure instead of cable',
                'title' => 'PTZ Camera Offline',
                'category' => 'camera',
                'priority' => 'high',
                'status' => 'in_progress',
                'description' => 'Offline feed.',
                'assigned_to' => $this->technicianA->id,
                'diagnosis' => 'Defective PoE port on Switch SW-02; camera itself is fully functional',
                'root_cause' => 'Port overload due to lightning surge protector degradation',
                'action_taken' => 'Migrated uplink to auxiliary port 8 and re-enabled PoE profile',
                'recommendations' => 'Replace surge protector at next maintenance window',
            ]);

        $response->assertRedirect(route('technician-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame('Defective PoE port on Switch SW-02; camera itself is fully functional', $ticket->diagnosis);
        $this->assertSame('Port overload due to lightning surge protector degradation', $ticket->root_cause);

        // Verify audit event
        $event = TicketEvent::where('ticket_id', $ticket->id)
            ->where('event_type', 'corrected')
            ->first();
        $this->assertNotNull($event);
        $this->assertSame($this->supervisor->id, $event->actor_id);
    }

    public function test_admin_can_perform_crud_on_work_orders(): void
    {
        $wo = WorkOrder::create([
            'wo_number' => 'WO-2026-5501',
            'type' => 'CM',
            'status' => WorkOrderStatus::SUBMITTED,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Switch Port Failure Maintenance',
            'description' => 'Initial scope description.',
            'created_by' => $this->admin->id,
            'location_id' => $this->location->id,
        ]);

        // 1. Edit / Correct
        $updateResponse = $this->actingAs($this->admin)
            ->put(route('work-orders.update', $wo), [
                'correction_reason' => 'Admin updated scope and assigned Technician A',
                'title' => 'Switch Port Failure & Surge Protector Replacement',
                'description' => 'Upgraded maintenance scope to include surge protection.',
                'priority' => 'urgent',
                'status' => 'assigned',
                'assigned_to' => $this->technicianA->id,
                'location_id' => $this->location->id,
            ]);

        $updateResponse->assertRedirect(route('work-orders.show', $wo));

        $wo->refresh();
        $this->assertSame('Switch Port Failure & Surge Protector Replacement', $wo->title);
        $this->assertSame(WorkOrderStatus::ASSIGNED, $wo->status);
        $this->assertSame(WorkOrderPriority::URGENT, $wo->priority);
        $this->assertSame($this->technicianA->id, $wo->assigned_to);

        // Verify WorkOrderEvent was recorded
        $this->assertDatabaseHas('work_order_events', [
            'work_order_id' => $wo->id,
            'actor_id' => $this->admin->id,
            'event_type' => 'corrected',
        ]);

        // 2. Soft-delete
        $deleteResponse = $this->actingAs($this->admin)
            ->delete(route('work-orders.destroy', $wo), [
                'delete_reason' => 'Cancelled as duplicate of WO-2026-5500',
            ]);

        $deleteResponse->assertRedirect(route('work-orders.index'));

        $this->assertSoftDeleted('work_orders', ['id' => $wo->id]);

        // 3. Restore
        $restoreResponse = $this->actingAs($this->admin)
            ->post(route('work-orders.restore', $wo->id), [
                'restore_reason' => 'Restored after confirmation from ops lead',
            ]);

        $restoreResponse->assertRedirect(route('work-orders.show', $wo));
        $this->assertNotSoftDeleted('work_orders', ['id' => $wo->id]);
    }

    public function test_operator_cannot_perform_administrative_corrections(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00103',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Original Ticket',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Description',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        $response = $this->actingAs($this->operator)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Operator trying to edit',
                'title' => 'Tampered Title',
                'category' => 'camera',
                'priority' => 'high',
                'status' => 'open',
                'description' => 'Tampered',
            ]);

        $response->assertForbidden();

        $wo = WorkOrder::create([
            'wo_number' => 'WO-2026-5502',
            'type' => 'CM',
            'status' => WorkOrderStatus::SUBMITTED,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Work Order Test',
            'description' => 'Desc',
            'created_by' => $this->supervisor->id,
        ]);

        $woResponse = $this->actingAs($this->operator)
            ->put(route('work-orders.update', $wo), [
                'correction_reason' => 'Operator trying to edit WO',
                'title' => 'Tampered WO',
                'description' => 'Tampered',
                'priority' => 'urgent',
                'status' => 'in_progress',
            ]);

        $woResponse->assertForbidden();
    }

    public function test_technician_cannot_modify_another_technicians_record_without_permission(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00104',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technicianA->id,
            'title' => 'Assigned to Tech A',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Field repair work',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'diagnosis' => 'Diagnosis by Technician A',
        ]);

        // Technician B tries to update technical details of Technician A's ticket
        $response = $this->actingAs($this->technicianB)
            ->post(route('technician-tickets.technical-details', $ticket), [
                'diagnosis' => 'Technician B overwriting diagnosis',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $ticket->refresh();
        $this->assertSame('Diagnosis by Technician A', $ticket->diagnosis);

        // However, assigned Technician A CAN update their own assigned ticket
        $techAResponse = $this->actingAs($this->technicianA)
            ->post(route('technician-tickets.technical-details', $ticket), [
                'diagnosis' => 'Legitimate update by assigned Technician A',
                'action_taken' => 'Cleaned sensor lens',
            ]);

        $techAResponse->assertRedirect();
        $ticket->refresh();
        $this->assertSame('Legitimate update by assigned Technician A', $ticket->diagnosis);
    }

    public function test_soft_delete_preserves_audit_history_and_events(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00105',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Ticket To Delete',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => 'Test delete history preservation',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        TicketEvent::create([
            'ticket_id' => $ticket->id,
            'actor_id' => $this->operator->id,
            'event_type' => 'created',
            'notes' => 'Ticket initial submission',
        ]);

        $this->assertSame(1, TicketEvent::where('ticket_id', $ticket->id)->count());

        $response = $this->actingAs($this->supervisor)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Equipment decommissioned before repair needed',
            ]);

        $response->assertRedirect(route('technician-tickets.index'));
        $this->assertSoftDeleted('technician_tickets', ['id' => $ticket->id]);

        // Verify audit events were NOT deleted and a 'deleted' event was appended
        $events = TicketEvent::where('ticket_id', $ticket->id)->get();
        $this->assertCount(2, $events);
        $this->assertTrue($events->contains('event_type', 'created'));
        $this->assertTrue($events->contains('event_type', 'deleted'));
    }

    public function test_ticket_with_active_linked_work_order_cannot_be_deleted(): void
    {
        $wo = WorkOrder::create([
            'wo_number' => 'WO-2026-5503',
            'type' => 'CM',
            'status' => WorkOrderStatus::IN_PROGRESS,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Active Linked WO',
            'description' => 'Under active technician execution',
            'created_by' => $this->supervisor->id,
        ]);

        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00106',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'work_order_id' => $wo->id,
            'title' => 'Ticket with Active WO',
            'category' => 'camera',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Linked',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
        ]);

        $response = $this->actingAs($this->supervisor)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Attempting deletion while WO is active',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('technician_tickets', ['id' => $ticket->id]);
    }

    public function test_spare_parts_correction_generates_consistent_inventory_synchronization(): void
    {
        // Initial stock in usable warehouse is 10
        $balance = StockBalance::where('warehouse_id', $this->warehouse->id)
            ->where('item_id', $this->item->id)
            ->firstOrFail();
        $this->assertEquals(10.0, (float) $balance->quantity);

        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00107',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technicianA->id,
            'title' => 'Sparepart Test Ticket',
            'category' => 'network',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => 'Replacing connectors',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
        ]);

        // 1. Initial usage: 2 units issued from inventory
        $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Technician recorded 2 RJ45 connectors used',
                'title' => $ticket->title,
                'category' => $ticket->category,
                'priority' => 'medium',
                'status' => 'in_progress',
                'description' => $ticket->description,
                'spare_parts_used' => '2x RJ45 Connectors',
                'spare_parts_items' => [
                    [
                        'item_id' => $this->item->id,
                        'quantity' => 2,
                        'warehouse_id' => $this->warehouse->id,
                    ],
                ],
            ]);

        $balance->refresh();
        $this->assertEquals(8.0, (float) $balance->quantity);

        $this->assertDatabaseHas('inventory_ledgers', [
            'reference_type' => TechnicianTicket::class,
            'reference_id' => $ticket->id,
            'movement_type' => InventoryMovementType::ISSUE->value,
            'quantity' => 2,
            'balance_after' => 8,
        ]);

        // 2. Supervisor corrects usage: actual usage was 5 units (3 additional units issued)
        $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Supervisor physical verification: actually 5 connectors used',
                'title' => $ticket->title,
                'category' => $ticket->category,
                'priority' => 'medium',
                'status' => 'in_progress',
                'description' => $ticket->description,
                'spare_parts_used' => '5x RJ45 Connectors',
                'spare_parts_items' => [
                    [
                        'item_id' => $this->item->id,
                        'quantity' => 5,
                        'warehouse_id' => $this->warehouse->id,
                    ],
                ],
            ]);

        $balance->refresh();
        $this->assertEquals(5.0, (float) $balance->quantity);

        $this->assertDatabaseHas('inventory_ledgers', [
            'reference_type' => TechnicianTicket::class,
            'reference_id' => $ticket->id,
            'movement_type' => InventoryMovementType::ISSUE->value,
            'quantity' => 3,
            'balance_after' => 5,
        ]);

        // 3. Supervisor corrects usage down to 1 unit (4 units returned to warehouse)
        $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Supervisor audit: 4 connectors were returned to box unused',
                'title' => $ticket->title,
                'category' => $ticket->category,
                'priority' => 'medium',
                'status' => 'in_progress',
                'description' => $ticket->description,
                'spare_parts_used' => '1x RJ45 Connector',
                'spare_parts_items' => [
                    [
                        'item_id' => $this->item->id,
                        'quantity' => 1,
                        'warehouse_id' => $this->warehouse->id,
                    ],
                ],
            ]);

        $balance->refresh();
        $this->assertEquals(9.0, (float) $balance->quantity);

        $this->assertDatabaseHas('inventory_ledgers', [
            'reference_type' => TechnicianTicket::class,
            'reference_id' => $ticket->id,
            'movement_type' => InventoryMovementType::RETURN->value,
            'quantity' => 4,
            'balance_after' => 9,
        ]);

        // 4. Soft-delete the ticket: the net 1 unit still issued is reversed automatically
        $this->actingAs($this->supervisor)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Cancelled job; returning all parts',
            ]);

        $balance->refresh();
        $this->assertEquals(10.0, (float) $balance->quantity); // Full inventory restored!

        $this->assertDatabaseHas('inventory_ledgers', [
            'reference_type' => TechnicianTicket::class,
            'reference_id' => $ticket->id,
            'movement_type' => InventoryMovementType::RETURN->value,
            'quantity' => 1,
            'balance_after' => 10,
        ]);
    }
}
