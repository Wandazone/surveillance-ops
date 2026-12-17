<?php

namespace Tests\Feature;

use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentStakeholderEscalationTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $supervisor;

    protected User $viewer;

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

        $this->viewer = User::factory()->create();
        $this->viewer->assignRole('Viewer/Reporter');

        $this->shift = Shift::first();
    }

    public function test_operator_can_create_incident_with_cctv_footage_reference(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'equipment_reference' => 'CAM-ENTRANCE-04',
            'incident_type' => IncidentType::UNAUTHORIZED_ACCESS->value,
            'severity' => IncidentSeverity::HIGH->value,
            'title' => 'Tailgating incident detected at North Gate',
            'description' => 'Unidentified individual tailgated an authorized employee through turnstile.',
            'footage_availability' => FootageAvailability::AVAILABLE->value,
            'footage_storage_location' => 'NVR-CENTRAL-01 / Storage Pool A',
            'footage_reference' => 'EXP-20261028-0830-NG4.mp4',
            'footage_time_range' => '2026-10-28 08:15:00 - 08:35:00',
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('incidents.store'), $payload);

        $incident = Incident::where('equipment_reference', 'CAM-ENTRANCE-04')->first();
        $this->assertNotNull($incident);
        $response->assertRedirect(route('incidents.show', $incident));

        $this->assertSame(FootageAvailability::AVAILABLE, $incident->footage_availability);
        $this->assertSame('NVR-CENTRAL-01 / Storage Pool A', $incident->footage_storage_location);
        $this->assertSame('EXP-20261028-0830-NG4.mp4', $incident->footage_reference);
        $this->assertSame('2026-10-28 08:15:00 - 08:35:00', $incident->footage_time_range);

        // Stakeholder escalation is optional and starts empty until added via + Add Stakeholder
        $this->assertCount(0, $incident->stakeholders);

        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Belum ada eskalasi stakeholder pada insiden ini');

        $incident->refresh();
        $this->assertCount(0, $incident->stakeholders);
    }

    public function test_operator_can_create_incident_when_footage_is_unavailable_without_blocking(): void
    {
        $payload = [
            'shift_id' => $this->shift->id,
            'shift_date' => now()->format('Y-m-d'),
            'occurred_at' => now()->format('Y-m-d H:i:s'),
            'incident_type' => IncidentType::AREA_HAZARD->value,
            'severity' => IncidentSeverity::MEDIUM->value,
            'title' => 'Water ponding near corridor B',
            'description' => 'Leak reported by patrolling security guard.',
            'footage_availability' => FootageAvailability::UNAVAILABLE->value,
            'footage_storage_location' => null,
            'footage_reference' => null,
            'footage_time_range' => null,
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('incidents.store'), $payload);

        $incident = Incident::where('title', 'Water ponding near corridor B')->first();
        $this->assertNotNull($incident);
        $response->assertRedirect(route('incidents.show', $incident));

        $this->assertSame(FootageAvailability::UNAVAILABLE, $incident->footage_availability);
        $this->assertNull($incident->footage_storage_location);
    }

    public function test_show_page_keeps_stakeholders_optional_and_hides_untouched_legacy_placeholders(): void
    {
        $incident = Incident::factory()->create([
            'reported_by' => $this->operator->id,
        ]);
        $this->assertCount(0, $incident->stakeholders);

        // Visiting show does not auto-create 7 blank rows
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSeeText('Incident Escalation & Stakeholder Resolution')
            ->assertSeeText('Belum ada eskalasi stakeholder pada insiden ini');

        $incident->refresh();
        $this->assertCount(0, $incident->stakeholders);

        // Even if an older incident has untouched legacy NOT_CONTACTED placeholders, adding via + Add Stakeholder activates without duplicates
        $incident->ensureStandardStakeholdersInitialized();
        $this->assertCount(7, $incident->fresh()->stakeholders);

        $this->actingAs($this->operator)
            ->post(route('incidents.stakeholders.store', $incident), [
                'department' => 'PHD',
                'department_description' => 'Department-specific operational matters',
                'status' => StakeholderStatus::CONTACTED->value,
                'pic_name' => 'Rudy',
                'pic_contact' => '08081',
                'action_summary' => 'Sudah follow up',
            ])
            ->assertRedirect();

        // Still 7 rows in DB (reused PHD placeholder instead of creating an 8th row), and show page renders active PHD cleanly
        $this->assertCount(7, $incident->fresh()->stakeholders);
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSeeText('Sudah follow up')
            ->assertDontSeeText('NOT CONTACTED');
    }

    public function test_operator_can_update_stakeholder_and_audit_history_is_preserved(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);
        $incident->ensureStandardStakeholdersInitialized();

        $csdStakeholder = $incident->stakeholders()->where('department', 'CSD')->first();
        $this->assertNotNull($csdStakeholder);
        $this->assertSame(StakeholderStatus::NOT_CONTACTED, $csdStakeholder->status);

        // First update: Contacted & Acknowledged
        $update1 = [
            'status' => StakeholderStatus::ACKNOWLEDGED->value,
            'pic_name' => 'Sarah Wijaya',
            'pic_contact' => 'sarah.csd@corp.com / Ext 4410',
            'escalated_at' => now()->subMinutes(15)->format('Y-m-d H:i:s'),
            'acknowledged_at' => now()->format('Y-m-d H:i:s'),
            'action_update' => 'Coordinating tenant notice for camera realignment',
            'resolution_notes' => null,
            'attachment_url' => 'https://sharepoint.internal/csd/notice-4410.pdf',
        ];

        $this->actingAs($this->operator)
            ->patch(route('incidents.stakeholders.update', [$incident, $csdStakeholder]), $update1)
            ->assertRedirect();

        $csdStakeholder->refresh();
        $this->assertSame(StakeholderStatus::ACKNOWLEDGED, $csdStakeholder->status);
        $this->assertSame('Sarah Wijaya', $csdStakeholder->pic_name);
        $this->assertNotNull($csdStakeholder->acknowledged_at);
        $this->assertSame($this->operator->id, $csdStakeholder->updated_by);

        // Verify first audit update entry in incident_stakeholder_updates
        $this->assertDatabaseHas('incident_stakeholder_updates', [
            'incident_stakeholder_id' => $csdStakeholder->id,
            'incident_id' => $incident->id,
            'actor_id' => $this->operator->id,
            'from_status' => StakeholderStatus::NOT_CONTACTED->value,
            'to_status' => StakeholderStatus::ACKNOWLEDGED->value,
            'pic_name' => 'Sarah Wijaya',
        ]);

        // Second update: Resolved
        $update2 = [
            'status' => StakeholderStatus::RESOLVED->value,
            'pic_name' => 'Sarah Wijaya',
            'pic_contact' => 'sarah.csd@corp.com / Ext 4410',
            'action_update' => 'Tenant acknowledged realignment completion.',
            'resolution_notes' => 'Tenant confirmed unobstructed view and approved clearance.',
            'resolved_at' => now()->format('Y-m-d H:i:s'),
        ];

        $this->actingAs($this->supervisor)
            ->patch(route('incidents.stakeholders.update', [$incident, $csdStakeholder]), $update2)
            ->assertRedirect();

        $csdStakeholder->refresh();
        $this->assertSame(StakeholderStatus::RESOLVED, $csdStakeholder->status);
        $this->assertSame('Tenant confirmed unobstructed view and approved clearance.', $csdStakeholder->resolution_notes);
        $this->assertSame($this->supervisor->id, $csdStakeholder->updated_by);

        // Verify history preserved: 2 audit records exist for this stakeholder
        $this->assertCount(2, $csdStakeholder->updates);
        $this->assertDatabaseHas('incident_stakeholder_updates', [
            'incident_stakeholder_id' => $csdStakeholder->id,
            'actor_id' => $this->supervisor->id,
            'from_status' => StakeholderStatus::ACKNOWLEDGED->value,
            'to_status' => StakeholderStatus::RESOLVED->value,
        ]);

        // Verify incident events logged stakeholder update
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'stakeholder_acknowledged',
        ]);
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'stakeholder_resolved',
        ]);
    }

    public function test_authorized_user_can_add_custom_stakeholder(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);

        $customPayload = [
            'department' => 'Police Forensic Cyber Unit',
            'status' => StakeholderStatus::CONTACTED->value,
            'pic_name' => 'Insp. Agus',
            'pic_contact' => '+62 812-9988-7766',
            'escalated_at' => now()->format('Y-m-d H:i:s'),
            'action_update' => 'Footage exported and handed over for digital forensics analysis.',
            'resolution_notes' => null,
            'attachment_url' => 'https://evidence.vault/export-8877.zip',
        ];

        $response = $this->actingAs($this->operator)
            ->post(route('incidents.stakeholders.store', $incident), $customPayload);

        $response->assertRedirect();

        $this->assertDatabaseHas('incident_stakeholders', [
            'incident_id' => $incident->id,
            'department' => 'Police Forensic Cyber Unit',
            'status' => StakeholderStatus::CONTACTED->value,
            'pic_name' => 'Insp. Agus',
        ]);

        $custom = $incident->stakeholders()->where('department', 'Police Forensic Cyber Unit')->first();
        $this->assertNotNull($custom);
        $this->assertFalse($custom->isStandard());

        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'stakeholder_added',
        ]);
    }

    public function test_operator_can_update_footage_reference(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);

        $footagePayload = [
            'footage_availability' => FootageAvailability::AVAILABLE->value,
            'footage_storage_location' => 'NAS-ARCHIVE-03 / Volume B',
            'footage_reference' => 'ARCHIVE-20261028-0900.mp4',
            'footage_time_range' => '08:45 - 09:15',
        ];

        $this->actingAs($this->operator)
            ->patch(route('incidents.footage.update', $incident), $footagePayload)
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(FootageAvailability::AVAILABLE, $incident->footage_availability);
        $this->assertSame('NAS-ARCHIVE-03 / Volume B', $incident->footage_storage_location);
        $this->assertSame('ARCHIVE-20261028-0900.mp4', $incident->footage_reference);

        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'footage_updated',
        ]);
    }

    public function test_supervisor_can_verify_incident_resolution_and_follow_up(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);

        $this->actingAs($this->supervisor)
            ->post(route('incidents.verify', $incident), [
                'notes' => 'All departmental escalations and footage logs verified.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertNotNull($incident->supervisor_verified_at);
        $this->assertSame($this->supervisor->id, $incident->supervisor_verified_by);

        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'actor_id' => $this->supervisor->id,
            'event_type' => 'supervisor_verified',
        ]);
    }

    public function test_resolving_individual_stakeholder_does_not_close_parent_incident(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'reported_by' => $this->operator->id,
        ]);
        $incident->ensureStandardStakeholdersInitialized();

        // Resolve one stakeholder
        $estate = $incident->stakeholders()->where('department', 'Department Estate')->first();
        $this->actingAs($this->operator)
            ->patch(route('incidents.stakeholders.update', [$incident, $estate]), [
                'status' => StakeholderStatus::RESOLVED->value,
                'resolution_notes' => 'Estate repaired broken turnstile motor.',
                'resolved_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $incident->refresh();
        // Incident must NOT be auto-closed
        $this->assertSame(IncidentStatus::OPEN, $incident->status);
        $this->assertNull($incident->resolved_at);
        $this->assertNull($incident->closed_at);
    }

    public function test_closing_incident_requires_resolution_notes(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::INVESTIGATING,
            'reported_by' => $this->operator->id,
        ]);

        // Attempt closing without resolution notes
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::CLOSED->value,
                'resolution_notes' => null,
            ])
            ->assertSessionHasErrors(['resolution_notes']);

        // Closing with resolution notes succeeds
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::CLOSED->value,
                'resolution_notes' => 'All physical checks complete, footage archived, operations nominal.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::CLOSED, $incident->status);
        $this->assertNotNull($incident->closed_at);
        $this->assertNotNull($incident->resolved_at);
    }

    public function test_incident_supports_monitoring_status_transition(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::INVESTIGATING,
            'reported_by' => $this->operator->id,
        ]);

        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::MONITORING->value,
                'notes' => 'Keeping under CCTV observation for 24 hours post-incident.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::MONITORING, $incident->status);
    }

    public function test_viewer_cannot_update_stakeholder_or_add_stakeholder_or_verify(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);
        $incident->ensureStandardStakeholdersInitialized();
        $firstStakeholder = $incident->stakeholders->first();

        // Viewer cannot update stakeholder
        $this->actingAs($this->viewer)
            ->patch(route('incidents.stakeholders.update', [$incident, $firstStakeholder]), [
                'status' => StakeholderStatus::ACKNOWLEDGED->value,
            ])
            ->assertForbidden();

        // Viewer cannot add custom stakeholder
        $this->actingAs($this->viewer)
            ->post(route('incidents.stakeholders.store', $incident), [
                'department' => 'CSD',
            ])
            ->assertForbidden();

        // Viewer cannot update footage
        $this->actingAs($this->viewer)
            ->patch(route('incidents.footage.update', $incident), [
                'footage_availability' => FootageAvailability::AVAILABLE->value,
            ])
            ->assertForbidden();

        // Viewer cannot verify
        $this->actingAs($this->viewer)
            ->post(route('incidents.verify', $incident))
            ->assertForbidden();
    }

    public function test_operator_cctv_and_technician_cannot_verify_incident_as_supervisor(): void
    {
        $incident = Incident::factory()->create(['reported_by' => $this->operator->id]);

        $technician = User::factory()->create();
        $technician->assignRole('Technician');

        // Operator CCTV cannot see Verify Follow-ups action button and is forbidden on POST
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertDontSeeText('Verify Follow-ups')
            ->assertDontSeeText('Supervisor Verification');

        $this->actingAs($this->operator)
            ->post(route('incidents.verify', $incident), [
                'notes' => 'Attempting operator self-verification',
            ])
            ->assertForbidden();

        // Technician is also forbidden from verifying operational incident
        $this->actingAs($technician)
            ->post(route('incidents.verify', $incident), [
                'notes' => 'Attempting technician verification',
            ])
            ->assertForbidden();

        $incident->refresh();
        $this->assertNull($incident->supervisor_verified_at);
        $this->assertNull($incident->supervisor_verified_by);
    }

    public function test_absence_of_executive_or_supervisor_verification_does_not_block_operator_or_it_workflows(): void
    {
        $incident = Incident::factory()->create([
            'status' => IncidentStatus::OPEN,
            'reported_by' => $this->operator->id,
            'supervisor_verified_at' => null,
            'supervisor_verified_by' => null,
        ]);
        $incident->ensureStandardStakeholdersInitialized();

        // 1. Operator can update stakeholder coordination without supervisor verification
        $csd = $incident->stakeholders()->where('department', 'CSD')->firstOrFail();
        $this->actingAs($this->operator)
            ->patch(route('incidents.stakeholders.update', [$incident, $csd]), [
                'status' => StakeholderStatus::RESOLVED->value,
                'pic_name' => 'Rina CSD',
                'action_update' => 'Coordinated access check',
                'resolution_notes' => 'Access verified',
                'resolved_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        // 2. Operator can advance and complete operational status (INVESTIGATING -> MONITORING -> RESOLVED -> CLOSED) while unverified
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::INVESTIGATING->value,
                'notes' => 'Operator investigating incident',
            ])
            ->assertRedirect();

        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::RESOLVED->value,
                'resolution_notes' => 'Operational handling finished without waiting for executive review.',
            ])
            ->assertRedirect();

        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::CLOSED->value,
                'resolution_notes' => 'Operational incident closed; executive review remains separately trackable.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::CLOSED, $incident->status);
        $this->assertNull($incident->supervisor_verified_at);

        // 3. Supervisor/Executive can still record verification separately afterwards
        $this->actingAs($this->supervisor)
            ->post(route('incidents.verify', $incident), [
                'notes' => 'Post-completion executive review recorded.',
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertNotNull($incident->supervisor_verified_at);
        $this->assertSame($this->supervisor->id, $incident->supervisor_verified_by);
    }
}
