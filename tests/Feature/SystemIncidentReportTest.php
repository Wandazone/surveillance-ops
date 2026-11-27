<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SystemIncidentReportTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $supervisor;

    protected User $unauthorizedUser;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create();
        $this->operator->assignRole('Operator CCTV');

        $this->supervisor = User::factory()->create();
        $this->supervisor->assignRole('Supervisor');

        $this->unauthorizedUser = User::factory()->create();
        // unauthorizedUser has no roles/permissions

        $this->shift = Shift::first();
    }

    public function test_guest_cannot_view_reports(): void
    {
        $this->get(route('reports.incidents'))->assertRedirect(route('login'));
        $this->get(route('reports.incidents.export'))->assertRedirect(route('login'));
    }

    public function test_operator_and_supervisor_can_view_incident_report_dashboard(): void
    {
        $this->actingAs($this->operator)
            ->get(route('reports.incidents'))
            ->assertOk()
            ->assertSee('System Incident Report &amp; Metrics', false)
            ->assertSee('Total Incidents')
            ->assertSee('MTTE (Triage Speed)');

        $this->actingAs($this->supervisor)
            ->get(route('reports.incidents'))
            ->assertOk();
    }

    public function test_metrics_correctly_aggregates_incident_counts_and_mtte(): void
    {
        // Create 1 open incident
        Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'incident_type' => IncidentType::CAMERA_OFFLINE,
            'severity' => IncidentSeverity::CRITICAL,
            'occurred_at' => now()->subHours(2),
        ]);

        // Create 1 escalated incident (occurred 60 mins ago, escalated 30 mins ago -> MTTE = 30 mins)
        Incident::factory()->create([
            'status' => IncidentStatus::ESCALATED,
            'incident_type' => IncidentType::NETWORK_SWITCH_FAILURE,
            'severity' => IncidentSeverity::HIGH,
            'occurred_at' => now()->subMinutes(60),
            'escalated_at' => now()->subMinutes(30),
        ]);

        $response = $this->actingAs($this->supervisor)
            ->get(route('reports.incidents', [
                'start_date' => now()->subDays(1)->format('Y-m-d'),
                'end_date' => now()->addDays(1)->format('Y-m-d'),
            ]));

        $response->assertOk();
        // View metrics rendered
        $metrics = $response->viewData('metrics');
        $this->assertSame(2, $metrics['total_incidents']);
        $this->assertSame(1, $metrics['open_count']);
        $this->assertSame(1, $metrics['escalated_count']);
        $this->assertSame(30.0, $metrics['mean_time_to_escalate_minutes']);
    }

    public function test_export_csv_returns_valid_csv_file_stream(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'title' => 'Main Gate PTZ Camera Down',
            'equipment_reference' => 'CAM-GATE-01',
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($this->supervisor)
            ->get(route('reports.incidents.export', [
                'start_date' => now()->subDays(1)->format('Y-m-d'),
                'end_date' => now()->addDays(1)->format('Y-m-d'),
            ]));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename="incident-report-', $response->headers->get('Content-Disposition'));

        $content = $response->getContent();
        $this->assertStringContainsString('Incident Number', $content);
        $this->assertStringContainsString('Occurred At', $content);
        $this->assertStringContainsString($incident->incident_number, $content);
        $this->assertStringContainsString('CAM-GATE-01', $content);
    }

    public function test_unauthorized_user_is_forbidden_from_generating_reports(): void
    {
        $this->actingAs($this->unauthorizedUser)
            ->get(route('reports.incidents'))
            ->assertForbidden();

        $this->actingAs($this->unauthorizedUser)
            ->get(route('reports.incidents.export'))
            ->assertForbidden();
    }
}
