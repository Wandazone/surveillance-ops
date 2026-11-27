<?php

namespace Tests\Feature;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Models\Incident;
use App\Models\Location;
use App\Models\Shift;
use App\Models\TechnicianTicket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EvidencePhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;

    protected User $technician;

    protected User $supervisor;

    protected User $engineer;

    protected Location $location;

    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed(RolePermissionSeeder::class);
        $this->seed(ShiftSeeder::class);

        $this->operator = User::factory()->create(['name' => 'Operator Rina']);
        $this->operator->assignRole('Operator CCTV');

        $this->technician = User::factory()->create(['name' => 'Technician Andi']);
        $this->technician->assignRole('Technician');

        $this->supervisor = User::factory()->create(['name' => 'Supervisor Dedi']);
        $this->supervisor->assignRole('Supervisor');

        $this->engineer = User::factory()->create(['name' => 'Engineer Sari']);
        $this->engineer->assignRole('SRV Engineer');

        $this->location = Location::create([
            'name' => 'BIP Perimeter East',
            'code' => 'BIP-E01',
            'is_active' => true,
        ]);

        $this->shift = Shift::first();
    }

    public function test_upload_queue_endpoint_accepts_jpg_png_webp_and_rejects_invalid_or_oversized_files(): void
    {
        // Unauthenticated should be redirected/rejected
        $this->postJson(route('evidence-photos.upload'), [])
            ->assertStatus(401);

        // Valid JPG, PNG, WEBP uploads
        $jpg = UploadedFile::fake()->image('snapshot1.jpg', 800, 600)->size(1024);
        $png = UploadedFile::fake()->image('snapshot2.png', 800, 600)->size(2048);
        $webp = UploadedFile::fake()->image('snapshot3.webp', 800, 600)->size(1500);

        $resJpg = $this->actingAs($this->operator)
            ->postJson(route('evidence-photos.upload'), [
                'photo' => $jpg,
                'module' => 'incidents',
                'stage' => 'create',
                'caption' => 'Gate 1 camera offline snapshot',
            ])
            ->assertCreated()
            ->assertJsonPath('data.caption', 'Gate 1 camera offline snapshot')
            ->assertJsonPath('data.stage', 'create')
            ->assertJsonPath('data.uploaded_by', $this->operator->id);

        $this->assertStringStartsWith('/storage/evidence/incidents/', $resJpg->json('data.url'));

        $this->actingAs($this->operator)
            ->postJson(route('evidence-photos.upload'), [
                'photo' => $png,
                'module' => 'tickets',
                'stage' => 'before',
            ])
            ->assertCreated();

        $this->actingAs($this->technician)
            ->postJson(route('evidence-photos.upload'), [
                'photo' => $webp,
                'module' => 'tickets',
                'stage' => 'inspection',
            ])
            ->assertCreated();

        // Reject > 5 MB (5120 KB)
        $oversized = UploadedFile::fake()->image('huge.jpg')->size(6000);
        $this->actingAs($this->operator)
            ->postJson(route('evidence-photos.upload'), [
                'photo' => $oversized,
                'module' => 'incidents',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);

        // Reject non-image PDF
        $pdf = UploadedFile::fake()->create('manual.pdf', 500, 'application/pdf');
        $this->actingAs($this->operator)
            ->postJson(route('evidence-photos.upload'), [
                'photo' => $pdf,
                'module' => 'incidents',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_incident_forms_support_multi_photo_upload_preserve_existing_and_record_event_history(): void
    {
        // 1. Create Incident with multiple photos + captions
        $photo1 = UploadedFile::fake()->image('incident_create_1.jpg');
        $photo2 = UploadedFile::fake()->image('incident_create_2.png');

        $this->actingAs($this->operator)
            ->post(route('incidents.store'), [
                'shift_id' => $this->shift->id,
                'occurred_at' => now()->format('Y-m-d\TH:i'),
                'incident_type' => IncidentType::CAMERA_OFFLINE->value,
                'severity' => IncidentSeverity::HIGH->value,
                'location_id' => $this->location->id,
                'equipment_reference' => 'CAM-BIP-04',
                'title' => 'Camera BIP-04 Signal Loss',
                'description' => 'No RTSP stream from CAM-BIP-04.',
                'evidence_photos' => [$photo1, $photo2],
                'evidence_captions' => ['NVR channel 4 black screen', 'Switch port LED off'],
            ])
            ->assertRedirect();

        $incident = Incident::latest('id')->firstOrFail();
        $this->assertCount(2, $incident->evidence_photos);
        $this->assertSame('NVR channel 4 black screen', $incident->evidence_photos[0]['caption']);
        $this->assertSame('Switch port LED off', $incident->evidence_photos[1]['caption']);

        $createdEvent = $incident->events()->where('event_type', 'created')->firstOrFail();
        $this->assertCount(2, $createdEvent->metadata['evidence_photos']);

        // 2. Stakeholder Follow-up with additional evidence photo (preserves existing incident photos)
        $stakeholder = $incident->stakeholders()->firstOrFail();
        $stkPhoto = UploadedFile::fake()->image('stakeholder_followup.webp');

        $this->actingAs($this->operator)
            ->patch(route('incidents.stakeholders.update', [$incident, $stakeholder]), [
                'status' => StakeholderStatus::ACKNOWLEDGED->value,
                'pic_name' => 'Patrol Danu',
                'pic_contact' => 'Ch-02',
                'action_summary' => 'Field patrol checked camera pole.',
                'stakeholder_evidence_photos' => [$stkPhoto],
                'stakeholder_evidence_captions' => ['Pole cabinet inspected by patrol'],
            ])
            ->assertRedirect();

        $incident->refresh();
        $stakeholder->refresh();
        $this->assertCount(3, $incident->evidence_photos);
        $this->assertCount(1, $stakeholder->evidence_photos);
        $this->assertSame('Pole cabinet inspected by patrol', $stakeholder->evidence_photos[0]['caption']);

        $stkUpdate = $stakeholder->updates()->latest('id')->firstOrFail();
        $this->assertCount(1, $stkUpdate->evidence_photos);

        // 3. Add custom Stakeholder Escalation with evidence photo
        $escPhoto = UploadedFile::fake()->image('vendor_escalation.jpg');
        $this->actingAs($this->operator)
            ->post(route('incidents.stakeholders.store', $incident), [
                'department' => 'Fiber Vendor Team',
                'department_description' => 'External backbone maintenance',
                'status' => StakeholderStatus::CONTACTED->value,
                'pic_name' => 'Hendra',
                'action_summary' => 'Reported fiber cut near pole 4.',
                'add_stakeholder_evidence_photos' => [$escPhoto],
                'add_stakeholder_evidence_captions' => ['OTDR fiber break measurement'],
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertCount(4, $incident->evidence_photos);

        // 4. Footage & Evidence Modal: Replace 1st photo, remove 2nd photo, update caption, and add a new photo
        $keptPhotos = [
            [
                'id' => $incident->evidence_photos[0]['id'],
                'url' => $incident->evidence_photos[0]['url'],
                'caption' => 'Updated Caption: NVR Channel 4 Offline',
                'stage' => 'create',
            ],
            $incident->evidence_photos[2],
            $incident->evidence_photos[3],
        ];
        $newFootagePhoto = UploadedFile::fake()->image('footage_playback.png');

        $this->actingAs($this->operator)
            ->patch(route('incidents.footage.update', $incident), [
                'footage_availability' => 'available',
                'footage_storage_location' => 'NVR-01',
                'footage_reference' => 'EXP-04',
                'footage_time_range' => '10:00 - 10:30',
                'footage_evidence_items_json' => json_encode($keptPhotos),
                'footage_evidence_photos' => [$newFootagePhoto],
                'footage_evidence_captions' => ['Exported playback snapshot'],
            ])
            ->assertRedirect();

        $incident->refresh();
        // 3 kept + 1 newly uploaded = 4 photos
        $this->assertCount(4, $incident->evidence_photos);
        $this->assertSame('Updated Caption: NVR Channel 4 Offline', $incident->evidence_photos[0]['caption']);
        $this->assertSame('Exported playback snapshot', $incident->evidence_photos[3]['caption']);

        // 5. Supervisor Verification with verification evidence photo
        $verifyPhoto = UploadedFile::fake()->image('supervisor_verify.jpg');
        $this->actingAs($this->supervisor)
            ->post(route('incidents.verify', $incident), [
                'verify_evidence_photos' => [$verifyPhoto],
                'verify_evidence_captions' => ['Verified on control room video wall'],
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertNotNull($incident->supervisor_verified_at);
        $this->assertCount(5, $incident->evidence_photos);

        // 6. Status Update & Closure with evidence photo (preserves all prior 5 photos)
        $closePhoto = UploadedFile::fake()->image('incident_closed.jpg');
        $this->actingAs($this->operator)
            ->patch(route('incidents.update-status', $incident), [
                'status' => IncidentStatus::CLOSED->value,
                'notes' => 'Camera feed restored and verified.',
                'status_evidence_photos' => [$closePhoto],
                'status_evidence_captions' => ['Live feed restored 100%'],
            ])
            ->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentStatus::CLOSED, $incident->status);
        $this->assertCount(6, $incident->evidence_photos);

        $closedEvent = $incident->events()->where('event_type', 'status_changed')->latest('id')->firstOrFail();
        $this->assertCount(1, $closedEvent->metadata['evidence_photos']);
        $this->assertSame('Live feed restored 100%', $closedEvent->metadata['evidence_photos'][0]['caption']);

        // Render Incident show view and verify shared component renders all photos & captions
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Updated Caption: NVR Channel 4 Offline')
            ->assertSee('Live feed restored 100%');
    }

    public function test_cm_ticket_forms_support_multi_photo_upload_preserve_existing_and_record_event_history(): void
    {
        // 1. Create CM Ticket with multiple Before photos + captions
        $before1 = UploadedFile::fake()->image('cm_before_1.jpg');
        $before2 = UploadedFile::fake()->image('cm_before_2.png');

        $this->actingAs($this->operator)
            ->post(route('technician-tickets.store'), [
                'title' => 'Switch Port 5 PoE Failure',
                'category' => 'Network / Switch / Connectivity Issue',
                'priority' => TechnicianTicketPriority::HIGH->value,
                'zone' => 'BIP Traffic',
                'subzone' => 'Gate 2 Junction Box',
                'description' => 'Camera connected to Port 5 lost PoE power.',
                'evidence_before_photos' => [$before1, $before2],
                'evidence_before_captions' => ['PoE LED off on Switch', 'Black screen on monitor'],
            ])
            ->assertRedirect();

        $ticket = TechnicianTicket::latest('id')->firstOrFail();
        $this->assertCount(2, $ticket->evidence_photos);
        $this->assertNotNull($ticket->evidence_before_url);
        $this->assertSame($ticket->evidence_photos[0]['url'], $ticket->evidence_before_url);

        $createdEvt = $ticket->events()->where('event_type', 'created')->firstOrFail();
        $this->assertCount(2, $createdEvt->metadata['evidence_photos']);

        // 2. Technician starts work
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.start', $ticket))
            ->assertRedirect();

        // 3. Technician updates Inspection / Repair progress with multiple photos (preserves Before photos)
        $insp1 = UploadedFile::fake()->image('inspection_1.jpg');
        $insp2 = UploadedFile::fake()->image('replacement_adapter.webp');

        $this->actingAs($this->technician)
            ->post(route('technician-tickets.technical-details', $ticket), [
                'diagnosis' => 'Burnt PoE injector port',
                'root_cause' => 'Voltage surge during storm',
                'action_taken' => 'Replaced PoE injector and re-terminated RJ45',
                'evidence_after_photos' => [$insp1, $insp2],
                'evidence_after_captions' => ['Burnt RJ45 pin', 'New PoE injector installed'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertCount(4, $ticket->evidence_photos);
        $this->assertSame($ticket->evidence_photos[3]['url'], $ticket->evidence_after_url);

        $techEvt = $ticket->events()->where('event_type', 'technical_updated')->latest('id')->firstOrFail();
        $this->assertCount(2, $techEvt->metadata['evidence_photos']);

        // 4. Technician marks ticket as Pending with follow-up evidence photo
        $pendingPhoto = UploadedFile::fake()->image('pending_part.jpg');
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.pending', $ticket), [
                'pending_reason' => TicketPendingReason::WAITING_FOR_SPARE_PART->value,
                'pending_description' => 'Waiting for surge protector module',
                'pending_evidence_photos' => [$pendingPhoto],
                'pending_evidence_captions' => ['Empty DIN rail slot awaiting surge arrestor'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TechnicianTicketStatus::PENDING, $ticket->status);
        $this->assertCount(5, $ticket->evidence_photos);

        $pendingEvt = $ticket->events()->where('event_type', 'pending')->latest('id')->firstOrFail();
        $this->assertCount(1, $pendingEvt->metadata['evidence_photos']);

        // 5. Resume work and Close ticket with closure evidence photo (preserves all 5 existing photos)
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.resume', $ticket))
            ->assertRedirect();

        $closePhoto = UploadedFile::fake()->image('closed_verified.png');
        $this->actingAs($this->technician)
            ->post(route('technician-tickets.close', $ticket), [
                'diagnosis' => 'Burnt PoE injector port and surge arrestor replaced',
                'action_taken' => 'Installed new PoE injector and surge arrestor, verified stream.',
                'root_cause' => 'Lightning surge',
                'close_evidence_photos' => [$closePhoto],
                'close_evidence_captions' => ['Video stream online after closure'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TechnicianTicketStatus::CLOSED, $ticket->status);
        $this->assertCount(6, $ticket->evidence_photos);

        $closedEvt = $ticket->events()->where('event_type', 'closed')->latest('id')->firstOrFail();
        $this->assertCount(1, $closedEvt->metadata['evidence_photos']);

        // 6. Engineer reopens ticket with reopen evidence photo
        $reopenPhoto = UploadedFile::fake()->image('reopen_flicker.jpg');
        $this->actingAs($this->engineer)
            ->post(route('technician-tickets.reopen', $ticket), [
                'reopen_reason' => 'Intermittent packet loss observed after 2 hours.',
                'reopen_evidence_photos' => [$reopenPhoto],
                'reopen_evidence_captions' => ['Ping loss graph'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame(TechnicianTicketStatus::IN_PROGRESS, $ticket->status);
        $this->assertCount(7, $ticket->evidence_photos);

        // 7. Escalate to CM Work Order with escalation evidence photo
        $escPhoto = UploadedFile::fake()->image('escalate_wo.jpg');
        $this->actingAs($this->supervisor)
            ->post(route('technician-tickets.escalate', $ticket), [
                'priority' => 'high',
                'notes' => 'Requires full cable run replacement.',
                'escalate_evidence_photos' => [$escPhoto],
                'escalate_evidence_captions' => ['Conduit damage photo'],
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertNotNull($ticket->work_order_id);
        $this->assertCount(8, $ticket->evidence_photos);

        // 8. Administrative Edit / Correction: modify captions & remove one photo
        $beforeItems = $ticket->normalizedEvidencePhotos('before');
        $afterItems = $ticket->normalizedEvidencePhotos('after');
        $beforeItems[0]['caption'] = 'Corrected Before Caption 1';
        array_pop($afterItems); // remove last photo

        $this->actingAs($this->supervisor)
            ->put(route('technician-tickets.update', $ticket), [
                'correction_reason' => 'Refined photo captions and removed duplicate escalation snapshot.',
                'title' => $ticket->title,
                'category' => $ticket->category,
                'priority' => $ticket->priority->value,
                'status' => $ticket->status->value,
                'description' => $ticket->description,
                'zone' => $ticket->zone,
                'subzone' => $ticket->subzone,
                'evidence_before_items_json' => json_encode($beforeItems),
                'evidence_after_items_json' => json_encode($afterItems),
            ])
            ->assertRedirect(route('technician-tickets.show', $ticket));

        $ticket->refresh();
        $this->assertCount(7, $ticket->evidence_photos);
        $this->assertSame('Corrected Before Caption 1', $ticket->evidence_photos[0]['caption']);

        // Verify show and edit pages render the shared component cleanly
        $this->actingAs($this->supervisor)
            ->get(route('technician-tickets.show', $ticket))
            ->assertOk()
            ->assertSee('Corrected Before Caption 1')
            ->assertSee('Video stream online after closure');

        $this->actingAs($this->supervisor)
            ->get(route('technician-tickets.edit', $ticket))
            ->assertOk()
            ->assertSee('Corrected Before Caption 1');
    }
}
