<?php

namespace Tests\Feature;

use App\Enums\FootageRequestStatus;
use App\Enums\RoomAccessRequestStatus;
use App\Enums\RoomVisitStatus;
use App\Mail\RoomAccessStatusMail;
use App\Models\FootageRequest;
use App\Models\FootageRequestEvent;
use App\Models\HandoverOwnershipTransfer;
use App\Models\RoomAccessRequest;
use App\Models\RoomVisitLog;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\User;
use App\Services\IntegratedHandoverService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ShiftTeamSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FootageAndRoomAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $engineer;

    protected User $executiveSecurity;

    protected User $operator;

    protected User $technician;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->engineer = User::factory()->create(['name' => 'Surveillance Engineer Lead']);
        $this->engineer->assignRole('SRV Engineer');

        $this->executiveSecurity = User::factory()->create(['name' => 'Executive Security Lead']);
        $this->executiveSecurity->assignRole('Executive Security');

        $this->operator = User::factory()->create(['name' => 'Operator Control Room']);
        $this->operator->assignRole('Operator CCTV');

        $this->technician = User::factory()->create(['name' => 'Field Technician']);
        $this->technician->assignRole('Technician');
    }

    public function test_footage_request_full_lifecycle_and_audit_trail(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('incident_scene.jpg', 800, 600);

        // 1. Operator submits a Footage Request
        $response = $this->actingAs($this->operator)->post(route('footage-requests.store'), [
            'requester_type' => 'internal',
            'requester_name' => 'Security Officer Budi',
            'employee_id' => 'EMP-9001',
            'department' => 'Physical Security',
            'contact_number' => '08123456789',
            'email' => 'budi@example.com',
            'incident_at' => Carbon::now()->subHours(4)->format('Y-m-d H:i:s'),
            'incident_location' => 'BIP Traffic - Gate 1',
            'camera_location' => 'Gate 1 North Pole',
            'camera_id' => 'CAM-BIP-01',
            'footage_start_at' => Carbon::now()->subHours(5)->format('Y-m-d H:i:s'),
            'footage_end_at' => Carbon::now()->subHours(3)->format('Y-m-d H:i:s'),
            'purpose' => 'Vehicle Barrier Collision Investigation',
            'description' => 'Need footage of truck hitting barrier arm at Gate 1.',
            'evidence_photos' => [$photo],
        ]);

        $footageRequest = FootageRequest::firstOrFail();
        $response->assertRedirect(route('footage-requests.show', $footageRequest));

        $this->assertSame(FootageRequestStatus::SUBMITTED, $footageRequest->status);
        $this->assertSame('pending', $footageRequest->approval_status);
        $this->assertCount(1, $footageRequest->supporting_documents);
        $this->assertFalse($footageRequest->canReleaseFootage());

        // 2. Footage cannot be downloaded before approval
        $this->actingAs($this->engineer)
            ->get(route('footage-requests.download', $footageRequest))
            ->assertRedirect();

        $this->assertDatabaseHas('footage_request_events', [
            'footage_request_id' => $footageRequest->id,
            'event_type' => 'unauthorized_release_blocked',
        ]);

        // 3. Operator verifies the request (Submitted -> Verification)
        $this->actingAs($this->operator)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'verification',
            'notes' => 'Camera CAM-BIP-01 recording confirmed available.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::VERIFICATION, $footageRequest->status);

        // 4. Operator queues for approval (Verification -> Approval)
        $this->actingAs($this->operator)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'approval',
            'notes' => 'Escalated for Executive Security / Engineer approval.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::APPROVAL, $footageRequest->status);

        // 5. Operator directly approves footage release (single-level Operator approval -> Processing)
        $this->actingAs($this->operator)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'processing',
            'assigned_engineer_id' => $this->engineer->id,
            'notes' => 'Approved by Operator for internal investigation.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::PROCESSING, $footageRequest->status);
        $this->assertSame('approved', $footageRequest->approval_status);
        $this->assertSame($this->operator->id, $footageRequest->approved_by);

        // 7. Assigned Surveillance Engineer marks Ready for Review (Processing -> Ready for Review)
        $this->actingAs($this->engineer)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'ready_for_review',
            'footage_storage_location' => 'NAS-VAULT-01/2026/FR-0001.mp4',
            'processing_notes' => 'Clip exported and watermarked.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::READY_FOR_REVIEW, $footageRequest->status);
        $this->assertTrue($footageRequest->canReleaseFootage());

        // 8. Controlled download is now permitted and audited
        $downloadResp = $this->actingAs($this->engineer)
            ->get(route('footage-requests.download', $footageRequest));
        $downloadResp->assertOk();
        $downloadResp->assertSee($footageRequest->request_number);

        $this->assertDatabaseHas('footage_request_events', [
            'footage_request_id' => $footageRequest->id,
            'event_type' => 'footage_downloaded',
            'actor_id' => $this->engineer->id,
        ]);

        // 9. Engineer delivers footage (Ready for Review -> Delivered)
        $this->actingAs($this->engineer)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'delivered',
            'delivery_method' => 'Encrypted Vault Link',
            'notes' => 'Delivered link to Security Officer Budi.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::DELIVERED, $footageRequest->status);

        // 10. Complete request (Delivered -> Completed)
        $this->actingAs($this->engineer)->post(route('footage-requests.transition', $footageRequest), [
            'target_status' => 'completed',
            'notes' => 'Signed receipt archived.',
        ])->assertRedirect(route('footage-requests.show', $footageRequest));

        $footageRequest->refresh();
        $this->assertSame(FootageRequestStatus::COMPLETED, $footageRequest->status);
        $this->assertSame('completed', $footageRequest->final_status);
        $this->assertNotNull($footageRequest->completed_at);
    }

    public function test_public_cctv_room_access_request_internal_and_external_and_qr_generation(): void
    {
        Mail::fake();

        // Unauthenticated public user can view the public request form
        $this->get(route('public.access-request.create'))
            ->assertOk()
            ->assertSee('CCTV Operator Room Access Request');

        // Submit External Access Request with group visitors without logging in
        $response = $this->post(route('public.access-request.store'), [
            'requester_type' => 'external',
            'company_organization' => 'PT Fiber Nusantara',
            'visitor_name' => 'Andi Pratama',
            'position' => 'Lead Splicer',
            'identity_number' => 'ID-320199281',
            'contact_number' => '0811998877',
            'email' => 'andi@fibernusantara.co.id',
            'visit_purpose' => 'Core Switch Uplink Patch Verification',
            'visit_date' => Carbon::today()->toDateString(),
            'planned_check_in_at' => Carbon::now()->addHour()->format('Y-m-d H:i:s'),
            'planned_check_out_at' => Carbon::now()->addHours(3)->format('Y-m-d H:i:s'),
            'number_of_visitors' => 2,
            'visitor_list' => "Rian Hidayat\n",
            'internal_host_name' => 'Surveillance Engineer Lead',
        ]);

        $accessRequest = RoomAccessRequest::firstOrFail();
        $response->assertRedirect(route('public.access-request.track', [
            'request_number' => $accessRequest->request_number,
            'tracking_token' => $accessRequest->tracking_token,
        ]));

        // Public user can track status using secure reference
        $this->get(route('public.access-request.track', [
            'request_number' => $accessRequest->request_number,
            'tracking_token' => $accessRequest->tracking_token,
        ]))
            ->assertOk()
            ->assertSee($accessRequest->request_number)
            ->assertSee('Submitted');

        // Public user with wrong tracking token cannot see request details
        $this->get(route('public.access-request.track', [
            'request_number' => $accessRequest->request_number,
            'tracking_token' => 'WRONG-TOKEN-0000',
        ]))
            ->assertOk()
            ->assertSee('No matching access request found');

        // Public user cannot access internal room access dashboard
        $this->get(route('room-access.dashboard'))->assertRedirect(route('login'));

        // Single-level Operator Approval: Submitted -> Approved directly by Operator
        $this->actingAs($this->operator)->post(route('room-access.requests.transition', $accessRequest), [
            'target_status' => 'approved',
            'notes' => 'Approved by Operator for CCTV room entry.',
        ])->assertRedirect();

        $accessRequest->refresh();
        $this->assertSame(RoomAccessRequestStatus::APPROVED, $accessRequest->status);
        $this->assertNotNull($accessRequest->qr_token);

        // Verify that notification email with visit time was dispatched to requester
        Mail::assertSent(RoomAccessStatusMail::class, function ($mail) use ($accessRequest) {
            return $mail->accessRequest->id === $accessRequest->id
                && $mail->hasTo('andi@fibernusantara.co.id');
        });

        // Test Operator manual resend of notification email
        $this->actingAs($this->operator)
            ->post(route('room-access.requests.send-email', $accessRequest), [
                'email' => 'andi.updated@fibernusantara.co.id',
                'custom_notes' => 'Silakan hadir 10 menit sebelum jadwal.',
            ])
            ->assertRedirect();

        Mail::assertSent(RoomAccessStatusMail::class, function ($mail) {
            return $mail->hasTo('andi.updated@fibernusantara.co.id');
        });

        // Two scheduled RoomVisitLog entries should be auto-generated (Andi Pratama + Rian Hidayat)
        $this->assertCount(2, $accessRequest->visitLogs);

        // Public tracker now shows the generated QR token
        $this->get(route('public.access-request.track', [
            'request_number' => $accessRequest->request_number,
            'tracking_token' => $accessRequest->tracking_token,
        ]))
            ->assertOk()
            ->assertSee($accessRequest->qr_token);
    }

    public function test_room_visit_log_qr_checkin_walkin_overdue_and_operator_dashboard(): void
    {
        // Create and approve an internal access request
        $this->post(route('public.access-request.store'), [
            'requester_type' => 'internal',
            'requester_name' => 'Dina Kusuma',
            'employee_id' => 'EMP-3011',
            'department' => 'IT Network',
            'contact_number' => '0812000111',
            'visit_purpose' => 'Firewall Inspection',
            'visit_date' => Carbon::today()->toDateString(),
            'planned_check_in_at' => Carbon::now()->subHours(3)->format('Y-m-d H:i:s'),
            'planned_check_out_at' => Carbon::now()->subHour()->format('Y-m-d H:i:s'), // already past planned checkout
            'number_of_visitors' => 1,
            'internal_host_name' => 'Surveillance Engineer Lead',
        ]);

        $accessRequest = RoomAccessRequest::firstOrFail();

        $this->actingAs($this->engineer)->post(route('room-access.requests.transition', $accessRequest), [
            'target_status' => 'host_verification',
        ]);
        $this->actingAs($this->engineer)->post(route('room-access.requests.transition', $accessRequest), [
            'target_status' => 'security_review',
        ]);
        $this->actingAs($this->engineer)->post(route('room-access.requests.transition', $accessRequest), [
            'target_status' => 'approved',
        ]);

        $accessRequest->refresh();

        // Operator checks in visitor using approved QR code
        $this->actingAs($this->operator)->post(route('room-access.visits.check-in-qr'), [
            'qr_token' => $accessRequest->qr_token,
            'remarks' => 'Verified employee badge at CCTV room door.',
        ])->assertRedirect();

        $visitLog = RoomVisitLog::where('room_access_request_id', $accessRequest->id)->firstOrFail();
        $this->assertSame(RoomVisitStatus::CHECKED_IN, $visitLog->status);
        $this->assertSame($this->operator->id, $visitLog->operator_on_duty_id);

        // Operator registers an exceptional Walk-in visitor (Operator has walk-in authorization permission)
        $this->actingAs($this->operator)->post(route('room-access.visits.walk-in'), [
            'visitor_name' => 'Hendra Wijaya',
            'visitor_type' => 'internal',
            'department_or_company' => 'Facility Management',
            'identity_reference' => 'EMP-7788',
            'visit_purpose' => 'Emergency AC Leakage Check in Server Rack',
            'host_pic_name' => 'Operator Control Room',
            'walk_in_justification' => 'Urgent water drip above NVR rack.',
            'immediate_check_in' => true,
        ])->assertRedirect();

        $walkInLog = RoomVisitLog::where('is_walk_in', true)->firstOrFail();
        // Since Operator has single-level approval & walk-in authorization, it is immediately approved & checked in
        $this->assertSame('approved', $walkInLog->walk_in_auth_status);
        $this->assertSame(RoomVisitStatus::CHECKED_IN, $walkInLog->status);

        // Operator Dashboard displays Overdue alert for Dina Kusuma and active walk-in Hendra Wijaya
        $dashboardResp = $this->actingAs($this->operator)->get(route('room-access.dashboard'));
        $dashboardResp->assertOk()
            ->assertSee('OVERDUE VISITOR ALERT')
            ->assertSee('Dina Kusuma')
            ->assertSee('Hendra Wijaya');

        // Operator checks out Dina Kusuma
        $this->actingAs($this->operator)->post(route('room-access.visits.check-out', $visitLog), [
            'remarks' => 'Inspection completed and badge returned.',
        ])->assertRedirect();

        $visitLog->refresh();
        $this->assertSame(RoomVisitStatus::CHECKED_OUT, $visitLog->status);
        $this->assertNotNull($visitLog->actual_check_out_at);
    }

    public function test_reporting_and_exports_and_rbac_boundaries(): void
    {
        // Surveillance Engineer & Operator can access Reports, Excel export, and PDF export
        foreach (['daily', 'weekly', 'monthly', 'yearly'] as $period) {
            $this->actingAs($this->engineer)
                ->get(route('reports.footage-room-access', ['period' => $period]))
                ->assertOk()
                ->assertSee('Footage Request &amp; CCTV Room Access Reports', false);
        }

        $excelResp = $this->actingAs($this->engineer)
            ->get(route('reports.footage-room-access.export-excel', ['period' => 'monthly']));
        $excelResp->assertOk();
        $this->assertStringContainsString('text/csv', (string) $excelResp->headers->get('Content-Type'));

        $pdfResp = $this->actingAs($this->engineer)
            ->get(route('reports.footage-room-access.export-pdf', ['period' => 'monthly']));
        $pdfResp->assertOk();
        $this->assertSame('application/pdf', $pdfResp->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdfResp->getContent());

        // Technician is strictly forbidden from accessing confidential Footage Requests or Room Access records
        $this->actingAs($this->technician)->get(route('footage-requests.index'))->assertForbidden();
        $this->actingAs($this->technician)->get(route('footage-requests.create'))->assertForbidden();
        $this->actingAs($this->technician)->get(route('room-access.dashboard'))->assertForbidden();
        $this->actingAs($this->technician)->get(route('room-access.requests.index'))->assertForbidden();
        $this->actingAs($this->technician)->get(route('room-access.visits.index'))->assertForbidden();
        $this->actingAs($this->technician)->get(route('reports.footage-room-access'))->assertForbidden();
    }

    public function test_pending_footage_requests_transfer_to_next_shift_on_handover(): void
    {
        $this->seed(ShiftTeamSeeder::class);

        $teamA = ShiftTeam::where('code', 'TEAM_A')->firstOrFail();
        $teamB = ShiftTeam::where('code', 'TEAM_B')->firstOrFail();

        $officerA = ShiftOfficer::create([
            'shift_team_id' => $teamA->id,
            'name' => 'Operator Shift A',
            'employee_code' => 'OFF-A',
            'user_id' => $this->operator->id,
            'is_active' => true,
        ]);

        $incomingUser = User::factory()->create(['name' => 'Operator Shift B']);
        $incomingUser->assignRole('Operator CCTV');
        $officerB = ShiftOfficer::create([
            'shift_team_id' => $teamB->id,
            'name' => 'Operator Shift B',
            'employee_code' => 'OFF-B',
            'user_id' => $incomingUser->id,
            'is_active' => true,
        ]);

        // Create pending footage request created under Shift A
        $pendingRequest = FootageRequest::create([
            'request_number' => 'FR-20261102-0088',
            'requester_type' => 'internal',
            'requester_name' => 'Ahmad Fajar',
            'contact_number' => '0812345678',
            'footage_start_at' => Carbon::now()->subHours(3),
            'footage_end_at' => Carbon::now()->subHours(2),
            'purpose' => 'Investigate lost asset in loading dock',
            'description' => 'Dock camera 3 feed requested',
            'requested_by' => $this->operator->id,
            'status' => FootageRequestStatus::SUBMITTED,
            'operational_team_id' => $teamA->id,
            'operational_officer_id' => $officerA->id,
            'operational_assigned_at' => Carbon::now()->subHours(3),
        ]);

        // Create completed footage request that should not be carried over
        $completedRequest = FootageRequest::create([
            'request_number' => 'FR-20261102-0089',
            'requester_type' => 'internal',
            'requester_name' => 'Rina Sasmita',
            'contact_number' => '0812987654',
            'footage_start_at' => Carbon::now()->subHours(10),
            'footage_end_at' => Carbon::now()->subHours(9),
            'purpose' => 'Finished inquiry',
            'description' => 'Delivered to HR',
            'requested_by' => $this->operator->id,
            'status' => FootageRequestStatus::COMPLETED,
            'operational_team_id' => $teamA->id,
            'operational_officer_id' => $officerA->id,
        ]);

        $service = app(IntegratedHandoverService::class);

        // Before handover, outstanding includes the pending footage request
        $outstandingBefore = $service->outstanding();
        $this->assertTrue($outstandingBefore['footage_requests']->contains('id', $pendingRequest->id));
        $this->assertFalse($outstandingBefore['footage_requests']->contains('id', $completedRequest->id));

        // Shift A prepares and submits HandOver Shift to Team B
        $handover = $service->submitHandover([
            'team_id' => $teamB->id,
            'operational_notes' => 'All systems running normal, 1 pending footage request ongoing.',
            'readiness' => [],
        ], $this->operator);

        $this->assertSame($teamB->id, $handover->current_team_id);
        $this->assertSame($teamA->id, $handover->previous_team_id);

        // Shift B accepts (Take Over) the handover
        $service->takeOver($handover, $incomingUser, 'Shift taken over, dock footage inquiry will be verified.');

        // Verify pending footage request operational ownership moved to Team B and Officer B
        $pendingRequest->refresh();
        $this->assertSame($teamB->id, $pendingRequest->operational_team_id);
        $this->assertSame($officerB->id, $pendingRequest->operational_officer_id);
        $this->assertNotNull($pendingRequest->operational_assigned_at);

        // Verify completed footage request was untouched
        $completedRequest->refresh();
        $this->assertSame($teamA->id, $completedRequest->operational_team_id);
        $this->assertSame($officerA->id, $completedRequest->operational_officer_id);

        // Verify audit log HandoverOwnershipTransfer created for FootageRequest
        $this->assertDatabaseHas('handover_ownership_transfers', [
            'integrated_handover_id' => $handover->id,
            'transferable_type' => $pendingRequest->getMorphClass(),
            'transferable_id' => $pendingRequest->id,
            'record_reference' => $pendingRequest->request_number,
            'previous_team_id' => $teamA->id,
            'previous_officer_id' => $officerA->id,
            'new_team_id' => $teamB->id,
            'new_officer_id' => $officerB->id,
            'actor_id' => $incomingUser->id,
        ]);

        // Verify append-only FootageRequestEvent created
        $this->assertDatabaseHas('footage_request_events', [
            'footage_request_id' => $pendingRequest->id,
            'actor_id' => $incomingUser->id,
            'event_type' => 'operational_handover',
        ]);
    }
}
