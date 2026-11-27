<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\InventoryMovementType;
use App\Enums\OldEquipmentDisposition;
use App\Enums\ReplacementStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\EquipmentReplacement;
use App\Models\Item;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EquipmentReplacementService
{
    public function __construct(
        protected InventoryLedgerService $inventoryLedgerService
    ) {}

    /**
     * Get paginated replacement requests with filters.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return EquipmentReplacement::query()
            ->with(['workOrder', 'oldAsset', 'newAsset', 'requestedItem', 'requester', 'reviewer', 'installer', 'oldDeviceWarehouse'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['work_order_id']), fn ($q) => $q->where('work_order_id', $filters['work_order_id']))
            ->when(! empty($filters['old_asset_id']), fn ($q) => $q->where('old_asset_id', $filters['old_asset_id']))
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Create an equipment replacement request from a CM Work Order.
     *
     * @param  array{
     *     work_order_id: int,
     *     old_asset_id: int,
     *     requested_item_id: int,
     *     quantity?: int,
     *     reason: string,
     *     diagnosis: string,
     *     device_condition: string,
     *     operational_impact: string,
     *     idempotency_key?: string|null,
     * }  $data
     */
    public function createRequest(array $data, User $requester): EquipmentReplacement
    {
        return DB::transaction(function () use ($data, $requester): EquipmentReplacement {
            $workOrder = WorkOrder::findOrFail($data['work_order_id']);
            $oldAsset = Asset::findOrFail($data['old_asset_id']);
            $item = Item::findOrFail($data['requested_item_id']);

            // Idempotency check if idempotency_key provided
            if (! empty($data['idempotency_key'])) {
                $existing = EquipmentReplacement::where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    return $existing->load(['workOrder', 'oldAsset', 'requestedItem', 'requester']);
                }
            }

            $datePart = Carbon::now()->format('Ymd');
            $countToday = EquipmentReplacement::whereDate('created_at', Carbon::today())->count() + 1;
            $replacementNumber = sprintf('RPL-%s-%04d', $datePart, $countToday);

            $replacement = new EquipmentReplacement([
                'replacement_number' => $replacementNumber,
                'work_order_id' => $workOrder->id,
                'old_asset_id' => $oldAsset->id,
                'requested_item_id' => $item->id,
                'quantity' => $data['quantity'] ?? 1,
                'reason' => $data['reason'],
                'diagnosis' => $data['diagnosis'],
                'device_condition' => $data['device_condition'],
                'operational_impact' => $data['operational_impact'],
                'requester_id' => $requester->id,
                'status' => ReplacementStatus::PENDING_APPROVAL,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            $replacement->save();

            // Link to asset log for tracking
            AssetLog::create([
                'asset_id' => $oldAsset->id,
                'actor_id' => $requester->id,
                'event_type' => 'replacement_requested',
                'from_status' => $oldAsset->status->value,
                'to_status' => $oldAsset->status->value,
                'notes' => "Replacement request #{$replacement->replacement_number} initiated via Work Order #{$workOrder->wo_number}",
            ]);

            return $replacement->load(['workOrder', 'oldAsset', 'requestedItem', 'requester']);
        });
    }

    /**
     * Supervisor approves replacement request.
     */
    public function approve(EquipmentReplacement $replacement, User $supervisor, ?string $notes = null): EquipmentReplacement
    {
        return DB::transaction(function () use ($replacement, $supervisor, $notes): EquipmentReplacement {
            $locked = EquipmentReplacement::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReplacementStatus::PENDING_APPROVAL) {
                throw new BusinessRuleViolation("Only pending replacement requests can be approved. Current status: {$locked->status->value}");
            }

            $locked->status = ReplacementStatus::APPROVED;
            $locked->reviewed_by = $supervisor->id;
            $locked->reviewed_at = Carbon::now();
            $locked->review_notes = $notes ?? 'Approved by supervisor';
            $locked->save();

            return $locked->fresh(['workOrder', 'oldAsset', 'requestedItem', 'requester', 'reviewer']);
        });
    }

    /**
     * Supervisor rejects replacement request.
     */
    public function reject(EquipmentReplacement $replacement, User $supervisor, string $reason): EquipmentReplacement
    {
        return DB::transaction(function () use ($replacement, $supervisor, $reason): EquipmentReplacement {
            $locked = EquipmentReplacement::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReplacementStatus::PENDING_APPROVAL) {
                throw new BusinessRuleViolation("Only pending replacement requests can be rejected. Current status: {$locked->status->value}");
            }

            $locked->status = ReplacementStatus::REJECTED;
            $locked->reviewed_by = $supervisor->id;
            $locked->reviewed_at = Carbon::now();
            $locked->review_notes = $reason;
            $locked->save();

            return $locked->fresh(['workOrder', 'oldAsset', 'requestedItem', 'requester', 'reviewer']);
        });
    }

    /**
     * Execute physical replacement & inventory deduction:
     * 1. Deducts new equipment from MAIN warehouse via Inventory Ledger.
     * 2. Receives failed/old equipment into damaged-goods warehouse (DMG-WH) with disposition = awaiting_inspection.
     * 3. Updates old asset status to DAMAGED (preserving its full audit history).
     * 4. Updates new asset (or registers relationship) and updates Work Order.
     *
     * @param  array{
     *     new_asset_id?: int|null,
     *     main_warehouse_id?: int|null,
     *     notes?: string|null,
     * }  $installData
     */
    public function issueAndInstall(EquipmentReplacement $replacement, array $installData, User $technician): EquipmentReplacement
    {
        return DB::transaction(function () use ($replacement, $installData, $technician): EquipmentReplacement {
            $locked = EquipmentReplacement::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ReplacementStatus::APPROVED) {
                throw new BusinessRuleViolation("Cannot issue stock or install replacement that is not approved. Current status: {$locked->status->value}");
            }

            // Find warehouses
            $mainWarehouse = isset($installData['main_warehouse_id'])
                ? Warehouse::findOrFail($installData['main_warehouse_id'])
                : Warehouse::where('code', 'MAIN-WH')->firstOrFail();

            $damagedWarehouse = Warehouse::where('code', 'DMG-WH')->first()
                ?? Warehouse::firstOrCreate(
                    ['code' => 'DMG-WH'],
                    ['name' => 'Damaged-Goods Quarantine Area', 'is_active' => true]
                );

            $quantity = $locked->quantity ?? 1;
            $item = $locked->requestedItem;

            // 1. Deduct stock from Main Warehouse (Idempotent by replacement_number + ISSUE)
            $issueIdempotencyKey = "ISSUE-RPL-{$locked->id}-{$locked->replacement_number}";
            $this->inventoryLedgerService->recordMovement([
                'warehouse_id' => $mainWarehouse->id,
                'item_id' => $item->id,
                'movement_type' => InventoryMovementType::ISSUE,
                'quantity' => $quantity,
                'reason' => "Equipment Replacement for {$locked->oldAsset->asset_tag} (#{$locked->replacement_number})",
                'reference_type' => EquipmentReplacement::class,
                'reference_id' => $locked->id,
                'notes' => $installData['notes'] ?? null,
                'idempotency_key' => $issueIdempotencyKey,
            ], $technician);

            // 2. Receive failed old device into Damaged-Goods Warehouse
            $dmgIdempotencyKey = "DMG-RPL-{$locked->id}-{$locked->replacement_number}";
            $this->inventoryLedgerService->recordMovement([
                'warehouse_id' => $damagedWarehouse->id,
                'item_id' => $item->id,
                'movement_type' => InventoryMovementType::DAMAGED_RECEIPT,
                'quantity' => $quantity,
                'reason' => "Defective unit received from {$locked->oldAsset->asset_tag} (#{$locked->replacement_number})",
                'reference_type' => EquipmentReplacement::class,
                'reference_id' => $locked->id,
                'notes' => 'Quarantine entry for defective old unit',
                'idempotency_key' => $dmgIdempotencyKey,
            ], $technician);

            // 3. Update Old Asset: mark as DAMAGED, record log without deleting record
            $oldAsset = $locked->oldAsset()->lockForUpdate()->firstOrFail();
            $oldStatus = $oldAsset->status;
            $oldAsset->status = AssetStatus::DAMAGED;
            $oldAsset->save();

            AssetLog::create([
                'asset_id' => $oldAsset->id,
                'actor_id' => $technician->id,
                'event_type' => 'decommissioned_replaced',
                'from_status' => $oldStatus->value,
                'to_status' => AssetStatus::DAMAGED->value,
                'notes' => "Replaced by #{$locked->replacement_number}. Defective unit transferred to {$damagedWarehouse->name}",
            ]);

            // 4. Update New Asset if specified
            $newAsset = null;
            if (! empty($installData['new_asset_id'])) {
                $newAsset = Asset::findOrFail($installData['new_asset_id']);
                $newAsset->status = AssetStatus::OPERATIONAL;
                $newAsset->location_id = $oldAsset->location_id;
                $newAsset->save();

                AssetLog::create([
                    'asset_id' => $newAsset->id,
                    'actor_id' => $technician->id,
                    'event_type' => 'installed_as_replacement',
                    'from_status' => $newAsset->getOriginal('status'),
                    'to_status' => AssetStatus::OPERATIONAL->value,
                    'notes' => "Installed as replacement for {$oldAsset->asset_tag} (#{$locked->replacement_number}) at location #{$oldAsset->location_id}",
                ]);
            }

            // 5. Update Replacement Record
            $locked->status = ReplacementStatus::INSTALLED;
            $locked->new_asset_id = $newAsset?->id;
            $locked->installed_at = Carbon::now();
            $locked->installed_by = $technician->id;
            $locked->old_device_warehouse_id = $damagedWarehouse->id;
            $locked->old_device_disposition = OldEquipmentDisposition::AWAITING_INSPECTION;
            $locked->save();

            return $locked->fresh([
                'workOrder',
                'oldAsset',
                'newAsset',
                'requestedItem',
                'requester',
                'reviewer',
                'installer',
                'oldDeviceWarehouse',
            ]);
        });
    }

    /**
     * Inspect defective old device and assign disposition:
     * - repair_approved: send to repair
     * - returned_to_stock: device restored, move back to MAIN warehouse
     * - disposal_approved: approved for disposal
     * - disposed: physically scrapped
     */
    public function inspectOldDevice(
        EquipmentReplacement $replacement,
        OldEquipmentDisposition $disposition,
        User $inspector,
        ?string $notes = null
    ): EquipmentReplacement {
        return DB::transaction(function () use ($replacement, $disposition, $inspector, $notes): EquipmentReplacement {
            $locked = EquipmentReplacement::where('id', $replacement->id)->lockForUpdate()->firstOrFail();

            if (! $locked->old_device_warehouse_id) {
                throw new BusinessRuleViolation('Old device has not been received in damaged-goods warehouse yet.');
            }

            $locked->old_device_disposition = $disposition;
            $locked->disposition_approved_by = $inspector->id;
            $locked->disposition_approved_at = Carbon::now();
            $locked->disposition_notes = $notes;
            $locked->save();

            $oldAsset = $locked->oldAsset;

            // Handle disposition-specific actions
            if ($disposition === OldEquipmentDisposition::RETURNED_TO_STOCK) {
                // Transfer from damaged-goods to main warehouse
                $mainWarehouse = Warehouse::where('code', 'MAIN-WH')->firstOrFail();
                $this->inventoryLedgerService->recordMovement([
                    'warehouse_id' => $mainWarehouse->id,
                    'item_id' => $locked->requested_item_id,
                    'movement_type' => InventoryMovementType::RETURN,
                    'quantity' => $locked->quantity ?? 1,
                    'reason' => "Repaired unit returned to main stock from #{$locked->replacement_number}",
                    'reference_type' => EquipmentReplacement::class,
                    'reference_id' => $locked->id,
                    'notes' => $notes,
                ], $inspector);

                $oldAsset->status = AssetStatus::OPERATIONAL;
                $oldAsset->save();

                AssetLog::create([
                    'asset_id' => $oldAsset->id,
                    'actor_id' => $inspector->id,
                    'event_type' => 'returned_to_stock',
                    'from_status' => AssetStatus::DAMAGED->value,
                    'to_status' => AssetStatus::OPERATIONAL->value,
                    'notes' => "Inspection passed: returned to stock. {$notes}",
                ]);
            } elseif ($disposition === OldEquipmentDisposition::DISPOSED) {
                $oldAsset->status = AssetStatus::DISPOSED;
                $oldAsset->save();

                AssetLog::create([
                    'asset_id' => $oldAsset->id,
                    'actor_id' => $inspector->id,
                    'event_type' => 'disposed',
                    'from_status' => AssetStatus::DAMAGED->value,
                    'to_status' => AssetStatus::DISPOSED->value,
                    'notes' => "Disposal authorized and executed. {$notes}",
                ]);
            }

            return $locked->fresh([
                'workOrder',
                'oldAsset',
                'newAsset',
                'requestedItem',
                'requester',
                'reviewer',
                'installer',
                'oldDeviceWarehouse',
                'dispositionApprover',
            ]);
        });
    }
}
