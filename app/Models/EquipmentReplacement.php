<?php

namespace App\Models;

use App\Enums\OldEquipmentDisposition;
use App\Enums\ReplacementStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'replacement_number',
    'work_order_id',
    'old_asset_id',
    'new_asset_id',
    'requested_item_id',
    'quantity',
    'reason',
    'diagnosis',
    'device_condition',
    'operational_impact',
    'requester_id',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_notes',
    'idempotency_key',
    'installed_at',
    'installed_by',
    'old_device_warehouse_id',
    'old_device_disposition',
    'disposition_approved_by',
    'disposition_approved_at',
    'disposition_notes',
])]
class EquipmentReplacement extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => ReplacementStatus::class,
            'old_device_disposition' => OldEquipmentDisposition::class,
            'reviewed_at' => 'datetime',
            'installed_at' => 'datetime',
            'disposition_approved_at' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function oldAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'old_asset_id');
    }

    public function newAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'new_asset_id');
    }

    public function requestedItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'requested_item_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function installer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'installed_by');
    }

    public function oldDeviceWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'old_device_warehouse_id');
    }

    public function dispositionApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disposition_approved_by');
    }
}
