<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\IncidentStatus;
use App\Enums\InventoryMovementType;
use App\Enums\TechnicianTicketStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\AssetLog;
use App\Models\IncidentEvent;
use App\Models\InventoryLedger;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class WorkOrderService
{
    public function __construct(
        protected ?InventoryLedgerService $inventoryLedgerService = null
    ) {
        $this->inventoryLedgerService ??= app(InventoryLedgerService::class);
    }

    /**
     * Get paginated work orders with filters.
     *
     * @param  array{
     *     status?: string|null,
     *     priority?: string|null,
     *     type?: string|null,
     *     assigned_to?: int|string|null,
     *     location_id?: int|string|null,
     *     search?: string|null,
     *     deleted_only?: bool|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = WorkOrder::query()
            ->with(['creator', 'assignee', 'location', 'incident']);

        if (! empty($filters['deleted_only'])) {
            $query->onlyTrashed();
        }

        return $query
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['priority']), fn (Builder $q) => $q->where('priority', $filters['priority']))
            ->when(! empty($filters['type']), fn (Builder $q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['assigned_to']), fn (Builder $q) => $q->where('assigned_to', $filters['assigned_to']))
            ->when(! empty($filters['location_id']), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $q->where(fn (Builder $sq) => $sq->where('title', 'like', $search)
                    ->orWhere('wo_number', 'like', $search));
            })
            ->latest('created_at')
            ->paginate($perPage);
    }

    /**
     * Get Kanban columns with live WorkOrder records grouped by status.
     *
     * @return array<string, array{
     *     id: string,
     *     title: string,
     *     description: string,
     *     count: int,
     *     items: list<array<string, mixed>>
     * }>
     */
    public function getKanbanData(): array
    {
        $columns = [
            'draft' => [
                'id' => 'draft',
                'title' => 'Draft',
                'description' => 'Newly created maintenance work orders',
                'count' => 0,
                'items' => [],
            ],
            'submitted' => [
                'id' => 'submitted',
                'title' => 'Submitted',
                'description' => 'Awaiting assignment or triage',
                'count' => 0,
                'items' => [],
            ],
            'assigned' => [
                'id' => 'assigned',
                'title' => 'Assigned',
                'description' => 'Assigned to SRV Engineer',
                'count' => 0,
                'items' => [],
            ],
            'in_progress' => [
                'id' => 'in_progress',
                'title' => 'In Progress',
                'description' => 'Diagnosis, repair, or replacement in progress',
                'count' => 0,
                'items' => [],
            ],
            'pending_approval' => [
                'id' => 'pending_approval',
                'title' => 'Pending Approval',
                'description' => 'Awaiting supervisor verification',
                'count' => 0,
                'items' => [],
            ],
            'completed' => [
                'id' => 'completed',
                'title' => 'Completed',
                'description' => 'Work verified and completed',
                'count' => 0,
                'items' => [],
            ],
            'closed' => [
                'id' => 'closed',
                'title' => 'Closed',
                'description' => 'Archived terminal state',
                'count' => 0,
                'items' => [],
            ],
        ];

        $workOrders = WorkOrder::with(['assignee', 'location', 'creator', 'incident'])
            ->whereIn('status', array_keys($columns))
            ->orderBy('created_at', 'desc')
            ->get();

        foreach ($workOrders as $wo) {
            $statusKey = $wo->status->value;
            if (isset($columns[$statusKey])) {
                $columns[$statusKey]['items'][] = [
                    'id' => $wo->id,
                    'wo_number' => $wo->wo_number,
                    'title' => $wo->title,
                    'priority' => $wo->priority->value,
                    'priority_label' => $wo->priority->label(),
                    'type' => $wo->type,
                    'assignee' => $wo->assignee?->name ?? 'Unassigned',
                    'location' => $wo->location?->name ?? '-',
                    'created_at' => $wo->created_at->diffForHumans(),
                    'incident_number' => $wo->incident?->incident_number,
                ];
                $columns[$statusKey]['count']++;
            }
        }

        return $columns;
    }

    /**
     * Create a standalone work order.
     *
     * @param  array{
     *     type?: string,
     *     title: string,
     *     description: string,
     *     priority: string|WorkOrderPriority,
     *     location_id?: int|null,
     *     assigned_to?: int|null,
     * }  $data
     */
    public function createWorkOrder(array $data, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($data, $actor): WorkOrder {
            $priority = $data['priority'] instanceof WorkOrderPriority
                ? $data['priority']
                : WorkOrderPriority::from($data['priority']);

            $workOrder = new WorkOrder([
                'type' => $data['type'] ?? 'CM',
                'status' => WorkOrderStatus::SUBMITTED,
                'priority' => $priority,
                'title' => $data['title'],
                'description' => $data['description'],
                'location_id' => $data['location_id'] ?? null,
                'created_by' => $actor->id,
                'assigned_to' => $data['assigned_to'] ?? null,
            ]);

            $workOrder->save();

            $datePart = Carbon::now()->format('Ymd');
            $workOrder->wo_number = sprintf('WO-%s-%04d', $datePart, $workOrder->id);
            $workOrder->saveQuietly();

            WorkOrderEvent::create([
                'work_order_id' => $workOrder->id,
                'actor_id' => $actor->id,
                'event_type' => 'created',
                'from_status' => null,
                'to_status' => WorkOrderStatus::SUBMITTED->value,
                'notes' => 'Work order created by '.$actor->name,
            ]);

            return $workOrder->load(['creator', 'assignee', 'location']);
        });
    }

    /**
     * Transition Work Order lifecycle status atomically.
     * Synchronizes linked Incident status when WO is COMPLETED or CLOSED.
     */
    public function transitionStatus(WorkOrder $workOrder, WorkOrderStatus $target, User $actor, ?string $notes = null): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $target, $actor, $notes): WorkOrder {
            $lockedWo = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();
            $current = $lockedWo->status;

            if ($current === $target) {
                return $lockedWo;
            }

            if (! $current->canTransitionTo($target)) {
                throw new BusinessRuleViolation(
                    "Invalid state transition from {$current->label()} to {$target->label()}."
                );
            }

            // Check permission required for the target transition state
            $requiredPerm = $target->requiredPermission();
            if (! $actor->hasPermissionTo($requiredPerm)) {
                throw new BusinessRuleViolation(
                    "You do not have permission ({$requiredPerm}) to transition work order to {$target->label()}."
                );
            }

            $fromStatus = $current->value;
            $lockedWo->status = $target;

            if ($target === WorkOrderStatus::IN_PROGRESS) {
                if (! $lockedWo->started_at) {
                    $lockedWo->started_at = Carbon::now();
                }
                if (! $lockedWo->assigned_to) {
                    $lockedWo->assigned_to = $actor->id;
                }
            } elseif ($target === WorkOrderStatus::COMPLETED) {
                // PM validation: all mandatory checklists must be completed (is_passed is not null)
                if ($lockedWo->type === 'PM') {
                    $uncompletedMandatory = $lockedWo->checklists()
                        ->where('is_mandatory', true)
                        ->whereNull('is_passed')
                        ->exists();

                    if ($uncompletedMandatory) {
                        throw new BusinessRuleViolation('All mandatory PM checklist items must be inspected before completing this work order.');
                    }
                } elseif ($lockedWo->type === 'CM') {
                    // CM validation: ensure diagnosis or action taken is provided, fallback to notes or sensible default
                    if (empty($lockedWo->action_taken) && empty($lockedWo->diagnosis)) {
                        $fallback = ! empty($notes) ? $notes : 'Pemeriksaan dan perbaikan teknis telah diselesaikan.';
                        $lockedWo->action_taken = $fallback;
                        $lockedWo->diagnosis = $fallback;
                        $lockedWo->root_cause = $lockedWo->root_cause ?: 'Operational findings resolved.';
                    } elseif (empty($lockedWo->action_taken)) {
                        $lockedWo->action_taken = ! empty($notes) ? $notes : ($lockedWo->diagnosis ?: 'Tindakan perbaikan selesai dilaksanakan.');
                    } elseif (empty($lockedWo->diagnosis)) {
                        $lockedWo->diagnosis = ! empty($notes) ? $notes : ($lockedWo->action_taken ?: 'Pemeriksaan teknis selesai.');
                    }
                }

                $lockedWo->completed_at = Carbon::now();
            } elseif ($target === WorkOrderStatus::CLOSED) {
                if ($lockedWo->type === 'CM' && empty($lockedWo->action_taken) && empty($lockedWo->diagnosis)) {
                    $fallback = ! empty($notes) ? $notes : 'Pekerjaan teknis telah diselesaikan dan ditutup.';
                    $lockedWo->action_taken = $fallback;
                    $lockedWo->diagnosis = $fallback;
                    $lockedWo->root_cause = $lockedWo->root_cause ?: 'Operational issue resolved.';
                }
                $lockedWo->closed_at = Carbon::now();
            }

            $lockedWo->save();

            WorkOrderEvent::create([
                'work_order_id' => $lockedWo->id,
                'actor_id' => $actor->id,
                'event_type' => 'status_changed',
                'from_status' => $fromStatus,
                'to_status' => $target->value,
                'notes' => $notes ?? "Status updated to {$target->label()}",
            ]);

            // Synchronize linked Technician Ticket if present
            if ($lockedWo->ticket) {
                $ticket = $lockedWo->ticket()->lockForUpdate()->first();
                if ($ticket) {
                    if ($target === WorkOrderStatus::IN_PROGRESS && $ticket->status === TechnicianTicketStatus::OPEN) {
                        $fromTicketStatus = $ticket->status->value;
                        $ticket->status = TechnicianTicketStatus::IN_PROGRESS;
                        $ticket->started_at = $ticket->started_at ?? Carbon::now();
                        $ticket->assigned_to = $ticket->assigned_to ?? $actor->id;
                        $ticket->save();

                        TicketEvent::create([
                            'ticket_id' => $ticket->id,
                            'actor_id' => $actor->id,
                            'event_type' => 'status_changed',
                            'from_status' => $fromTicketStatus,
                            'to_status' => TechnicianTicketStatus::IN_PROGRESS->value,
                            'notes' => 'Work started via Work Order #'.$lockedWo->wo_number,
                            'created_at' => Carbon::now(),
                        ]);
                    } elseif (in_array($target, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED]) && $ticket->status !== TechnicianTicketStatus::CLOSED) {
                        $fromTicketStatus = $ticket->status->value;
                        $ticket->status = TechnicianTicketStatus::CLOSED;
                        $ticket->closed_at = Carbon::now();
                        $ticket->closed_by = $actor->id;
                        if (! empty($lockedWo->diagnosis)) {
                            $ticket->diagnosis = $lockedWo->diagnosis;
                        }
                        if (! empty($lockedWo->action_taken)) {
                            $ticket->action_taken = $lockedWo->action_taken;
                        }
                        if (! empty($lockedWo->root_cause)) {
                            $ticket->root_cause = $lockedWo->root_cause;
                        }
                        $ticket->resolution_notes = $notes ?: ($lockedWo->action_taken ?: 'Pekerjaan teknis telah diselesaikan.');
                        $ticket->save();

                        TicketEvent::create([
                            'ticket_id' => $ticket->id,
                            'actor_id' => $actor->id,
                            'event_type' => 'ticket_closed',
                            'from_status' => $fromTicketStatus,
                            'to_status' => TechnicianTicketStatus::CLOSED->value,
                            'notes' => 'Ticket closed via Work Order #'.$lockedWo->wo_number.($notes ? ": {$notes}" : ''),
                            'created_at' => Carbon::now(),
                        ]);
                    }
                }
            }

            // Synchronize linked incident if present
            if ($lockedWo->incident_id) {
                $incident = $lockedWo->incident()->lockForUpdate()->first();
                if ($incident) {
                    if ($target === WorkOrderStatus::COMPLETED && $incident->status !== IncidentStatus::RESOLVED) {
                        $fromIncStatus = $incident->status->value;
                        $incident->status = IncidentStatus::RESOLVED;
                        $incident->resolved_at = Carbon::now();
                        $incident->resolution_notes = "Resolved via CM Work Order #{$lockedWo->wo_number}".($notes ? " ({$notes})" : '');
                        $incident->save();

                        IncidentEvent::create([
                            'incident_id' => $incident->id,
                            'actor_id' => $actor->id,
                            'event_type' => 'resolved_via_work_order',
                            'from_status' => $fromIncStatus,
                            'to_status' => IncidentStatus::RESOLVED->value,
                            'notes' => "Work order #{$lockedWo->wo_number} marked completed",
                        ]);
                    } elseif ($target === WorkOrderStatus::CLOSED && $incident->status !== IncidentStatus::CLOSED) {
                        $fromIncStatus = $incident->status->value;
                        $incident->status = IncidentStatus::CLOSED;
                        $incident->closed_at = Carbon::now();
                        $incident->save();

                        IncidentEvent::create([
                            'incident_id' => $incident->id,
                            'actor_id' => $actor->id,
                            'event_type' => 'closed_via_work_order',
                            'from_status' => $fromIncStatus,
                            'to_status' => IncidentStatus::CLOSED->value,
                            'notes' => "Work order #{$lockedWo->wo_number} closed",
                        ]);
                    }
                }
            }

            return $lockedWo->fresh(['creator', 'assignee', 'location', 'incident', 'events.actor']);
        });
    }

    /**
     * Assign work order to an SRV Engineer.
     */
    public function assign(WorkOrder $workOrder, User $engineer, User $actor, ?string $notes = null): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $engineer, $actor, $notes): WorkOrder {
            $lockedWo = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();

            if (! $actor->hasPermissionTo('work-orders.assign')) {
                throw new BusinessRuleViolation('You do not have permission to assign work orders.');
            }

            $lockedWo->assigned_to = $engineer->id;
            if ($lockedWo->status === WorkOrderStatus::SUBMITTED) {
                $lockedWo->status = WorkOrderStatus::ASSIGNED;
            }
            $lockedWo->save();

            WorkOrderEvent::create([
                'work_order_id' => $lockedWo->id,
                'actor_id' => $actor->id,
                'event_type' => 'assigned',
                'from_status' => WorkOrderStatus::SUBMITTED->value,
                'to_status' => $lockedWo->status->value,
                'notes' => "Assigned to {$engineer->name}".($notes ? ": {$notes}" : ''),
            ]);

            return $lockedWo->fresh(['creator', 'assignee', 'location', 'incident']);
        });
    }

    /**
     * Submit inspection results for PM Work Order checklists.
     * Can optionally auto-generate defect CM Work Order when defects are encountered.
     *
     * @param  array<int, array{
     *     id: int,
     *     is_passed: bool,
     *     measurement_value?: string|null,
     *     technician_notes?: string|null,
     * }>  $results
     * @return array{
     *     work_order: WorkOrder,
     *     failed_count: int,
     *     cm_work_order: WorkOrder|null,
     * }
     */
    public function submitPmChecklists(WorkOrder $workOrder, array $results, User $technician, bool $createCmOnDefect = false): array
    {
        return DB::transaction(function () use ($workOrder, $results, $technician, $createCmOnDefect): array {
            $lockedWo = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();

            $failedCount = 0;
            $failedTasks = [];

            foreach ($results as $itemData) {
                $checklist = $lockedWo->checklists()->where('id', $itemData['id'])->first();
                if (! $checklist) {
                    continue;
                }

                $isPassed = (bool) $itemData['is_passed'];
                $checklist->is_passed = $isPassed;
                $checklist->measurement_value = $itemData['measurement_value'] ?? $checklist->measurement_value;
                $checklist->technician_notes = $itemData['technician_notes'] ?? null;
                $checklist->checked_at = Carbon::now();
                $checklist->checked_by = $technician->id;
                $checklist->save();

                if (! $isPassed) {
                    $failedCount++;
                    $failedTasks[] = $checklist->task_description.($checklist->technician_notes ? " ({$checklist->technician_notes})" : '');
                }
            }

            // If defect found, asset state should not be normal
            if ($failedCount > 0 && $lockedWo->asset) {
                $asset = $lockedWo->asset;
                if ($asset->status === AssetStatus::OPERATIONAL) {
                    $asset->status = AssetStatus::DEGRADED;
                    $asset->save();

                    AssetLog::create([
                        'asset_id' => $asset->id,
                        'actor_id' => $technician->id,
                        'event_type' => 'pm_defect_found',
                        'from_status' => AssetStatus::OPERATIONAL->value,
                        'to_status' => AssetStatus::DEGRADED->value,
                        'notes' => "PM #{$lockedWo->wo_number} discovered {$failedCount} defect(s): ".implode('; ', $failedTasks),
                    ]);
                }
            }

            $cmWorkOrder = null;
            if ($failedCount > 0 && $createCmOnDefect) {
                $cmWorkOrder = new WorkOrder([
                    'type' => 'CM',
                    'status' => WorkOrderStatus::SUBMITTED,
                    'priority' => WorkOrderPriority::HIGH,
                    'title' => "Corrective Action for PM Defect: {$lockedWo->title}",
                    'description' => "Defects identified during PM inspection:\n- ".implode("\n- ", $failedTasks),
                    'location_id' => $lockedWo->location_id,
                    'asset_id' => $lockedWo->asset_id,
                    'source_work_order_id' => $lockedWo->id,
                    'created_by' => $technician->id,
                    'assigned_to' => $technician->id,
                ]);
                $cmWorkOrder->save();

                $datePart = Carbon::now()->format('Ymd');
                $cmWorkOrder->wo_number = sprintf('WO-%s-%04d', $datePart, $cmWorkOrder->id);
                $cmWorkOrder->saveQuietly();

                WorkOrderEvent::create([
                    'work_order_id' => $cmWorkOrder->id,
                    'actor_id' => $technician->id,
                    'event_type' => 'escalated_from_pm',
                    'from_status' => null,
                    'to_status' => WorkOrderStatus::SUBMITTED->value,
                    'notes' => "Escalated from PM Work Order #{$lockedWo->wo_number}",
                ]);
            }

            WorkOrderEvent::create([
                'work_order_id' => $lockedWo->id,
                'actor_id' => $technician->id,
                'event_type' => 'checklists_updated',
                'from_status' => $lockedWo->status->value,
                'to_status' => $lockedWo->status->value,
                'notes' => sprintf('PM checklist recorded: %d passed, %d failed', count($results) - $failedCount, $failedCount),
            ]);

            return [
                'work_order' => $lockedWo->fresh(['checklists', 'asset', 'location']),
                'failed_count' => $failedCount,
                'cm_work_order' => $cmWorkOrder,
            ];
        });
    }

    /**
     * Record technical diagnosis, root cause, repair actions, testing results, and parts used.
     *
     * @param  array{
     *     diagnosis?: string|null,
     *     root_cause?: string|null,
     *     action_taken?: string|null,
     *     test_results?: string|null,
     *     final_condition?: string|null,
     *     parts_used?: string|null,
     *     waiting_parts?: bool,
     * }  $data
     */
    public function recordTechnicalDetails(WorkOrder $workOrder, array $data, User $technician): WorkOrder
    {
        return DB::transaction(function () use ($workOrder, $data, $technician): WorkOrder {
            $lockedWo = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();

            if ($technician->hasRole('Technician') && $lockedWo->assigned_to && $lockedWo->assigned_to !== $technician->id && ! $technician->can('work-orders.manage')) {
                throw new BusinessRuleViolation('Technician is not authorized to edit repair logs of another technician without supervisor permission.');
            }

            if (isset($data['diagnosis'])) {
                $lockedWo->diagnosis = $data['diagnosis'];
            }
            if (isset($data['root_cause'])) {
                $lockedWo->root_cause = $data['root_cause'];
            }
            if (isset($data['action_taken'])) {
                $lockedWo->action_taken = $data['action_taken'];
            }
            if (isset($data['test_results'])) {
                $lockedWo->test_results = $data['test_results'];
            }
            if (isset($data['final_condition'])) {
                $lockedWo->final_condition = $data['final_condition'];
            }
            if (isset($data['parts_used'])) {
                $lockedWo->parts_used = $data['parts_used'];
            }

            if (! empty($data['waiting_parts']) && ! $lockedWo->waiting_parts_at) {
                $lockedWo->waiting_parts_at = Carbon::now();
            }

            $lockedWo->save();

            WorkOrderEvent::create([
                'work_order_id' => $lockedWo->id,
                'actor_id' => $technician->id,
                'event_type' => 'technical_details_updated',
                'from_status' => $lockedWo->status->value,
                'to_status' => $lockedWo->status->value,
                'notes' => 'Technical repair details and diagnosis updated',
            ]);

            return $lockedWo->fresh(['creator', 'assignee', 'location', 'asset', 'ticket']);
        });
    }

    /**
     * Synchronize spare parts inventory usage for Work Order.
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

        $previousMovements = InventoryLedger::where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->get();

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

        $allItemIds = array_unique(array_merge(array_keys($previousIssued), array_keys($newQuantities)));

        foreach ($allItemIds as $itemId) {
            $prevQty = $previousIssued[$itemId] ?? 0.0;
            $newQty = $newQuantities[$itemId] ?? 0.0;
            $delta = $newQty - $prevQty;

            $warehouseId = $itemWarehouses[$itemId] ?? $defaultWarehouse->id;

            if ($delta > 0.0001) {
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $warehouseId,
                    'item_id' => $itemId,
                    'movement_type' => InventoryMovementType::ISSUE,
                    'quantity' => $delta,
                    'reason' => "Spare part issued for Work Order: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            } elseif ($delta < -0.0001) {
                $returnQty = abs($delta);
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $warehouseId,
                    'item_id' => $itemId,
                    'movement_type' => InventoryMovementType::RETURN,
                    'quantity' => $returnQty,
                    'reason' => "Spare part returned/corrected for Work Order: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            }
        }
    }

    /**
     * Reverse all net issued spare parts when a Work Order is deleted or cancelled.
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
                    'reason' => "Reversal on Work Order deletion: {$reason}",
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                ], $actor);
            }
        }
    }

    /**
     * Administrative data correction for Work Order by Supervisor/Admin.
     */
    public function updateWorkOrder(WorkOrder $workOrder, array $data, User $actor, string $reason): WorkOrder
    {
        if (blank(trim($reason))) {
            throw new BusinessRuleViolation('Correction reason is mandatory.');
        }

        if (! $actor->can('work-orders.manage')) {
            throw new BusinessRuleViolation('Only Supervisor or Admin is authorized to perform administrative Work Order corrections.');
        }

        return DB::transaction(function () use ($workOrder, $data, $actor, $reason): WorkOrder {
            $locked = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();

            $oldValues = [
                'title' => $locked->title,
                'description' => $locked->description,
                'priority' => $locked->priority->value,
                'status' => $locked->status->value,
                'location_id' => $locked->location_id,
                'asset_id' => $locked->asset_id,
                'assigned_to' => $locked->assigned_to,
                'scheduled_date' => $locked->scheduled_date?->format('Y-m-d'),
                'due_date' => $locked->due_date?->format('Y-m-d'),
                'diagnosis' => $locked->diagnosis,
                'root_cause' => $locked->root_cause,
                'action_taken' => $locked->action_taken,
                'test_results' => $locked->test_results,
                'final_condition' => $locked->final_condition,
                'parts_used' => $locked->parts_used,
            ];

            $fromStatus = $locked->status->value;

            if (array_key_exists('title', $data) && filled($data['title'])) {
                $locked->title = $data['title'];
            }
            if (array_key_exists('description', $data) && filled($data['description'])) {
                $locked->description = $data['description'];
            }
            if (array_key_exists('priority', $data) && filled($data['priority'])) {
                $locked->priority = $data['priority'] instanceof WorkOrderPriority
                    ? $data['priority']
                    : WorkOrderPriority::from($data['priority']);
            }
            if (array_key_exists('status', $data) && filled($data['status'])) {
                $locked->status = $data['status'] instanceof WorkOrderStatus
                    ? $data['status']
                    : WorkOrderStatus::from($data['status']);
            }
            if (array_key_exists('location_id', $data)) {
                $locked->location_id = $data['location_id'] ?: null;
            }
            if (array_key_exists('asset_id', $data)) {
                $locked->asset_id = $data['asset_id'] ?: null;
            }
            if (array_key_exists('assigned_to', $data)) {
                $locked->assigned_to = $data['assigned_to'] ?: null;
            }
            if (array_key_exists('scheduled_date', $data)) {
                $locked->scheduled_date = $data['scheduled_date'] ?: null;
            }
            if (array_key_exists('due_date', $data)) {
                $locked->due_date = $data['due_date'] ?: null;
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
            if (array_key_exists('test_results', $data)) {
                $locked->test_results = $data['test_results'];
            }
            if (array_key_exists('final_condition', $data)) {
                $locked->final_condition = $data['final_condition'];
            }
            if (array_key_exists('parts_used', $data)) {
                $locked->parts_used = $data['parts_used'];
            }

            if (isset($data['spare_parts_items']) && is_array($data['spare_parts_items'])) {
                $this->syncSparePartsInventory(
                    WorkOrder::class,
                    $locked->id,
                    $data['spare_parts_items'],
                    $actor,
                    $reason
                );
            }

            $locked->save();

            // Sync with linked TechnicianTicket if present
            if ($locked->ticket_id) {
                $ticket = TechnicianTicket::where('id', $locked->ticket_id)->lockForUpdate()->first();
                if ($ticket) {
                    if (! empty($locked->diagnosis)) {
                        $ticket->diagnosis = $locked->diagnosis;
                    }
                    if (! empty($locked->action_taken)) {
                        $ticket->action_taken = $locked->action_taken;
                    }
                    if (! empty($locked->root_cause)) {
                        $ticket->root_cause = $locked->root_cause;
                    }
                    $ticket->save();
                }
            }

            $newValues = [
                'title' => $locked->title,
                'description' => $locked->description,
                'priority' => $locked->priority->value,
                'status' => $locked->status->value,
                'location_id' => $locked->location_id,
                'asset_id' => $locked->asset_id,
                'assigned_to' => $locked->assigned_to,
                'scheduled_date' => $locked->scheduled_date?->format('Y-m-d'),
                'due_date' => $locked->due_date?->format('Y-m-d'),
                'diagnosis' => $locked->diagnosis,
                'root_cause' => $locked->root_cause,
                'action_taken' => $locked->action_taken,
                'test_results' => $locked->test_results,
                'final_condition' => $locked->final_condition,
                'parts_used' => $locked->parts_used,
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

            WorkOrderEvent::create([
                'work_order_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'corrected',
                'from_status' => $fromStatus,
                'to_status' => $locked->status->value,
                'notes' => "Work Order corrected by {$actor->name}. Reason: {$reason}",
                'metadata' => [
                    'correction_reason' => $reason,
                    'old_values' => $oldValues,
                    'new_values' => $newValues,
                    'changed_fields' => array_keys($changed),
                    'diff' => $changed,
                ],
            ]);

            return $locked->fresh(['creator', 'assignee', 'location', 'asset', 'ticket']);
        });
    }

    /**
     * Soft delete work order with mandatory reason and dependency validation.
     */
    public function softDeleteWorkOrder(WorkOrder $workOrder, string $reason, User $actor): bool
    {
        return DB::transaction(function () use ($workOrder, $reason, $actor): bool {
            $locked = WorkOrder::where('id', $workOrder->id)->lockForUpdate()->firstOrFail();

            if (! $actor->can('work-orders.delete') && ! $actor->can('work-orders.manage')) {
                throw new BusinessRuleViolation('Only Supervisor or Admin has permission to delete work orders.');
            }

            if (empty(trim($reason))) {
                throw new BusinessRuleViolation('Delete reason is mandatory.');
            }

            // Check active dependency: equipment replacements
            if ($locked->replacements()->whereIn('status', ['requested', 'approved'])->exists()) {
                throw new BusinessRuleViolation('Work Order cannot be deleted while there is an active Equipment Replacement request. Please resolve or cancel the replacement first.');
            }

            // Reverse any inventory issued for this work order
            $this->reverseAllSpareParts(WorkOrder::class, $locked->id, $actor, $reason);

            $locked->deleted_by = $actor->id;
            $locked->delete_reason = $reason;
            $locked->saveQuietly();

            WorkOrderEvent::create([
                'work_order_id' => $locked->id,
                'actor_id' => $actor->id,
                'event_type' => 'deleted',
                'from_status' => $locked->status->value,
                'to_status' => 'deleted',
                'notes' => "Work Order soft-deleted by {$actor->name}. Reason: {$reason}",
                'metadata' => [
                    'delete_reason' => $reason,
                ],
            ]);

            return (bool) $locked->delete();
        });
    }

    /**
     * Restore a soft-deleted Work Order.
     */
    public function restoreWorkOrder(int $workOrderId, string $reason, User $actor): WorkOrder
    {
        return DB::transaction(function () use ($workOrderId, $reason, $actor): WorkOrder {
            if (! $actor->can('work-orders.restore') && ! $actor->can('work-orders.manage')) {
                throw new BusinessRuleViolation('Only Supervisor or Admin has permission to restore deleted work orders.');
            }

            $workOrder = WorkOrder::onlyTrashed()->where('id', $workOrderId)->lockForUpdate()->firstOrFail();

            $workOrder->restore();
            $workOrder->deleted_by = null;
            $workOrder->delete_reason = null;
            $workOrder->saveQuietly();

            WorkOrderEvent::create([
                'work_order_id' => $workOrder->id,
                'actor_id' => $actor->id,
                'event_type' => 'restored',
                'from_status' => 'deleted',
                'to_status' => $workOrder->status->value,
                'notes' => "Work Order restored by {$actor->name}.".($reason ? " Reason: {$reason}" : ''),
                'metadata' => [
                    'restore_reason' => $reason,
                ],
            ]);

            return $workOrder->fresh(['creator', 'assignee', 'location', 'asset', 'ticket']);
        });
    }
}
