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
use Illuminate\Support\Facades\DB;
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

    public function test_create_and_index_views_render_grouped_incident_types_with_default_severity_metadata(): void
    {
        $createRes = $this->actingAs($this->operator)->get(route('incidents.create'));

        $createRes->assertOk()
            ->assertSee('Pilih Jenis Insiden...')
            ->assertSee('Keamanan (Lapor Security / Danru)')
            ->assertSee('Keselamatan &amp; SOP (Lapor K3 / Operasional)', false)
            ->assertSee('Gangguan CCTV (Eskalasi ke Teknisi)')
            ->assertSee('Lainnya')
            ->assertSee('Kebakaran / Asap / Alarm Darurat')
            ->assertSee('Gagal Rekam / NVR / Storage Bermasalah')
            ->assertSee('onIncidentTypeChange()');

        $indexRes = $this->actingAs($this->operator)->get(route('incidents.index'));

        $indexRes->assertOk()
            ->assertSee('<optgroup label="Keamanan (Lapor Security / Danru)">', false)
            ->assertSee('<optgroup label="Gangguan CCTV (Eskalasi ke Teknisi)">', false);
    }

    public function test_canonical_incident_types_pass_validation_and_legacy_or_unknown_types_are_rejected_on_create(): void
    {
        $shift = Shift::first();

        $this->assertCount(15, IncidentType::activeCases());
        $this->assertSame(IncidentSeverity::CRITICAL, IncidentType::FIRE_SMOKE->defaultSeverity());
        $this->assertSame(IncidentSeverity::CRITICAL, IncidentType::RECORDING_NVR_ERROR->defaultSeverity());
        $this->assertSame(IncidentSeverity::LOW, IncidentType::SOP_K3_VIOLATION->defaultSeverity());
        $this->assertTrue(IncidentType::CAMERA_OFFLINE->suggestsWorkOrder());
        $this->assertFalse(IncidentType::FIRE_SMOKE->suggestsWorkOrder());

        foreach ([
            ['type' => 'fire_smoke', 'severity' => 'critical'],
            ['type' => 'recording_nvr_error', 'severity' => 'critical'],
            ['type' => 'theft_vandalism', 'severity' => 'high'],
            ['type' => 'shift_observation', 'severity' => 'low'],
            ['type' => 'other_incident', 'severity' => 'medium'],
        ] as $case) {
            $this->actingAs($this->operator)
                ->post(route('incidents.store'), [
                    'shift_id' => $shift->id,
                    'occurred_at' => now()->format('Y-m-d H:i:s'),
                    'incident_type' => $case['type'],
                    'severity' => $case['severity'],
                    'title' => 'Incident '.$case['type'],
                    'description' => 'Observed from control room.',
                ])
                ->assertRedirect();

            $this->assertDatabaseHas('incidents', [
                'incident_type' => $case['type'],
                'severity' => $case['severity'],
            ]);
        }

        // Legacy value is rejected on new creation
        $this->actingAs($this->operator)
            ->post(route('incidents.store'), [
                'shift_id' => $shift->id,
                'incident_type' => 'security_breach',
                'severity' => 'high',
                'title' => 'Legacy value attempt',
                'description' => 'Should be rejected.',
            ])
            ->assertSessionHasErrors(['incident_type']);

        // Arbitrary invalid value is rejected
        $this->actingAs($this->operator)
            ->post(route('incidents.store'), [
                'shift_id' => $shift->id,
                'incident_type' => 'unknown_xyz_type',
                'severity' => 'medium',
                'title' => 'Unknown value attempt',
                'description' => 'Should be rejected.',
            ])
            ->assertSessionHasErrors(['incident_type']);
    }

    public function test_legacy_and_unknown_incident_type_records_render_safely_across_pages_and_pdf(): void
    {
        $legacyIncident = Incident::factory()->create([
            'incident_type' => IncidentType::SECURITY_BREACH,
            'severity' => IncidentSeverity::HIGH,
            'title' => 'Historical perimeter breach record',
            'reported_by' => $this->operator->id,
        ]);

        $unknownIncident = Incident::factory()->create([
            'incident_type' => IncidentType::OTHER_INCIDENT,
            'severity' => IncidentSeverity::MEDIUM,
            'title' => 'Historical raw custom type record',
            'reported_by' => $this->operator->id,
        ]);

        // Simulate an unrecognized raw string from a very old import directly in DB
        DB::table('incidents')
            ->where('id', $unknownIncident->id)
            ->update(['incident_type' => 'custom_legacy_alarm']);

        $unknownIncident->refresh();
        $this->assertSame('custom_legacy_alarm', $unknownIncident->incidentTypeKey());
        $this->assertSame('Custom Legacy Alarm', $unknownIncident->incidentTypeLabel());
        $this->assertSame('Security / Perimeter Breach (Arsip)', $legacyIncident->incidentTypeLabel());

        // Index, Detail, Summary, Reports, and PDF export all render without errors
        $this->actingAs($this->supervisor)
            ->get(route('incidents.index'))
            ->assertOk()
            ->assertSee('Security / Perimeter Breach (Arsip)')
            ->assertSee('Custom Legacy Alarm');

        $this->actingAs($this->supervisor)
            ->get(route('incidents.show', $unknownIncident))
            ->assertOk()
            ->assertSee('Custom Legacy Alarm');

        $this->actingAs($this->supervisor)
            ->get(route('incidents.summary'))
            ->assertOk()
            ->assertSee('Custom Legacy Alarm');

        $this->actingAs($this->supervisor)
            ->get(route('reports.incidents'))
            ->assertOk()
            ->assertSee('Security / Perimeter Breach (Arsip)')
            ->assertSee('Custom Legacy Alarm');

        $pdfRes = $this->actingAs($this->supervisor)
            ->get(route('incidents.chronologies.export-pdf', $unknownIncident));

        $pdfRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }
}
