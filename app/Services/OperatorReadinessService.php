<?php

namespace App\Services;

use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use App\Enums\ReadinessVerificationStatus;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\Location;
use App\Models\OperatorReadinessCheck;
use App\Models\OperatorReadinessItem;
use App\Models\Shift;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OperatorReadinessService
{
    public function __construct(
        protected ShiftResolverService $shiftResolver,
        protected TechnicianTicketService $ticketService
    ) {}

    /**
     * Get paginated readiness checks with optional filters.
     *
     * @param  array{
     *     shift_id?: int|string|null,
     *     date?: string|null,
     *     status?: string|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return OperatorReadinessCheck::query()
            ->with(['shift', 'operator', 'location', 'items.workOrder', 'items.verifier'])
            ->when(! empty($filters['shift_id']), fn (Builder $q) => $q->where('shift_id', $filters['shift_id']))
            ->when(! empty($filters['date']), fn (Builder $q) => $q->whereDate('shift_date', $filters['date']))
            ->when(! empty($filters['status']), function (Builder $q, $status) {
                $q->whereHas('items', fn (Builder $iq) => $iq->where('status', $status));
            })
            ->latest('checked_at')
            ->paginate($perPage);
    }

    /**
     * Record a new shift equipment readiness check.
     * Integrates with technician CM work order ticketing:
     * - Normal results do not create work orders.
     * - Problem/Unable to Check results create a CM work order or link to an existing unresolved one (idempotency).
     *
     * @param  array{
     *     shift_id?: int|null,
     *     shift_date?: string|null,
     *     location_id?: int|null,
     *     checked_at?: string|null,
     *     notes?: string|null,
     *     items: array<string, array{
     *         status: string,
     *         issue_details?: string|null,
     *         action_taken?: string|null,
     *         incident_id?: int|null,
     *     }>,
     * }  $data
     */
    public function recordCheck(array $data, User $operator): OperatorReadinessCheck
    {
        return DB::transaction(function () use ($data, $operator): OperatorReadinessCheck {
            $shift = isset($data['shift_id'])
                ? Shift::find($data['shift_id'])
                : $this->shiftResolver->getCurrentShift();

            if (! $shift) {
                $shift = Shift::active()->first();
            }

            if (! $shift) {
                throw new BusinessRuleViolation('No active shift found for recording readiness check.');
            }

            $shiftDate = $data['shift_date'] ?? $this->shiftResolver->getShiftDate($shift);
            $locationId = $data['location_id'] ?? null;
            $location = $locationId ? Location::find($locationId) : null;
            $locationName = $location ? $location->name : 'Control Room';

            $check = new OperatorReadinessCheck([
                'shift_id' => $shift->id,
                'shift_date' => $shiftDate,
                'operator_id' => $operator->id,
                'location_id' => $locationId,
                'checked_at' => ! empty($data['checked_at']) ? Carbon::parse($data['checked_at']) : Carbon::now(),
                'notes' => $data['notes'] ?? null,
            ]);

            $check->save();

            $datePart = Carbon::parse($shiftDate)->format('Ymd');
            $check->check_number = sprintf('RC-%s-%04d', $datePart, $check->id);
            $check->saveQuietly();

            $itemsData = $data['items'] ?? [];

            foreach (ReadinessCheckItem::cases() as $itemEnum) {
                $itemKey = $itemEnum->value;
                $itemPayload = $itemsData[$itemKey] ?? [
                    'status' => ReadinessItemStatus::NORMAL->value,
                    'issue_details' => null,
                    'action_taken' => null,
                ];

                $statusEnum = ReadinessItemStatus::from($itemPayload['status'] ?? ReadinessItemStatus::NORMAL->value);
                $issueDetails = $itemPayload['issue_details'] ?? null;
                $actionTaken = $itemPayload['action_taken'] ?? null;
                $incidentId = $itemPayload['incident_id'] ?? null;

                if ($statusEnum->requiresFollowUp()) {
                    if (empty(trim((string) $issueDetails))) {
                        throw new BusinessRuleViolation("Issue details are required when {$itemEnum->label()} has a problem or cannot be checked.");
                    }
                    if (empty(trim((string) $actionTaken))) {
                        throw new BusinessRuleViolation("Action taken is required when {$itemEnum->label()} has a problem or cannot be checked.");
                    }
                }

                $workOrderId = null;
                $verificationStatus = ReadinessVerificationStatus::NORMAL;

                if ($statusEnum->requiresFollowUp()) {
                    // Check for existing unresolved CM Work Order for this item_key and location
                    $existingWo = WorkOrder::query()
                        ->where('type', 'CM')
                        ->whereNotIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED])
                        ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId))
                        ->whereHas('readinessItems', fn (Builder $q) => $q->where('item_key', $itemKey))
                        ->lockForUpdate()
                        ->latest('id')
                        ->first();

                    if ($existingWo) {
                        // De-duplication: Link to existing unresolved Work Order instead of duplicate dispatch
                        $workOrderId = $existingWo->id;

                        WorkOrderEvent::create([
                            'work_order_id' => $existingWo->id,
                            'actor_id' => $operator->id,
                            'event_type' => 'readiness_check_linked',
                            'from_status' => $existingWo->status->value,
                            'to_status' => $existingWo->status->value,
                            'notes' => "Issue re-confirmed during Readiness Check #{$check->check_number} by {$operator->name}. Linked to existing ticket.",
                        ]);
                    } else {
                        // Create a new CM Work Order in the maintenance queue
                        $priority = $itemEnum->defaultPriority();

                        $workOrder = new WorkOrder([
                            'type' => 'CM',
                            'status' => WorkOrderStatus::SUBMITTED,
                            'priority' => $priority,
                            'title' => "CM: {$itemEnum->label()} Issue ({$locationName})",
                            'description' => "Issue detected during Shift Readiness Check #{$check->check_number}.\n\n".
                                "Component: {$itemEnum->label()}\n".
                                "Status: {$statusEnum->label()}\n".
                                "Issue Details: {$issueDetails}\n".
                                "Action Taken / Temporary Mitigation: {$actionTaken}",
                            'location_id' => $locationId,
                            'incident_id' => $incidentId,
                            'created_by' => $operator->id,
                        ]);

                        $workOrder->save();

                        $woDatePart = Carbon::now()->format('Ymd');
                        $workOrder->wo_number = sprintf('CM-%s-%04d', $woDatePart, $workOrder->id);
                        $workOrder->saveQuietly();

                        WorkOrderEvent::create([
                            'work_order_id' => $workOrder->id,
                            'actor_id' => $operator->id,
                            'event_type' => 'created_from_readiness_check',
                            'from_status' => null,
                            'to_status' => WorkOrderStatus::SUBMITTED->value,
                            'notes' => "CM Work order automatically created from Shift Readiness Check #{$check->check_number}",
                        ]);

                        $workOrderId = $workOrder->id;
                    }

                    $verificationStatus = ReadinessVerificationStatus::PENDING;
                }

                $createdItem = OperatorReadinessItem::create([
                    'readiness_check_id' => $check->id,
                    'item_key' => $itemKey,
                    'status' => $statusEnum->value,
                    'issue_details' => $issueDetails,
                    'action_taken' => $actionTaken,
                    'work_order_id' => $workOrderId,
                    'incident_id' => $incidentId,
                    'verification_status' => $verificationStatus->value,
                ]);

                if ($statusEnum->requiresFollowUp()) {
                    app(TechnicianTicketService::class)->createFromChecklist(
                        $check,
                        $createdItem,
                        [
                            'issue_details' => $issueDetails,
                            'action_taken' => $actionTaken,
                        ],
                        $operator
                    );
                }
            }

            return $check->load(['shift', 'operator', 'location', 'items.workOrder']);
        });
    }

    /**
     * Operator verifies that equipment is operational again following technician repair.
     */
    public function verifyItemReady(OperatorReadinessItem $item, User $operator, ?string $notes = null): OperatorReadinessItem
    {
        return DB::transaction(function () use ($item, $operator, $notes): OperatorReadinessItem {
            $locked = OperatorReadinessItem::where('id', $item->id)->lockForUpdate()->firstOrFail();

            if ($locked->verification_status === ReadinessVerificationStatus::VERIFIED) {
                return $locked;
            }

            // If a work order exists, it must be COMPLETED or CLOSED before operator verifies readiness
            if ($locked->work_order_id) {
                $workOrder = WorkOrder::find($locked->work_order_id);
                if ($workOrder && ! in_array($workOrder->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED], true)) {
                    throw new BusinessRuleViolation(
                        "Cannot verify equipment readiness while technician Work Order #{$workOrder->wo_number} is still in progress ({$workOrder->status->label()})."
                    );
                }
            }

            $locked->verification_status = ReadinessVerificationStatus::VERIFIED;
            $locked->verified_at = Carbon::now();
            $locked->verified_by = $operator->id;
            $locked->verification_notes = $notes;
            $locked->save();

            if ($locked->work_order_id) {
                WorkOrderEvent::create([
                    'work_order_id' => $locked->work_order_id,
                    'actor_id' => $operator->id,
                    'event_type' => 'readiness_verified',
                    'from_status' => null,
                    'to_status' => null,
                    'notes' => "Equipment verified ready by Operator {$operator->name}".($notes ? ": {$notes}" : ''),
                ]);
            }

            return $locked->fresh(['check', 'workOrder', 'verifier']);
        });
    }

    /**
     * Get active equipment readiness issues for dashboard and handover summary.
     *
     * @return Collection<int, OperatorReadinessItem>
     */
    public function getActiveIssues(?int $locationId = null): Collection
    {
        return OperatorReadinessItem::query()
            ->with(['check.shift', 'check.operator', 'check.location', 'workOrder.assignee'])
            ->whereIn('status', [ReadinessItemStatus::PROBLEM->value, ReadinessItemStatus::UNABLE_TO_CHECK->value])
            ->where('verification_status', '!=', ReadinessVerificationStatus::VERIFIED->value)
            ->when($locationId, function (Builder $q) use ($locationId) {
                $q->whereHas('check', fn (Builder $cq) => $cq->where('location_id', $locationId));
            })
            ->latest('id')
            ->get();
    }

    /**
     * Get 4-component status summary for operator dashboard.
     *
     * @return array<string, array{
     *     item_key: string,
     *     label: string,
     *     status: string,
     *     status_label: string,
     *     last_checked_at: string|null,
     *     active_wo_number: string|null,
     *     active_wo_status: string|null,
     * }>
     */
    public function getDashboardSummary(?int $locationId = null): array
    {
        $summary = [];

        foreach (ReadinessCheckItem::cases() as $itemEnum) {
            $latestItem = OperatorReadinessItem::query()
                ->with(['check', 'workOrder'])
                ->where('item_key', $itemEnum->value)
                ->when($locationId, function (Builder $q) use ($locationId) {
                    $q->whereHas('check', fn (Builder $cq) => $cq->where('location_id', $locationId));
                })
                ->latest('id')
                ->first();

            $status = $latestItem ? $latestItem->status->value : 'not_checked';
            $statusLabel = $latestItem ? $latestItem->status->label() : 'Belum Diperiksa';

            // If there's an active unresolved work order, indicate in progress
            $activeWo = null;
            if ($latestItem && $latestItem->workOrder && ! in_array($latestItem->workOrder->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED], true)) {
                $activeWo = $latestItem->workOrder;
            }

            $summary[$itemEnum->value] = [
                'item_key' => $itemEnum->value,
                'label' => $itemEnum->label(),
                'status' => $status,
                'status_label' => $statusLabel,
                'last_checked_at' => $latestItem?->check?->checked_at?->diffForHumans() ?? 'Never',
                'active_wo_number' => $activeWo?->wo_number,
                'active_wo_status' => $activeWo?->status->label(),
            ];
        }

        return $summary;
    }
}
