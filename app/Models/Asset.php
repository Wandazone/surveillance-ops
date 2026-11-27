<?php

namespace App\Models;

use App\Enums\AssetStatus;
use App\Enums\EquipmentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'asset_tag',
    'name',
    'equipment_type',
    'serial_number',
    'model_number',
    'item_id',
    'location_id',
    'status',
    'installed_at',
    'warranty_until',
    'replaced_by_asset_id',
    'notes',
])]
class Asset extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'equipment_type' => EquipmentType::class,
            'status' => AssetStatus::class,
            'installed_at' => 'date',
            'warranty_until' => 'date',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function replacedByAsset(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_asset_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AssetLog::class)->orderByDesc('created_at');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class)->orderByDesc('created_at');
    }

    public function technicianTickets(): HasMany
    {
        return $this->hasMany(TechnicianTicket::class)->orderByDesc('reported_at');
    }

    public function replacementsAsOld(): HasMany
    {
        return $this->hasMany(EquipmentReplacement::class, 'old_asset_id')->orderByDesc('created_at');
    }

    public function replacementsAsNew(): HasMany
    {
        return $this->hasMany(EquipmentReplacement::class, 'new_asset_id')->orderByDesc('created_at');
    }
}
