<?php

namespace App\Services;

use App\Enums\FootageRequestStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\FootageRequest;
use App\Models\FootageRequestEvent;
use App\Models\ShiftOfficer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FootageRequestService
{
    public function __construct(
        protected EvidencePhotoService $evidencePhotoService
    ) {}

    /**
     * Generate a unique Footage Request reference number (e.g., FR-20261102-0001).
     */
    public function generateRequestNumber(): string
    {
        $datePrefix = 'FR-'.Carbon::now()->format('Ymd').'-';
        $latest = FootageRequest::where('request_number', 'like', $datePrefix.'%')
            ->orderByDesc('id')
            ->value('request_number');

        $nextSeq = 1;
        if ($latest && preg_match('/-(\d{4})$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $datePrefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a new Footage Request with supporting documents and initial audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRequest(array $data, User $actor, ?Request $httpRequest = null): FootageRequest
    {
        return DB::transaction(function () use ($data, $actor, $httpRequest) {
            $supportingDocs = $data['supporting_documents'] ?? [];
            if ($httpRequest) {
                $resolved = $this->evidencePhotoService->resolveFromRequest(
                    $httpRequest,
                    $actor,
                    'evidence',
                    'footage',
                    'submission',
                    is_array($supportingDocs) ? $supportingDocs : []
                );
                $supportingDocs = $resolved['all'];
            }

            $activeOfficer = ShiftOfficer::query()
                ->where('user_id', $actor->id)
                ->where('is_active', true)
                ->first();

            $footageRequest = FootageRequest::create([
                'request_number' => $this->generateRequestNumber(),
                'requester_type' => $data['requester_type'] ?? 'internal',
                'requester_name' => $data['requester_name'],
                'employee_id' => $data['employee_id'] ?? null,
                'company_organization' => $data['company_organization'] ?? null,
                'department' => $data['department'] ?? null,
                'contact_number' => $data['contact_number'],
                'email' => $data['email'] ?? null,
                'incident_at' => $data['incident_at'],
                'incident_location' => $data['incident_location'],
                'camera_location' => $data['camera_location'] ?? null,
                'camera_id' => $data['camera_id'] ?? null,
                'footage_start_at' => $data['footage_start_at'],
                'footage_end_at' => $data['footage_end_at'],
                'purpose' => $data['purpose'],
                'description' => $data['description'],
                'supporting_documents' => $supportingDocs,
                'requested_by' => $actor->id,
                'status' => FootageRequestStatus::SUBMITTED,
                'approval_status' => 'pending',
                'assigned_engineer_id' => $data['assigned_engineer_id'] ?? null,
                'operational_team_id' => $activeOfficer?->shift_team_id,
                'operational_officer_id' => $activeOfficer?->id,
                'operational_assigned_at' => $activeOfficer ? Carbon::now() : null,
                'sla_due_at' => Carbon::now()->addHours(24),
            ]);

            $this->logEvent(
                $footageRequest,
                'submitted',
                null,
                FootageRequestStatus::SUBMITTED->value,
                $actor,
                'Footage request submitted and queued for verification.',
                [
                    'requester_type' => $footageRequest->requester_type,
                    'notification_sent' => true,
                    'evidence_count' => count($supportingDocs),
                ],
                $httpRequest
            );

            return $footageRequest;
        });
    }

    /**
     * Transition a Footage Request along the controlled workflow:
     * Submitted -> Verification -> Approval -> Processing -> Ready for Review -> Delivered -> Completed / Rejected
     *
     * @param  array<string, mixed>  $data
     */
    public function transitionStatus(
        FootageRequest $footageRequest,
        FootageRequestStatus $targetStatus,
        User $actor,
        array $data = [],
        ?Request $httpRequest = null
    ): FootageRequest {
        return DB::transaction(function () use ($footageRequest, $targetStatus, $actor, $data, $httpRequest) {
            /** @var FootageRequest $locked */
            $locked = FootageRequest::lockForUpdate()->findOrFail($footageRequest->id);
            $currentStatus = $locked->status instanceof FootageRequestStatus
                ? $locked->status
                : FootageRequestStatus::from((string) $locked->status);

            if (! $currentStatus->canTransitionTo($targetStatus)) {
                throw new BusinessRuleViolation(
                    "Invalid footage request transition from {$currentStatus->label()} to {$targetStatus->label()}."
                );
            }

            // Enforce strict approval gate before delivery or completion
            if (in_array($targetStatus, [FootageRequestStatus::DELIVERED, FootageRequestStatus::COMPLETED], true)) {
                if ($locked->approval_status !== 'approved' || ! $locked->approved_by) {
                    throw new BusinessRuleViolation(
                        'Footage cannot be released or delivered without authorized approval.'
                    );
                }
            }

            // Merge any newly uploaded evidence / supporting documents
            $existingDocs = is_array($locked->supporting_documents) ? $locked->supporting_documents : [];
            $addedDocs = [];
            if ($httpRequest) {
                $resolved = $this->evidencePhotoService->resolveFromRequest(
                    $httpRequest,
                    $actor,
                    'evidence',
                    'footage',
                    $targetStatus->value,
                    $existingDocs,
                    true
                );
                $existingDocs = $this->evidencePhotoService->appendPreservingExisting($existingDocs, $resolved['all']);
                $addedDocs = $resolved['added'];
            }

            $updates = [
                'status' => $targetStatus,
                'supporting_documents' => $existingDocs,
            ];

            $notes = trim((string) ($data['notes'] ?? ''));

            switch ($targetStatus) {
                case FootageRequestStatus::VERIFICATION:
                    $updates['verified_by'] = $actor->id;
                    $updates['verified_at'] = Carbon::now();
                    if (! empty($data['assigned_engineer_id'])) {
                        $updates['assigned_engineer_id'] = (int) $data['assigned_engineer_id'];
                    }
                    break;

                case FootageRequestStatus::APPROVAL:
                    if (! $locked->verified_by) {
                        $updates['verified_by'] = $actor->id;
                        $updates['verified_at'] = Carbon::now();
                    }
                    if (! empty($data['assigned_engineer_id'])) {
                        $updates['assigned_engineer_id'] = (int) $data['assigned_engineer_id'];
                    }
                    break;

                case FootageRequestStatus::PROCESSING:
                    // Transitioning from SUBMITTED, VERIFICATION, or APPROVAL to PROCESSING represents Operator Approval
                    if (in_array($currentStatus, [
                        FootageRequestStatus::SUBMITTED,
                        FootageRequestStatus::VERIFICATION,
                        FootageRequestStatus::APPROVAL,
                    ], true)) {
                        $updates['approval_status'] = 'approved';
                        $updates['approved_by'] = $actor->id;
                        $updates['approved_at'] = Carbon::now();
                    }
                    if (! empty($data['assigned_engineer_id'])) {
                        $updates['assigned_engineer_id'] = (int) $data['assigned_engineer_id'];
                    } elseif (! $locked->assigned_engineer_id) {
                        $updates['assigned_engineer_id'] = $actor->id;
                    }
                    if (! empty($data['footage_storage_location'])) {
                        $updates['footage_storage_location'] = $data['footage_storage_location'];
                    }
                    if (! empty($data['processing_notes'])) {
                        $updates['processing_notes'] = $data['processing_notes'];
                    }
                    break;

                case FootageRequestStatus::READY_FOR_REVIEW:
                    if (! empty($data['footage_storage_location'])) {
                        $updates['footage_storage_location'] = $data['footage_storage_location'];
                    } elseif (empty($locked->footage_storage_location)) {
                        throw new BusinessRuleViolation('Footage storage location is required before marking as Ready for Review.');
                    }
                    if (! empty($data['processing_notes'])) {
                        $updates['processing_notes'] = $data['processing_notes'];
                    }
                    break;

                case FootageRequestStatus::DELIVERED:
                    $deliveryMethod = $data['delivery_method'] ?? $locked->delivery_method;
                    if (empty($deliveryMethod)) {
                        throw new BusinessRuleViolation('Delivery method is required when releasing footage.');
                    }
                    $updates['delivery_method'] = $deliveryMethod;
                    $updates['delivered_by'] = $actor->id;
                    $updates['delivered_at'] = Carbon::now();
                    if (! empty($data['processing_notes'])) {
                        $updates['processing_notes'] = $data['processing_notes'];
                    }
                    break;

                case FootageRequestStatus::COMPLETED:
                    $updates['completed_at'] = Carbon::now();
                    $updates['final_status'] = 'completed';
                    break;

                case FootageRequestStatus::REJECTED:
                    $reason = trim((string) ($data['rejection_reason'] ?? $notes));
                    if ($reason === '') {
                        throw new BusinessRuleViolation('A rejection reason is required when rejecting a footage request.');
                    }
                    $updates['approval_status'] = 'rejected';
                    $updates['final_status'] = 'rejected';
                    $updates['rejection_reason'] = $reason;
                    $updates['completed_at'] = Carbon::now();
                    $notes = $reason;
                    break;
            }

            $locked->update($updates);

            $eventType = match ($targetStatus) {
                FootageRequestStatus::VERIFICATION => 'verified',
                FootageRequestStatus::APPROVAL => 'queued_for_approval',
                FootageRequestStatus::PROCESSING => $currentStatus === FootageRequestStatus::APPROVAL ? 'approved_and_processing' : 'returned_to_processing',
                FootageRequestStatus::READY_FOR_REVIEW => 'ready_for_review',
                FootageRequestStatus::DELIVERED => 'footage_delivered',
                FootageRequestStatus::COMPLETED => 'completed',
                FootageRequestStatus::REJECTED => 'rejected',
                default => 'status_changed',
            };

            $this->logEvent(
                $locked,
                $eventType,
                $currentStatus->value,
                $targetStatus->value,
                $actor,
                $notes !== '' ? $notes : "Transitioned from {$currentStatus->label()} to {$targetStatus->label()}.",
                [
                    'approval_status' => $locked->approval_status,
                    'delivery_method' => $locked->delivery_method,
                    'footage_storage_location' => $locked->footage_storage_location,
                    'added_evidence' => $addedDocs,
                    'notification_sent' => true,
                ],
                $httpRequest
            );

            return $locked->fresh(['requester', 'verifier', 'approver', 'assignedEngineer', 'deliverer', 'events.actor']);
        });
    }

    /**
     * Assign or reassign a Surveillance Engineer to process the footage request.
     */
    public function assignEngineer(FootageRequest $footageRequest, int $engineerId, User $actor, ?string $notes = null, ?Request $httpRequest = null): FootageRequest
    {
        return DB::transaction(function () use ($footageRequest, $engineerId, $actor, $notes, $httpRequest) {
            $engineer = User::findOrFail($engineerId);
            $previousId = $footageRequest->assigned_engineer_id;

            $footageRequest->update([
                'assigned_engineer_id' => $engineer->id,
                'processing_notes' => $notes ? trim($footageRequest->processing_notes."\n".$notes) : $footageRequest->processing_notes,
            ]);

            $this->logEvent(
                $footageRequest,
                'engineer_assigned',
                $footageRequest->status->value,
                $footageRequest->status->value,
                $actor,
                $notes ?: "Assigned Surveillance Engineer: {$engineer->name}",
                [
                    'previous_engineer_id' => $previousId,
                    'assigned_engineer_id' => $engineer->id,
                    'assigned_engineer_name' => $engineer->name,
                    'notification_sent' => true,
                ],
                $httpRequest
            );

            return $footageRequest->fresh();
        });
    }

    /**
     * Record and authorize access/download of footage.
     * Footage must not be released or downloaded without authorized approval.
     */
    public function recordAccessOrDownload(
        FootageRequest $footageRequest,
        User $actor,
        string $actionType = 'footage_downloaded',
        ?string $notes = null,
        ?Request $httpRequest = null
    ): FootageRequestEvent {
        if (! $footageRequest->canReleaseFootage()) {
            $this->logEvent(
                $footageRequest,
                'unauthorized_release_blocked',
                $footageRequest->status->value,
                $footageRequest->status->value,
                $actor,
                'Blocked attempt to access or download footage before authorized approval.',
                ['attempted_action' => $actionType],
                $httpRequest
            );

            throw new BusinessRuleViolation(
                'Footage must not be released or downloaded without authorized approval.',
                403
            );
        }

        return $this->logEvent(
            $footageRequest,
            $actionType,
            $footageRequest->status->value,
            $footageRequest->status->value,
            $actor,
            $notes ?: "Authorized {$actionType} executed by {$actor->name}.",
            [
                'storage_location' => $footageRequest->footage_storage_location,
                'delivery_method' => $footageRequest->delivery_method,
            ],
            $httpRequest
        );
    }

    /**
     * Write an immutable audit event for the Footage Request.
     *
     * @param  array<string, mixed>  $meta
     */
    public function logEvent(
        FootageRequest $footageRequest,
        string $eventType,
        ?string $fromStatus,
        ?string $toStatus,
        ?User $actor,
        ?string $notes = null,
        array $meta = [],
        ?Request $httpRequest = null
    ): FootageRequestEvent {
        return FootageRequestEvent::create([
            'footage_request_id' => $footageRequest->id,
            'event_type' => $eventType,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actor?->id,
            'ip_address' => $httpRequest?->ip(),
            'user_agent' => $httpRequest ? substr((string) $httpRequest->userAgent(), 0, 255) : null,
            'notes' => $notes,
            'meta' => $meta,
            'created_at' => Carbon::now(),
        ]);
    }
}
