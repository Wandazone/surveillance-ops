<?php

namespace Tests\Feature;

use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Enums\TicketSourceType;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\Incident;
use App\Models\IncidentStakeholder;
use App\Models\Location;
use App\Models\Shift;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\TechnicianTicket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class OperationalCommandCenterTest extends TestCase
{
    use RefreshDatabase;

    protected Shift $shift;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftTeamSeeder::class);

        $this->shift = Shift::create([
            'name' => 'Morning Shift',
            'code' => 'SH-MORN',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'name' => 'Perimeter Gate North',
            'code' => 'LOC-PGN',
            'is_active' => true,
        ]);
    }

    public function test_surveillance_engineer_sees_technical_command_center_and_deduplicated_kpis(): void
    {
        $engineer = User::factory()->create(['name' => 'Lead SRV Engineer']);
        $engineer->assignRole('SRV Engineer');

        $technician = User::factory()->create(['name' => 'Field Tech Alpha']);
        $technician->assignRole('Technician');

        $wo = WorkOrder::create([
            'wo_number' => 'WO-2026-5001',
            'type' => 'CM',
            'status' => WorkOrderStatus::IN_PROGRESS,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Core Switch Fiber Uplink Repair',
            'description' => 'Repair fiber uplink at North Gate',
            'location_id' => $this->location->id,
            'created_by' => $engineer->id,
            'assigned_to' => $technician->id,
            'due_date' => Carbon::yesterday(),
        ]);

        // Linked CM Ticket (should be de-duplicated in Open WO & CM KPI)
        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-5001',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $engineer->id,
            'assigned_to' => $technician->id,
            'work_order_id' => $wo->id,
            'title' => 'Linked Fiber Uplink Ticket',
            'category' => 'network',
            'description' => 'Linked to WO-2026-5001',
            'status' => TechnicianTicketStatus::IN_PROGRESS,
            'priority' => TechnicianTicketPriority::HIGH,
        ]);

        // Standalone unassigned CM Ticket
        TechnicianTicket::create([
            'ticket_number' => 'CM-2026-5002',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $engineer->id,
            'title' => 'Unassigned Camera Blur Ticket',
            'category' => 'camera',
            'description' => 'Standalone ticket',
            'status' => TechnicianTicketStatus::OPEN,
            'priority' => TechnicianTicketPriority::MEDIUM,
        ]);

        $response = $this->actingAs($engineer)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Surveillance Engineer — Technical Operations &amp; Ticketing Control', false)
            ->assertSee('Total Work Orders')
            ->assertSee('Open Work Orders')
            ->assertSee('In Progress Work Orders')
            ->assertSee('Open CM Tickets')
            ->assertSee('Unassigned Tickets')
            ->assertSee('Overdue Tickets')
            ->assertSee('Pending Updates')
            ->assertSee('SLA Performance')
            ->assertSee('Technician Workload')
            ->assertSee('Field Tech Alpha')
            ->assertSee('Live Operational Activities')
            ->assertSee('WO-2026-5001')
            ->assertSee('CM-2026-5002');
    }

    public function test_executive_security_sees_security_oversight_and_four_teams_summary(): void
    {
        $exec = User::factory()->create(['name' => 'Executive Security Lead']);
        $exec->assignRole('Executive Security');

        $teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();

        $incident = Incident::create([
            'incident_number' => 'INC-20261102-0001',
            'shift_id' => $this->shift->id,
            'shift_date' => Carbon::today(),
            'location_id' => $this->location->id,
            'reported_by' => $exec->id,
            'operational_team_id' => $teamA->id,
            'incident_type' => IncidentType::SECURITY_BREACH,
            'severity' => IncidentSeverity::CRITICAL,
            'status' => IncidentStatus::INVESTIGATING,
            'title' => 'Perimeter Fence Breach Sector 4',
            'description' => 'Intrusion detected on thermal camera',
            'footage_availability' => FootageAvailability::AVAILABLE,
            'occurred_at' => Carbon::now()->subHour(),
        ]);

        IncidentStakeholder::create([
            'incident_id' => $incident->id,
            'department' => 'BKO',
            'status' => StakeholderStatus::CONTACTED,
            'pic_name' => 'Officer Budi',
            'action_summary' => 'Dispatched patrol unit to Sector 4',
            'escalated_at' => Carbon::now()->subMinutes(30),
        ]);

        $response = $this->actingAs($exec)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Executive Security — Security Operations Oversight')
            ->assertSee('Total Active Incidents')
            ->assertSee('New Incidents')
            ->assertSee('Incidents Under Investigation')
            ->assertSee('Incidents Awaiting Follow-up')
            ->assertSee('Pending Stakeholder Actions')
            ->assertSee('Escalated Incidents')
            ->assertSee('Incident Resolution Statistics')
            ->assertSee('Team Activity Summary (4 Security Teams)')
            ->assertSee('TEAM_A')
            ->assertSee('TEAM_B')
            ->assertSee('TEAM_C')
            ->assertSee('TEAM_D')
            ->assertSee('INC-20261102-0001');
    }

    public function test_operator_sees_control_room_daily_operations_scoped_to_assigned_team(): void
    {
        $teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();

        $operatorA = User::factory()->create(['name' => 'Operator Alpha']);
        $operatorA->assignRole('Operator CCTV');

        ShiftOfficer::create([
            'shift_team_id' => $teamA->id,
            'user_id' => $operatorA->id,
            'employee_code' => 'OPR-A01',
            'name' => 'Operator Alpha',
            'is_active' => true,
        ]);

        $operatorB = User::factory()->create(['name' => 'Operator Bravo']);
        $operatorB->assignRole('Operator CCTV');

        Incident::create([
            'incident_number' => 'INC-TEAMA-001',
            'shift_id' => $this->shift->id,
            'shift_date' => Carbon::today(),
            'location_id' => $this->location->id,
            'reported_by' => $operatorA->id,
            'operational_team_id' => $teamA->id,
            'incident_type' => IncidentType::UNAUTHORIZED_ACCESS,
            'severity' => IncidentSeverity::HIGH,
            'status' => IncidentStatus::OPEN,
            'title' => 'Team A Visitor Gate Tailgating',
            'description' => 'Visitor tailgated at North Gate',
            'footage_availability' => FootageAvailability::PENDING,
            'occurred_at' => Carbon::now(),
        ]);

        Incident::create([
            'incident_number' => 'INC-TEAMB-999',
            'shift_id' => $this->shift->id,
            'shift_date' => Carbon::today(),
            'location_id' => $this->location->id,
            'reported_by' => $operatorB->id,
            'operational_team_id' => $teamB->id,
            'incident_type' => IncidentType::CAMERA_OFFLINE,
            'severity' => IncidentSeverity::LOW,
            'status' => IncidentStatus::OPEN,
            'title' => 'Team B Restricted Incident',
            'description' => 'Assigned exclusively to Team B',
            'footage_availability' => FootageAvailability::UNAVAILABLE,
            'occurred_at' => Carbon::now(),
        ]);

        $response = $this->actingAs($operatorA)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Operator Dashboard — Control Room Daily Operations')
            ->assertSee('Active Incidents')
            ->assertSee('Incidents Reported Today')
            ->assertSee('Pending Incident Follow-up')
            ->assertSee('Shift Handover Status')
            ->assertSee('Visitor Records')
            ->assertSee('CCTV Footage Requests')
            ->assertSee('Pending Footage Requests')
            ->assertSee('My Reported Incidents')
            ->assertSee('Team Operational Activities')
            ->assertSee('INC-TEAMA-001')
            ->assertDontSee('INC-TEAMB-999')
            ->assertDontSee('Surveillance Engineer — Technical Operations');
    }

    public function test_technician_sees_only_assigned_technical_workload_and_timeline(): void
    {
        $tech1 = User::factory()->create(['name' => 'Tech One']);
        $tech1->assignRole('Technician');

        $tech2 = User::factory()->create(['name' => 'Tech Two']);
        $tech2->assignRole('Technician');

        $woTech1 = WorkOrder::create([
            'wo_number' => 'WO-TECH1-101',
            'type' => 'CM',
            'status' => WorkOrderStatus::IN_PROGRESS,
            'priority' => WorkOrderPriority::HIGH,
            'title' => 'Tech 1 Assigned NVR Repair',
            'description' => 'Assigned to Tech 1',
            'created_by' => $tech1->id,
            'assigned_to' => $tech1->id,
            'due_date' => Carbon::today(),
        ]);

        WorkOrderEvent::create([
            'work_order_id' => $woTech1->id,
            'actor_id' => $tech1->id,
            'event_type' => 'work_started',
            'from_status' => 'assigned',
            'to_status' => 'in_progress',
            'notes' => 'Tech 1 started NVR replacement',
        ]);

        $woTech2 = WorkOrder::create([
            'wo_number' => 'WO-TECH2-202',
            'type' => 'CM',
            'status' => WorkOrderStatus::ASSIGNED,
            'priority' => WorkOrderPriority::MEDIUM,
            'title' => 'Tech 2 Secret Switch Task',
            'description' => 'Assigned to Tech 2 only',
            'created_by' => $tech2->id,
            'assigned_to' => $tech2->id,
            'due_date' => Carbon::tomorrow(),
        ]);

        WorkOrderEvent::create([
            'work_order_id' => $woTech2->id,
            'actor_id' => $tech2->id,
            'event_type' => 'assigned',
            'from_status' => 'submitted',
            'to_status' => 'assigned',
            'notes' => 'Tech 2 private assignment event',
        ]);

        TechnicianTicket::create([
            'ticket_number' => 'CM-TECH1-301',
            'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
            'reporter_id' => $tech2->id,
            'assigned_to' => $tech1->id,
            'title' => 'PTZ PoE Injector Pending Spare Part',
            'category' => 'camera',
            'description' => 'Waiting for 60W PoE injector',
            'status' => TechnicianTicketStatus::PENDING,
            'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART,
            'priority' => TechnicianTicketPriority::HIGH,
        ]);

        $response = $this->actingAs($tech1)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Technician Dashboard — Technical Work Execution')
            ->assertSee('My Assigned Work Orders')
            ->assertSee('My Assigned CM Tickets')
            ->assertSee('Tasks Due Today')
            ->assertSee('In Progress Tasks')
            ->assertSee('Pending Tasks')
            ->assertSee('Overdue Tasks')
            ->assertSee('Pending Parts / Equipment')
            ->assertSee('Tasks Awaiting Verification')
            ->assertSee('Recently Completed Work')
            ->assertSee('WO-TECH1-101')
            ->assertSee('CM-TECH1-301')
            ->assertSee('Awaiting Parts / Equipment')
            ->assertSee('Tech 1 started NVR replacement')
            ->assertDontSee('WO-TECH2-202')
            ->assertDontSee('Tech 2 private assignment event');
    }

    public function test_live_data_endpoint_returns_filtered_activities_and_timeline_without_page_reload(): void
    {
        $engineer = User::factory()->create();
        $engineer->assignRole('SRV Engineer');

        $wo = WorkOrder::create([
            'wo_number' => 'WO-LIVE-777',
            'type' => 'CM',
            'status' => WorkOrderStatus::PENDING_APPROVAL,
            'priority' => WorkOrderPriority::URGENT,
            'title' => 'Critical Fiber Cut Awaiting SPV Approval',
            'description' => 'Fiber cut repair awaiting approval',
            'created_by' => $engineer->id,
        ]);

        TicketEvent::create([
            'ticket_id' => TechnicianTicket::create([
                'ticket_number' => 'CM-LIVE-888',
                'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
                'reporter_id' => $engineer->id,
                'title' => 'Dormitory Camera Offline',
                'category' => 'camera',
                'zone' => 'Dormitory Area',
                'description' => 'Camera offline in Dormitory',
                'status' => TechnicianTicketStatus::OPEN,
                'priority' => TechnicianTicketPriority::HIGH,
            ])->id,
            'actor_id' => $engineer->id,
            'event_type' => 'created',
            'from_status' => null,
            'to_status' => 'open',
            'notes' => 'Ticket CM-LIVE-888 created with photo evidence',
            'created_at' => Carbon::now(),
        ]);

        $this->actingAs($engineer)
            ->getJson(route('dashboard.live-data', [
                'classification' => 'pending',
                'module' => 'approval_processes',
            ]))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure([
                'last_updated_iso',
                'last_updated_label',
                'kpis' => [
                    'active_workload',
                    'open_wo_and_cm',
                    'active_incidents',
                    'pending_approvals',
                    'overdue_activities',
                    'sla_compliance',
                    'avg_response_time_minutes',
                    'avg_resolution_time_hours',
                    'pending_aging_hours',
                    'completed_trend',
                ],
                'classification_counts' => [
                    'all',
                    'active',
                    'pending',
                    'requires_attention',
                    'completed',
                ],
                'activities_html',
                'timeline_html',
            ])
            ->assertSee('WO-LIVE-777')
            ->assertSee('Awaiting Approval')
            ->assertSee('CM-LIVE-888');
    }
}
