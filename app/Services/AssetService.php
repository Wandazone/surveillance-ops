<?php

namespace App\Services;

use App\Enums\AssetStatus;
use App\Enums\EquipmentType;
use App\Models\Asset;
use App\Models\AssetLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AssetService
{
    /**
     * Get paginated assets with filters.
     *
     * @param  array{
     *     equipment_type?: string|null,
     *     status?: string|null,
     *     location_id?: int|string|null,
     *     search?: string|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return Asset::query()
            ->with(['location', 'item', 'replacedByAsset'])
            ->when(! empty($filters['equipment_type']), fn (Builder $q) => $q->where('equipment_type', $filters['equipment_type']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['location_id']), fn (Builder $q) => $q->where('location_id', $filters['location_id']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $q->where(fn (Builder $sq) => $sq->where('name', 'like', $search)
                    ->orWhere('asset_tag', 'like', $search)
                    ->orWhere('serial_number', 'like', $search));
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Create an asset with audit logging.
     *
     * @param  array{
     *     name: string,
     *     equipment_type: string|EquipmentType,
     *     asset_tag?: string|null,
     *     serial_number?: string|null,
     *     model_number?: string|null,
     *     item_id?: int|null,
     *     location_id?: int|null,
     *     status?: string|AssetStatus|null,
     *     installed_at?: string|null,
     *     warranty_until?: string|null,
     *     notes?: string|null,
     * }  $data
     */
    public function createAsset(array $data, User $actor): Asset
    {
        return DB::transaction(function () use ($data, $actor): Asset {
            $eqType = $data['equipment_type'] instanceof EquipmentType
                ? $data['equipment_type']
                : EquipmentType::from($data['equipment_type']);

            $status = isset($data['status'])
                ? ($data['status'] instanceof AssetStatus ? $data['status'] : AssetStatus::from($data['status']))
                : AssetStatus::OPERATIONAL;

            $asset = new Asset([
                'name' => $data['name'],
                'equipment_type' => $eqType,
                'serial_number' => $data['serial_number'] ?? null,
                'model_number' => $data['model_number'] ?? null,
                'item_id' => $data['item_id'] ?? null,
                'location_id' => $data['location_id'] ?? null,
                'status' => $status,
                'installed_at' => $data['installed_at'] ?? Carbon::now(),
                'warranty_until' => $data['warranty_until'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Auto-generate tag if not provided
            if (! empty($data['asset_tag'])) {
                $asset->asset_tag = $data['asset_tag'];
            }

            $asset->save();

            if (empty($asset->asset_tag)) {
                $asset->asset_tag = sprintf('AST-%s-%04d', strtoupper($eqType->value), $asset->id);
                $asset->saveQuietly();
            }

            AssetLog::create([
                'asset_id' => $asset->id,
                'actor_id' => $actor->id,
                'event_type' => 'created',
                'from_status' => null,
                'to_status' => $asset->status->value,
                'from_location_id' => null,
                'to_location_id' => $asset->location_id,
                'notes' => 'Asset registered into inventory system.',
            ]);

            return $asset->load(['location', 'item']);
        });
    }

    /**
     * Update asset attributes with location and status tracking.
     */
    public function updateAsset(Asset $asset, array $data, User $actor): Asset
    {
        return DB::transaction(function () use ($asset, $data, $actor): Asset {
            $locked = Asset::where('id', $asset->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;
            $oldLocationId = $locked->location_id;

            if (isset($data['name'])) {
                $locked->name = $data['name'];
            }
            if (isset($data['serial_number'])) {
                $locked->serial_number = $data['serial_number'];
            }
            if (isset($data['model_number'])) {
                $locked->model_number = $data['model_number'];
            }
            if (isset($data['location_id'])) {
                $locked->location_id = $data['location_id'];
            }
            if (isset($data['status'])) {
                $locked->status = $data['status'] instanceof AssetStatus
                    ? $data['status']
                    : AssetStatus::from($data['status']);
            }
            if (isset($data['installed_at'])) {
                $locked->installed_at = $data['installed_at'];
            }
            if (isset($data['warranty_until'])) {
                $locked->warranty_until = $data['warranty_until'];
            }
            if (isset($data['notes'])) {
                $locked->notes = $data['notes'];
            }

            $locked->save();

            if ($oldStatus !== $locked->status || $oldLocationId !== $locked->location_id) {
                AssetLog::create([
                    'asset_id' => $locked->id,
                    'actor_id' => $actor->id,
                    'event_type' => $oldLocationId !== $locked->location_id ? 'location_change' : 'status_change',
                    'from_status' => $oldStatus->value,
                    'to_status' => $locked->status->value,
                    'from_location_id' => $oldLocationId,
                    'to_location_id' => $locked->location_id,
                    'notes' => $data['log_notes'] ?? 'Asset attributes updated.',
                ]);
            }

            return $locked->fresh(['location', 'item', 'logs']);
        });
    }
}
