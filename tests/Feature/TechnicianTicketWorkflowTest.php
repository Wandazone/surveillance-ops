<?php

namespace Tests\Feature;

use App\Enums\AssetStatus;
use App\Enums\EquipmentType;
use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Enums\TicketSourceType;
use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\Shift;
use App\Models\TechnicianTicket;
use App\Models\User;
use App\Services\OperatorReadinessService;
use App\Services\TechnicianTicketService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TechnicianTicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $technician;

    protected User $technician2;

    protected User $engineer;

    protected Location $location;

    protected Shift $shift;

    protected Asset $asset;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create(['name' => 'Operator Maya']);
        $this->operator->assignRole('Operator CCTV');

        $this->technician = User::factory()->create(['name' => 'Technician Budi']);
        $this->technician->assignRole('Technician');

        $this->technician2 = User::factory()->create(['name' => 'Technician Joko']);
        $this->technician2->assignRole('Technician');

        $this->engineer = User::factory()->create(['name' => 'SRV Engineer Rudi']);
        $this->engineer->assignRole('SRV Engineer');

        $this->location = Location::create([
            'name' => 'Main Gate Surveillance Station',
            'code' => 'MG-01',
            'is_active' => true,
        ]);

        $this->shift = Shift::first();

        $this->asset = Asset::create([
            'asset_tag' => 'CAM-MG-001',
            'name' => 'Hikvision 4K PTZ Camera',
            'equipment_type' => EquipmentType::CAMERA,
            'location_id' => $this->location->id,
            'status' => AssetStatus::OPERATIONAL,
        ]);
    }

    public function test_operator_can_create_ticket_from_complaint(): void
    {
        $response = $this->actingAs($this->operator)
            ->post(route('technician-tickets.store'), [
                'title' => 'Main Gate PTZ Camera Feed Black Screen',
                'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
                'priority' => TechnicianTicketPriority::HIGH->value,
                'description' => 'Camera video feed shows continuous black screen since 10:15 AM. Network link OK.',
                'location_id' => $this->location->id,
                'asset_id' => $this->asset->id,
                'impact' => 'high',
                'operational_notes' => 'Guard notified for manual log until camera is restored.',
            ]);

        $response->assertRedirect();

        $ticket = TechnicianTicket::where('title', 'Main Gate PTZ Camera Feed Black Screen')->first();
        $this->assertNotNull($ticket);
        $this->assertMatchesRegularExpression('/^CM-\d{4}-\d{5}$/', $ticket->ticket_number);
        $this->assertEquals(TicketSourceType::OPERATOR_COMPLAINT, $ticket->source_type);
        $this->assertEquals(TechnicianTicketStatus::OPEN, $ticket->status);
        $this->assertEquals($this->operator->id, $ticket->reporter_id);
        $this->assertNull($ticket->assigned_to);

        // Audit trail event recorded
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->operator->id,
            'event_type' => 'created',
            'to_status' => TechnicianTicketStatus::OPEN->value,
        ]);
    }

    public function test_create_cm_ticket_form_renders_zones_and_subzone_input_and_stores_values(): void
    {
        $this->actingAs($this->operator)
            ->get(route('technician-tickets.create'))
            ->assertOk()
            ->assertSee('Zone')
            ->assertSee('Subzone')
            ->assertSee('BIP Traffic')
            ->assertSee('Premises Area')
            ->assertSee('Common Facilities')
            ->assertSee('Resident Area')
            ->assertSee('Dormitory Area')
            ->assertDontSee('Affected Asset / Equipment')
            ->assertDontSee('Location Area');

        $response = $this->actingAs($this->operator)
            ->post(route('technician-tickets.store'), [
                'title' => 'Dormitory Block B Camera Offline',
                'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
                'priority' => TechnicianTicketPriority::MEDIUM->value,
                'zone' => 'Dormitory Area',
                'subzone' => 'Block B - North Wing',
                'location_id' => $this->location->id,
                'description' => 'Camera feed offline at Block B North Wing corridor.',
            ]);

        $response->assertRedirect();

        $ticket = TechnicianTicket::where('title', 'Dormitory Block B Camera Offline')->firstOrFail();
        $this->assertSame('Dormitory Area', $ticket->zone);
        $this->assertSame('Block B - North Wing', $ticket->subzone);

        $this->actingAs($this->operator)
            ->get(route('technician-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Dormitory Area')
            ->assertSee('Block B - North Wing');
    }

    public function test_abnormal_shift_checklist_creates_ticket_and_normal_does_not(): void
    {
        $readinessService = app(OperatorReadinessService::class);

        // 1. Normal checklist - should NOT create ticket
        $normalData = [
            'shift_id' => $this->shift->id,
            'shift_date' => '2026-10-28',
            'location_id' => $this->location->id,
            'notes' => 'All systems running optimal at shift start.',
            'items' => [
                ReadinessCheckItem::CAMERA_VIEWS->value => [
                    'status' => ReadinessItemStatus::NORMAL->value,
                ],
            ],
        ];

        $normalCheck = $readinessService->recordCheck($normalData, $this->operator);
        $this->assertEquals(0, TechnicianTicket::where('readiness_check_id', $normalCheck->id)->count());

        // 2. Abnormal checklist - MUST create ticket
        $abnormalData = [
            'shift_id' => $this->shift->id,
            'shift_date' => '2026-10-28',
            'location_id' => $this->location->id,
            'notes' => 'Camera feed loss detected.',
            'items' => [
                ReadinessCheckItem::CAMERA_VIEWS->value => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'CAM-04 feed lost on main wall',
                    'action_taken' => 'Reported to technical lead',
                ],
            ],
        ];

        $abnormalCheck = $readinessService->recordCheck($abnormalData, $this->operator);

        $cmTicket = TechnicianTicket::where('readiness_check_id', $abnormalCheck->id)->first();
        $this->assertNotNull($cmTicket);
        $this->assertEquals(TicketSourceType::SHIFT_CHECKLIST, $cmTicket->source_type);
        $this->assertEquals(TechnicianTicketStatus::OPEN, $cmTicket->status);
        $this->assertEquals($this->operator->id, $cmTicket->reporter_id);
        $this->assertStringContainsString('Camera', $cmTicket->description);
    }

    public function test_checklist_deduplication_prevents_duplicate_active_tickets(): void
    {
        $readinessService = app(OperatorReadinessService::class);

        // First abnormal check creates initial ticket
        $data1 = [
            'shift_id' => $this->shift->id,
            'shift_date' => '2026-10-28',
            'location_id' => $this->location->id,
            'items' => [
                ReadinessCheckItem::MONITORS->value => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Monitor 02 power supply dead',
                    'action_taken' => 'Power cable checked',
                ],
            ],
        ];

        $check1 = $readinessService->recordCheck($data1, $this->operator);
        $initialCount = TechnicianTicket::count();
        $this->assertEquals(1, $initialCount);

        // Next shift operator runs checklist with same issue before ticket is resolved
        $data2 = [
            'shift_id' => $this->shift->id,
            'shift_date' => '2026-10-28',
            'location_id' => $this->location->id,
            'items' => [
                ReadinessCheckItem::MONITORS->value => [
                    'status' => ReadinessItemStatus::PROBLEM->value,
                    'issue_details' => 'Still dead on morning shift',
                    'action_taken' => 'Handed over in logbook',
                ],
            ],
        ];

        $check2 = $readinessService->recordCheck($data2, $this->operator);

        // No new ticket created, count remains 1
        $this->assertEquals($initialCount, TechnicianTicket::count());

        // Event history recorded linking to existing ticket
        $ticket = TechnicianTicket::first();
        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'event_type' => 'checklist_linked',
        ]);
    }

    public function test_technician_can_start_work_and_transition_to_in_progress(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00001',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Monitor 03 Display Flickering',
            'category' => 'Monitor / Display Issue',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => 'Monitor 3 flickers periodically.',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        $response = $this->actingAs($this->technician)
            ->post(route('technician-tickets.start', $ticket));

        $response->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::IN_PROGRESS, $ticket->status);
        $this->assertEquals($this->technician->id, $ticket->assigned_to);
        $this->assertNotNull($ticket->started_at);

        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->technician->id,
            'event_type' => 'started',
            'from_status' => TechnicianTicketStatus::OPEN->value,
            'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
        ]);
    }

    public function test_technician_can_mark_ticket_as_pending_with_required_reason(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00002',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technician->id,
            'title' => 'Core Switch Port Blown',
            'category' => 'Network / Switch / Connectivity Issue',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Port 24 power surge blew circuit.',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'started_at' => now(),
        ]);

        // 1. Validation failure: Other reason without description
        $badResponse = $this->actingAs($this->technician)
            ->post(route('technician-tickets.pending', $ticket), [
                'pending_reason' => TicketPendingReason::OTHER->value,
                'pending_description' => '', // missing description
            ]);
        $badResponse->assertSessionHasErrors('pending_description');

        // 2. Success: Waiting for Spare Part with valid data
        $goodResponse = $this->actingAs($this->technician)
            ->post(route('technician-tickets.pending', $ticket), [
                'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART->value,
                'pending_description' => 'Awaiting delivery of Cisco Catalyst 2960 switch from central warehouse.',
                'required_follow_up_action' => 'Procurement follow-up by shift lead',
                'expected_follow_up_date' => '2026-10-30',
            ]);

        $goodResponse->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::PENDING, $ticket->status);
        $this->assertEquals(TicketPendingReason::WAITING_FOR_SPARE_PART, $ticket->pending_reason);
        $this->assertEquals($this->technician->id, $ticket->pending_by);
        $this->assertNotNull($ticket->pending_at);
        $this->assertEquals('2026-10-30', $ticket->expected_follow_up_date->format('Y-m-d'));

        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->technician->id,
            'event_type' => 'pending',
            'from_status' => TechnicianTicketStatus::IN_PROGRESS->value,
            'to_status' => TechnicianTicketStatus::PENDING->value,
        ]);
    }

    public function test_technician_can_resume_work_from_pending_to_in_progress(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00003',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technician->id,
            'title' => 'Camera Power Outage',
            'category' => 'Hardware / Power / Adapter Malfunction',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => '12V Adapter failed.',
            'status' => TechnicianTicketStatus::PENDING,
            'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART,
            'pending_by' => $this->technician->id,
            'pending_at' => now()->subDay(),
        ]);

        $response = $this->actingAs($this->technician)
            ->post(route('technician-tickets.resume', $ticket), [
                'notes' => 'New 12V 2A adapter arrived. Resuming replacement.',
            ]);

        $response->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::IN_PROGRESS, $ticket->status);

        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->technician->id,
            'event_type' => 'resumed',
            'from_status' => TechnicianTicketStatus::PENDING->value,
            'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
        ]);
    }

    public function test_technician_can_close_ticket_with_required_fields(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00004',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technician->id,
            'title' => 'PTZ Motor Jammed',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Camera does not respond to pan/tilt commands.',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'started_at' => now()->subHours(2),
        ]);

        // 1. Rejects if mandatory diagnosis or action_taken is missing
        $badResponse = $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => '', // missing
                'action_taken' => '', // missing
            ]);
        $badResponse->assertSessionHasErrors(['diagnosis', 'action_taken']);

        // 2. Successfully closes ticket
        $goodResponse = $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Mechanical gear obstruction caused by dust ingress in dome enclosure.',
                'action_taken' => 'Disassembled dome, cleaned gears with solvent, lubricated gear assembly, verified PTZ sweep.',
                'root_cause' => 'Degraded dome gasket seal allowed fine dust ingress.',
                'spare_parts_text' => 'Gasket Seal Type-B, Lubricant',
                'recommendations' => 'Inspect enclosure seal on next quarterly PM.',
                'evidence_after_url' => 'https://surveillance.internal/evidences/after-ptz-04.jpg',
            ]);

        $goodResponse->assertRedirect();

        $ticket->refresh();
        // Technician submission transitions to RESOLVED (Awaiting Engineer Verification)
        $this->assertEquals(TechnicianTicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
        $this->assertEquals('Degraded dome gasket seal allowed fine dust ingress.', $ticket->root_cause);
        $this->assertContains('Gasket Seal Type-B', $ticket->spare_parts_used);

        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->technician->id,
            'event_type' => 'resolved',
            'to_status' => TechnicianTicketStatus::RESOLVED->value,
        ]);

        // Surveillance Engineer verifies and officially closes the ticket
        $verifyResponse = $this->actingAs($this->engineer)
            ->post(route('technician-tickets.verify', $ticket), [
                'verification_notes' => 'Pembersihan dan seal gasket telah diperiksa dan disetujui.',
            ]);
        $verifyResponse->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::CLOSED, $ticket->status);
        $this->assertEquals($this->engineer->id, $ticket->closed_by);
        $this->assertNotNull($ticket->closed_at);

        $this->assertDatabaseHas('ticket_events', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->engineer->id,
            'event_type' => 'verified',
            'to_status' => TechnicianTicketStatus::CLOSED->value,
        ]);
    }

    public function test_operator_cannot_execute_start_pending_close_or_delete_ticket(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00005',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Unauthorized Access Attempt Defect',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Test permissions barrier.',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        // 1. Operator cannot start work
        $this->actingAs($this->operator)
            ->post(route('technician-tickets.start', $ticket))
            ->assertForbidden();

        // 2. Operator cannot mark pending
        $this->actingAs($this->operator)
            ->post(route('technician-tickets.pending', $ticket), [
                'pending_reason' => TicketPendingReason::OTHER->value,
                'pending_description' => 'Unauthorized test',
            ])
            ->assertForbidden();

        // 3. Operator cannot close ticket
        $this->actingAs($this->operator)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Test diagnosis',
                'action_taken' => 'Test action',
            ])
            ->assertForbidden();

        // 4. Operator cannot soft delete ticket
        $this->actingAs($this->operator)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Operator deletion attempt',
            ])
            ->assertForbidden();
    }

    public function test_surveillance_engineer_full_authorization_reassign_and_reopen(): void
    {
        // 1. Reassign test
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00006',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technician->id,
            'title' => 'Server Overheating',
            'category' => 'Server / Storage / System Malfunction',
            'priority' => TechnicianTicketPriority::CRITICAL,
            'description' => 'Server room AC failed.',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'started_at' => now(),
        ]);

        $this->actingAs($this->engineer)
            ->post(route('technician-tickets.assign', $ticket), [
                'assigned_to' => $this->technician2->id,
                'notes' => 'Reassigned to Tech Joko for emergency night response',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertEquals($this->technician2->id, $ticket->assigned_to);

        // 2. Reopen test
        $closedTicket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00007',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'assigned_to' => $this->technician->id,
            'title' => 'Camera Focus Blur',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => 'Lens unfocused after rainstorm.',
            'status' => TechnicianTicketStatus::CLOSED,
            'diagnosis' => 'Lens adjusted manually',
            'action_taken' => 'Focus ring tightened',
            'closed_by' => $this->technician->id,
            'closed_at' => now()->subHours(1),
        ]);

        // Technician cannot reopen closed ticket
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.reopen', $closedTicket), [
                'reopen_reason' => 'Technician trying to reopen',
            ])
            ->assertForbidden();

        // Surveillance Engineer reopens ticket with reason
        $this->actingAs($this->engineer)
            ->post(route('technician-tickets.reopen', $closedTicket), [
                'reopen_reason' => 'Blur recurred during night infrared check. Further optical inspection needed.',
            ])
            ->assertRedirect();

        $closedTicket->refresh();
        $this->assertEquals(TechnicianTicketStatus::IN_PROGRESS, $closedTicket->status);
        $this->assertEquals($this->engineer->id, $closedTicket->reopened_by);
        $this->assertNotNull($closedTicket->reopened_at);
        $this->assertStringContainsString('Blur recurred', $closedTicket->reopen_reason);
    }

    public function test_only_surveillance_engineer_can_soft_delete_and_restore_ticket(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00008',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Duplicate Ticket Accidental Entry',
            'category' => 'Other Technical Defect',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Accidental duplicate entry by operator.',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        // 1. Technician cannot delete
        $this->actingAs($this->technician)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Tech attempt',
            ])
            ->assertForbidden();

        // 2. Engineer soft deletes with mandatory reason
        $this->actingAs($this->engineer)
            ->delete(route('technician-tickets.destroy', $ticket), [
                'delete_reason' => 'Duplicate of ticket CM-2026-00001, confirmed with operator.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertTrue($ticket->trashed());
        $this->assertEquals($this->engineer->id, $ticket->deleted_by);
        $this->assertEquals('Duplicate of ticket CM-2026-00001, confirmed with operator.', $ticket->delete_reason);

        // 3. Excluded from default active query
        $activeTickets = app(TechnicianTicketService::class)->getPaginated([], 15);
        $this->assertFalse($activeTickets->pluck('id')->contains($ticket->id));

        // 4. Included in deleted_only queue
        $deletedTickets = app(TechnicianTicketService::class)->getPaginated(['deleted_only' => true], 15);
        $this->assertTrue($deletedTickets->pluck('id')->contains($ticket->id));

        // 5. Restore ticket by engineer
        $this->actingAs($this->engineer)
            ->post(route('technician-tickets.restore', $ticket->id))
            ->assertRedirect();

        $ticket->refresh();
        $this->assertFalse($ticket->trashed());
        $this->assertNull($ticket->deleted_by);
        $this->assertNull($ticket->delete_reason);
    }

    public function test_kpi_and_reporting_calculates_correct_operational_metrics(): void
    {
        $service = app(TechnicianTicketService::class);

        // Create tickets with different statuses
        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00010',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Open Ticket 1',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Open test',
            'status' => TechnicianTicketStatus::OPEN,
        ]);

        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00011',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Pending Ticket 1',
            'category' => 'Hardware / Power / Adapter Malfunction',
            'priority' => TechnicianTicketPriority::MEDIUM,
            'description' => 'Pending test',
            'status' => TechnicianTicketStatus::PENDING,
            'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART,
            'pending_by' => $this->technician->id,
            'pending_at' => now(),
        ]);

        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00012',
            'source_type' => TicketSourceType::SHIFT_CHECKLIST,
            'reporter_id' => $this->operator->id,
            'title' => 'Closed Ticket 1',
            'category' => 'Monitor / Display Issue',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Closed test',
            'status' => TechnicianTicketStatus::CLOSED,
            'diagnosis' => 'Power cable was loose',
            'action_taken' => 'Secured power cable clamp',
            'closed_by' => $this->technician->id,
            'closed_at' => now(),
        ]);

        // Soft-deleted ticket - must NOT be included in active statistics
        $deleted = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00013',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Deleted Ticket',
            'category' => 'Other Technical Defect',
            'priority' => TechnicianTicketPriority::LOW,
            'description' => 'Deleted',
            'status' => TechnicianTicketStatus::OPEN,
        ]);
        $service->softDeleteTicket($deleted, 'Exclusion test', $this->engineer);

        $stats = $service->getStatistics();

        $this->assertEquals(3, $stats['total']);
        $this->assertEquals(2, $stats['total_active'], 'Total active must exclude closed tickets');
        $this->assertEquals(1, $stats['open']);
        $this->assertEquals(1, $stats['pending']);
        $this->assertEquals(1, $stats['closed']);
        $this->assertEquals(1, $stats['deleted']);
        $this->assertArrayHasKey('by_source', $stats);
        $this->assertArrayHasKey('by_priority', $stats);
        $this->assertArrayHasKey('by_pending_reason', $stats);
    }

    public function test_technician_can_access_ticket_show_page_in_all_lifecycle_statuses(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-99901',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Test Access Ticket',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Testing technician access',
            'status' => TechnicianTicketStatus::OPEN,
            'assigned_to' => $this->technician->id,
            'location_id' => $this->location->id,
            'asset_id' => $this->asset->id,
        ]);

        // 1. OPEN status
        $response = $this->actingAs($this->technician)->get(route('technician-tickets.show', $ticket));
        $response->assertOk();
        $response->assertSee('Start Work');

        // 2. IN_PROGRESS status (must render update-technical and pending forms cleanly without route errors)
        $ticket->update(['status' => TechnicianTicketStatus::IN_PROGRESS, 'started_at' => now()]);
        $response = $this->actingAs($this->technician)->get(route('technician-tickets.show', $ticket));
        $response->assertOk();
        $response->assertSee('Save Progress');
        $response->assertSee('Close Ticket');

        // 3. PENDING status
        $ticket->update([
            'status' => TechnicianTicketStatus::PENDING,
            'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART,
        ]);
        $response = $this->actingAs($this->technician)->get(route('technician-tickets.show', $ticket));
        $response->assertOk();
        $response->assertSee('Resume Work');

        // 4. CLOSED status
        $ticket->update([
            'status' => TechnicianTicketStatus::CLOSED,
            'diagnosis' => 'Lens replaced',
            'action_taken' => 'Calibrated PTZ zoom',
            'closed_by' => $this->technician->id,
            'closed_at' => now(),
        ]);
        $response = $this->actingAs($this->technician)->get(route('technician-tickets.show', $ticket));
        $response->assertOk();
        $response->assertSee('Lens replaced');
        $response->assertSee('Calibrated PTZ zoom');
    }

    public function test_technician_and_operator_can_upload_evidence_photos(): void
    {
        Storage::fake('public');

        $beforePhoto = UploadedFile::fake()->image('defect-before.jpg', 800, 600);

        $response = $this->actingAs($this->operator)
            ->post(route('technician-tickets.store'), [
                'title' => 'Camera Blur Photo Test',
                'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
                'priority' => TechnicianTicketPriority::MEDIUM->value,
                'description' => 'Camera feed is blurry.',
                'location_id' => $this->location->id,
                'asset_id' => $this->asset->id,
                'evidence_before_photo' => $beforePhoto,
            ]);

        $response->assertRedirect();

        $ticket = TechnicianTicket::where('title', 'Camera Blur Photo Test')->firstOrFail();
        $this->assertNotNull($ticket->evidence_before_url);
        $this->assertStringStartsWith('/storage/evidence/tickets/', $ticket->evidence_before_url);

        // Start work as technician
        $this->actingAs($this->technician)->post(route('technician-tickets.start', $ticket));

        // Close ticket with uploaded after photo
        $afterPhoto = UploadedFile::fake()->image('repair-after.png', 800, 600);

        $closeResponse = $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Dirty dome cover',
                'action_taken' => 'Cleaned dome cover with microfiber cloth',
                'root_cause' => 'Dust accumulation',
                'evidence_after_photo' => $afterPhoto,
            ]);

        $closeResponse->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->evidence_after_url);
        $this->assertStringStartsWith('/storage/evidence/tickets/', $ticket->evidence_after_url);

        // Surveillance Engineer verifies and officially closes the ticket
        $verifyResponse = $this->actingAs($this->engineer)
            ->post(route('technician-tickets.verify', $ticket), [
                'verification_notes' => 'All verified and good',
            ]);
        $verifyResponse->assertRedirect();

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::CLOSED, $ticket->status);
    }

    public function test_closed_cm_tickets_are_excluded_from_total_active_metric(): void
    {
        TechnicianTicket::query()->forceDelete();

        // Create 2 closed tickets
        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-88001',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Closed Camera 1',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Closed Defect 1',
            'status' => TechnicianTicketStatus::CLOSED,
            'assigned_to' => $this->technician->id,
            'location_id' => $this->location->id,
            'closed_at' => now(),
        ]);

        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-88002',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Closed Camera 2',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Closed Defect 2',
            'status' => TechnicianTicketStatus::CLOSED,
            'assigned_to' => $this->technician->id,
            'location_id' => $this->location->id,
            'closed_at' => now(),
        ]);

        $service = app(TechnicianTicketService::class);
        $stats = $service->getStatistics();

        // Total records = 2, Closed = 2, Total Active must be 0
        $this->assertEquals(2, $stats['total']);
        $this->assertEquals(2, $stats['closed']);
        $this->assertEquals(0, $stats['total_active']);

        // Technician visiting index sees Total Active 0 and Closed 2 in view
        $response = $this->actingAs($this->technician)->get(route('technician-tickets.index'));
        $response->assertOk();
        $response->assertViewHas('statistics', function (array $viewStats) {
            return $viewStats['total_active'] === 0 && $viewStats['closed'] === 2;
        });

        // Filtering by status=closed should show both closed tickets even for technician
        $closedListResponse = $this->actingAs($this->technician)->get(route('technician-tickets.index', ['status' => 'closed', 'all' => 1]));
        $closedListResponse->assertOk();
        $closedListResponse->assertSee('CM-2026-88001');
        $closedListResponse->assertSee('CM-2026-88002');
    }

    public function test_cm_ticket_surveillance_engineer_verification_and_hybrid_spare_parts_workflow(): void
    {
        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-77001',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $this->operator->id,
            'title' => 'Test Hybrid Spare Parts and Verification',
            'category' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'priority' => TechnicianTicketPriority::HIGH,
            'description' => 'Camera offline on Gate 2',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'assigned_to' => $this->technician->id,
            'location_id' => $this->location->id,
        ]);

        $item = Item::create([
            'name' => 'Hikvision Bullet Camera 4MP',
            'sku' => 'CAM-HIK-4MP',
            'is_active' => true,
        ]);

        // 1. Technician completes repair with Hybrid Spare Parts (Option B)
        $response = $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Water ingress in camera housing',
                'action_taken' => 'Replaced camera unit and re-terminated RJ45',
                'root_cause' => 'Gasket degradation',
                'spare_parts_items' => [
                    [
                        'item_id' => $item->id,
                        'name' => $item->name,
                        'quantity' => 1,
                        'unit' => 'unit',
                    ],
                    [
                        'item_id' => null,
                        'name' => 'Konektor RJ45 Cat6',
                        'quantity' => 2,
                        'unit' => 'pcs',
                    ],
                ],
            ]);

        $response->assertRedirect();

        $ticket->refresh();
        // Status must be RESOLVED (Awaiting Verification), not immediately closed
        $this->assertEquals(TechnicianTicketStatus::RESOLVED, $ticket->status);
        $this->assertCount(2, $ticket->spare_parts_used);
        $this->assertEquals('Hikvision Bullet Camera 4MP', $ticket->spare_parts_used[0]['name']);
        $this->assertEquals('Konektor RJ45 Cat6', $ticket->spare_parts_used[1]['name']);

        // 2. Surveillance Engineer requests revision
        $revisionResponse = $this->actingAs($this->engineer)
            ->post(route('technician-tickets.request-revision', $ticket), [
                'revision_reason' => 'Mohon cek fokus lensa dan tambahkan silikon seal pada junction box',
            ]);

        $revisionResponse->assertRedirect();
        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::IN_PROGRESS, $ticket->status);

        // 3. Technician re-submits work
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Water ingress in camera housing',
                'action_taken' => 'Replaced camera, sealed junction box, focused lens',
                'root_cause' => 'Gasket degradation',
                'spare_parts_items' => [
                    [
                        'item_id' => $item->id,
                        'name' => $item->name,
                        'quantity' => 1,
                        'unit' => 'unit',
                    ],
                    [
                        'item_id' => null,
                        'name' => 'Konektor RJ45 Cat6',
                        'quantity' => 2,
                        'unit' => 'pcs',
                    ],
                ],
            ]);

        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::RESOLVED, $ticket->status);

        // 4. Surveillance Engineer verifies and officially closes the ticket
        $verifyResponse = $this->actingAs($this->engineer)
            ->post(route('technician-tickets.verify', $ticket), [
                'verification_notes' => 'Fokus sudah bagus, segel rapi, disetujui',
            ]);

        $verifyResponse->assertRedirect();
        $ticket->refresh();
        $this->assertEquals(TechnicianTicketStatus::CLOSED, $ticket->status);
        $this->assertEquals($this->engineer->id, $ticket->closed_by);
        $this->assertNotNull($ticket->closed_at);
    }
}
