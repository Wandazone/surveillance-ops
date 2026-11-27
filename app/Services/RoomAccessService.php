<?php

namespace App\Services;

use App\Enums\FootageRequestStatus;
use App\Enums\RoomAccessRequestStatus;
use App\Enums\RoomVisitStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Mail\RoomAccessStatusMail;
use App\Models\FootageRequest;
use App\Models\FootageRequestEvent;
use App\Models\RoomAccessRequest;
use App\Models\RoomAccessRequestEvent;
use App\Models\RoomVisitLog;
use App\Models\RoomVisitLogEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class RoomAccessService
{
    public function __construct(
        protected EvidencePhotoService $evidencePhotoService
    ) {}

    /**
     * Generate a unique Access Request ID (e.g., RAR-20261102-0001).
     */
    public function generateRequestNumber(): string
    {
        $datePrefix = 'RAR-'.Carbon::now()->format('Ymd').'-';
        $latest = RoomAccessRequest::where('request_number', 'like', $datePrefix.'%')
            ->orderByDesc('id')
            ->value('request_number');

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate a unique Room Visit Log ID (e.g., RVL-20261102-0001).
     */
    public function generateVisitLogNumber(): string
    {
        $datePrefix = 'RVL-'.Carbon::now()->format('Ymd').'-';
        $latest = RoomVisitLog::where('visit_log_number', 'like', $datePrefix.'%')
            ->orderByDesc('id')
            ->value('visit_log_number');

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new CCTV Operator Room Access Request (from public page or internal dashboard).
     *
     * @param  array<string, mixed>  $data
     */
    public function createAccessRequest(array $data, ?User $actor = null, ?Request $httpRequest = null): RoomAccessRequest
    {
        return DB::transaction(function () use ($data, $actor, $httpRequest) {
            $supportingDocs = $this->resolveSupportingDocuments($data, $actor, $httpRequest);
            $visitorList = $this->normalizeVisitorList($data['visitor_list'] ?? $data['additional_visitor_names'] ?? []);

            $requesterType = $data['requester_type'] ?? 'internal';
            $requesterName = $data['requester_name'] ?? $data['visitor_name'] ?? '';

            $accessRequest = RoomAccessRequest::create([
                'request_number' => $this->generateRequestNumber(),
                'tracking_token' => Str::upper(Str::random(16)),
                'requester_type' => $requesterType,
                'requester_name' => $requesterName,
                'employee_id' => $data['employee_id'] ?? null,
                'department' => $data['department'] ?? null,
                'company_organization' => $data['company_organization'] ?? null,
                'position' => $data['position'] ?? null,
                'identity_number' => $data['identity_number'] ?? null,
                'contact_number' => $data['contact_number'],
                'email' => $data['email'] ?? null,
                'visit_purpose' => $data['visit_purpose'],
                'visit_date' => $data['visit_date'],
                'planned_check_in_at' => $data['planned_check_in_at'],
                'planned_check_out_at' => $data['planned_check_out_at'],
                'number_of_visitors' => max(1, (int) ($data['number_of_visitors'] ?? (1 + count($visitorList)))),
                'visitor_list' => $visitorList,
                'internal_host_name' => $data['internal_host_name'],
                'internal_host_user_id' => $data['internal_host_user_id'] ?? null,
                'room_area' => $data['room_area'] ?? 'CCTV Operator Room',
                'supporting_documents' => $supportingDocs,
                'status' => RoomAccessRequestStatus::SUBMITTED,
                'created_by' => $actor?->id,
                'submitted_ip' => $httpRequest?->ip(),
            ]);

            $emailSent = $this->dispatchStatusEmail($accessRequest, 'Permohonan Diterima (Submitted)', null);

            $this->logAccessRequestEvent(
                $accessRequest,
                'submitted',
                null,
                RoomAccessRequestStatus::SUBMITTED->value,
                $actor,
                $actor ? $actor->name : ($requesterName.' (Public Portal)'),
                'CCTV Room Access Request submitted.'.($emailSent ? " Notifikasi dikirim ke email {$accessRequest->email}." : ''),
                [
                    'requester_type' => $requesterType,
                    'number_of_visitors' => $accessRequest->number_of_visitors,
                    'email_sent' => $emailSent,
                    'email_recipient' => $accessRequest->email,
                ],
                $httpRequest
            );

            return $accessRequest;
        });
    }

    /**
     * Transition a Room Access Request through its approval workflow:
     * Submitted -> Approved (by Operator) / Rejected -> Scheduled
     *
     * @param  array<string, mixed>  $data
     */
    public function transitionAccessRequest(
        RoomAccessRequest $accessRequest,
        RoomAccessRequestStatus $targetStatus,
        User $actor,
        array $data = [],
        ?Request $httpRequest = null
    ): RoomAccessRequest {
        return DB::transaction(function () use ($accessRequest, $targetStatus, $actor, $data, $httpRequest) {
            /** @var RoomAccessRequest $locked */
            $locked = RoomAccessRequest::lockForUpdate()->findOrFail($accessRequest->id);
            $currentStatus = $locked->status instanceof RoomAccessRequestStatus
                ? $locked->status
                : RoomAccessRequestStatus::from((string) $locked->status);

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new BusinessRuleViolation(
                    "Invalid access request transition from {$currentStatus->label()} to {$targetStatus->label()}."
                );
            }

            $notes = trim((string) ($data['notes'] ?? ''));
            $updates = ['status' => $targetStatus];

            // Allow Operator to set/update requester email and confirmed visit window to the CCTV Room
            if (! empty($data['email'])) {
                $updates['email'] = trim((string) $data['email']);
            }
            if (! empty($data['planned_check_in_at'])) {
                $parsedIn = Carbon::parse($data['planned_check_in_at']);
                $updates['planned_check_in_at'] = $parsedIn;
                $updates['visit_date'] = $parsedIn->toDateString();
            }
            if (! empty($data['planned_check_out_at'])) {
                $updates['planned_check_out_at'] = Carbon::parse($data['planned_check_out_at']);
            }
            if (! empty($data['room_area'])) {
                $updates['room_area'] = trim((string) $data['room_area']);
            }

            switch ($targetStatus) {
                case RoomAccessRequestStatus::HOST_VERIFICATION:
                    $updates['host_verified_by'] = $actor->id;
                    $updates['host_verified_at'] = Carbon::now();
                    $updates['host_verification_notes'] = $notes ?: 'Host verified visitor details and purpose.';
                    break;

                case RoomAccessRequestStatus::SECURITY_REVIEW:
                    if (! $locked->host_verified_by) {
                        $updates['host_verified_by'] = $actor->id;
                        $updates['host_verified_at'] = Carbon::now();
                    }
                    $updates['security_reviewed_by'] = $actor->id;
                    $updates['security_reviewed_at'] = Carbon::now();
                    $updates['security_review_notes'] = $notes ?: 'Security review completed.';
                    break;

                case RoomAccessRequestStatus::AUTHORIZED_APPROVAL:
                    if (! $locked->security_reviewed_by) {
                        $updates['security_reviewed_by'] = $actor->id;
                        $updates['security_reviewed_at'] = Carbon::now();
                    }
                    break;

                case RoomAccessRequestStatus::APPROVED:
                    $updates['approved_by'] = $actor->id;
                    $updates['approved_at'] = Carbon::now();
                    $updates['approval_notes'] = $notes ?: 'Disetujui oleh Operator untuk akses ruangan CCTV.';
                    if (! $locked->qr_token) {
                        $updates['qr_token'] = 'QR-'.$locked->request_number.'-'.Str::upper(Str::random(12));
                    }
                    break;

                case RoomAccessRequestStatus::SCHEDULED:
                    if (! $locked->approved_by) {
                        $updates['approved_by'] = $actor->id;
                        $updates['approved_at'] = Carbon::now();
                        if (! $locked->qr_token) {
                            $updates['qr_token'] = 'QR-'.$locked->request_number.'-'.Str::upper(Str::random(12));
                        }
                    }
                    break;

                case RoomAccessRequestStatus::REJECTED:
                    $reason = trim((string) ($data['rejection_reason'] ?? $notes));
                    if ($reason === '') {
                        throw new BusinessRuleViolation('A rejection reason is required when rejecting a room access request.');
                    }
                    $updates['rejection_reason'] = $reason;
                    $notes = $reason;
                    break;
            }

            $locked->update($updates);
            $locked->refresh();

            // Upon approval (or scheduling), ensure scheduled RoomVisitLog entries exist and sync their visit window
            if (in_array($targetStatus, [RoomAccessRequestStatus::APPROVED, RoomAccessRequestStatus::SCHEDULED], true)) {
                $this->ensureScheduledVisitLogsForRequest($locked, $actor);
                $locked->visitLogs()
                    ->where('status', RoomVisitStatus::SCHEDULED->value)
                    ->update([
                        'visit_date' => $locked->visit_date,
                        'planned_check_in_at' => $locked->planned_check_in_at,
                        'planned_check_out_at' => $locked->planned_check_out_at,
                        'room_area' => $locked->room_area ?: 'CCTV Operator Room',
                    ]);
            }

            $emailSent = $this->dispatchStatusEmail($locked, $targetStatus->label(), $notes ?: null);

            $visitWindowStr = ($locked->planned_check_in_at?->format('Y-m-d H:i') ?? '-')
                .' s/d '
                .($locked->planned_check_out_at?->format('Y-m-d H:i') ?? '-');

            $eventNote = $notes !== ''
                ? $notes
                : "Transitioned from {$currentStatus->label()} to {$targetStatus->label()}.";
            $eventNote .= " | Waktu Kunjungan CCTV: {$visitWindowStr}";
            if ($emailSent && $locked->email) {
                $eventNote .= " | Email notifikasi terkirim ke {$locked->email}.";
            }

            $this->logAccessRequestEvent(
                $locked,
                'status_'.$targetStatus->value,
                $currentStatus->value,
                $targetStatus->value,
                $actor,
                $actor->name,
                $eventNote,
                [
                    'qr_generated' => (bool) $locked->qr_token,
                    'email_sent' => $emailSent,
                    'email_recipient' => $locked->email,
                    'planned_check_in_at' => $locked->planned_check_in_at?->format('Y-m-d H:i:s'),
                    'planned_check_out_at' => $locked->planned_check_out_at?->format('Y-m-d H:i:s'),
                    'room_area' => $locked->room_area,
                ],
                $httpRequest
            );

            return $locked->fresh(['hostVerifier', 'securityReviewer', 'approver', 'visitLogs', 'events.actor']);
        });
    }

    /**
     * Manually send or resend the email notification with visit schedule & QR code to the requester.
     */
    public function sendRequesterEmailNotification(
        RoomAccessRequest $accessRequest,
        ?User $actor = null,
        ?string $customNotes = null,
        ?Request $httpRequest = null
    ): bool {
        if (empty($accessRequest->email)) {
            throw new BusinessRuleViolation('Email pemohon belum diisi. Silakan isi alamat email pemohon terlebih dahulu.');
        }

        $sent = $this->dispatchStatusEmail($accessRequest, $accessRequest->status->label(), $customNotes);

        $visitWindowStr = ($accessRequest->planned_check_in_at?->format('Y-m-d H:i') ?? '-')
            .' s/d '
            .($accessRequest->planned_check_out_at?->format('Y-m-d H:i') ?? '-');

        $this->logAccessRequestEvent(
            $accessRequest,
            'email_notification_sent',
            $accessRequest->status->value,
            $accessRequest->status->value,
            $actor,
            $actor?->name ?? 'System',
            "Notifikasi email & jadwal kunjungan ({$visitWindowStr}) dikirim ke {$accessRequest->email}.",
            [
                'email_recipient' => $accessRequest->email,
                'email_sent' => $sent,
                'planned_check_in_at' => $accessRequest->planned_check_in_at?->format('Y-m-d H:i:s'),
                'planned_check_out_at' => $accessRequest->planned_check_out_at?->format('Y-m-d H:i:s'),
            ],
            $httpRequest
        );

        return $sent;
    }

    /**
     * Dispatch RoomAccessStatusMail safely to the requester's email.
     */
    protected function dispatchStatusEmail(RoomAccessRequest $accessRequest, string $eventLabel, ?string $notes = null): bool
    {
        if (empty($accessRequest->email)) {
            return false;
        }

        try {
            Mail::to($accessRequest->email)->send(new RoomAccessStatusMail($accessRequest, $eventLabel, $notes));

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Ensure individual Scheduled RoomVisitLog entries exist for an approved RoomAccessRequest (supporting group visits).
     */
    protected function ensureScheduledVisitLogsForRequest(RoomAccessRequest $accessRequest, User $actor): void
    {
        if ($accessRequest->visitLogs()->exists()) {
            return;
        }

        // Primary visitor
        $primaryLog = RoomVisitLog::create([
            'visit_log_number' => $this->generateVisitLogNumber(),
            'room_access_request_id' => $accessRequest->id,
            'is_walk_in' => false,
            'visitor_name' => $accessRequest->requester_name,
            'visitor_type' => $accessRequest->requester_type,
            'department_or_company' => $accessRequest->requester_type === 'internal'
                ? ($accessRequest->department ?: 'Internal')
                : ($accessRequest->company_organization ?: 'External'),
            'identity_reference' => $accessRequest->requester_type === 'internal'
                ? $accessRequest->employee_id
                : $accessRequest->identity_number,
            'contact_number' => $accessRequest->contact_number,
            'visit_purpose' => $accessRequest->visit_purpose,
            'room_area' => $accessRequest->room_area ?: 'CCTV Operator Room',
            'host_pic_name' => $accessRequest->internal_host_name,
            'visit_date' => $accessRequest->visit_date,
            'planned_check_in_at' => $accessRequest->planned_check_in_at,
            'planned_check_out_at' => $accessRequest->planned_check_out_at,
            'status' => RoomVisitStatus::SCHEDULED,
        ]);

        $this->logVisitEvent(
            $primaryLog,
            'scheduled_from_access_request',
            null,
            RoomVisitStatus::SCHEDULED->value,
            $actor,
            "Scheduled from approved Access Request {$accessRequest->request_number}."
        );

        // Additional group visitors
        $visitorList = is_array($accessRequest->visitor_list) ? $accessRequest->visitor_list : [];
        foreach ($visitorList as $member) {
            $memberName = is_array($member) ? trim((string) ($member['name'] ?? '')) : trim((string) $member);
            if ($memberName === '' || strcasecmp($memberName, $accessRequest->requester_name) === 0) {
                continue;
            }
            $memberIdRef = is_array($member) ? ($member['identity_reference'] ?? $member['employee_id'] ?? null) : null;

            $memberLog = RoomVisitLog::create([
                'visit_log_number' => $this->generateVisitLogNumber(),
                'room_access_request_id' => $accessRequest->id,
                'is_walk_in' => false,
                'visitor_name' => $memberName,
                'visitor_type' => $accessRequest->requester_type,
                'department_or_company' => $accessRequest->requester_type === 'internal'
                    ? ($accessRequest->department ?: 'Internal')
                    : ($accessRequest->company_organization ?: 'External'),
                'identity_reference' => $memberIdRef,
                'contact_number' => $accessRequest->contact_number,
                'visit_purpose' => $accessRequest->visit_purpose,
                'room_area' => $accessRequest->room_area ?: 'CCTV Operator Room',
                'host_pic_name' => $accessRequest->internal_host_name,
                'visit_date' => $accessRequest->visit_date,
                'planned_check_in_at' => $accessRequest->planned_check_in_at,
                'planned_check_out_at' => $accessRequest->planned_check_out_at,
                'status' => RoomVisitStatus::SCHEDULED,
            ]);

            $this->logVisitEvent(
                $memberLog,
                'scheduled_from_access_request',
                null,
                RoomVisitStatus::SCHEDULED->value,
                $actor,
                "Group visitor scheduled from approved Access Request {$accessRequest->request_number}."
            );
        }
    }

    /**
     * Check-in visitor(s) using an approved QR code token.
     *
     * @return array{access_request: RoomAccessRequest, checked_in_logs: list<RoomVisitLog>}
     */
    public function checkInByQr(
        string $qrToken,
        User $operator,
        ?int $specificVisitLogId = null,
        ?string $remarks = null,
        ?Request $httpRequest = null
    ): array {
        return DB::transaction(function () use ($qrToken, $operator, $specificVisitLogId, $remarks, $httpRequest) {
            $accessRequest = RoomAccessRequest::where('qr_token', trim($qrToken))->first();
            if (! $accessRequest) {
                throw new BusinessRuleViolation('Invalid or unrecognized QR code token.');
            }

            if (! $accessRequest->isApproved()) {
                throw new BusinessRuleViolation('This access request is not approved for room entry.');
            }

            $this->ensureScheduledVisitLogsForRequest($accessRequest, $operator);

            $query = $accessRequest->visitLogs()->where('status', RoomVisitStatus::SCHEDULED->value);
            if ($specificVisitLogId) {
                $query->where('id', $specificVisitLogId);
            }

            $logsToCheckIn = $query->get();
            if ($logsToCheckIn->isEmpty()) {
                throw new BusinessRuleViolation('No scheduled visitor entries remaining to check in for this QR code.');
            }

            $checkedIn = [];
            foreach ($logsToCheckIn as $visitLog) {
                $visitLog->update([
                    'status' => RoomVisitStatus::CHECKED_IN,
                    'check_in_method' => 'qr',
                    'actual_check_in_at' => Carbon::now(),
                    'operator_on_duty_id' => $operator->id,
                    'remarks' => $remarks ? trim(($visitLog->remarks ? $visitLog->remarks."\n" : '').$remarks) : $visitLog->remarks,
                ]);

                $this->logVisitEvent(
                    $visitLog,
                    'checked_in_qr',
                    RoomVisitStatus::SCHEDULED->value,
                    RoomVisitStatus::CHECKED_IN->value,
                    $operator,
                    $remarks ?: "Checked in via approved QR code ({$accessRequest->request_number}).",
                    ['qr_token' => $qrToken],
                    $httpRequest
                );

                $checkedIn[] = $visitLog->fresh();
            }

            if ($accessRequest->status === RoomAccessRequestStatus::APPROVED) {
                $accessRequest->update(['status' => RoomAccessRequestStatus::SCHEDULED]);
            }

            return [
                'access_request' => $accessRequest->fresh(['visitLogs']),
                'checked_in_logs' => $checkedIn,
            ];
        });
    }

    /**
     * Manual check-in of a scheduled or authorized walk-in visitor by an Operator.
     *
     * @param  array<string, mixed>  $data
     */
    public function manualCheckIn(
        RoomVisitLog $visitLog,
        User $operator,
        array $data = [],
        ?Request $httpRequest = null
    ): RoomVisitLog {
        return DB::transaction(function () use ($visitLog, $operator, $data, $httpRequest) {
            /** @var RoomVisitLog $locked */
            $locked = RoomVisitLog::lockForUpdate()->findOrFail($visitLog->id);
            $currentStatus = $locked->status instanceof RoomVisitStatus
                ? $locked->status
                : RoomVisitStatus::from((string) $locked->status);

            if ($currentStatus !== RoomVisitStatus::SCHEDULED) {
                throw new BusinessRuleViolation("Visitor cannot be checked in from status {$currentStatus->label()}.");
            }

            if ($locked->is_walk_in && $locked->walk_in_auth_status !== 'approved') {
                throw new BusinessRuleViolation('Walk-in visit requires authorization before check-in.');
            }

            $existingPhotos = is_array($locked->evidence_photos) ? $locked->evidence_photos : [];
            if ($httpRequest) {
                $resolved = $this->evidencePhotoService->resolveFromRequest(
                    $httpRequest,
                    $operator,
                    'evidence',
                    'room_access',
                    'check_in',
                    $existingPhotos,
                    true
                );
                $existingPhotos = $this->evidencePhotoService->appendPreservingExisting($existingPhotos, $resolved['all']);
            }

            $remarks = trim((string) ($data['remarks'] ?? ''));

            $locked->update([
                'status' => RoomVisitStatus::CHECKED_IN,
                'check_in_method' => $locked->is_walk_in ? 'walk_in' : 'manual',
                'actual_check_in_at' => Carbon::now(),
                'operator_on_duty_id' => $operator->id,
                'remarks' => $remarks !== '' ? trim(($locked->remarks ? $locked->remarks."\n" : '').$remarks) : $locked->remarks,
                'evidence_photos' => $existingPhotos,
            ]);

            $this->logVisitEvent(
                $locked,
                'checked_in_manual',
                $currentStatus->value,
                RoomVisitStatus::CHECKED_IN->value,
                $operator,
                $remarks ?: 'Manual check-in performed by Operator on duty.',
                [],
                $httpRequest
            );

            return $locked->fresh(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy']);
        });
    }

    /**
     * Register an exceptional walk-in visit requiring justification and authorization.
     *
     * @param  array<string, mixed>  $data
     */
    public function registerWalkIn(
        array $data,
        User $operator,
        ?Request $httpRequest = null
    ): RoomVisitLog {
        return DB::transaction(function () use ($data, $operator, $httpRequest) {
            $justification = trim((string) ($data['walk_in_justification'] ?? ''));
            if ($justification === '') {
                throw new BusinessRuleViolation('Justification is required for exceptional walk-in visits.');
            }

            $evidencePhotos = [];
            if ($httpRequest) {
                $resolved = $this->evidencePhotoService->resolveFromRequest(
                    $httpRequest,
                    $operator,
                    'evidence',
                    'room_access',
                    'walk_in',
                    []
                );
                $evidencePhotos = $resolved['all'];
            }

            $canSelfAuthorize = $operator->can('room-access.authorize-walkin');
            $immediateCheckIn = ! empty($data['immediate_check_in']) && $canSelfAuthorize;

            $authStatus = $canSelfAuthorize ? 'approved' : 'pending_authorization';
            $initialStatus = $immediateCheckIn ? RoomVisitStatus::CHECKED_IN : RoomVisitStatus::SCHEDULED;

            $plannedIn = ! empty($data['planned_check_in_at'])
                ? Carbon::parse($data['planned_check_in_at'])
                : Carbon::now();
            $plannedOut = ! empty($data['planned_check_out_at'])
                ? Carbon::parse($data['planned_check_out_at'])
                : $plannedIn->copy()->addHours(2);

            $visitLog = RoomVisitLog::create([
                'visit_log_number' => $this->generateVisitLogNumber(),
                'room_access_request_id' => null,
                'is_walk_in' => true,
                'walk_in_justification' => $justification,
                'walk_in_authorized_by' => $canSelfAuthorize ? $operator->id : null,
                'walk_in_auth_status' => $authStatus,
                'check_in_method' => 'walk_in',
                'visitor_name' => $data['visitor_name'],
                'visitor_type' => $data['visitor_type'] ?? 'internal',
                'department_or_company' => $data['department_or_company'] ?? null,
                'identity_reference' => $data['identity_reference'] ?? null,
                'contact_number' => $data['contact_number'] ?? null,
                'visit_purpose' => $data['visit_purpose'],
                'room_area' => $data['room_area'] ?? 'CCTV Operator Room',
                'host_pic_name' => $data['host_pic_name'],
                'visit_date' => $plannedIn->toDateString(),
                'planned_check_in_at' => $plannedIn,
                'planned_check_out_at' => $plannedOut,
                'actual_check_in_at' => $immediateCheckIn ? Carbon::now() : null,
                'operator_on_duty_id' => $operator->id,
                'status' => $initialStatus,
                'remarks' => $data['remarks'] ?? null,
                'evidence_photos' => $evidencePhotos,
            ]);

            $this->logVisitEvent(
                $visitLog,
                'walk_in_registered',
                null,
                $initialStatus->value,
                $operator,
                "Walk-in registered ({$authStatus}): {$justification}",
                [
                    'walk_in_auth_status' => $authStatus,
                    'immediate_check_in' => $immediateCheckIn,
                ],
                $httpRequest
            );

            return $visitLog;
        });
    }

    /**
     * Authorize or reject a pending walk-in visit.
     */
    public function authorizeWalkIn(
        RoomVisitLog $visitLog,
        User $authorizer,
        bool $approve,
        ?string $notes = null,
        bool $checkInNow = true,
        ?Request $httpRequest = null
    ): RoomVisitLog {
        return DB::transaction(function () use ($visitLog, $authorizer, $approve, $notes, $checkInNow, $httpRequest) {
            /** @var RoomVisitLog $locked */
            $locked = RoomVisitLog::lockForUpdate()->findOrFail($visitLog->id);
            if (! $locked->is_walk_in) {
                throw new BusinessRuleViolation('Only walk-in visits require walk-in authorization.');
            }

            $oldStatus = $locked->status instanceof RoomVisitStatus ? $locked->status->value : (string) $locked->status;

            if ($approve) {
                $newStatus = ($checkInNow && $locked->status === RoomVisitStatus::SCHEDULED)
                    ? RoomVisitStatus::CHECKED_IN
                    : $locked->status;

                $locked->update([
                    'walk_in_auth_status' => 'approved',
                    'walk_in_authorized_by' => $authorizer->id,
                    'status' => $newStatus,
                    'actual_check_in_at' => ($newStatus === RoomVisitStatus::CHECKED_IN && ! $locked->actual_check_in_at)
                        ? Carbon::now()
                        : $locked->actual_check_in_at,
                    'remarks' => $notes ? trim(($locked->remarks ? $locked->remarks."\n" : '').$notes) : $locked->remarks,
                ]);

                $this->logVisitEvent(
                    $locked,
                    'walk_in_authorized',
                    $oldStatus,
                    $newStatus->value,
                    $authorizer,
                    $notes ?: 'Walk-in visit authorized.',
                    [],
                    $httpRequest
                );
            } else {
                $locked->update([
                    'walk_in_auth_status' => 'rejected',
                    'walk_in_authorized_by' => $authorizer->id,
                    'status' => RoomVisitStatus::CANCELLED,
                    'remarks' => $notes ? trim(($locked->remarks ? $locked->remarks."\n" : '').$notes) : $locked->remarks,
                ]);

                $this->logVisitEvent(
                    $locked,
                    'walk_in_rejected',
                    $oldStatus,
                    RoomVisitStatus::CANCELLED->value,
                    $authorizer,
                    $notes ?: 'Walk-in visit authorization rejected.',
                    [],
                    $httpRequest
                );
            }

            return $locked->fresh(['operatorOnDuty', 'walkInAuthorizedBy']);
        });
    }

    /**
     * Check-out an active or overdue visitor.
     *
     * @param  array<string, mixed>  $data
     */
    public function checkOutVisitor(
        RoomVisitLog $visitLog,
        User $operator,
        array $data = [],
        ?Request $httpRequest = null
    ): RoomVisitLog {
        return DB::transaction(function () use ($visitLog, $operator, $data, $httpRequest) {
            /** @var RoomVisitLog $locked */
            $locked = RoomVisitLog::lockForUpdate()->findOrFail($visitLog->id);
            $currentStatus = $locked->status instanceof RoomVisitStatus
                ? $locked->status
                : RoomVisitStatus::from((string) $locked->status);

            if (! in_array($currentStatus, [RoomVisitStatus::CHECKED_IN, RoomVisitStatus::OVERDUE], true)) {
                throw new BusinessRuleViolation("Visitor cannot be checked out from status {$currentStatus->label()}.");
            }

            $existingPhotos = is_array($locked->evidence_photos) ? $locked->evidence_photos : [];
            if ($httpRequest) {
                $resolved = $this->evidencePhotoService->resolveFromRequest(
                    $httpRequest,
                    $operator,
                    'evidence',
                    'room_access',
                    'check_out',
                    $existingPhotos,
                    true
                );
                $existingPhotos = $this->evidencePhotoService->appendPreservingExisting($existingPhotos, $resolved['all']);
            }

            $remarks = trim((string) ($data['remarks'] ?? ''));

            $locked->update([
                'status' => RoomVisitStatus::CHECKED_OUT,
                'actual_check_out_at' => Carbon::now(),
                'remarks' => $remarks !== '' ? trim(($locked->remarks ? $locked->remarks."\n" : '').$remarks) : $locked->remarks,
                'evidence_photos' => $existingPhotos,
            ]);

            $this->logVisitEvent(
                $locked,
                'checked_out',
                $currentStatus->value,
                RoomVisitStatus::CHECKED_OUT->value,
                $operator,
                $remarks ?: 'Visitor checked out by Operator on duty.',
                [
                    'duration_minutes' => $locked->durationMinutes(),
                ],
                $httpRequest
            );

            return $locked->fresh(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy']);
        });
    }

    /**
     * Synchronize Checked-in visitors who have exceeded their planned check-out time to Overdue status.
     */
    public function syncOverdueVisits(): int
    {
        $now = Carbon::now();
        $expired = RoomVisitLog::where('status', RoomVisitStatus::CHECKED_IN->value)
            ->whereNotNull('planned_check_out_at')
            ->where('planned_check_out_at', '<', $now)
            ->get();

        foreach ($expired as $visitLog) {
            $visitLog->update(['status' => RoomVisitStatus::OVERDUE]);
            $this->logVisitEvent(
                $visitLog,
                'overdue_alert_triggered',
                RoomVisitStatus::CHECKED_IN->value,
                RoomVisitStatus::OVERDUE->value,
                null,
                'Visitor exceeded approved visit duration (planned check-out: '.$visitLog->planned_check_out_at?->format('Y-m-d H:i').').'
            );
        }

        return $expired->count();
    }

    /**
     * Build the Room Access Monitoring Dashboard data for Operators and Supervisors.
     *
     * @return array<string, mixed>
     */
    public function getOperatorMonitoringDashboard(): array
    {
        $this->syncOverdueVisits();

        $today = Carbon::today();

        $todayTotalVisits = RoomVisitLog::whereDate('visit_date', $today)->count();

        $currentlyInsideLogs = RoomVisitLog::with(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy'])
            ->whereIn('status', [RoomVisitStatus::CHECKED_IN->value, RoomVisitStatus::OVERDUE->value])
            ->orderBy('planned_check_out_at')
            ->get();

        $completedTodayCount = RoomVisitLog::where('status', RoomVisitStatus::CHECKED_OUT->value)
            ->where(function ($q) use ($today) {
                $q->whereDate('actual_check_out_at', $today)
                    ->orWhereDate('visit_date', $today);
            })
            ->count();

        $overdueLogs = $currentlyInsideLogs->filter(fn (RoomVisitLog $log) => $log->status === RoomVisitStatus::OVERDUE || $log->isOverdue())->values();

        $upcomingApprovedLogs = RoomVisitLog::with(['accessRequest'])
            ->where('status', RoomVisitStatus::SCHEDULED->value)
            ->where(function ($q) {
                $q->where('is_walk_in', false)
                    ->orWhere('walk_in_auth_status', 'approved');
            })
            ->whereDate('visit_date', '>=', $today)
            ->orderBy('planned_check_in_at')
            ->limit(20)
            ->get();

        $pendingWalkIns = RoomVisitLog::with(['operatorOnDuty'])
            ->where('is_walk_in', true)
            ->where('walk_in_auth_status', 'pending_authorization')
            ->where('status', RoomVisitStatus::SCHEDULED->value)
            ->orderByDesc('created_at')
            ->get();

        return [
            'kpis' => [
                'today_total_visits' => $todayTotalVisits,
                'currently_inside' => $currentlyInsideLogs->count(),
                'completed_visits' => $completedTodayCount,
                'overdue_visitors' => $overdueLogs->count(),
                'upcoming_approved_visits' => $upcomingApprovedLogs->count(),
                'pending_walk_in_authorization' => $pendingWalkIns->count(),
            ],
            'currently_inside_logs' => $currentlyInsideLogs,
            'overdue_logs' => $overdueLogs,
            'upcoming_approved_logs' => $upcomingApprovedLogs,
            'pending_walk_ins' => $pendingWalkIns,
        ];
    }

    /**
     * Build comprehensive Reporting & Audit analytics across Daily, Weekly, Monthly, and Yearly periods.
     *
     * @return array<string, mixed>
     */
    public function getReportingAnalytics(
        string $period = 'monthly',
        ?string $startDate = null,
        ?string $endDate = null
    ): array {
        $this->syncOverdueVisits();

        $now = Carbon::now();
        [$from, $to] = match ($period) {
            'daily' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'weekly' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'yearly' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'custom' => [
                $startDate ? Carbon::parse($startDate)->startOfDay() : $now->copy()->startOfMonth(),
                $endDate ? Carbon::parse($endDate)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        // 1. Footage Request Statistics
        $footageQuery = FootageRequest::whereBetween('created_at', [$from, $to]);
        $footageList = (clone $footageQuery)->with(['requester', 'assignedEngineer', 'approver'])->latest()->get();

        $footageTotal = $footageList->count();
        $footageInternal = $footageList->where('requester_type', 'internal')->count();
        $footageExternal = $footageList->where('requester_type', 'external')->count();
        $footageApproved = $footageList->where('approval_status', 'approved')->count();
        $footageRejected = $footageList->where('status', FootageRequestStatus::REJECTED)->count();
        $footageCompleted = $footageList->whereIn('status', [FootageRequestStatus::DELIVERED, FootageRequestStatus::COMPLETED])->count();
        $footageOverdue = FootageRequest::whereNotIn('status', [
            FootageRequestStatus::DELIVERED->value,
            FootageRequestStatus::COMPLETED->value,
            FootageRequestStatus::REJECTED->value,
        ])->whereNotNull('sla_due_at')->where('sla_due_at', '<', $now)->count();

        // 2. Room Access Request Statistics
        $accessList = RoomAccessRequest::whereBetween('created_at', [$from, $to])
            ->with(['approver'])
            ->latest()
            ->get();
        $accessTotal = $accessList->count();
        $accessInternal = $accessList->where('requester_type', 'internal')->count();
        $accessExternal = $accessList->where('requester_type', 'external')->count();
        $accessApproved = $accessList->whereIn('status', [RoomAccessRequestStatus::APPROVED, RoomAccessRequestStatus::SCHEDULED])->count();
        $accessRejected = $accessList->where('status', RoomAccessRequestStatus::REJECTED)->count();

        // 3. Room Visit Log & Duration Statistics
        $visitList = RoomVisitLog::whereBetween('created_at', [$from, $to])
            ->with(['accessRequest', 'operatorOnDuty', 'walkInAuthorizedBy'])
            ->latest()
            ->get();

        $visitTotal = $visitList->count();
        $visitInternal = $visitList->where('visitor_type', 'internal')->count();
        $visitExternal = $visitList->where('visitor_type', 'external')->count();
        $visitWalkIns = $visitList->where('is_walk_in', true)->count();
        $visitCheckedOut = $visitList->where('status', RoomVisitStatus::CHECKED_OUT)->count();
        $visitOverdue = RoomVisitLog::where('status', RoomVisitStatus::OVERDUE->value)->count();

        $durations = $visitList
            ->map(fn (RoomVisitLog $log) => $log->durationMinutes())
            ->filter(fn (?int $mins) => $mins !== null && $mins >= 0)
            ->values();

        $avgDurationMinutes = $durations->isNotEmpty() ? (int) round($durations->avg()) : 0;
        $maxDurationMinutes = $durations->isNotEmpty() ? (int) $durations->max() : 0;
        $minDurationMinutes = $durations->isNotEmpty() ? (int) $durations->min() : 0;

        // 4. Most Frequent Departments / Companies
        $topDepartmentsCompanies = $visitList
            ->groupBy(fn (RoomVisitLog $log) => $log->department_or_company ?: 'Unspecified')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'visits_count' => $group->count(),
                'visitor_type' => $group->first()->visitor_type,
            ])
            ->sortByDesc('visits_count')
            ->take(10)
            ->values()
            ->all();

        // 5. Pending and Overdue Monitoring
        $pendingFootage = FootageRequest::with(['requester', 'assignedEngineer'])
            ->whereNotIn('status', [
                FootageRequestStatus::DELIVERED->value,
                FootageRequestStatus::COMPLETED->value,
                FootageRequestStatus::REJECTED->value,
            ])
            ->orderBy('created_at')
            ->limit(15)
            ->get();

        $pendingAccessRequests = RoomAccessRequest::whereNotIn('status', [
            RoomAccessRequestStatus::APPROVED->value,
            RoomAccessRequestStatus::SCHEDULED->value,
            RoomAccessRequestStatus::REJECTED->value,
        ])
            ->orderBy('created_at')
            ->limit(15)
            ->get();

        $overdueVisitLogs = RoomVisitLog::with(['accessRequest', 'operatorOnDuty'])
            ->where('status', RoomVisitStatus::OVERDUE->value)
            ->orderBy('planned_check_out_at')
            ->get();

        // 6. Approval and Rejection Audit History
        $footageDecisionEvents = FootageRequestEvent::with(['footageRequest', 'actor'])
            ->whereIn('event_type', ['approved_and_processing', 'rejected', 'footage_delivered', 'footage_downloaded', 'unauthorized_release_blocked'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        $accessDecisionEvents = RoomAccessRequestEvent::with(['accessRequest', 'actor'])
            ->whereIn('event_type', ['status_approved', 'status_rejected', 'status_host_verification', 'status_security_review'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        $visitAuditEvents = RoomVisitLogEvent::with(['visitLog', 'actor'])
            ->latest('created_at')
            ->limit(25)
            ->get();

        return [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'footage_stats' => [
                'total' => $footageTotal,
                'internal' => $footageInternal,
                'external' => $footageExternal,
                'approved' => $footageApproved,
                'rejected' => $footageRejected,
                'completed' => $footageCompleted,
                'overdue' => $footageOverdue,
            ],
            'access_stats' => [
                'total' => $accessTotal,
                'internal' => $accessInternal,
                'external' => $accessExternal,
                'approved' => $accessApproved,
                'rejected' => $accessRejected,
            ],
            'visit_stats' => [
                'total' => $visitTotal,
                'internal' => $visitInternal,
                'external' => $visitExternal,
                'walk_ins' => $visitWalkIns,
                'checked_out' => $visitCheckedOut,
                'overdue' => $visitOverdue,
                'avg_duration_minutes' => $avgDurationMinutes,
                'min_duration_minutes' => $minDurationMinutes,
                'max_duration_minutes' => $maxDurationMinutes,
            ],
            'top_departments_companies' => $topDepartmentsCompanies,
            'pending_footage' => $pendingFootage,
            'pending_access_requests' => $pendingAccessRequests,
            'overdue_visit_logs' => $overdueVisitLogs,
            'footage_list' => $footageList,
            'access_list' => $accessList,
            'visit_list' => $visitList,
            'footage_decision_events' => $footageDecisionEvents,
            'access_decision_events' => $accessDecisionEvents,
            'visit_audit_events' => $visitAuditEvents,
        ];
    }

    /**
     * Resolve supporting documents from either authenticated EvidencePhotoService queue or public multipart upload.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    protected function resolveSupportingDocuments(array $data, ?User $actor, ?Request $httpRequest): array
    {
        $docs = is_array($data['supporting_documents'] ?? null) ? $data['supporting_documents'] : [];

        if ($httpRequest && $actor) {
            $resolved = $this->evidencePhotoService->resolveFromRequest(
                $httpRequest,
                $actor,
                'evidence',
                'room_access',
                'submission',
                $docs
            );
            $docs = $resolved['all'];
        }

        // Also handle public unauthenticated file uploads (supporting_documents_files[] or evidence_photos[])
        if ($httpRequest) {
            foreach (['supporting_documents_files', 'evidence_photos'] as $inputKey) {
                if (! $httpRequest->hasFile($inputKey)) {
                    continue;
                }
                $files = $httpRequest->file($inputKey);
                $filesArray = is_array($files) ? $files : [$files];
                foreach ($filesArray as $file) {
                    if ($file instanceof UploadedFile && $file->isValid()) {
                        $path = $file->store('evidence/room_access', 'public');
                        $url = '/storage/'.$path;
                        $docs[$url] = [
                            'id' => (string) Str::uuid(),
                            'url' => $url,
                            'caption' => $file->getClientOriginalName(),
                            'stage' => 'submission',
                            'filename' => $file->getClientOriginalName(),
                            'uploaded_by' => $actor?->id,
                            'uploaded_by_name' => $actor?->name ?? ($data['requester_name'] ?? 'Public Requester'),
                            'uploaded_at' => Carbon::now()->format('Y-m-d H:i:s'),
                        ];
                    }
                }
            }
        }

        return array_values($docs);
    }

    /**
     * Normalize additional visitor list from array or newline/comma separated string.
     *
     * @return array<int, array{name: string, identity_reference: string|null}>
     */
    protected function normalizeVisitorList(mixed $raw): array
    {
        if (is_string($raw)) {
            $lines = preg_split('/[\r\n,]+/', $raw) ?: [];
            $result = [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $result[] = ['name' => $trimmed, 'identity_reference' => null];
                }
            }

            return $result;
        }

        if (is_array($raw)) {
            $result = [];
            foreach ($raw as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $result[] = ['name' => trim($item), 'identity_reference' => null];
                } elseif (is_array($item) && ! empty($item['name'])) {
                    $result[] = [
                        'name' => trim((string) $item['name']),
                        'identity_reference' => isset($item['identity_reference']) ? trim((string) $item['identity_reference']) : null,
                    ];
                }
            }

            return $result;
        }

        return [];
    }

    /**
     * Write an immutable audit event for a RoomAccessRequest.
     *
     * @param  array<string, mixed>  $meta
     */
    public function logAccessRequestEvent(
        RoomAccessRequest $accessRequest,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        ?User $actor,
        ?string $actorName,
        ?string $notes = null,
        array $meta = [],
        ?Request $httpRequest = null
    ): RoomAccessRequestEvent {
        return RoomAccessRequestEvent::create([
            'room_access_request_id' => $accessRequest->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actor?->id,
            'actor_name' => $actorName ?? $actor?->name,
            'ip_address' => $httpRequest?->ip(),
            'notes' => $notes,
            'meta' => $meta,
            'created_at' => Carbon::now(),
        ]);
    }

    /**
     * Write an immutable audit event for a RoomVisitLog.
     *
     * @param  array<string, mixed>  $meta
     */
    public function logVisitEvent(
        RoomVisitLog $visitLog,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        ?User $actor,
        ?string $notes = null,
        array $meta = [],
        ?Request $httpRequest = null
    ): RoomVisitLogEvent {
        return RoomVisitLogEvent::create([
            'room_visit_log_id' => $visitLog->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actor?->id,
            'ip_address' => $httpRequest?->ip(),
            'notes' => $notes,
            'meta' => $meta,
            'created_at' => Carbon::now(),
        ]);
    }
}
