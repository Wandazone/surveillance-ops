<?php

namespace Tests\Feature;

use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketSourceType;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\TechnicianTicket;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorCctvRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_operator_cctv_role_has_expected_operational_permissions(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $expectedPermissions = [
            'dashboard.view',
            'incidents.view',
            'incidents.create',
            'incidents.update',
            'incidents.escalate-to-cm',
            'shift-handovers.view',
            'shift-handovers.create',
            'shift-handovers.submit',
            'shift-handovers.accept',
            'incident-reports.view',
            'incident-reports.generate',
            'shifts.view',
            'work-orders.view',
            'assets.view',
        ];

        foreach ($expectedPermissions as $permission) {
            $this->assertTrue(
                $operator->hasPermissionTo($permission),
                "Operator CCTV is missing expected permission: {$permission}"
            );
        }
    }

    public function test_operator_cctv_does_not_have_administrative_or_kanban_permissions(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $forbiddenPermissions = [
            'kanban.view',
            'replacement.approve',
            'damages.scrap',
            'adjustments.create',
            'adjustments.approve',
            'users.manage',
            'stock-in.post',
            'stock-out.post',
            'shifts.manage',
        ];

        foreach ($forbiddenPermissions as $permission) {
            $this->assertFalse(
                $operator->hasPermissionTo($permission),
                "Operator CCTV unexpectedly has forbidden permission: {$permission}"
            );
        }
    }

    public function test_operator_cctv_can_access_dashboard(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_operator_cctv_can_access_incident_summary_and_records(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->actingAs($operator)
            ->get(route('incidents.summary'))
            ->assertOk()
            ->assertSee('Incident Dashboard &amp; Summary', false)
            ->assertSee('Incident Records')
            ->assertSee('Incident Reports');

        $this->actingAs($operator)
            ->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('Surveillance Incident Records')
            ->assertSee('Create Incident Log');
    }

    public function test_operator_cctv_can_access_cm_ticket_submenus(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $this->actingAs($operator)
            ->get(route('technician-tickets.create'))
            ->assertOk()
            ->assertSee('Create Corrective Maintenance Ticket');

        $this->actingAs($operator)
            ->get(route('technician-tickets.index', ['queue' => 'my_reported']))
            ->assertOk()
            ->assertSee('My Reported');
    }

    public function test_operator_can_submit_ticket_and_view_in_my_reported_queue(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $response = $this->actingAs($operator)
            ->post(route('technician-tickets.store'), [
                'title' => 'Monitor 03 No Signal in Control Room',
                'category' => 'monitor',
                'priority' => 'high',
                'description' => 'Display monitor 3 went blank during morning shift monitoring.',
            ]);

        $response->assertRedirect(route('technician-tickets.index', ['queue' => 'my_reported']));

        $ticket = TechnicianTicket::where('title', 'Monitor 03 No Signal in Control Room')->firstOrFail();

        $this->actingAs($operator)
            ->get(route('technician-tickets.index', ['queue' => 'my_reported']))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Monitor 03 No Signal in Control Room')
            ->assertSee('High')
            ->assertSee('Open / Waiting');
    }

    public function test_my_reported_tickets_displays_linked_cm_work_order(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $workOrder = WorkOrder::create([
            'wo_number' => 'WO-2026-9901',
            'type' => 'CM',
            'status' => WorkOrderStatus::IN_PROGRESS,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'PTZ Camera 05 Fix',
            'description' => 'Field repair for camera',
            'created_by' => $operator->id,
        ]);

        $ticket = TechnicianTicket::create([
            'ticket_number' => 'CM-2026-00099',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $operator->id,
            'title' => 'PTZ Camera 05 Pan Motor Failure',
            'category' => 'camera',
            'description' => 'Pan motor does not respond to PTZ controls.',
            'status' => TechnicianTicketStatus::OPEN,
            'priority' => TechnicianTicketPriority::CRITICAL,
            'work_order_id' => $workOrder->id,
        ]);

        $this->actingAs($operator)
            ->get(route('technician-tickets.index', ['queue' => 'my_reported']))
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('WO: WO-2026-9901')
            ->assertSee('Critical');
    }

    public function test_operator_cctv_sidebar_shows_incident_log_and_cm_ticket_without_work_orders(): void
    {
        $operator = User::factory()->create();
        $operator->assignRole('Operator CCTV');

        $response = $this->actingAs($operator)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Incident Log')
            ->assertSee('CM Ticket')
            ->assertSee('Incident Summary')
            ->assertSee('Incident Records')
            ->assertSee('My Reported Tickets')
            ->assertDontSee('>Work Orders<', false)
            ->assertDontSee('>Replacements<', false);
    }
}
