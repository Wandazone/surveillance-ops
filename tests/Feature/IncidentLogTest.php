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

class IncidentLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $supervisor;

    protected User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create();
        $this->operator->assignRole('Operator CCTV');

        $this->supervisor = User::factory()->create();
        $this->supervisor->assignRole('Supervisor');

        $this->viewer = User::factory()->create();
        $this->viewer->assignRole('Viewer/Reporter');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('incidents.index'))->assertRedirect(route('login'));
        $this->get(route('incidents.create'))->assertRedirect(route('login'));
    }

    public function test_operator_cctv_can_view_incident_list_and_create_form(): void
    {
        $this->actingAs($this->operator)
            ->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('Incident Log');

        $this->actingAs($this->operator)
            ->get(route('incidents.create'))
            ->assertOk()
            ->assertSee('Record Incident');
    }

    public function test_operator_cctv_can_record_new_incident_with_auto_generated_number(): void
    {
        $shift = Shift::first();

        $payload = [
            'shift_id' => $shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'equipment_reference' => 'CAM-LOBBY-01',
            'incident_type' => IncidentType::CAMERA_OFFLINE->value,
            'severity' => IncidentSeverity::HIGH->value,
            'title' => 'Lobby PTZ Camera video loss',
            'description' => 'Camera dropped offline during evening patrol. PoE port link is down.',
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('incidents.store'), $payload);

        $incident = Incident::where('equipment_reference', 'CAM-LOBBY-01')->first();
        $this->assertNotNull($incident);

        $response->assertRedirect(route('incidents.show', $incident));

        $this->assertStringStartsWith('INC-', $incident->incident_number);
        $this->assertSame(IncidentStatus::OPEN, $incident->status);
        $this->assertSame($this->operator->id, $incident->reported_by);

        // Verify audit trail event was recorded
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'actor_id' => $this->operator->id,
            'event_type' => 'created',
            'to_status' => IncidentStatus::OPEN->value,
        ]);
    }

    public function test_incident_creation_requires_mandatory_fields(): void
    {
        $this->actingAs($this->operator)
            ->post(route('incidents.store'), [])
            ->assertSessionHasErrors(['title', 'incident_type', 'severity', 'description']);
    }

    public function test_operator_can_transition_incident_status_through_lifecycle(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'reported_by' => $this->operator->id,
        ]);

        // Transition: OPEN -> INVESTIGATING
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::INVESTIGATING->value,
                'notes' => 'Checking switch port and ping test',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::INVESTIGATING, $incident->status);

        // Transition: INVESTIGATING -> RESOLVED
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::RESOLVED->value,
                'resolution_notes' => 'Switch port power-cycled. Video feed restored.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::RESOLVED, $incident->status);
        $this->assertNotNull($incident->resolved_at);

        // Verify audit event logs
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'status_changed',
            'from_status' => IncidentStatus::INVESTIGATING->value,
            'to_status' => IncidentStatus::RESOLVED->value,
        ]);
    }

    public function test_unauthorized_user_without_edit_permission_cannot_update_status(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::OPEN]);

        // Viewer does not have 'incidents.edit'
        $this->actingAs($this->viewer)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::INVESTIGATING->value,
            ])
            ->assertForbidden();
    }
}
