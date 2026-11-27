<?php

namespace App\Services;

use App\Enums\InventoryMovementType;
use App\Exceptions\BusinessRuleViolation;
use App\Models\InventoryLedger;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class InventoryLedgerService
{
    /**
     * Get paginated ledger entries with filters.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return InventoryLedger::query()
            ->with(['warehouse', 'item', 'actor'])
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']))
            ->when(! empty($filters['item_id']), fn ($q) => $q->where('item_id', $filters['item_id']))
            ->when(! empty($filters['movement_type']), fn ($q) => $q->where('movement_type', $filters['movement_type']))
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Record an inventory movement transaction with strict concurrency locking and negative-stock prevention.
     *
     * @param  array{
     *     warehouse_id: int,
     *     item_id: int,
     *     movement_type: string|InventoryMovementType,
     *     quantity: float|int,
     *     reason: string,
     *     reference_type?: string|null,
     *     reference_id?: int|null,
     *     notes?: string|null,
     *     idempotency_key?: string|null,
     * }  $data
     */
    public function recordMovement(array $data, User $actor): InventoryLedger
    {
        $idempotencyKey = $data['idempotency_key'] ?? null;

        // Idempotency check: prevent duplicate stock movement execution
        if ($idempotencyKey) {
            $existing = InventoryLedger::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing->load(['warehouse', 'item', 'actor']);
            }
        }

        return DB::transaction(function () use ($data, $actor, $idempotencyKey): InventoryLedger {
            $movementType = $data['movement_type'] instanceof InventoryMovementType
                ? $data['movement_type']
                : InventoryMovementType::from($data['movement_type']);

            $qty = abs((float) $data['quantity']);
            if ($qty <= 0) {
                throw new BusinessRuleViolation('Movement quantity must be greater than zero.');
            }

            $warehouse = Warehouse::where('id', $data['warehouse_id'])->firstOrFail();
            $item = Item::where('id', $data['item_id'])->firstOrFail();

            // Lock balance row for concurrency safety
            $balance = StockBalance::where('warehouse_id', $warehouse->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $balance) {
                $balance = new StockBalance([
                    'warehouse_id' => $warehouse->id,
                    'item_id' => $item->id,
                    'quantity' => 0,
                    'reserved_quantity' => 0,
                ]);
            }

            $balanceBefore = (float) $balance->quantity;
            $balanceAfter = $balanceBefore;

            switch ($movementType) {
                case InventoryMovementType::RECEIPT:
                case InventoryMovementType::RETURN:
                case InventoryMovementType::DAMAGED_RECEIPT:
                    $balanceAfter = $balanceBefore + $qty;
                    break;

                case InventoryMovementType::ISSUE:
                case InventoryMovementType::TRANSFER:
                    // Prevent negative stock
                    if ($balanceBefore < $qty) {
                        throw new BusinessRuleViolation("Insufficient stock in warehouse '{$warehouse->name}' for item '{$item->name}'. Available: {$balanceBefore}, requested: {$qty}.");
                    }
                    $balanceAfter = $balanceBefore - $qty;
                    break;

                case InventoryMovementType::ADJUSTMENT:
                    // Quantity in data is the absolute delta or new balance
                    $delta = (float) $data['quantity'];
                    if ($balanceBefore + $delta < 0) {
                        throw new BusinessRuleViolation('Adjustment would result in negative inventory balance.');
                    }
                    $balanceAfter = $balanceBefore + $delta;
                    break;
            }

            $balance->quantity = $balanceAfter;
            $balance->save();

            $datePart = Carbon::now()->format('Ymd');
            $countToday = InventoryLedger::whereDate('created_at', Carbon::today())->count() + 1;
            $ledgerNo = sprintf('LED-%s-%04d', $datePart, $countToday);

            $ledger = new InventoryLedger([
                'ledger_no' => $ledgerNo,
                'warehouse_id' => $warehouse->id,
                'item_id' => $item->id,
                'movement_type' => $movementType,
                'quantity' => $qty,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'actor_id' => $actor->id,
                'reason' => $data['reason'],
                'notes' => $data['notes'] ?? null,
                'idempotency_key' => $idempotencyKey,
            ]);

            $ledger->save();

            return $ledger->load(['warehouse', 'item', 'actor']);
        });
    }
}
