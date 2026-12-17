<?php

namespace Tests\Feature;

use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Mail\IncidentReportMail;
use App\Models\Incident;
use App\Models\IncidentChronology;
use App\Models\IncidentEvent;
use App\Models\IncidentEvidence;
use App\Models\IncidentEvidenceTag;
use App\Models\IncidentStakeholder;
use App\Models\Location;
use App\Models\Shift;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IncidentEvidenceAndChronologyTest extends TestCase
{
    use RefreshDatabase;

    protected Shift $shift;

    protected Location $location;

    protected User $operator;

    protected User $engineer;

    protected User $viewer;

    protected User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        Storage::fake('incident_nas');
        Storage::fake('local');

        $this->shift = Shift::create([
            'name' => 'Morning Shift',
            'code' => 'SH-MORN',
            'start_time' => '07:00:00',
            'end_time' => '15:00:00',
            'is_active' => true,
        ]);

        $this->location = Location::create([
            'name' => 'North Perimeter Gate',
            'code' => 'LOC-NPG',
            'is_active' => true,
        ]);

        $this->operator = User::factory()->create(['name' => 'Operator Alpha']);
        $this->operator->assignRole('Operator CCTV');

        $this->engineer = User::factory()->create(['name' => 'Lead SRV Engineer']);
        $this->engineer->assignRole('SRV Engineer');

        $this->viewer = User::factory()->create(['name' => 'Management Viewer']);
        $this->viewer->assignRole('Viewer/Reporter');

        $this->technician = User::factory()->create(['name' => 'Field Technician']);
        $this->technician->assignRole('Technician');
    }

    protected function createIncident(array $overrides = []): Incident
    {
        return Incident::create(array_merge([
            'incident_number' => 'INC-20261217-0042',
            'shift_id' => $this->shift->id,
            'shift_date' => Carbon::parse('2026-12-17'),
            'location_id' => $this->location->id,
            'reported_by' => $this->operator->id,
            'incident_type' => IncidentType::SECURITY_BREACH,
            'severity' => IncidentSeverity::HIGH,
            'status' => IncidentStatus::INVESTIGATING,
            'title' => 'Unauthorized Perimeter Entry Sector 2',
            'description' => 'Motion detected near North Gate fence.',
            'footage_availability' => FootageAvailability::AVAILABLE,
            'occurred_at' => Carbon::parse('2026-12-17 14:20:00'),
        ], $overrides));
    }

    protected function makeValidJpegBinary(): string
    {
        $img = imagecreatetruecolor(64, 48);
        $blue = imagecolorallocate($img, 29, 78, 216);
        imagefill($img, 0, 0, $blue);
        ob_start();
        imagejpeg($img, null, 85);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    protected function makeMinimalMp4Binary(): string
    {
        return "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom\x00\x00\x00\x20mdat".str_repeat('A', 64);
    }

    public function test_operator_can_browse_local_nas_folders_and_link_files_without_uploading(): void
    {
        $incident = $this->createIncident();
        $mp4Bytes = $this->makeMinimalMp4Binary();
        $jpegBytes = $this->makeValidJpegBinary();

        Storage::disk('incident_nas')->put('2026-12/kebakaran depan sub E7.mp4', $mp4Bytes);
        Storage::disk('incident_nas')->put('2026-12/CAM01_snap.jpg', $jpegBytes);
        Storage::disk('incident_nas')->put('2026-12/notes.txt', 'ignored non-media file');

        // Browse root lists the subfolder
        $this->actingAs($this->operator)
            ->getJson(route('incidents.evidences.browse', $incident))
            ->assertOk()
            ->assertJsonPath('data.folders.0.name', '2026-12');

        // Browse subfolder lists only supported media files (ignores notes.txt)
        $this->actingAs($this->operator)
            ->getJson(route('incidents.evidences.browse', ['incident' => $incident, 'dir' => '2026-12']))
            ->assertOk()
            ->assertJsonCount(2, 'data.files');

        // Path traversal attempt is rejected
        $this->actingAs($this->operator)
            ->getJson(route('incidents.evidences.browse', ['incident' => $incident, 'dir' => '../../etc']))
            ->assertStatus(422);

        // Link both files directly (zero upload, zero file copy)
        $res = $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), [
                'paths' => [
                    '2026-12/kebakaran depan sub E7.mp4',
                    '2026-12/CAM01_snap.jpg',
                ],
            ]);

        $res->assertCreated()
            ->assertJsonCount(2, 'data');

        $this->assertDatabaseHas('incident_evidences', [
            'incident_id' => $incident->id,
            'original_filename' => 'kebakaran depan sub E7.mp4',
            'storage_path' => '2026-12/kebakaran depan sub E7.mp4',
            'media_type' => 'video',
            'file_hash' => hash('sha256', $mp4Bytes),
        ]);

        // Re-linking the same path is idempotent (no duplicate row created)
        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), [
                'paths' => ['2026-12/kebakaran depan sub E7.mp4'],
            ])
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertSame(2, IncidentEvidence::where('incident_id', $incident->id)->count());
        $this->assertSame(
            2,
            IncidentEvent::where('incident_id', $incident->id)->where('event_type', 'evidence_linked')->count()
        );
    }

    public function test_secure_media_streaming_supports_http_range_206_and_prevents_cross_incident_access(): void
    {
        $incident = $this->createIncident();
        $otherIncident = $this->createIncident(['incident_number' => 'INC-20261217-0099']);
        $mp4Bytes = $this->makeMinimalMp4Binary();
        $totalLength = strlen($mp4Bytes);

        Storage::disk('incident_nas')->put('GATE_CLIP.mp4', $mp4Bytes);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), ['paths' => ['GATE_CLIP.mp4']])
            ->assertCreated();

        $evidence = IncidentEvidence::firstOrFail();

        // Full 200 stream allowed for Viewer/Reporter
        $fullRes = $this->actingAs($this->viewer)
            ->get(route('incidents.evidences.stream', [$incident, $evidence]));

        $fullRes->assertOk()
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('Content-Length', (string) $totalLength);
        $this->assertSame($mp4Bytes, $fullRes->streamedContent());

        // Partial 206 Range request for browser video seeking
        $rangeRes = $this->actingAs($this->viewer)
            ->withHeaders(['Range' => 'bytes=0-15'])
            ->get(route('incidents.evidences.stream', [$incident, $evidence]));

        $rangeRes->assertStatus(206)
            ->assertHeader('Content-Range', "bytes 0-15/{$totalLength}")
            ->assertHeader('Content-Length', '16');
        $this->assertSame(substr($mp4Bytes, 0, 16), $rangeRes->streamedContent());

        // Out-of-bounds range returns 416
        $this->actingAs($this->viewer)
            ->withHeaders(['Range' => 'bytes=99999-100000'])
            ->get(route('incidents.evidences.stream', [$incident, $evidence]))
            ->assertStatus(416);

        // Cross-incident scoped binding returns 404
        $this->actingAs($this->viewer)
            ->get(route('incidents.evidences.stream', [$otherIncident, $evidence]))
            ->assertNotFound();
    }

    public function test_video_snapshot_saved_to_private_storage_chronology_crud_and_visual_pdf_export(): void
    {
        $incident = $this->createIncident();
        $jpegBytes = $this->makeValidJpegBinary();
        $mp4Bytes = $this->makeMinimalMp4Binary();

        Storage::disk('incident_nas')->put('CAM01_PHOTO.jpg', $jpegBytes);
        Storage::disk('incident_nas')->put('CAM04_VIDEO.mp4', $mp4Bytes);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), [
                'paths' => ['CAM01_PHOTO.jpg', 'CAM04_VIDEO.mp4'],
            ])
            ->assertCreated();

        $photoEvidence = IncidentEvidence::where('original_filename', 'CAM01_PHOTO.jpg')->firstOrFail();
        $videoEvidence = IncidentEvidence::where('original_filename', 'CAM04_VIDEO.mp4')->firstOrFail();

        // Save HTML5 canvas snapshot into private local storage (NAS remains untouched/read-only)
        $dataUrl = 'data:image/jpeg;base64,'.base64_encode($jpegBytes);
        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.snapshot.store', [$incident, $videoEvidence]), [
                'snapshot' => $dataUrl,
            ])
            ->assertOk()
            ->assertJsonPath('data.has_snapshot', true);

        $videoEvidence->refresh();
        $this->assertNotNull($videoEvidence->snapshot_path);
        Storage::disk('local')->assertExists($videoEvidence->snapshot_path);

        // Stream saved snapshot
        $this->actingAs($this->viewer)
            ->get(route('incidents.evidences.snapshot.show', [$incident, $videoEvidence]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        // Add chronology entries
        $this->actingAs($this->operator)
            ->post(route('incidents.chronologies.store', $incident), [
                'evidence_id' => $videoEvidence->id,
                'event_time' => '2026-12-17 14:25:00',
                'camera_or_location' => 'CAM-04 North Fence',
                'action_tag' => 'Intrusion',
                'description' => 'Subject crossed outer fence line.',
                'include_in_pdf' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($this->operator)
            ->post(route('incidents.chronologies.store', $incident), [
                'evidence_id' => $photoEvidence->id,
                'event_time' => '2026-12-17 14:20:00',
                'camera_or_location' => 'CAM-01 Gate Entrance',
                'action_tag' => 'Initial Sighting',
                'description' => 'Suspicious approach captured on gate camera.',
                'include_in_pdf' => 1,
            ])
            ->assertRedirect();

        $this->actingAs($this->operator)
            ->post(route('incidents.chronologies.store', $incident), [
                'evidence_id' => null,
                'event_time' => '2026-12-17 14:27:00',
                'camera_or_location' => 'Security Radio CH-2',
                'action_tag' => 'HT Coordination',
                'description' => 'Internal dispatch check (excluded from PDF).',
                'include_in_pdf' => 0,
            ])
            ->assertRedirect();

        $ordered = $incident->chronologies()->get();
        $this->assertCount(3, $ordered);
        $this->assertSame('Initial Sighting', $ordered[0]->action_tag);
        $this->assertSame('Intrusion', $ordered[1]->action_tag);

        // Export visual chronology PDF (only 2 entries included)
        $pdfRes = $this->actingAs($this->viewer)
            ->get(route('incidents.chronologies.export-pdf', $incident));

        $pdfRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        $exportEvent = IncidentEvent::where('incident_id', $incident->id)
            ->where('event_type', 'chronology_pdf_exported')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(2, $exportEvent->metadata['entries_count']);

        // Incident detail page renders the Local/NAS Browser UI
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Pilih dari Folder Lokal / NAS')
            ->assertSee('CAM04_VIDEO.mp4')
            ->assertSee('Export PDF Kronologi');
    }

    public function test_rbac_blocks_viewer_writes_and_locks_operator_when_incident_is_closed_or_verified(): void
    {
        $openIncident = $this->createIncident();
        $jpegBytes = $this->makeValidJpegBinary();
        Storage::disk('incident_nas')->put('AUDIT_KEEP.jpg', $jpegBytes);

        // Viewer/Reporter cannot browse/link or add chronology
        $this->actingAs($this->viewer)
            ->getJson(route('incidents.evidences.browse', $openIncident))
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->postJson(route('incidents.evidences.link', $openIncident), ['paths' => ['AUDIT_KEEP.jpg']])
            ->assertForbidden();

        $this->actingAs($this->viewer)
            ->postJson(route('incidents.chronologies.store', $openIncident), [
                'event_time' => '2026-12-17 14:30:00',
                'description' => 'Viewer attempting write',
            ])
            ->assertForbidden();

        // Technician lacks incidents.update permission
        $this->actingAs($this->technician)
            ->postJson(route('incidents.chronologies.store', $openIncident), [
                'event_time' => '2026-12-17 14:30:00',
                'description' => 'Technician attempting write',
            ])
            ->assertForbidden();

        // Closed incident locks Operator CCTV, allows SRV Engineer override
        $closedIncident = $this->createIncident([
            'incident_number' => 'INC-20261217-0055',
            'status' => IncidentStatus::CLOSED,
            'closed_at' => Carbon::now(),
        ]);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.chronologies.store', $closedIncident), [
                'event_time' => '2026-12-17 15:00:00',
                'description' => 'Operator edit after close',
            ])
            ->assertForbidden();

        $this->actingAs($this->engineer)
            ->postJson(route('incidents.chronologies.store', $closedIncident), [
                'event_time' => '2026-12-17 15:00:00',
                'description' => 'Supervisor post-closure addendum',
            ])
            ->assertCreated();

        // Closed incident locks Operator CCTV from linking evidence, allows SRV Engineer to link & unlink (original file preserved)
        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $closedIncident), ['paths' => ['AUDIT_KEEP.jpg']])
            ->assertForbidden();

        $this->actingAs($this->engineer)
            ->postJson(route('incidents.evidences.link', $closedIncident), ['paths' => ['AUDIT_KEEP.jpg']])
            ->assertCreated();

        $ev = IncidentEvidence::where('incident_id', $closedIncident->id)->firstOrFail();

        $this->actingAs($this->engineer)
            ->deleteJson(route('incidents.evidences.destroy', [$closedIncident, $ev]))
            ->assertOk();

        $this->assertSoftDeleted('incident_evidences', ['id' => $ev->id]);
        Storage::disk('incident_nas')->assertExists('AUDIT_KEEP.jpg');

        // Unclosed incident remains editable by Operator CCTV even if historical supervisor_verified_at is set
        $historicallyVerifiedIncident = $this->createIncident([
            'incident_number' => 'INC-20261217-0066',
            'supervisor_verified_at' => Carbon::now(),
            'supervisor_verified_by' => $this->engineer->id,
        ]);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $historicallyVerifiedIncident), ['paths' => ['AUDIT_KEEP.jpg']])
            ->assertCreated();

        // Chronology entry update & delete by operator on open incident
        $entry = IncidentChronology::create([
            'incident_id' => $openIncident->id,
            'event_time' => Carbon::parse('2026-12-17 14:35:00'),
            'description' => 'Initial draft note',
            'include_in_pdf' => true,
            'created_by' => $this->operator->id,
        ]);

        $this->actingAs($this->operator)
            ->patchJson(route('incidents.chronologies.update', [$openIncident, $entry]), [
                'description' => 'Refined operational note',
                'include_in_pdf' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.include_in_pdf', false);

        $this->actingAs($this->operator)
            ->deleteJson(route('incidents.chronologies.destroy', [$openIncident, $entry]))
            ->assertOk();

        $this->assertDatabaseMissing('incident_chronologies', ['id' => $entry->id]);
    }

    public function test_operator_can_change_local_directory_while_preserving_old_linked_videos_and_blocking_unsafe_roots(): void
    {
        $incident = $this->createIncident();
        $mp4Bytes = $this->makeMinimalMp4Binary();

        $dirA = sys_get_temp_dir().DIRECTORY_SEPARATOR.'srv_ops_dir_a_'.uniqid();
        $dirB = sys_get_temp_dir().DIRECTORY_SEPARATOR.'srv_ops_dir_b_'.uniqid();
        mkdir($dirA, 0777, true);
        mkdir($dirB, 0777, true);

        try {
            file_put_contents($dirA.DIRECTORY_SEPARATOR.'video_a.mp4', $mp4Bytes);
            file_put_contents($dirB.DIRECTORY_SEPARATOR.'video_b.mp4', $mp4Bytes);

            // Viewer cannot change directory
            $this->actingAs($this->viewer)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => $dirA,
                ])
                ->assertForbidden();

            // Non-existent path & Laravel app root are rejected
            $this->actingAs($this->operator)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => $dirA.'_does_not_exist',
                ])
                ->assertStatus(422);

            $this->actingAs($this->operator)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => base_path(),
                ])
                ->assertStatus(422);

            // Switch to Dir A (even with Windows "Copy as path" quotes) and link video_a.mp4
            $this->actingAs($this->operator)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => '"'.$dirA.'"',
                ])
                ->assertOk()
                ->assertJsonPath('data.root_path', realpath($dirA))
                ->assertJsonPath('data.listing.files.0.name', 'video_a.mp4');

            $this->actingAs($this->operator)
                ->postJson(route('incidents.evidences.link', $incident), [
                    'paths' => ['video_a.mp4'],
                ])
                ->assertCreated();

            $evA = IncidentEvidence::where('original_filename', 'video_a.mp4')->firstOrFail();

            // Switch to Dir B and link video_b.mp4
            $this->actingAs($this->operator)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => $dirB,
                ])
                ->assertOk()
                ->assertJsonPath('data.listing.files.0.name', 'video_b.mp4');

            $this->actingAs($this->operator)
                ->postJson(route('incidents.evidences.link', $incident), [
                    'paths' => ['video_b.mp4'],
                ])
                ->assertCreated();

            // Previously linked video_a.mp4 from Dir A STILL streams cleanly after switching to Dir B
            $streamA = $this->actingAs($this->viewer)
                ->get(route('incidents.evidences.stream', [$incident, $evA]));
            $streamA->assertOk();
            $this->assertSame($mp4Bytes, $streamA->streamedContent());

            // Audit events recorded
            $this->assertSame(
                2,
                IncidentEvent::where('incident_id', $incident->id)->where('event_type', 'evidence_root_changed')->count()
            );

            // Reset back to default
            $this->actingAs($this->operator)
                ->patchJson(route('incidents.evidences.directory.update', $incident), [
                    'root_path' => '',
                ])
                ->assertOk()
                ->assertJsonPath('data.has_custom_root', false);
        } finally {
            @unlink($dirA.DIRECTORY_SEPARATOR.'video_a.mp4');
            @unlink($dirB.DIRECTORY_SEPARATOR.'video_b.mp4');
            @rmdir($dirA);
            @rmdir($dirB);
        }
    }

    public function test_incident_report_can_be_forwarded_via_email_with_full_pdf_and_audit_log(): void
    {
        Mail::fake();

        $incident = $this->createIncident([
            'resolution_notes' => 'Area secured and patrol increased at North Gate.',
        ]);

        // Unauthenticated request is rejected
        $this->postJson(route('incidents.chronologies.send-email', $incident), [
            'to' => 'manager@example.com',
        ])->assertUnauthorized();

        $jpegBytes = $this->makeValidJpegBinary();
        Storage::disk('incident_nas')->put('CAM02_GATE.jpg', $jpegBytes);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), [
                'paths' => ['CAM02_GATE.jpg'],
            ])
            ->assertCreated();

        $photoEvidence = IncidentEvidence::where('original_filename', 'CAM02_GATE.jpg')->firstOrFail();

        IncidentChronology::create([
            'incident_id' => $incident->id,
            'evidence_id' => $photoEvidence->id,
            'event_time' => Carbon::parse('2026-12-17 14:22:00'),
            'camera_or_location' => 'CAM-02 North Gate',
            'action_tag' => 'Detection',
            'description' => 'Unidentified vehicle paused outside gate.',
            'include_in_pdf' => true,
            'created_by' => $this->operator->id,
        ]);

        IncidentStakeholder::create([
            'incident_id' => $incident->id,
            'department' => 'BKO',
            'department_description' => 'Coordination with on-duty police',
            'pic_name' => 'Pak Hendra',
            'status' => StakeholderStatus::IN_PROGRESS,
            'action_summary' => 'Patrol unit dispatched to North Gate.',
            'updated_by' => $this->operator->id,
        ]);

        IncidentStakeholder::create([
            'incident_id' => $incident->id,
            'department' => 'UMT',
            'department_description' => 'Utilities',
            'status' => StakeholderStatus::NOT_CONTACTED,
            'updated_by' => $this->operator->id,
        ]);

        // Detail page renders top control bar, email forwarding, full PDF controls, and collapsible audit history
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Forward ke Email')
            ->assertSee('Copy Ringkasan Email')
            ->assertSee('Export Full PDF')
            ->assertSee('Ubah Status')
            ->assertSee('incident-audit-history-panel')
            ->assertDontSee('Supervisor Verification')
            ->assertSee('mailto:');

        // Full PDF export records active stakeholder count (excludes NOT_CONTACTED)
        $pdfRes = $this->actingAs($this->viewer)
            ->get(route('incidents.chronologies.export-pdf', $incident));

        $pdfRes->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        $pdfAudit = IncidentEvent::where('incident_id', $incident->id)
            ->where('event_type', 'chronology_pdf_exported')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(1, $pdfAudit->metadata['entries_count']);
        $this->assertSame(1, $pdfAudit->metadata['stakeholders_count']);

        // User without incidents.view permission is forbidden
        $noRoleUser = User::factory()->create(['name' => 'No Role User']);
        $this->actingAs($noRoleUser)
            ->postJson(route('incidents.chronologies.send-email', $incident), [
                'to' => 'manager@example.com',
            ])
            ->assertForbidden();

        // Invalid email format returns 422
        $this->actingAs($this->operator)
            ->postJson(route('incidents.chronologies.send-email', $incident), [
                'to' => 'valid@example.com, not-an-email',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['to']);

        // Send email with multiple To/CC and Full PDF attachment
        $this->actingAs($this->operator)
            ->postJson(route('incidents.chronologies.send-email', $incident), [
                'to' => 'manager@example.com; head.security@example.com',
                'cc' => 'spv.cctv@example.com, ops.lead@example.com',
                'intro_notes' => 'Mohon tinjauan manajemen untuk insiden perimeter utara.',
                'attach_pdf' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('data.attached_pdf', true)
            ->assertJsonPath('data.to', ['manager@example.com', 'head.security@example.com'])
            ->assertJsonPath('data.cc', ['spv.cctv@example.com', 'ops.lead@example.com']);

        Mail::assertSent(IncidentReportMail::class, function (IncidentReportMail $mail): bool {
            return $mail->hasTo('manager@example.com')
                && $mail->hasTo('head.security@example.com')
                && $mail->hasCc('spv.cctv@example.com')
                && $mail->hasCc('ops.lead@example.com')
                && count($mail->attachments()) === 1
                && $mail->introNotes === 'Mohon tinjauan manajemen untuk insiden perimeter utara.';
        });

        $emailAudit = IncidentEvent::where('incident_id', $incident->id)
            ->where('event_type', 'incident_emailed')
            ->latest('id')
            ->firstOrFail();

        $this->assertTrue($emailAudit->metadata['attached_pdf']);
        $this->assertSame(['manager@example.com', 'head.security@example.com'], $emailAudit->metadata['to']);
        $this->assertSame(['spv.cctv@example.com', 'ops.lead@example.com'], $emailAudit->metadata['cc']);
        $this->assertNotNull($emailAudit->metadata['pdf_filename']);

        // Send email without PDF attachment (also verifies Viewer/Reporter can forward report)
        Mail::fake();
        $this->actingAs($this->viewer)
            ->postJson(route('incidents.chronologies.send-email', $incident), [
                'to' => 'director@example.com',
                'attach_pdf' => 0,
            ])
            ->assertOk()
            ->assertJsonPath('data.attached_pdf', false);

        Mail::assertSent(IncidentReportMail::class, function (IncidentReportMail $mail): bool {
            return $mail->hasTo('director@example.com')
                && count($mail->attachments()) === 0;
        });
    }

    public function test_forensic_timeline_tags_crud_rbac_locking_audit_and_composite_snapshot(): void
    {
        $incident = $this->createIncident();
        $otherIncident = $this->createIncident(['incident_number' => 'INC-20261217-0199']);
        $mp4Bytes = $this->makeMinimalMp4Binary();
        $jpegBytes = $this->makeValidJpegBinary();

        Storage::disk('incident_nas')->put('CAM04_FORENSIC.mp4', $mp4Bytes);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.link', $incident), ['paths' => ['CAM04_FORENSIC.mp4']])
            ->assertCreated();

        $video = IncidentEvidence::where('original_filename', 'CAM04_FORENSIC.mp4')->firstOrFail();

        // Detail page renders Forensic Player UI markers
        $this->actingAs($this->operator)
            ->get(route('incidents.show', $incident))
            ->assertOk()
            ->assertSee('Forensic Player')
            ->assertSee('Timeline Tags')
            ->assertSee('+ Tag Detik Ini')
            ->assertSee('Ambil Snapshot untuk PDF');

        // Validation rejects invalid payload
        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.tags.store', [$incident, $video]), [
                'timestamp_seconds' => -5,
                'label' => '',
                'color' => 'neon_pink',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['timestamp_seconds', 'label', 'color']);

        // Viewer/Reporter is read-only and cannot add tags
        $this->actingAs($this->viewer)
            ->postJson(route('incidents.evidences.tags.store', [$incident, $video]), [
                'timestamp_seconds' => 12.5,
                'label' => 'Viewer tag attempt',
                'color' => 'red',
            ])
            ->assertForbidden();

        // Operator CCTV creates timeline tag
        $tagRes = $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.tags.store', [$incident, $video]), [
                'timestamp_seconds' => 14.28,
                'label' => 'Terduga pelaku keluar gerbang 4',
                'color' => 'red',
            ]);

        $tagRes->assertCreated()
            ->assertJsonPath('data.formatted_timestamp', '00:14.280')
            ->assertJsonPath('data.label', 'Terduga pelaku keluar gerbang 4')
            ->assertJsonPath('data.color', 'red');

        $tagId = $tagRes->json('data.id');
        $tag = IncidentEvidenceTag::findOrFail($tagId);

        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'evidence_tag_added',
        ]);

        // Cross-incident scoped binding returns 404
        $this->actingAs($this->operator)
            ->deleteJson(route('incidents.evidences.tags.destroy', [$otherIncident, $video, $tag]))
            ->assertNotFound();

        // Viewer cannot delete tag
        $this->actingAs($this->viewer)
            ->deleteJson(route('incidents.evidences.tags.destroy', [$incident, $video, $tag]))
            ->assertForbidden();

        // Composite snapshot store returns serialized tags alongside snapshot metadata
        $dataUrl = 'data:image/jpeg;base64,'.base64_encode($jpegBytes);
        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.snapshot.store', [$incident, $video]), [
                'snapshot' => $dataUrl,
            ])
            ->assertOk()
            ->assertJsonPath('data.has_snapshot', true)
            ->assertJsonCount(1, 'data.tags')
            ->assertJsonPath('data.tags.0.label', 'Terduga pelaku keluar gerbang 4');

        // Closing incident locks Operator CCTV from adding/deleting tags, while SRV Engineer override works
        $incident->update(['status' => IncidentStatus::CLOSED, 'closed_at' => Carbon::now()]);

        $this->actingAs($this->operator)
            ->postJson(route('incidents.evidences.tags.store', [$incident, $video]), [
                'timestamp_seconds' => 30.0,
                'label' => 'Operator tag after close',
            ])
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->deleteJson(route('incidents.evidences.tags.destroy', [$incident, $video, $tag]))
            ->assertForbidden();

        $this->actingAs($this->engineer)
            ->deleteJson(route('incidents.evidences.tags.destroy', [$incident, $video, $tag]))
            ->assertOk();

        $this->assertDatabaseMissing('incident_evidence_tags', ['id' => $tagId]);
        $this->assertDatabaseHas('incident_events', [
            'incident_id' => $incident->id,
            'event_type' => 'evidence_tag_deleted',
        ]);
    }
}
