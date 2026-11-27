<?php

namespace App\Services;

use App\Enums\EquipmentType;
use App\Enums\PmFrequency;
use App\Enums\PmScheduleStatus;
use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Models\PmSchedule;
use App\Models\PmWorkOrderChecklist;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PmScheduleService
{
    /**
     * Get paginated PM schedules with filters.
     *
     * @param  array{
     *     status?: string|null,
     *     frequency?: string|null,
     *     equipment_type?: string|null,
     *     search?: string|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return PmSchedule::query()
            ->with(['asset', 'location', 'creator'])
            ->withCount('workOrders')
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['frequency']), fn (Builder $q) => $q->where('frequency', $filters['frequency']))
            ->when(! empty($filters['equipment_type']), fn (Builder $q) => $q->where('equipment_type', $filters['equipment_type']))
            ->when(! empty($filters['search']), function (Builder $q) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $q->where('name', 'like', $search);
            })
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Create a new PM schedule.
     *
     * @param  array{
     *     name: string,
     *     equipment_type: string|EquipmentType,
     *     asset_id?: int|null,
     *     location_id?: int|null,
     *     frequency: string|PmFrequency,
     *     start_date: string,
     *     due_date?: string|null,
     *     end_date?: string|null,
     *     estimated_duration_minutes?: int|null,
     *     instructions?: string|null,
     *     checklist_template?: array|null,
     * }  $data
     */
    public function createSchedule(array $data, User $creator): PmSchedule
    {
        return DB::transaction(function () use ($data, $creator): PmSchedule {
            // Normalize equipment types array
            $equipmentTypes = $this->normalizeEquipmentTypes($data['equipment_types'] ?? []);

            $eqType = null;
            if (! empty($data['equipment_type'])) {
                $eqType = $data['equipment_type'] instanceof EquipmentType
                    ? $data['equipment_type']
                    : EquipmentType::tryFrom($data['equipment_type']);
            }
            if (! $eqType && ! empty($equipmentTypes)) {
                $eqType = EquipmentType::tryFrom($equipmentTypes[0]['type'] ?? '') ?? EquipmentType::OTHER;
            }
            $eqType ??= EquipmentType::OTHER;

            $frequency = $data['frequency'] instanceof PmFrequency
                ? $data['frequency']
                : PmFrequency::from($data['frequency']);

            // Default checklist template if none provided
            $checklists = $data['checklist_template']
                ?? $this->getChecklistTemplateForTypes(! empty($equipmentTypes) ? $equipmentTypes : [['type' => $eqType->value]]);

            // Normalize locations array
            $locations = $this->normalizeLocations($data['locations'] ?? []);
            $primaryLocationId = $data['location_id'] ?? null;
            if (! $primaryLocationId && ! empty($locations[0]['location_id'])) {
                $primaryLocationId = $locations[0]['location_id'];
            }

            $schedule = new PmSchedule([
                'name' => $data['name'],
                'equipment_type' => $eqType,
                'equipment_types' => ! empty($equipmentTypes) ? $equipmentTypes : null,
                'asset_id' => $data['asset_id'] ?? null,
                'location_id' => $primaryLocationId,
                'locations' => ! empty($locations) ? $locations : null,
                'frequency' => $frequency,
                'start_date' => $data['start_date'],
                'due_date' => $data['due_date'] ?? null,
                'end_date' => $data['end_date'] ?? null,
                'estimated_duration_minutes' => $data['estimated_duration_minutes'] ?? 60,
                'instructions' => $data['instructions'] ?? null,
                'checklist_template' => $checklists,
                'status' => PmScheduleStatus::ACTIVE,
                'created_by' => $creator->id,
            ]);

            $schedule->save();

            return $schedule->load(['asset', 'location', 'creator']);
        });
    }

    /**
     * Update an existing PM schedule.
     *
     * @param  array{
     *     name: string,
     *     equipment_type?: string|EquipmentType|null,
     *     equipment_types?: array|null,
     *     asset_id?: int|null,
     *     location_id?: int|null,
     *     locations?: array|null,
     *     frequency: string|PmFrequency,
     *     start_date: string,
     *     due_date?: string|null,
     *     end_date?: string|null,
     *     estimated_duration_minutes?: int|null,
     *     instructions?: string|null,
     *     checklist_template?: array|null,
     * }  $data
     */
    public function updateSchedule(PmSchedule $schedule, array $data): PmSchedule
    {
        return DB::transaction(function () use ($schedule, $data): PmSchedule {
            $equipmentTypes = $this->normalizeEquipmentTypes($data['equipment_types'] ?? []);

            $eqType = null;
            if (! empty($data['equipment_type'])) {
                $eqType = $data['equipment_type'] instanceof EquipmentType
                    ? $data['equipment_type']
                    : EquipmentType::tryFrom($data['equipment_type']);
            }
            if (! $eqType && ! empty($equipmentTypes)) {
                $eqType = EquipmentType::tryFrom($equipmentTypes[0]['type'] ?? '') ?? EquipmentType::OTHER;
            }
            $eqType ??= ($schedule->equipment_type ?? EquipmentType::OTHER);

            $frequency = $data['frequency'] instanceof PmFrequency
                ? $data['frequency']
                : PmFrequency::from($data['frequency']);

            $locations = $this->normalizeLocations($data['locations'] ?? []);
            $primaryLocationId = $data['location_id'] ?? null;
            if (! $primaryLocationId && ! empty($locations[0]['location_id'])) {
                $primaryLocationId = $locations[0]['location_id'];
            }

            $schedule->update([
                'name' => $data['name'],
                'equipment_type' => $eqType,
                'equipment_types' => ! empty($equipmentTypes) ? $equipmentTypes : null,
                'asset_id' => $data['asset_id'] ?? null,
                'location_id' => $primaryLocationId,
                'locations' => ! empty($locations) ? $locations : null,
                'frequency' => $frequency,
                'start_date' => $data['start_date'],
                'due_date' => $data['due_date'] ?? $schedule->due_date,
                'end_date' => $data['end_date'] ?? null,
                'estimated_duration_minutes' => $data['estimated_duration_minutes'] ?? $schedule->estimated_duration_minutes,
                'instructions' => $data['instructions'] ?? null,
            ]);

            if (isset($data['checklist_template'])) {
                $schedule->checklist_template = $data['checklist_template'];
                $schedule->save();
            }

            return $schedule->fresh(['asset', 'location', 'creator']);
        });
    }

    /**
     * Normalize and sanitize locations array.
     *
     * @return list<array{location_id: int|null, name: string, zone: string, notes: string}>
     */
    public function normalizeLocations(mixed $locations): array
    {
        if (is_string($locations)) {
            $decoded = json_decode($locations, true);
            $locations = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($locations)) {
            return [];
        }

        $normalized = [];
        foreach ($locations as $loc) {
            if (! is_array($loc)) {
                if (is_string($loc) && trim($loc) !== '') {
                    $normalized[] = [
                        'location_id' => null,
                        'name' => trim($loc),
                        'zone' => '',
                        'notes' => '',
                    ];
                }

                continue;
            }

            $name = trim($loc['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $normalized[] = [
                'location_id' => ! empty($loc['location_id']) ? (int) $loc['location_id'] : null,
                'name' => $name,
                'zone' => trim((string) ($loc['zone'] ?? '')),
                'notes' => trim((string) ($loc['notes'] ?? '')),
            ];
        }

        return $normalized;
    }

    /**
     * Normalize and sanitize equipment types array.
     *
     * @return list<array{type: string, name: string, notes: string}>
     */
    public function normalizeEquipmentTypes(mixed $equipmentTypes): array
    {
        if (is_string($equipmentTypes)) {
            $decoded = json_decode($equipmentTypes, true);
            $equipmentTypes = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($equipmentTypes)) {
            return [];
        }

        $normalized = [];
        foreach ($equipmentTypes as $item) {
            if (is_string($item) && trim($item) !== '') {
                $typeEnum = EquipmentType::tryFrom(trim($item));
                $normalized[] = [
                    'type' => $typeEnum ? $typeEnum->value : 'other',
                    'name' => $typeEnum ? $typeEnum->label() : trim($item),
                    'notes' => '',
                ];

                continue;
            }

            if (is_array($item)) {
                $name = trim((string) ($item['name'] ?? ''));
                $type = trim((string) ($item['type'] ?? ''));
                if ($name === '' && $type !== '') {
                    $typeEnum = EquipmentType::tryFrom($type);
                    $name = $typeEnum ? $typeEnum->label() : $type;
                }
                if ($name === '') {
                    continue;
                }

                $normalized[] = [
                    'type' => $type ?: 'other',
                    'name' => $name,
                    'notes' => trim((string) ($item['notes'] ?? '')),
                ];
            }
        }

        return $normalized;
    }

    /**
     * Generate combined checklist templates for multiple equipment types.
     *
     * @return list<array{task_key: string, task_description: string, is_mandatory: bool, requires_measurement: bool, measurement_unit: string|null}>
     */
    public function getChecklistTemplateForTypes(array $equipmentTypes): array
    {
        $combined = [];
        $seenKeys = [];

        foreach ($equipmentTypes as $item) {
            $typeStr = is_array($item) ? ($item['type'] ?? 'other') : (string) $item;
            $eqType = EquipmentType::tryFrom($typeStr) ?? EquipmentType::OTHER;
            $template = $this->getDefaultChecklistTemplate($eqType);

            foreach ($template as $task) {
                if (! isset($seenKeys[$task['task_key']])) {
                    $seenKeys[$task['task_key']] = true;
                    $combined[] = $task;
                }
            }
        }

        return ! empty($combined) ? $combined : $this->getDefaultChecklistTemplate(EquipmentType::OTHER);
    }

    /**
     * Generate PM Work Orders from active schedules for the current/target period.
     * Enforces strict idempotency: no duplicate PM Work Order for same schedule and period!
     *
     * @return array{
     *     generated_count: int,
     *     skipped_count: int,
     *     work_orders: list<WorkOrder>,
     * }
     */
    public function generateWorkOrders(?Carbon $targetDate = null, ?int $scheduleId = null): array
    {
        $date = $targetDate ?? Carbon::now();

        return DB::transaction(function () use ($date, $scheduleId): array {
            $query = PmSchedule::query()
                ->where('status', PmScheduleStatus::ACTIVE)
                ->where('start_date', '<=', $date->format('Y-m-d'))
                ->where(function (Builder $q) use ($date): void {
                    $q->whereNull('end_date')
                        ->orWhere('end_date', '>=', $date->format('Y-m-d'));
                });

            if ($scheduleId) {
                $query->where('id', $scheduleId);
            }

            $schedules = $query->lockForUpdate()->get();

            $generatedCount = 0;
            $skippedCount = 0;
            $createdOrders = [];

            foreach ($schedules as $schedule) {
                $periodKey = $this->calculatePeriodKey($schedule->frequency, $date);

                // Idempotency check: verify if a PM Work Order already exists for this schedule and period
                $existing = WorkOrder::where('pm_schedule_id', $schedule->id)
                    ->where('scheduled_period_key', $periodKey)
                    ->first();

                if ($existing) {
                    $skippedCount++;

                    continue;
                }

                // Compute due date (e.g. 7 days from scheduled date if not set)
                $dueDate = $date->copy()->addDays(7);

                $workOrder = new WorkOrder([
                    'type' => 'PM',
                    'status' => WorkOrderStatus::SUBMITTED,
                    'priority' => WorkOrderPriority::MEDIUM,
                    'title' => sprintf('PM: %s (%s)', $schedule->name, $periodKey),
                    'description' => $schedule->instructions ?? "Routine Preventive Maintenance for {$schedule->equipment_type->label()} under schedule #{$schedule->name}.",
                    'location_id' => $schedule->location_id ?? $schedule->asset?->location_id,
                    'asset_id' => $schedule->asset_id,
                    'pm_schedule_id' => $schedule->id,
                    'scheduled_date' => $date->format('Y-m-d'),
                    'due_date' => $dueDate->format('Y-m-d'),
                    'scheduled_period_key' => $periodKey,
                    'created_by' => $schedule->created_by,
                ]);

                $workOrder->save();

                $datePart = $date->format('Ymd');
                $workOrder->wo_number = sprintf('PM-%s-%04d', $datePart, $workOrder->id);
                $workOrder->saveQuietly();

                // Populate checklist items from schedule template
                $templateItems = $schedule->checklist_template ?? $this->getDefaultChecklistTemplate($schedule->equipment_type);
                foreach ($templateItems as $item) {
                    PmWorkOrderChecklist::create([
                        'work_order_id' => $workOrder->id,
                        'task_key' => $item['task_key'] ?? ('task_'.md5($item['task_description'])),
                        'task_description' => $item['task_description'],
                        'is_mandatory' => $item['is_mandatory'] ?? true,
                        'requires_measurement' => $item['requires_measurement'] ?? false,
                        'measurement_unit' => $item['measurement_unit'] ?? null,
                    ]);
                }

                // Update schedule state
                $schedule->last_generated_period = $periodKey;
                $schedule->last_generated_at = Carbon::now();
                $schedule->save();

                WorkOrderEvent::create([
                    'work_order_id' => $workOrder->id,
                    'actor_id' => $schedule->created_by,
                    'event_type' => 'pm_scheduled',
                    'from_status' => null,
                    'to_status' => WorkOrderStatus::SUBMITTED->value,
                    'notes' => "PM Work Order generated from schedule {$schedule->name} for period {$periodKey}",
                ]);

                $generatedCount++;
                $createdOrders[] = $workOrder;
            }

            return [
                'generated_count' => $generatedCount,
                'skipped_count' => $skippedCount,
                'work_orders' => $createdOrders,
            ];
        });
    }

    /**
     * Compute period key for idempotency and de-duplication based on frequency.
     */
    public function calculatePeriodKey(PmFrequency $frequency, Carbon $date): string
    {
        return match ($frequency) {
            PmFrequency::DAILY => $date->format('Y-m-d'),
            PmFrequency::WEEKLY => $date->format('o-\WW'),
            PmFrequency::MONTHLY => $date->format('Y-m'),
            PmFrequency::QUARTERLY => sprintf('%s-Q%d', $date->format('Y'), ceil($date->month / 3)),
            PmFrequency::ANNUAL => $date->format('Y'),
        };
    }

    /**
     * Alias for getDefaultChecklistTemplate.
     *
     * @return list<array{task_key: string, task_description: string, is_mandatory: bool, requires_measurement: bool, measurement_unit: string|null}>
     */
    public function getTemplateChecklists(EquipmentType $type): array
    {
        return $this->getDefaultChecklistTemplate($type);
    }

    /**
     * Default inspection checklist template based on equipment type.
     *
     * @return list<array{
     *     task_key: string,
     *     task_description: string,
     *     is_mandatory: bool,
     *     requires_measurement: bool,
     *     measurement_unit: string|null,
     * }>
     */
    public function getDefaultChecklistTemplate(EquipmentType $type): array
    {
        return match ($type) {
            EquipmentType::CAMERA => [
                ['task_key' => 'cam_lens_cleaning', 'task_description' => 'Pembersihan kaca enclosure dan lensa kamera dari debu/kotoran.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'cam_focus_zoom', 'task_description' => 'Pemeriksaan fokus visual, aperture, dan respon fungsi PTZ optical zoom.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'cam_poe_voltage', 'task_description' => 'Pengukuran tegangan supply daya PoE pada kabel LAN kamera.', 'is_mandatory' => false, 'requires_measurement' => true, 'measurement_unit' => 'Volt DC'],
                ['task_key' => 'cam_firmware_check', 'task_description' => 'Verifikasi kestabilan streaming RTSP dan status firmware.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
            ],
            EquipmentType::SWITCH => [
                ['task_key' => 'sw_fan_dust', 'task_description' => 'Pembersihan intake fan ventilasi dan filter rak switch.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'sw_port_status', 'task_description' => 'Pemeriksaan port link LED, CRC packet errors, dan port flapping.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'sw_temp_reading', 'task_description' => 'Pengukuran suhu temperatur internal switch.', 'is_mandatory' => true, 'requires_measurement' => true, 'measurement_unit' => '°C'],
                ['task_key' => 'sw_poe_budget', 'task_description' => 'Pemeriksaan total konsumsi daya PoE budget switch.', 'is_mandatory' => false, 'requires_measurement' => true, 'measurement_unit' => 'Watt'],
            ],
            EquipmentType::RADIO => [
                ['task_key' => 'radio_battery_health', 'task_description' => 'Pemeriksaan kondisi fisik baterai dan pin konektor charger.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'radio_tx_power', 'task_description' => 'Pengukuran daya pancar transmit (TX Power) pada repeater/base.', 'is_mandatory' => false, 'requires_measurement' => true, 'measurement_unit' => 'Watt'],
                ['task_key' => 'radio_audio_clarity', 'task_description' => 'Uji kejernihan audio transmit dan receive pada semua channel operasional.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
            ],
            default => [
                ['task_key' => 'gen_physical_inspection', 'task_description' => 'Pemeriksaan fisik casing, kabel daya, dan konektor perangkat.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
                ['task_key' => 'gen_ambient_temp', 'task_description' => 'Pengukuran suhu lingkungan sekitar perangkat.', 'is_mandatory' => true, 'requires_measurement' => true, 'measurement_unit' => '°C'],
                ['task_key' => 'gen_operational_test', 'task_description' => 'Uji fungsi operasional perangkat sesuai standar kerja.', 'is_mandatory' => true, 'requires_measurement' => false, 'measurement_unit' => null],
            ],
        };
    }
}
