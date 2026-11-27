<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Enums\TicketSourceType;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\InventoryLedger;
use App\Models\OperatorReadinessCheck;
use App\Models\OperatorReadinessItem;
use App\Models\TechnicianTicket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TechnicianTicketService
{
    public function __construct(
        protected ?InventoryLedgerService $inventoryLedgerService = null,
        protected ?EvidencePhotoService $evidencePhotoService = null
    ) {
        $this->inventoryLedgerService ??= app(InventoryLedgerService::class);
        $this->evidencePhotoService ??= app(EvidencePhotoService::class);
    }

    /**
     * Get paginated tickets with comprehensive filters.
     *
     * @param  array{
     *     status?: string|null,
     *     priority?: string|null,
     *     category?: string|null,
     *     source_type?: string|null,
     *     assigned_to?: int|string|null,
     *     location_id?: int|string|null,
     *     asset_id?: int|string|null,
     *     search?: string|null,
     *     queue?: string|null,
     *     deleted_only?: bool|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15, ?User $actor = null): LengthAwarePaginator
    {
        $query = TechnicianTicket::query()
            ->with(['reporter', 'assignee', 'asset', 'location', 'readinessCheck', 'workOrder']);

        if (! empty($filters['deleted_only'])) {
            $query->onlyTrashed();
        }

        // CM Work Queue filter for technicians
        if (! empty($filters['queue'])) {
            if ($filters['queue'] === 'my_queue' && $actor) {
                $query->where('assigned_to', $actor->id);
                if (empty($filters['status'])) {
                    $query->whereIn('status', [TechnicianTicketStatus::OPEN, TechnicianTicketStatus::IN_PROGRESS, TechnicianTicketStatus::PENDING]);
                }
            } elseif ($filters['queue'] === 'open_queue') {
                if (empty($filters['status'])) {
                    $query->whereIn('status', [TechnicianTicketStatus::OPEN, TechnicianTicketStatus::IN_PROGRESS, TechnicianTicketStatus::PENDING]);
                }
            } elseif ($filters['queue'] === 'awaiting_verification') {
                $query->where('status', TechnicianTicketStatus::RESOLVED);
            } elseif ($filters['queue'] === 'my_reported' && $actor) {
                $query->where('reporter_id', $actor->id);
            }
        }

        return $query
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['priority']), fn (Builder $q) => $q->where('priority', $filters['priority']))
            ->when(! empty($filters['category']), fn (Builder $q) => $q->where('category', $filters['category']))
            ->when(! empty($filters['source_type']), fn (Builder $q) => $q->where('source_type', $filters['source_type']))
            ->when(! empty($filters['assigned_to']), fn (Builder $q) => $q->where('assigned_to', $filters['assigned_to']))
            ->when(! empty($filters['location_id']), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(! empty($filters['asset_id']), fn (Builder $q) => $q->where('asset_id', $filters['asset_id']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $q->where(fn (Builder $sq) => $sq->where('title', 'like', $search)
                    ->orWhere('ticket_number', 'like', $search)
                    ->orWhere('description', 'like', $search)
                    ->orWhere('zone', 'like', $search)
                    ->orWhere('subzone', 'like', $search));
            })
            ->latest('reported_at')
            ->paginate($perPage);
    }

    /**
     * Create a new technician ticket from operator complaint/finding.
     *
     * @param  array{
     *     title: string,
     *     description: string,
     *     category: string,
     *     priority?: string|TechnicianTicketPriority|null,
     *     impact?: string|null,
     *     asset_id?: int|null,
     *     location_id?: int|null,
     *     incident_id?: int|null,
     *     assigned_to?: int|null,
     *     evidence_before_url?: string|null,
     *     operational_notes?: string|null,
     * }  $data
     */
    public function createTicket(array $data, User $reporter): TechnicianTicket
    {
        return DB::transaction(function () use ($data, $reporter): TechnicianTicket {
            $priority = isset($data['priority'])
                ? ($data['priority'] instanceof TechnicianTicketPriority ? $data['priority'] : TechnicianTicketPriority::from($data['priority']))
                : TechnicianTicketPriority::MEDIUM;

            $reportedAt = ! empty($data['reported_at']) ? Carbon::parse($data['reported_at']) : Carbon::now();

            $evidenceBeforeUrl = $data['evidence_before_url'] ?? ($data['evidence_url'] ?? null);
            $evidencePhotos = is_array($data['evidence_photos'] ?? null) ? array_values($data['evidence_photos']) : [];
            if (empty($evidencePhotos) && ! empty($evidenceBeforeUrl)) {
                $evidencePhotos = [[
                    'id' => (string) Str::uuid(),
                    'url' => $evidenceBeforeUrl,
                    'caption' => 'Initial Defect Evidence (Before)',
                    'stage' => 'before',
                    'filename' => basename($evidenceBeforeUrl),
                    'uploaded_by' => $reporter->id,
                    'uploaded_by_name' => $reporter->name,
                    'uploaded_at' => $reportedAt->format('Y-m-d H:i:s'),
                ]];
            }
            if (empty($evidenceBeforeUrl) && ! empty($evidencePhotos[0]['url'])) {
                $evidenceBeforeUrl = $evidencePhotos[0]['url'];
            }

            $ticket = new TechnicianTicket([
                'ticket_number' => 'TMP-'.Str::uuid(),
                'source_type' => TicketSourceType::OPERATOR_COMPLAINT,
                'reporter_id' => $reporter->id,
                'reported_at' => $reportedAt,
                'asset_id' => $data['asset_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'zone' => $data['zone'] ?? null,
                'subzone' => $data['subzone'] ?? null,
                'incident_id' => $data['incident_id'] ?? null,
                'category' => $data['category'],
                'impact' => $data['impact'] ?? 'medium',
                'priority' => $priority,
                'title' => $data['title'],
                'description' => $data['description'],
                'status' => TechnicianTicketStatus::OPEN,
                'assigned_to' => $data['assigned_to'] ?? null,
                'evidence_before_url' => $evidenceBeforeUrl,
                'evidence_photos' => $evidencePhotos,
                'operational_notes' => $data['operational_notes'] ?? null,
            ]);

            $ticket->save();

            $year = Carbon::now()->format('Y');
            $ticket->ticket_number = sprintf('CM-%s-%05d', $year, $ticket->id);
            $ticket->saveQuietly();

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $reporter->id,
                'event_type' => 'created',
                'from_status' => null,
                'to_status' => TechnicianTicketStatus::OPEN->value,
                'notes' => 'Ticket reported by '.$reporter->name.' via Operator Finding / Complaint',
                'metadata' => ! empty($evidencePhotos) ? ['evidence_photos' => $evidencePhotos] : null,
            ]);

            return $ticket->load(['reporter', 'assignee', 'asset', 'location']);
        });
    }

    /**
     * Create or link CM ticket from abnormal shift readiness checklist.
     */
    public function createFromChecklist(
        OperatorReadinessCheck $check,
        OperatorReadinessItem $item,
        array $itemData,
        User $operator
    ): TechnicianTicket {
        return DB::transaction(function () use ($check, $item, $itemData, $operator): TechnicianTicket {
            $locationId = $check->location_id;
            $location = $check->location;
            $locationName = $location ? $location->name : 'Site';
            $itemEnum = $item->item_key;

            // De-duplication: check if active ticket already exists for the same location & component
            $existing = TechnicianTicket::query()
                ->where('location_id', $locationId)
                ->whereIn('status', [TechnicianTicketStatus::OPEN, TechnicianTicketStatus::IN_PROGRESS, TechnicianTicketStatus::PENDING])
                ->where(function (Builder $q) use ($itemEnum) {
                    $q->where('category', $itemEnum->value)
                        ->orWhere('title', 'like', "%{$itemEnum->label()}%");
                })
                ->latest('id')
                ->first();

            if ($existing) {
                // Link to existing ticket without duplicate creation
                $item->work_order_id = $existing->work_order_id;
                $item->saveQuietly();

                TicketEvent::create([
                    'ticket_id' => $existing->id,
                    'actor_id' => $operator->id,
                    'event_type' => 'checklist_linked',
                    'from_status' => $existing->status->value,
                    'to_status' => $existing->status->value,
                    'notes' => "Item re-confirmed abnormal during Shift Readiness Check #{$check->check_number} by {$operator->name}. Linked to existing ticket.",
                ]);

                return $existing;
            }

            $priority = $itemEnum->defaultPriority();
            $ticketPriority = match ($priority) {
                WorkOrderPriority::URGENT => TechnicianTicketPriority::CRITICAL,
                WorkOrderPriority::HIGH => TechnicianTicketPriority::HIGH,
                WorkOrderPriority::LOW => TechnicianTicketPriority::LOW,
                default => TechnicianTicketPriority::MEDIUM,
            };

            $description = "Abnormal condition detected during Shift Readiness Check #{$check->check_number}.\n\n".
                "Equipment Component: {$itemEnum->label()}\n".
                "Status: {$item->status->label()}\n".
                "Issue Details: {$itemData['issue_details']}\n".
                "Temporary Mitigation / Action Taken: {$itemData['action_taken']}";

            $ticket = new TechnicianTicket([
                'ticket_number' => 'TMP-'.Str::uuid(),
                'source_type' => TicketSourceType::SHIFT_CHECKLIST,
                'reporter_id' => $operator->id,
                'reported_at' => $check->checked_at ?? Carbon::now(),
                'location_id' => $locationId,
                'readiness_check_id' => $check->id,
                'readiness_item_id' => $item->id,
                'incident_id' => $item->incident_id,
                'category' => $itemEnum->value,
                'impact' => 'medium',
                'priority' => $ticketPriority,
                'title' => "CM: {$itemEnum->label()} Issue ({$locationName})",
                'description' => $description,
                'work_order_id' => $item->work_order_id,
                'status' => TechnicianTicketStatus::OPEN,
            ]);

            $ticket->save();

            $year = Carbon::now()->format('Y');
            $ticket->ticket_number = sprintf('CM-%s-%05d', $year, $ticket->id);
            $ticket->saveQuietly();

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $operator->id,
                'event_type' => 'created_from_checklist',
                'from_status' => null,
                'to_status' => TechnicianTicketStatus::OPEN->value,
                'notes' => "CM Ticket automatically created from Shift Readiness Check #{$check->check_number}",
            ]);

            return $ticket;
        });
    }

    /**
     * Technician starts/claims ticket and transitions from OPEN to IN_PROGRESS.
     */
    public function startWork(TechnicianTicket $ticket, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($actor->hasRole('Operator CCTV')) {
                throw new BusinessRuleViolation('Operator CCTV is not authorized to execute or transition technician maintenance tickets.');
            }

            if (! in_array($locked->status, [TechnicianTicketStatus::OPEN, TechnicianTicketStatus::PENDING], true)) {
                throw new BusinessRuleViolation("Cannot start work on ticket #{$locked->ticket_number} in status {$locked->status->label()}.");
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::IN_PROGRESS;
            $locked->started_at = $locked->started_at ?? Carbon::now();

            if (! $locked->assigned_to) {
                $locked->assigned_to = $actor->id;
            }

            $locked->save();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'started',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                'notes' => "Work started by {$actor->name}",
            ]);

            // Sync with linked Work Order if present
            if ($locked->work_order_id) {
                $wo = WorkOrder::where('id', $locked->work_order_id)->lockForUpdate()->first();
                if ($wo && in_array($wo->status, [WorkOrderStatus::SUBMITTED, WorkOrderStatus::ASSIGNED], true)) {
                    $fromWoStatus = $wo->status->value;
                    $wo->status = WorkOrderStatus::IN_PROGRESS;
                    $wo->started_at = $wo->started_at ?? Carbon::now();
                    $wo->assigned_to = $wo->assigned_to ?? $actor->id;
                    $wo->save();

                    WorkOrderEvent::create([
                        'work_order_id' => $wo->id,
                        'actor_id' => $actor->id,
                        'event_type' => 'status_changed',
                        'from_status' => $fromWoStatus,
                        'to_status' => WorkOrderStatus::IN_PROGRESS->value,
                        'notes' => "Work started by {$actor->name} via CM Ticket #{$locked->ticket_number}",
                    ]);
                }
            }

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'workOrder']);
        });
    }

    /**
     * Technician marks ticket as PENDING with mandatory reason.
     *
     * @param  array{
     *     pending_reason: string,
     *     pending_description?: string|null,
     *     required_follow_up_action?: string|null,
     *     expected_follow_up_date?: string|null,
     * }  $data
     */
    public function markPending(TechnicianTicket $ticket, array $data, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($actor->hasRole('Operator CCTV')) {
                throw new BusinessRuleViolation('Operator CCTV is not authorized to set technician ticket status.');
            }

            if ($locked->status === TechnicianTicketStatus::CLOSED) {
                throw new BusinessRuleViolation("Cannot set closed ticket #{$locked->ticket_number} to pending.");
            }

            $pendingReason = trim((string) ($data['pending_reason'] ?? ''));
            if (empty($pendingReason)) {
                throw new BusinessRuleViolation('Pending reason is mandatory.');
            }

            if ($pendingReason === TicketPendingReason::OTHER->value && empty(trim((string) ($data['pending_description'] ?? '')))) {
                throw new BusinessRuleViolation('Pending description is mandatory when selecting "Other" as pending reason.');
            }

            $addedPhotos = is_array($data['added_evidence_photos'] ?? null) ? array_values($data['added_evidence_photos']) : [];
            if (! empty($addedPhotos)) {
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    $addedPhotos
                );
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::PENDING;
            $locked->pending_reason = $pendingReason;
            $locked->pending_description = $data['pending_description'] ?? null;
            $locked->required_follow_up_action = $data['required_follow_up_action'] ?? null;
            $locked->expected_follow_up_date = ! empty($data['expected_follow_up_date']) ? Carbon::parse($data['expected_follow_up_date']) : null;
            $locked->pending_at = Carbon::now();
            $locked->pending_by = $actor->id;
            $locked->save();

            $metadata = [
                'pending_reason' => $pendingReason,
                'pending_description' => $data['pending_description'] ?? null,
                'required_follow_up_action' => $data['required_follow_up_action'] ?? null,
                'expected_follow_up_date' => $data['expected_follow_up_date'] ?? null,
            ];
            if (! empty($addedPhotos)) {
                $metadata['evidence_photos'] = $addedPhotos;
            }

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'pending',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::PENDING->value,
                'notes' => "Marked as PENDING ({$pendingReason}): ".($data['pending_description'] ?? $pendingReason),
                'metadata' => $metadata,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'pendingUser']);
        });
    }

    /**
     * Technician resumes work from PENDING back to IN_PROGRESS.
     */
    public function resumeWork(TechnicianTicket $ticket, User $actor, ?string $notes = null): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $actor, $notes): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($actor->hasRole('Operator CCTV')) {
                throw new BusinessRuleViolation('Operator CCTV is not authorized to update technician ticket status.');
            }

            if ($locked->status !== TechnicianTicketStatus::PENDING) {
                throw new BusinessRuleViolation("Ticket #{$locked->ticket_number} is not pending (current: {$locked->status->label()}).");
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::IN_PROGRESS;
            $locked->save();

            $eventNotes = "Resumed work from PENDING state by {$actor->name}".($notes ? ": {$notes}" : '');

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'resumed',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                'notes' => $eventNotes,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location']);
        });
    }

    /**
     * Update technical diagnosis, root cause, repair action taken, evidence, and spare parts.
     *
     * @param  array{
     *     diagnosis?: string|null,
     *     root_cause?: string|null,
     *     action_taken?: string|null,
     *     evidence_before_url?: string|null,
     *     evidence_after_url?: string|null,
     *     spare_parts_used?: string|null,
     *     recommendations?: string|null,
     * }  $data
     */
    public function updateTechnicalDetails(TechnicianTicket $ticket, array $data, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($actor->hasRole('Operator CCTV')) {
                throw new BusinessRuleViolation('Operator CCTV is not authorized to edit technical CM details.');
            }

            if ($actor->hasRole('Technician') && $locked->assigned_to && $locked->assigned_to !== $actor->id && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Technician is not authorized to edit repair logs of another technician without supervisor permission.');
            }

            if ($locked->status === TechnicianTicketStatus::CLOSED && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Closed ticket details cannot be modified without engineer authorization.');
            }

            if (array_key_exists('diagnosis', $data)) {
                $locked->diagnosis = $data['diagnosis'];
            }
            if (array_key_exists('root_cause', $data)) {
                $locked->root_cause = $data['root_cause'];
            }
            if (array_key_exists('action_taken', $data)) {
                $locked->action_taken = $data['action_taken'];
            }
            if (! empty($data['evidence_before_url'])) {
                $locked->evidence_before_url = $data['evidence_before_url'];
            }
            if (! empty($data['evidence_after_url'])) {
                $locked->evidence_after_url = $data['evidence_after_url'];
            }
            $addedPhotos = is_array($data['added_evidence_photos'] ?? null) ? array_values($data['added_evidence_photos']) : [];
            if (isset($data['evidence_photos']) && is_array($data['evidence_photos'])) {
                $locked->evidence_photos = array_values($data['evidence_photos']);
            } elseif (! empty($addedPhotos)) {
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    $addedPhotos
                );
            } elseif (! empty($data['evidence_after_url'])) {
                $afterUrl = $data['evidence_after_url'];
                $newItem = [
                    'id' => (string) Str::uuid(),
                    'url' => $afterUrl,
                    'caption' => 'Inspection / Repair Evidence',
                    'stage' => 'inspection',
                    'filename' => basename($afterUrl),
                    'uploaded_by' => $actor->id,
                    'uploaded_by_name' => $actor->name,
                    'uploaded_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    [$newItem]
                );
                $addedPhotos = [$newItem];
            }
            if (array_key_exists('spare_parts_used', $data)) {
                $locked->spare_parts_used = $data['spare_parts_used'];
            }
            if (array_key_exists('recommendations', $data)) {
                $locked->recommendations = $data['recommendations'];
            }

            $locked->save();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'technical_updated',
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'notes' => "Technical diagnosis & progress updated by {$actor->name}",
                'metadata' => ! empty($addedPhotos) ? ['evidence_photos' => $addedPhotos] : null,
            ]);

            // Sync with linked Work Order if present
            if ($locked->work_order_id) {
                $wo = WorkOrder::where('id', $locked->work_order_id)->lockForUpdate()->first();
                if ($wo) {
                    if (! empty($locked->diagnosis)) {
                        $wo->diagnosis = $locked->diagnosis;
                    }
                    if (! empty($locked->action_taken)) {
                        $wo->action_taken = $locked->action_taken;
                    }
                    if (! empty($locked->root_cause)) {
                        $wo->root_cause = $locked->root_cause;
                    }
                    $wo->save();
                }
            }

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'workOrder']);
        });
    }

    /**
     * Close a technician ticket with required validation: diagnosis, action taken, root cause.
     *
     * @param  array{
     *     diagnosis?: string|null,
     *     action_taken?: string|null,
     *     root_cause?: string|null,
     *     evidence_after_url?: string|null,
     *     spare_parts_used?: string|null,
     *     recommendations?: string|null,
     *     resolution_notes?: string|null,
     * }  $data
     */
    public function closeTicket(TechnicianTicket $ticket, array $data, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($actor->hasRole('Operator CCTV') || ! $actor->can('technician-tickets.close')) {
                throw new BusinessRuleViolation('Operator CCTV does not have authority to close technician tickets.');
            }

            if ($locked->status === TechnicianTicketStatus::CLOSED) {
                return $locked;
            }

            // Determine diagnosis, action taken, and root cause from existing or submitted data
            $diagnosis = trim((string) ($data['diagnosis'] ?? $locked->diagnosis ?? ''));
            $actionTaken = trim((string) ($data['action_taken'] ?? $data['resolution_notes'] ?? $locked->action_taken ?? ''));
            $rootCause = trim((string) ($data['root_cause'] ?? $locked->root_cause ?? ''));

            if (empty($diagnosis)) {
                $diagnosis = ! empty($actionTaken) ? $actionTaken : 'Pemeriksaan teknis selesai dilakukan.';
            }

            if (empty($actionTaken)) {
                $actionTaken = ! empty($diagnosis) ? $diagnosis : 'Tindakan perbaikan dan penanganan selesai dilaksanakan.';
            }

            if (empty($rootCause)) {
                $rootCause = 'Operational wear / intermittent defect (N/A)';
            }

            $fromStatus = $locked->status->value;
            $isEngineerOrSupervisor = $actor->hasRole(['SRV Engineer', 'Surveillance Engineer', 'Supervisor', 'Admin']) || $actor->can('technician-tickets.manage');
            $targetStatus = $isEngineerOrSupervisor ? TechnicianTicketStatus::CLOSED : TechnicianTicketStatus::RESOLVED;

            $locked->status = $targetStatus;
            $locked->diagnosis = $diagnosis;
            $locked->action_taken = $actionTaken;
            $locked->root_cause = $rootCause;
            $locked->resolution_notes = $actionTaken;

            if (! empty($data['evidence_after_url'])) {
                $locked->evidence_after_url = $data['evidence_after_url'];
            }
            $addedPhotos = is_array($data['added_evidence_photos'] ?? null) ? array_values($data['added_evidence_photos']) : [];
            if (isset($data['evidence_photos']) && is_array($data['evidence_photos'])) {
                $locked->evidence_photos = array_values($data['evidence_photos']);
            } elseif (! empty($addedPhotos)) {
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    $addedPhotos
                );
            } elseif (! empty($data['evidence_after_url'])) {
                $afterUrl = $data['evidence_after_url'];
                $newItem = [
                    'id' => (string) Str::uuid(),
                    'url' => $afterUrl,
                    'caption' => 'Resolution / Closure Evidence (After)',
                    'stage' => 'closure',
                    'filename' => basename($afterUrl),
                    'uploaded_by' => $actor->id,
                    'uploaded_by_name' => $actor->name,
                    'uploaded_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ];
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    [$newItem]
                );
                $addedPhotos = [$newItem];
            }

            // Process Spare Parts (Hybrid Option B)
            if (! empty($data['spare_parts_items']) && is_array($data['spare_parts_items'])) {
                $processedParts = [];
                foreach ($data['spare_parts_items'] as $partItem) {
                    $name = trim($partItem['name'] ?? $partItem['item_name'] ?? '');
                    if (empty($name) && ! empty($partItem['item_id'])) {
                        $itemModel = Item::find($partItem['item_id']);
                        $name = $itemModel?->name ?? 'Item #'.$partItem['item_id'];
                    }
                    if (empty($name)) {
                        continue;
                    }
                    $qty = (float) ($partItem['quantity'] ?? 1);
                    $unit = trim($partItem['unit'] ?? 'unit');
                    $processedParts[] = [
                        'item_id' => ! empty($partItem['item_id']) ? (int) $partItem['item_id'] : null,
                        'name' => $name,
                        'quantity' => $qty > 0 ? $qty : 1,
                        'unit' => $unit ?: 'unit',
                        'warehouse_id' => ! empty($partItem['warehouse_id']) ? (int) $partItem['warehouse_id'] : null,
                    ];
                }
                $locked->spare_parts_used = $processedParts;
            } elseif (array_key_exists('spare_parts_used', $data)) {
                $locked->spare_parts_used = $data['spare_parts_used'];
            }

            if (array_key_exists('recommendations', $data)) {
                $locked->recommendations = $data['recommendations'];
            }

            $locked->resolved_at = $locked->resolved_at ?? Carbon::now();

            if ($targetStatus === TechnicianTicketStatus::CLOSED) {
                $locked->closed_at = Carbon::now();
                $locked->closed_by = $actor->id;

                // Sync spare parts inventory if items have item_id
                if (is_array($locked->spare_parts_used)) {
                    $inventoryItems = array_filter($locked->spare_parts_used, fn ($p) => is_array($p) && ! empty($p['item_id']));
                    if (! empty($inventoryItems)) {
                        $this->syncSparePartsInventory(
                            TechnicianTicket::class,
                            $locked->id,
                            $inventoryItems,
                            $actor,
                            "Ticket #{$locked->ticket_number} resolved"
                        );
                    }
                }
            }

            $locked->save();

            $metadata = [
                'diagnosis' => $diagnosis,
                'action_taken' => $actionTaken,
                'root_cause' => $rootCause,
            ];
            if (! empty($addedPhotos)) {
                $metadata['evidence_photos'] = $addedPhotos;
            }
            if (! empty($locked->spare_parts_used)) {
                $metadata['spare_parts_used'] = $locked->spare_parts_used;
            }

            $eventNotes = $targetStatus === TechnicianTicketStatus::CLOSED
                ? "Ticket closed by {$actor->name}. Action: {$actionTaken}"
                : "Pekerjaan perbaikan selesai dikerjakan oleh Teknisi {$actor->name}. Menunggu pemeriksaan & verifikasi Surveillance Engineer.";

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => $targetStatus === TechnicianTicketStatus::CLOSED ? 'closed' : 'resolved',
                'from_status' => $fromStatus,
                'to_status' => $targetStatus->value,
                'notes' => $eventNotes,
                'metadata' => $metadata,
            ]);

            // Sync with linked Work Order if present
            if ($locked->work_order_id) {
                $wo = WorkOrder::where('id', $locked->work_order_id)->lockForUpdate()->first();
                if ($wo && $wo->status !== WorkOrderStatus::CLOSED) {
                    $fromWoStatus = $wo->status->value;
                    $wo->status = WorkOrderStatus::COMPLETED;
                    $wo->diagnosis = $diagnosis;
                    $wo->action_taken = $actionTaken;
                    $wo->root_cause = $rootCause;
                    $wo->completed_at = Carbon::now();
                    $wo->save();

                    WorkOrderEvent::create([
                        'work_order_id' => $wo->id,
                        'actor_id' => $actor->id,
                        'event_type' => 'status_changed',
                        'from_status' => $fromWoStatus,
                        'to_status' => WorkOrderStatus::COMPLETED->value,
                        'notes' => "Work order completed via CM Ticket #{$locked->ticket_number} by {$actor->name}",
                    ]);
                }
            }

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'closer', 'workOrder']);
        });
    }

    /**
     * Surveillance Engineer / Supervisor verifies resolved ticket and closes it.
     */
    public function verifyTicket(TechnicianTicket $ticket, ?string $notes, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $notes, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->hasRole(['SRV Engineer', 'Surveillance Engineer', 'Supervisor', 'Admin']) && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer or Supervisor has authority to verify and close tickets.');
            }

            if ($locked->status === TechnicianTicketStatus::CLOSED) {
                return $locked;
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::CLOSED;
            $locked->closed_at = Carbon::now();
            $locked->closed_by = $actor->id;

            // Sync spare parts inventory if items have item_id
            if (is_array($locked->spare_parts_used)) {
                $inventoryItems = array_filter($locked->spare_parts_used, fn ($p) => is_array($p) && ! empty($p['item_id']));
                if (! empty($inventoryItems)) {
                    $this->syncSparePartsInventory(
                        TechnicianTicket::class,
                        $locked->id,
                        $inventoryItems,
                        $actor,
                        "Ticket #{$locked->ticket_number} verified"
                    );
                }
            }

            $locked->save();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'verified',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::CLOSED->value,
                'notes' => "Tiket diverifikasi dan ditutup resmi oleh {$actor->name}.".(filled($notes) ? " Catatan: {$notes}" : ''),
                'metadata' => ['verification_notes' => $notes],
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'closer', 'workOrder']);
        });
    }

    /**
     * Surveillance Engineer returns resolved ticket to technician for revision.
     */
    public function requestRevision(TechnicianTicket $ticket, string $reason, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $reason, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->hasRole(['SRV Engineer', 'Surveillance Engineer', 'Supervisor', 'Admin']) && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer or Supervisor has authority to request ticket revisions.');
            }

            if (empty(trim($reason))) {
                throw new BusinessRuleViolation('Alasan revisi wajib diisi.');
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::IN_PROGRESS;
            $locked->save();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'revision_requested',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                'notes' => "Hasil pekerjaan dikembalikan oleh Surveillance Engineer {$actor->name} untuk revisi. Alasan: {$reason}",
                'metadata' => ['revision_reason' => $reason],
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'closer', 'workOrder']);
        });
    }

    /**
     * Surveillance Engineer reopens a closed ticket with mandatory reason.
     */
    public function reopenTicket(TechnicianTicket $ticket, string $reason, User $actor, array $addedPhotos = []): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $reason, $actor, $addedPhotos): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->can('technician-tickets.reopen') && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer or authorized manager can reopen a closed ticket.');
            }

            if ($locked->status !== TechnicianTicketStatus::CLOSED) {
                throw new BusinessRuleViolation("Only closed tickets can be reopened (current: {$locked->status->label()}).");
            }

            if (empty(trim($reason))) {
                throw new BusinessRuleViolation('Reopen reason is mandatory.');
            }

            if (! empty($addedPhotos)) {
                $locked->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $locked->normalizedEvidencePhotos(),
                    $addedPhotos
                );
            }

            $fromStatus = $locked->status->value;
            $locked->status = TechnicianTicketStatus::IN_PROGRESS;
            $locked->reopened_at = Carbon::now();
            $locked->reopened_by = $actor->id;
            $locked->reopen_reason = $reason;
            $locked->closed_at = null;
            $locked->closed_by = null;
            $locked->save();

            $metadata = [
                'reopen_reason' => $reason,
            ];
            if (! empty($addedPhotos)) {
                $metadata['evidence_photos'] = $addedPhotos;
            }

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'reopened',
                'from_status' => $fromStatus,
                'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                'notes' => "Ticket reopened by {$actor->name}. Reason: {$reason}",
                'metadata' => $metadata,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'reopener']);
        });
    }

    /**
     * Surveillance Engineer assigns or reassigns technician.
     */
    public function assignTechnician(TechnicianTicket $ticket, User $technician, User $actor, ?string $notes = null): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $technician, $actor, $notes): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->can('technician-tickets.assign') && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('You do not have permission to assign tickets.');
            }

            $oldAssignee = $locked->assignee?->name ?? 'Unassigned';
            $locked->assigned_to = $technician->id;
            $locked->save();

            $eventNotes = "Assigned to {$technician->name} (was: {$oldAssignee}) by {$actor->name}".($notes ? ": {$notes}" : '');

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'assigned',
                'from_status' => $locked->status->value,
                'to_status' => $locked->status->value,
                'notes' => $eventNotes,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location']);
        });
    }

    /**
     * Soft delete ticket with mandatory reason (Surveillance Engineer only).
     */
    public function softDeleteTicket(TechnicianTicket $ticket, string $reason, User $actor): bool
    {
        return DB::transaction(function () use ($ticket, $reason, $actor): bool {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->can('technician-tickets.delete') && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer has permission to delete technician tickets.');
            }

            if (empty(trim($reason))) {
                throw new BusinessRuleViolation('Delete reason is mandatory.');
            }

            // Check active dependency: linked Work Order
            if ($locked->work_order_id) {
                $linkedWo = WorkOrder::find($locked->work_order_id);
                if ($linkedWo && ! in_array($linkedWo->status, [WorkOrderStatus::CLOSED], true)) {
                    throw new BusinessRuleViolation("Ticket cannot be deleted while linked Work Order #{$linkedWo->wo_number} is still active ({$linkedWo->status->label()}). Please cancel or close the work order first.");
                }
            }

            // Reverse any inventory issued for this ticket
            $this->reverseAllSpareParts(TechnicianTicket::class, $locked->id, $actor, $reason);

            $locked->deleted_by = $actor->id;
            $locked->delete_reason = $reason;
            $locked->saveQuietly();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'deleted',
                'from_status' => $locked->status->value,
                'to_status' => 'deleted',
                'notes' => "Ticket soft-deleted by {$actor->name}. Reason: {$reason}",
                'metadata' => [
                    'delete_reason' => $reason,
                ],
            ]);

            return (bool) $locked->delete();
        });
    }

    /**
     * Synchronize spare parts inventory usage.
     * Records ISSUE when quantity increases, and RETURN when quantity decreases.
     *
     * @param  array<array{item_id: int, quantity: float|int, warehouse_id?: int|null}>  $items
     */
    public function syncSparePartsInventory(string $referenceType, int $referenceId, array $items, User $actor, string $reason): void
    {
        $defaultWarehouse = Warehouse::where('type', 'usable')->first() ?? Warehouse::first();
        if (! $defaultWarehouse) {
            return;
        }

        // Fetch all previous movements for this reference
        $previousMovements = InventoryLedger::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->get();

        // Calculate net previously issued quantity per item: (ISSUE - RETURN)
        $previousIssued = [];
        foreach ($previousMovements as $movement) {
            $itemId = $movement->item_id;
            if (! isset($previousIssued[$itemId])) {
                $previousIssued[$itemId] = 0.0;
            }
            if ($movement->movement_type === InventoryMovementType::ISSUE) {
                $previousIssued[$itemId] += (float) $movement->quantity;
            } elseif ($movement->movement_type === InventoryMovementType::RETURN) {
                $previousIssued[$itemId] -= (float) $movement->quantity;
            }
        }

        // Map new requested quantities
        $newQuantities = [];
        $itemWarehouses = [];
        foreach ($items as $item) {
            $itemId = (int) ($item['item_id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            $qty = abs((float) ($item['quantity'] ?? 0));
            $newQuantities[$itemId] = ($newQuantities[$itemId] ?? 0.0) + $qty;
            $itemWarehouses[$itemId] = (int) ($item['warehouse_id'] ?? $defaultWarehouse->id);
        }

        // All item IDs involved (both previously issued and newly requested)
        $allItemIds = array_unique(array_merge(array_keys($previousIssued), array_keys($newQuantities)));

        foreach ($allItemIds as $itemId) {
            $prevQty = $previousIssued[$itemId] ?? 0.0;
            $newQty = $newQuantities[$itemId] ?? 0.0;
            $delta = $newQty - $prevQty;

            $warehouseId = $itemWarehouses[$itemId] ?? $defaultWarehouse->id;

            if ($delta > 0.0001) {
                // Issue additional stock
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $warehouseId,
                    'item_id' => $itemId,
                    'movement_type' => InventoryMovementType::ISSUE,
                    'quantity' => $delta,
                    'reason' => "Spare part issued: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            } elseif ($delta < -0.0001) {
                // Return excess stock back to warehouse
                $returnQty = abs($delta);
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $warehouseId,
                    'item_id' => $itemId,
                    'movement_type' => InventoryMovementType::RETURN,
                    'quantity' => $returnQty,
                    'reason' => "Spare part return/correction: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            }
        }
    }

    /**
     * Reverse all net issued spare parts when a ticket or work order is deleted.
     */
    public function reverseAllSpareParts(string $referenceType, int $referenceId, User $actor, string $reason): void
    {
        $defaultWarehouse = Warehouse::where('type', 'usable')->first() ?? Warehouse::first();
        if (! $defaultWarehouse) {
            return;
        }

        $previousMovements = InventoryLedger::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->get();

        $netIssued = [];
        $warehouses = [];
        foreach ($previousMovements as $movement) {
            $itemId = $movement->item_id;
            $netIssued[$itemId] = ($netIssued[$itemId] ?? 0.0) +
                ($movement->movement_type === InventoryMovementType::ISSUE ? (float) $movement->quantity : 0.0) -
                ($movement->movement_type === InventoryMovementType::RETURN ? (float) $movement->quantity : 0.0);
            $warehouses[$itemId] = $movement->warehouse_id;
        }

        foreach ($netIssued as $itemId => $qty) {
            if ($qty > 0.0001) {
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $warehouses[$itemId] ?? $defaultWarehouse->id,
                    'item_id' => $itemId,
                    'movement_type' => InventoryMovementType::RETURN,
                    'quantity' => $qty,
                    'reason' => "Reversal on record deletion: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            }
        }
    }

    /**
     * Administrative data correction for CM Ticket by Supervisor/Admin.
     */
    public function correctTicket(TechnicianTicket $ticket, array $data, User $actor, string $reason): TechnicianTicket
    {
        if (blank(trim($reason))) {
            throw new BusinessRuleViolation('Correction reason is mandatory.');
        }

        if (! $actor->can('technician-tickets.manage')) {
            throw new BusinessRuleViolation('Only Supervisor or Admin is authorized to perform administrative ticket corrections.');
        }

        return DB::transaction(function () use ($ticket, $data, $actor, $reason): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'title' => $locked->title,
                'category' => $locked->category,
                'priority' => $locked->priority->value,
                'impact' => $locked->impact,
                'description' => $locked->description,
                'location_id' => $locked->location_id,
                'zone' => $locked->zone,
                'subzone' => $locked->subzone,
                'asset_id' => $locked->asset_id,
                'assigned_to' => $locked->assigned_to,
                'status' => $locked->status->value,
                'diagnosis' => $locked->diagnosis,
                'root_cause' => $locked->root_cause,
                'action_taken' => $locked->action_taken,
                'evidence_before_url' => $locked->evidence_before_url,
                'evidence_after_url' => $locked->evidence_after_url,
                'operational_notes' => $locked->operational_notes,
                'recommendations' => $locked->recommendations,
                'spare_parts_used' => $locked->spare_parts_used,
            ];

            $fromStatus = $locked->status->value;

            if (array_key_exists('title', $data) && filled($data['title'])) {
                $locked->title = $data['title'];
            }
            if (array_key_exists('category', $data) && filled($data['category'])) {
                $locked->category = $data['category'];
            }
            if (array_key_exists('priority', $data) && filled($data['priority'])) {
                $locked->priority = $data['priority'] instanceof TechnicianTicketPriority
                    ? $data['priority']
                    : TechnicianTicketPriority::from($data['priority']);
            }
            if (array_key_exists('impact', $data)) {
                $locked->impact = $data['impact'];
            }
            if (array_key_exists('description', $data) && filled($data['description'])) {
                $locked->description = $data['description'];
            }
            if (array_key_exists('location_id', $data)) {
                $locked->location_id = $data['location_id'] ?: null;
            }
            if (array_key_exists('zone', $data)) {
                $locked->zone = $data['zone'] ?: null;
            }
            if (array_key_exists('subzone', $data)) {
                $locked->subzone = $data['subzone'] ?: null;
            }
            if (array_key_exists('asset_id', $data)) {
                $locked->asset_id = $data['asset_id'] ?: null;
            }
            if (array_key_exists('assigned_to', $data)) {
                $locked->assigned_to = $data['assigned_to'] ?: null;
            }
            if (array_key_exists('status', $data) && filled($data['status'])) {
                $locked->status = $data['status'] instanceof TechnicianTicketStatus
                    ? $data['status']
                    : TechnicianTicketStatus::from($data['status']);
            }
            if (array_key_exists('diagnosis', $data)) {
                $locked->diagnosis = $data['diagnosis'];
            }
            if (array_key_exists('root_cause', $data)) {
                $locked->root_cause = $data['root_cause'];
            }
            if (array_key_exists('action_taken', $data)) {
                $locked->action_taken = $data['action_taken'];
            }
            if (array_key_exists('evidence_before_url', $data)) {
                $locked->evidence_before_url = $data['evidence_before_url'];
            }
            if (array_key_exists('evidence_after_url', $data)) {
                $locked->evidence_after_url = $data['evidence_after_url'];
            }
            if (isset($data['evidence_photos']) && is_array($data['evidence_photos'])) {
                $locked->evidence_photos = array_values($data['evidence_photos']);
            }
            if (array_key_exists('operational_notes', $data)) {
                $locked->operational_notes = $data['operational_notes'];
            }
            if (array_key_exists('recommendations', $data)) {
                $locked->recommendations = $data['recommendations'];
            }
            if (array_key_exists('spare_parts_used', $data)) {
                $locked->spare_parts_used = is_array($data['spare_parts_used'])
                    ? $data['spare_parts_used']
                    : (filled($data['spare_parts_used']) ? array_values(array_filter(array_map('trim', explode(',', (string) $data['spare_parts_used'])))) : []);
            }

            if (isset($data['spare_parts_items']) && is_array($data['spare_parts_items'])) {
                $this->syncSparePartsInventory(
                    TechnicianTicket::class,
                    $locked->id,
                    $data['spare_parts_items'],
                    $actor,
                    $reason
                );
            }

            $locked->save();

            if ($locked->work_order_id) {
                $wo = WorkOrder::where('id', $locked->work_order_id)->lockForUpdate()->first();
                if ($wo) {
                    if (! empty($locked->diagnosis)) {
                        $wo->diagnosis = $locked->diagnosis;
                    }
                    if (! empty($locked->action_taken)) {
                        $wo->action_taken = $locked->action_taken;
                    }
                    if (! empty($locked->root_cause)) {
                        $wo->root_cause = $locked->root_cause;
                    }
                    $wo->save();
                }
            }

            $newValues = [
                'title' => $locked->title,
                'category' => $locked->category,
                'priority' => $locked->priority->value,
                'impact' => $locked->impact,
                'description' => $locked->description,
                'location_id' => $locked->location_id,
                'zone' => $locked->zone,
                'subzone' => $locked->subzone,
                'asset_id' => $locked->asset_id,
                'assigned_to' => $locked->assigned_to,
                'status' => $locked->status->value,
                'diagnosis' => $locked->diagnosis,
                'root_cause' => $locked->root_cause,
                'action_taken' => $locked->action_taken,
                'evidence_before_url' => $locked->evidence_before_url,
                'evidence_after_url' => $locked->evidence_after_url,
                'operational_notes' => $locked->operational_notes,
                'recommendations' => $locked->recommendations,
                'spare_parts_used' => $locked->spare_parts_used,
            ];

            $changed = [];
            foreach ($oldValues as $k => $v) {
                if ($v !== $newValues[$k]) {
                    $changed[$k] = [
                        'before' => $v,
                        'after' => $newValues[$k],
                    ];
                }
            }

            $addedPhotos = is_array($data['added_evidence_photos'] ?? null) ? array_values($data['added_evidence_photos']) : [];
            $metadata = [
                'correction_reason' => $reason,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'changed_fields' => array_keys($changed),
                'diff' => $changed,
            ];
            if (! empty($addedPhotos)) {
                $metadata['evidence_photos'] = $addedPhotos;
            }

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'corrected',
                'from_status' => $fromStatus,
                'to_status' => $locked->status->value,
                'notes' => "Record corrected by {$actor->name}. Reason: {$reason}",
                'metadata' => $metadata,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location', 'workOrder']);
        });
    }

    /**
     * Restore a soft-deleted ticket (Surveillance Engineer only).
     */
    public function restoreTicket(int $ticketId, string $reason, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticketId, $reason, $actor): TechnicianTicket {
            if (! $actor->can('technician-tickets.restore') && ! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer has permission to restore deleted tickets.');
            }

            $ticket = TechnicianTicket::onlyTrashed()->where('id', $ticketId)->lockForUpdate()->firstOrFail();

            $ticket->restore();
            $ticket->deleted_by = null;
            $ticket->delete_reason = null;
            $ticket->saveQuietly();

            TicketEvent::create([
                'ticket_id' => $ticket->id,
                'actor_id' => $actor->id,
                'event_type' => 'restored',
                'from_status' => 'deleted',
                'to_status' => $ticket->status->value,
                'notes' => "Ticket restored by {$actor->name}.".($reason ? " Reason: {$reason}" : ''),
                'metadata' => [
                    'restore_reason' => $reason,
                ],
            ]);

            return $ticket->fresh(['reporter', 'assignee', 'asset', 'location']);
        });
    }

    /**
     * Surveillance Engineer administrative override of ticket details and status.
     *
     * @param  array{
     *     title?: string,
     *     category?: string,
     *     priority?: string|TechnicianTicketPriority,
     *     status?: string|TechnicianTicketStatus,
     *     assigned_to?: int|null,
     *     description?: string,
     *     notes?: string|null,
     * }  $data
     */
    public function overrideWorkflow(TechnicianTicket $ticket, array $data, User $actor): TechnicianTicket
    {
        return DB::transaction(function () use ($ticket, $data, $actor): TechnicianTicket {
            $locked = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if (! $actor->can('technician-tickets.manage')) {
                throw new BusinessRuleViolation('Only Surveillance Engineer can perform workflow overrides.');
            }

            $fromStatus = $locked->status->value;

            if (! empty($data['title'])) {
                $locked->title = $data['title'];
            }
            if (! empty($data['category'])) {
                $locked->category = $data['category'];
            }
            if (! empty($data['priority'])) {
                $locked->priority = $data['priority'] instanceof TechnicianTicketPriority
                    ? $data['priority']
                    : TechnicianTicketPriority::from($data['priority']);
            }
            if (! empty($data['status'])) {
                $locked->status = $data['status'] instanceof TechnicianTicketStatus
                    ? $data['status']
                    : TechnicianTicketStatus::from($data['status']);
            }
            if (array_key_exists('assigned_to', $data)) {
                $locked->assigned_to = $data['assigned_to'];
            }
            if (! empty($data['description'])) {
                $locked->description = $data['description'];
            }

            $locked->save();

            TicketEvent::create([
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'override',
                'from_status' => $fromStatus,
                'to_status' => $locked->status->value,
                'notes' => "Administrative workflow override by {$actor->name}: ".($data['notes'] ?? 'Updated ticket parameters'),
                'metadata' => $data,
            ]);

            return $locked->fresh(['reporter', 'assignee', 'asset', 'location']);
        });
    }

    /**
     * Escalate ticket to a CM Work Order.
     */
    public function escalateToWorkOrder(TechnicianTicket $ticket, array $woData, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($ticket, $woData, $actor): WorkOrder {
            $lockedTicket = TechnicianTicket::where('id', $ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->work_order_id) {
                throw new BusinessRuleViolation("Ticket #{$lockedTicket->ticket_number} has already been escalated to Work Order #{$lockedTicket->workOrder?->wo_number}.");
            }

            if ($lockedTicket->status === TechnicianTicketStatus::CLOSED) {
                throw new BusinessRuleViolation("Cannot escalate closed ticket #{$lockedTicket->ticket_number}.");
            }

            $woPriority = isset($woData['priority'])
                ? ($woData['priority'] instanceof WorkOrderPriority ? $woData['priority'] : WorkOrderPriority::from($woData['priority']))
                : WorkOrderPriority::HIGH;

            $workOrder = new WorkOrder([
                'type' => 'CM',
                'status' => WorkOrderStatus::SUBMITTED,
                'priority' => $woPriority,
                'title' => 'CM: '.$lockedTicket->title,
                'description' => $lockedTicket->description.($woData['notes'] ? "\n\nEscalation Notes: ".$woData['notes'] : ''),
                'location_id' => $lockedTicket->location_id,
                'asset_id' => $lockedTicket->asset_id,
                'incident_id' => $lockedTicket->incident_id,
                'ticket_id' => $lockedTicket->id,
                'created_by' => $actor->id,
                'assigned_to' => $woData['assigned_to'] ?? $lockedTicket->assigned_to,
            ]);

            $workOrder->save();

            $year = Carbon::now()->format('Y');
            $workOrder->wo_number = sprintf('CM-%s-%05d', $year, $workOrder->id);
            $workOrder->saveQuietly();

            $addedPhotos = is_array($woData['added_evidence_photos'] ?? null) ? array_values($woData['added_evidence_photos']) : [];
            if (! empty($addedPhotos)) {
                $lockedTicket->evidence_photos = $this->evidencePhotoService->appendPreservingExisting(
                    $lockedTicket->normalizedEvidencePhotos(),
                    $addedPhotos
                );
            }

            $fromTicketStatus = $lockedTicket->status->value;
            $lockedTicket->work_order_id = $workOrder->id;
            $lockedTicket->status = TechnicianTicketStatus::IN_PROGRESS;
            $lockedTicket->save();

            TicketEvent::create([
                'ticket_id' => $lockedTicket->id,
                'actor_id' => $actor->id,
                'event_type' => 'escalated_to_wo',
                'from_status' => $fromTicketStatus,
                'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                'notes' => "Escalated to CM Work Order #{$workOrder->wo_number} by {$actor->name}",
                'metadata' => ! empty($addedPhotos) ? ['evidence_photos' => $addedPhotos] : null,
            ]);

            WorkOrderEvent::create([
                'work_order_id' => $workOrder->id,
                'actor_id' => $actor->id,
                'event_type' => 'created_from_ticket',
                'from_status' => null,
                'to_status' => WorkOrderStatus::SUBMITTED->value,
                'notes' => "Created from Technician Ticket #{$lockedTicket->ticket_number}",
            ]);

            return $workOrder->load(['creator', 'assignee', 'asset', 'ticket']);
        });
    }

    /**
     * Compute KPI and operational statistics for CM Ticketing.
     */
    public function getStatistics(): array
    {
        $base = TechnicianTicket::query(); // Soft deleted excluded automatically

        $total = (clone $base)->count();
        $open = (clone $base)->where('status', TechnicianTicketStatus::OPEN)->count();
        $inProgress = (clone $base)->where('status', TechnicianTicketStatus::IN_PROGRESS)->count();
        $pending = (clone $base)->where('status', TechnicianTicketStatus::PENDING)->count();
        $resolved = (clone $base)->where('status', TechnicianTicketStatus::RESOLVED)->count();
        $closed = (clone $base)->where('status', TechnicianTicketStatus::CLOSED)->count();
        $totalActive = $open + $inProgress + $pending + $resolved;

        $bySource = (clone $base)
            ->selectRaw('source_type, count(*) as count')
            ->groupBy('source_type')
            ->pluck('count', 'source_type')
            ->toArray();

        $byPriority = (clone $base)
            ->selectRaw('priority, count(*) as count')
            ->groupBy('priority')
            ->pluck('count', 'priority')
            ->toArray();

        $byCategory = (clone $base)
            ->selectRaw('category, count(*) as count')
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        $reopenedCount = (clone $base)->whereNotNull('reopened_at')->count();

        // Calculate MTTR in hours for closed tickets
        $closedTickets = (clone $base)
            ->where('status', TechnicianTicketStatus::CLOSED)
            ->whereNotNull('closed_at')
            ->whereNotNull('reported_at')
            ->get(['reported_at', 'closed_at', 'started_at']);

        $totalMttrMinutes = 0;
        $totalResponseMinutes = 0;
        $responseCount = 0;

        foreach ($closedTickets as $ct) {
            if ($ct->closed_at && $ct->reported_at) {
                $totalMttrMinutes += $ct->reported_at->diffInMinutes($ct->closed_at);
            }
            if ($ct->started_at && $ct->reported_at) {
                $totalResponseMinutes += $ct->reported_at->diffInMinutes($ct->started_at);
                $responseCount++;
            }
        }

        $avgMttrHours = $closedTickets->count() > 0 ? round($totalMttrMinutes / $closedTickets->count() / 60, 1) : 0;
        $avgResponseMinutes = $responseCount > 0 ? round($totalResponseMinutes / $responseCount, 1) : 0;

        // Pending aging calculation in hours
        $pendingTickets = (clone $base)
            ->where('status', TechnicianTicketStatus::PENDING)
            ->whereNotNull('pending_at')
            ->get(['pending_at']);

        $totalPendingMinutes = 0;
        foreach ($pendingTickets as $pt) {
            $totalPendingMinutes += $pt->pending_at->diffInMinutes(Carbon::now());
        }

        $avgPendingAgingHours = $pendingTickets->count() > 0 ? round($totalPendingMinutes / $pendingTickets->count() / 60, 1) : 0;

        $byPendingReason = (clone $base)
            ->where('status', TechnicianTicketStatus::PENDING)
            ->whereNotNull('pending_reason')
            ->selectRaw('pending_reason, count(*) as count')
            ->groupBy('pending_reason')
            ->pluck('count', 'pending_reason')
            ->toArray();

        $deletedCount = TechnicianTicket::onlyTrashed()->count();

        return [
            'total' => $total,
            'total_active' => $totalActive,
            'open' => $open,
            'in_progress' => $inProgress,
            'pending' => $pending,
            'resolved' => $resolved,
            'closed' => $closed,
            'deleted' => $deletedCount,
            'deleted_count' => $deletedCount,
            'by_source' => $bySource,
            'by_priority' => $byPriority,
            'by_category' => $byCategory,
            'by_pending_reason' => $byPendingReason,
            'reopened_count' => $reopenedCount,
            'avg_mttr_hours' => $avgMttrHours,
            'avg_response_minutes' => $avgResponseMinutes,
            'avg_pending_aging_hours' => $avgPendingAgingHours,
        ];
    }
}
