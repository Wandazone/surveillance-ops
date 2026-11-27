<?php

namespace App\Models;

use App\Enums\EquipmentType;
use App\Enums\PmFrequency;
use App\Enums\PmScheduleStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'equipment_type',
    'equipment_types',
    'asset_id',
    'location_id',
    'locations',
    'frequency',
    'start_date',
    'due_date',
    'end_date',
    'estimated_duration_minutes',
    'instructions',
    'checklist_template',
    'status',
    'last_generated_period',
    'last_generated_at',
    'created_by',
])]
class PmSchedule extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'equipment_type' => EquipmentType::class,
            'frequency' => PmFrequency::class,
            'status' => PmScheduleStatus::class,
            'start_date' => 'date',
            'due_date' => 'date',
            'end_date' => 'date',
            'last_generated_at' => 'datetime',
            'checklist_template' => 'array',
            'locations' => 'array',
            'equipment_types' => 'array',
        ];
    }

    /**
     * Get normalized covered equipment types array.
     *
     * @return array<int, array{type: string, name: string, notes?: string|null}>
     */
    public function getCoveredEquipmentTypesAttribute(): array
    {
        if (! empty($this->equipment_types) && is_array($this->equipment_types)) {
            $filtered = [];
            foreach ($this->equipment_types as $item) {
                if (is_string($item) && trim($item) !== '') {
                    $eq = EquipmentType::tryFrom($item);
                    $filtered[] = [
                        'type' => $eq ? $eq->value : 'other',
                        'name' => $eq ? $eq->label() : trim($item),
                        'notes' => '',
                    ];
                } elseif (is_array($item) && ! empty($item['name'] ?? null)) {
                    $filtered[] = [
                        'type' => $item['type'] ?? 'other',
                        'name' => trim((string) $item['name']),
                        'notes' => trim((string) ($item['notes'] ?? '')),
                    ];
                }
            }
            if (! empty($filtered)) {
                return $filtered;
            }
        }

        if ($this->equipment_type) {
            return [
                [
                    'type' => $this->equipment_type->value,
                    'name' => $this->equipment_type->label(),
                    'notes' => '',
                ],
            ];
        }

        return [];
    }

    /**
     * Get a human-friendly summary text of covered equipment types.
     */
    public function getEquipmentTypesSummaryAttribute(): string
    {
        $covered = $this->covered_equipment_types;

        if (empty($covered)) {
            return $this->equipment_type?->label() ?? 'All Equipment';
        }

        $names = array_column($covered, 'name');
        if (count($names) === 1) {
            return $names[0];
        }

        if (count($names) === 2) {
            return implode(', ', $names);
        }

        return sprintf('%s (+%d tipe lain)', $names[0], count($names) - 1);
    }

    /**
     * Get normalized covered locations array (supports both JSON locations and legacy location_id).
     *
     * @return array<int, array{location_id?: int|null, name: string, zone?: string|null, notes?: string|null}>
     */
    public function getCoveredLocationsAttribute(): array
    {
        if (! empty($this->locations) && is_array($this->locations)) {
            return array_values(array_filter($this->locations, fn ($loc) => ! empty($loc['name'] ?? null)));
        }

        if ($this->location) {
            return [
                [
                    'location_id' => $this->location->id,
                    'name' => $this->location->name,
                    'zone' => $this->location->code ?? '',
                    'notes' => '',
                ],
            ];
        }

        return [];
    }

    /**
     * Get a human-friendly summary text of covered locations.
     */
    public function getLocationsSummaryAttribute(): string
    {
        $covered = $this->covered_locations;

        if (empty($covered)) {
            return $this->location?->name ?? 'All Locations';
        }

        $names = array_column($covered, 'name');
        if (count($names) === 1) {
            return $names[0];
        }

        if (count($names) === 2) {
            return implode(', ', $names);
        }

        return sprintf('%s (+%d lokasi lain)', $names[0], count($names) - 1);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'pm_schedule_id')->orderByDesc('created_at');
    }
}
