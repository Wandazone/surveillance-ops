<?php

namespace App\Services;

use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IncidentStakeholder;
use App\Models\IncidentStakeholderUpdate;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class IncidentService
{
    public function __construct(
        protected ShiftResolverService $shiftResolver,
        protected ?EvidencePhotoService $evidencePhotoService = null
    ) {
        $this->evidencePhotoService ??= app(EvidencePhotoService::class);
    }

    /**
     * Get paginated incidents with optional filters.
     *
     * @param  array{
     *     status?: string|null,
     *     incident_type?: string|null,
     *     severity?: string|null,
     *     shift_id?: int|string|null,
     *     location_id?: int|string|null,
     *     search?: string|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Incident::query()
            ->with(['shift', 'location', 'reporter', 'workOrder', 'stakeholders'])
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['incident_type']), fn (Builder $q) => $q->where('incident_type', $filters['incident_type']))
            ->when(! empty($filters['severity']), fn (Builder $q) => $q->where('severity', $filters['severity']))
            ->when(! empty($filters['shift_id']), fn (Builder $q) => $q->where('shift_id', $filters['shift_id']))
            ->when(! empty($filters['location_id']), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $q->where(fn (Builder $sq) => $sq->where('title', 'like', $search)
                    ->orWhere('incident_number', 'like', $search)
                    ->orWhere('equipment_reference', 'like', $search));
            })
            ->latest('occurred_at')
            ->paginate($perPage);
    }

    /**
     * Create a new Incident record within a database transaction.
     * Auto-resolves current shift if not provided and assigns incident_number.
     */
    public function createIncident(array $data, User $actor): Incident
    {
        return DB::transaction(function () use ($data, $actor): Incident {
            $occurredAt = isset($data['occurred_at'])
                ? Carbon::parse($data['occurred_at'])
                : Carbon::now();

            $shift = isset($data['shift_id'])
                ? $this->shiftResolver->getActiveShifts()->firstWhere('id', $data['shift_id'])
                : $this->shiftResolver->getCurrentShift($occurredAt);

            if (! $shift) {
                $shift = $this->shiftResolver->getActiveShifts()->first();
            }

            if (! $shift) {
                throw new BusinessRuleViolation('No active shift available to associate with the incident.');
            }

            $shiftDate = $data['shift_date'] ?? $this->shiftResolver->getShiftDate($shift, $occurredAt);

            $incidentType = $data['incident_type'] instanceof IncidentType
                ? $data['incident_type']
                : IncidentType::from($data['incident_type']);

            $severity = $data['severity'] instanceof IncidentSeverity
                ? $data['severity']
                : IncidentSeverity::from($data['severity']);

            $footageAvailability = isset($data['footage_availability']) && $data['footage_availability'] !== ''
                ? ($data['footage_availability'] instanceof FootageAvailability ? $data['footage_availability'] : FootageAvailability::from($data['footage_availability']))
                : FootageAvailability::UNAVAILABLE;

            $evidencePhotos = is_array($data['evidence_photos'] ?? null) ? array_values($data['evidence_photos']) : [];

            $incident = new Incident([
                'shift_id' => $shift->id,
                'shift_date' => $shiftDate,
                'location_id' => $data['location_id'] ?? null,
                'reported_by' => $actor->id,
                'incident_type' => $incidentType,
                'severity' => $severity,
                'status' => IncidentStatus::OPEN,
                'equipment_reference' => $data['equipment_reference'] ?? null,
                'title' => $data['title'],
                'description' => $data['description'],
                'footage_availability' => $footageAvailability,
                'footage_storage_location' => $data['footage_storage_location'] ?? null,
                'footage_reference' => $data['footage_reference'] ?? null,
                'footage_time_range' => $data['footage_time_range'] ?? null,
                'evidence_photos' => $evidencePhotos,
                'occurred_at' => $occurredAt,
            ]);

            $incident->save();

            // Set formatted canonical incident number: INC-YYYYMMDD-XXXX
            $datePart = Carbon::parse($shiftDate)->format('Ymd');
            $incident->incident_number = sprintf('INC-%s-%04d', $datePart, $incident->id);
            $incident->saveQuietly();

            $footageNote = $footageAvailability !== FootageAvailability::UNAVAILABLE
                ? " (CCTV Footage: {$footageAvailability->label()})"
                : '';

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'created',
                'from_status' => null,
                'to_status' => IncidentStatus::OPEN->value,
                'notes' => 'Incident reported by '.$actor->name.$footageNote,
                'metadata' => ! empty($evidencePhotos) ? ['evidence_photos' => $evidencePhotos] : null,
            ]);

            return $incident->load(['shift', 'location', 'reporter', 'stakeholders']);
        });
    }

    /**
     * Transition manual status (e.g. OPEN -> INVESTIGATING -> MONITORING -> RESOLVED -> CLOSED).
     *
     * @param  array<int, array<string, mixed>>  $addedEvidencePhotos
     */
    public function transitionStatus(
        Incident $incident,
        IncidentStatus $target,
        User $actor,
        ?string $notes = null,
        array $addedEvidencePhotos = []
    ): Incident {
        return DB::transaction(function () use ($incident, $target, $actor, $notes, $addedEvidencePhotos): Incident {
            $current = $incident->status;

            if ($current === $target && empty($addedEvidencePhotos)) {
                return $incident;
            }

            if ($current !== $target && ! $current->canTransitionManuallyTo($target)) {
                throw new BusinessRuleViolation(
                    "Cannot transition incident from {$current->label()} to {$target->label()} directly."
                );
            }

            $fromStatus = $current->value;
            $incident->status = $target;

            if ($target === IncidentStatus::CLOSED) {
                if (empty($notes) && empty($incident->resolution_notes)) {
                    throw new BusinessRuleViolation('Overall resolution notes are required before closing the incident.');
                }
                $incident->closed_at = Carbon::now();
                if (! $incident->resolved_at) {
                    $incident->resolved_at = Carbon::now();
                }
                if ($notes) {
                    $incident->resolution_notes = $notes;
                }
            } elseif ($target === IncidentStatus::RESOLVED) {
                $incident->resolved_at = Carbon::now();
                if ($notes) {
                    $incident->resolution_notes = $notes;
                }
            }

            if (! empty($addedEvidencePhotos)) {
                $incident->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $incident->normalizedEvidencePhotos(),
                    $addedEvidencePhotos
                );
            }

            $incident->save();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'status_changed',
                'from_status' => $fromStatus,
                'to_status' => $target->value,
                'notes' => $notes ?? "Status updated to {$target->label()}",
                'metadata' => ! empty($addedEvidencePhotos) ? ['evidence_photos' => $addedEvidencePhotos] : null,
            ]);

            return $incident->fresh(['events.actor', 'shift', 'location', 'workOrder', 'stakeholders']);
        });
    }

    /**
     * Update an existing stakeholder record and record an immutable update history item.
     */
    public function updateStakeholder(IncidentStakeholder $stakeholder, array $data, User $actor): IncidentStakeholder
    {
        return DB::transaction(function () use ($stakeholder, $data, $actor): IncidentStakeholder {
            $locked = IncidentStakeholder::where('id', $stakeholder->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;

            $fromStatus = $locked->status;
            $toStatus = isset($data['status']) && $data['status'] !== ''
                ? ($data['status'] instanceof StakeholderStatus ? $data['status'] : StakeholderStatus::from($data['status']))
                : $fromStatus;

            $escalatedAt = ! empty($data['escalated_at']) ? Carbon::parse($data['escalated_at']) : $locked->escalated_at;
            if ($toStatus !== StakeholderStatus::NOT_CONTACTED && ! $escalatedAt) {
                $escalatedAt = Carbon::now();
            }

            $acknowledgedAt = ! empty($data['acknowledged_at']) ? Carbon::parse($data['acknowledged_at']) : $locked->acknowledged_at;
            if (in_array($toStatus, [StakeholderStatus::ACKNOWLEDGED, StakeholderStatus::IN_PROGRESS, StakeholderStatus::MONITORING, StakeholderStatus::RESOLVED], true) && ! $acknowledgedAt) {
                $acknowledgedAt = Carbon::now();
            }

            $resolvedAt = ! empty($data['resolved_at']) ? Carbon::parse($data['resolved_at']) : $locked->resolved_at;
            if ($toStatus === StakeholderStatus::RESOLVED && ! $resolvedAt) {
                $resolvedAt = Carbon::now();
            }

            $actionSummary = $data['action_summary'] ?? $locked->action_summary;
            $resolutionNotes = $data['resolution_notes'] ?? $locked->resolution_notes;
            $picName = $data['pic_name'] ?? $locked->pic_name;
            $picContact = $data['pic_contact'] ?? $locked->pic_contact;
            $attachmentUrl = $data['attachment_url'] ?? $locked->attachment_url;
            $evidencePhotos = isset($data['evidence_photos']) && is_array($data['evidence_photos'])
                ? $data['evidence_photos']
                : ($locked->evidence_photos ?? []);
            $addedEvidencePhotos = isset($data['added_evidence_photos']) && is_array($data['added_evidence_photos'])
                ? $data['added_evidence_photos']
                : [];

            if (empty($attachmentUrl) && ! empty($evidencePhotos)) {
                $attachmentUrl = $evidencePhotos[0]['url'] ?? null;
            }

            $locked->update([
                'status' => $toStatus,
                'pic_name' => $picName,
                'pic_contact' => $picContact,
                'escalated_at' => $escalatedAt,
                'acknowledged_at' => $acknowledgedAt,
                'action_summary' => $actionSummary,
                'resolution_notes' => $resolutionNotes,
                'resolved_at' => $resolvedAt,
                'attachment_url' => $attachmentUrl,
                'evidence_photos' => $evidencePhotos,
                'updated_by' => $actor->id,
            ]);

            if (! empty($addedEvidencePhotos)) {
                $incident->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $incident->normalizedEvidencePhotos(),
                    $addedEvidencePhotos
                );
                $incident->save();
            }

            // Create historical audit record
            IncidentStakeholderUpdate::create([
                'incident_stakeholder_id' => $locked->id,
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'action_taken' => $actionSummary,
                'notes' => $resolutionNotes,
                'pic_name' => $picName,
                'pic_contact' => $picContact,
                'attachment_url' => $attachmentUrl,
                'evidence_photos' => ! empty($addedEvidencePhotos) ? $addedEvidencePhotos : $evidencePhotos,
                'created_at' => Carbon::now(),
            ]);

            $eventType = match ($toStatus) {
                StakeholderStatus::CONTACTED => 'stakeholder_escalated',
                StakeholderStatus::ACKNOWLEDGED => 'stakeholder_acknowledged',
                StakeholderStatus::RESOLVED => 'stakeholder_resolved',
                default => 'stakeholder_updated',
            };

            $logNote = "Stakeholder [{$locked->department}] updated to {$toStatus->label()} by {$actor->name}";
            if (! empty($actionSummary)) {
                $logNote .= ". Action: {$actionSummary}";
            }

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => $eventType,
                'from_status' => $fromStatus->value,
                'to_status' => $toStatus->value,
                'notes' => $logNote,
                'metadata' => ! empty($addedEvidencePhotos) ? ['evidence_photos' => $addedEvidencePhotos] : null,
            ]);

            return $locked->load(['updater', 'updates.actor']);
        });
    }

    /**
     * Add a new custom department / stakeholder to an incident.
     */
    public function addStakeholder(Incident $incident, array $data, User $actor): IncidentStakeholder
    {
        return DB::transaction(function () use ($incident, $data, $actor): IncidentStakeholder {
            $status = isset($data['status']) && $data['status'] !== ''
                ? ($data['status'] instanceof StakeholderStatus ? $data['status'] : StakeholderStatus::from($data['status']))
                : StakeholderStatus::NOT_CONTACTED;

            $escalatedAt = ($status !== StakeholderStatus::NOT_CONTACTED) ? Carbon::now() : null;
            $evidencePhotos = isset($data['evidence_photos']) && is_array($data['evidence_photos']) ? $data['evidence_photos'] : [];
            $attachmentUrl = $data['attachment_url'] ?? ($evidencePhotos[0]['url'] ?? null);

            // Reuse any untouched legacy NOT_CONTACTED placeholder row for the same department to avoid duplicates
            $existingPlaceholder = $incident->stakeholders()
                ->where('department', $data['department'])
                ->where('status', StakeholderStatus::NOT_CONTACTED->value)
                ->whereNull('pic_name')
                ->whereNull('action_summary')
                ->whereNull('resolution_notes')
                ->first();

            $payload = [
                'department' => $data['department'],
                'department_description' => $data['department_description'] ?? ($existingPlaceholder?->department_description ?: 'Custom department / external party'),
                'pic_name' => $data['pic_name'] ?? null,
                'pic_contact' => $data['pic_contact'] ?? null,
                'status' => $status,
                'escalated_at' => $escalatedAt,
                'action_summary' => $data['action_summary'] ?? null,
                'attachment_url' => $attachmentUrl,
                'evidence_photos' => $evidencePhotos,
                'updated_by' => $actor->id,
            ];

            if ($existingPlaceholder) {
                $existingPlaceholder->update($payload);
                $stakeholder = $existingPlaceholder;
            } else {
                $stakeholder = IncidentStakeholder::create(array_merge(
                    ['incident_id' => $incident->id],
                    $payload
                ));
            }

            if (! empty($evidencePhotos)) {
                $incident->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $incident->normalizedEvidencePhotos(),
                    $evidencePhotos
                );
                $incident->save();
            }

            IncidentStakeholderUpdate::create([
                'incident_stakeholder_id' => $stakeholder->id,
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'from_status' => null,
                'to_status' => $status,
                'action_taken' => $data['action_summary'] ?? 'Stakeholder added to escalation roster',
                'notes' => null,
                'pic_name' => $data['pic_name'] ?? null,
                'pic_contact' => $data['pic_contact'] ?? null,
                'attachment_url' => $attachmentUrl,
                'evidence_photos' => $evidencePhotos,
                'created_at' => Carbon::now(),
            ]);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'stakeholder_added',
                'from_status' => null,
                'to_status' => $status->value,
                'notes' => "Added stakeholder [{$stakeholder->department}] by {$actor->name}",
                'metadata' => ! empty($evidencePhotos) ? ['evidence_photos' => $evidencePhotos] : null,
            ]);

            return $stakeholder->load(['updater', 'updates.actor']);
        });
    }

    /**
     * Record supervisor verification on an incident.
     *
     * @param  array<int, array<string, mixed>>  $addedEvidencePhotos
     */
    public function verifyIncident(Incident $incident, User $supervisor, ?string $notes = null, array $addedEvidencePhotos = []): Incident
    {
        return DB::transaction(function () use ($incident, $supervisor, $notes, $addedEvidencePhotos): Incident {
            $incident->supervisor_verified_at = Carbon::now();
            $incident->supervisor_verified_by = $supervisor->id;
            if (! empty($addedEvidencePhotos)) {
                $incident->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $incident->normalizedEvidencePhotos(),
                    $addedEvidencePhotos
                );
            }
            $incident->save();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $supervisor->id,
                'event_type' => 'supervisor_verified',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => 'Supervisor verification completed by '.$supervisor->name.($notes ? ": {$notes}" : ''),
                'metadata' => ! empty($addedEvidencePhotos) ? ['evidence_photos' => $addedEvidencePhotos] : null,
            ]);

            return $incident->fresh(['events.actor', 'supervisorVerifier']);
        });
    }

    /**
     * Update CCTV footage reference on an existing incident.
     */
    public function updateFootageReference(Incident $incident, array $data, User $actor): Incident
    {
        return DB::transaction(function () use ($incident, $data, $actor): Incident {
            $availability = isset($data['footage_availability']) && $data['footage_availability'] !== ''
                ? ($data['footage_availability'] instanceof FootageAvailability ? $data['footage_availability'] : FootageAvailability::from($data['footage_availability']))
                : $incident->footage_availability;

            $evidencePhotos = isset($data['evidence_photos']) && is_array($data['evidence_photos'])
                ? $data['evidence_photos']
                : $incident->normalizedEvidencePhotos();
            $addedEvidencePhotos = isset($data['added_evidence_photos']) && is_array($data['added_evidence_photos'])
                ? $data['added_evidence_photos']
                : [];

            $incident->update([
                'footage_availability' => $availability,
                'footage_storage_location' => $data['footage_storage_location'] ?? $incident->footage_storage_location,
                'footage_reference' => $data['footage_reference'] ?? $incident->footage_reference,
                'footage_time_range' => $data['footage_time_range'] ?? $incident->footage_time_range,
                'evidence_photos' => $evidencePhotos,
            ]);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'footage_updated',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "CCTV Footage reference updated by {$actor->name}.".($availability ? " Availability: {$availability->label()}" : ''),
                'metadata' => ! empty($addedEvidencePhotos) ? ['evidence_photos' => $addedEvidencePhotos] : null,
            ]);

            return $incident->fresh();
        });
    }

    /**
     * Escalate an incident to a Corrective Maintenance (CM) Work Order.
     * Prevents duplicate escalations and keeps state synchronized.
     *
     * @param  array<int, array<string, mixed>>  $addedEvidencePhotos
     */
    public function escalateToWorkOrder(Incident $incident, User $actor, ?string $notes = null, array $addedEvidencePhotos = []): WorkOrder
    {
        return DB::transaction(function () use ($incident, $actor, $notes, $addedEvidencePhotos): WorkOrder {
            // Lock incident row for update to prevent concurrent duplicate escalation
            $lockedIncident = Incident::where('id', $incident->id)->lockForUpdate()->firstOrFail();

            if ($lockedIncident->status === IncidentStatus::ESCALATED || $lockedIncident->workOrder()->exists()) {
                throw BusinessRuleViolation::conflict(
                    "Incident #{$lockedIncident->incident_number} has already been escalated."
                );
            }

            if (! $lockedIncident->status->canEscalate()) {
                throw new BusinessRuleViolation(
                    "Incident #{$lockedIncident->incident_number} cannot be escalated because its status is {$lockedIncident->status->label()}."
                );
            }

            $priority = $lockedIncident->severity->workOrderPriority();

            $workOrder = new WorkOrder([
                'type' => 'CM',
                'status' => WorkOrderStatus::SUBMITTED,
                'priority' => $priority,
                'title' => 'CM: '.$lockedIncident->title,
                'description' => "Escalated from Incident #{$lockedIncident->incident_number}.\n\n".$lockedIncident->description.($notes ? "\n\nEscalation Notes: {$notes}" : ''),
                'location_id' => $lockedIncident->location_id,
                'incident_id' => $lockedIncident->id,
                'created_by' => $actor->id,
            ]);

            $workOrder->save();

            $datePart = Carbon::now()->format('Ymd');
            $workOrder->wo_number = sprintf('CM-%s-%04d', $datePart, $workOrder->id);
            $workOrder->saveQuietly();

            WorkOrderEvent::create([
                'work_order_id' => $workOrder->id,
                'actor_id' => $actor->id,
                'event_type' => 'escalated_from_incident',
                'from_status' => null,
                'to_status' => WorkOrderStatus::SUBMITTED->value,
                'notes' => "Work order automatically created from Incident #{$lockedIncident->incident_number}",
            ]);

            // Update incident state
            $fromStatus = $lockedIncident->status->value;
            $lockedIncident->status = IncidentStatus::ESCALATED;
            $lockedIncident->escalated_at = Carbon::now();
            if (! empty($addedEvidencePhotos)) {
                $lockedIncident->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $lockedIncident->normalizedEvidencePhotos(),
                    $addedEvidencePhotos
                );
            }
            $lockedIncident->save();

            IncidentEvent::create([
                'incident_id' => $lockedIncident->id,
                'actor_id' => $actor->id,
                'event_type' => 'escalated_to_cm',
                'from_status' => $fromStatus,
                'to_status' => IncidentStatus::ESCALATED->value,
                'notes' => "Escalated to CM Work Order #{$workOrder->wo_number}".($notes ? ": {$notes}" : ''),
                'metadata' => ! empty($addedEvidencePhotos) ? ['evidence_photos' => $addedEvidencePhotos] : null,
            ]);

            return $workOrder->load(['incident', 'location', 'creator']);
        });
    }
}
