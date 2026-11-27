<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentType;
use App\Enums\PmFrequency;
use App\Enums\PmScheduleStatus;
use App\Models\Asset;
use App\Models\Location;
use App\Models\PmSchedule;
use App\Services\PmScheduleService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PmScheduleController extends Controller
{
    public function __construct(
        protected PmScheduleService $pmScheduleService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'frequency', 'equipment_type', 'location_id', 'search']);
        $schedules = $this->pmScheduleService->getPaginated($filters, 15);
        $locations = Location::orderBy('name')->get();
        $frequencies = PmFrequency::cases();
        $statuses = PmScheduleStatus::cases();

        return view('pm-schedules.index', compact('schedules', 'locations', 'frequencies', 'statuses', 'filters'));
    }

    public function create(): View
    {
        $locations = Location::orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $frequencies = PmFrequency::cases();
        $equipmentTypes = EquipmentType::cases();

        return view('pm-schedules.create', compact('locations', 'assets', 'frequencies', 'equipmentTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'equipment_type' => ['nullable', Rule::enum(EquipmentType::class)],
            'equipment_types' => ['nullable', 'array'],
            'equipment_types.*.type' => ['nullable', 'string', 'max:50'],
            'equipment_types.*.name' => ['nullable', 'string', 'max:150'],
            'equipment_types.*.notes' => ['nullable', 'string', 'max:255'],
            'equipment_types_payload' => ['nullable', 'string'],
            'frequency' => ['required', Rule::enum(PmFrequency::class)],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'locations' => ['nullable', 'array'],
            'locations.*.location_id' => ['nullable'],
            'locations.*.name' => ['nullable', 'string', 'max:150'],
            'locations.*.zone' => ['nullable', 'string', 'max:150'],
            'locations.*.notes' => ['nullable', 'string', 'max:255'],
            'locations_payload' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'due_days_after_period' => ['nullable', 'integer', 'min:1', 'max:30'],
            'description' => ['nullable', 'string'],
            'work_instructions' => ['nullable', 'string'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:5'],
        ]);

        if (empty($validated['locations']) && ! empty($validated['locations_payload'])) {
            $decoded = json_decode($validated['locations_payload'], true);
            if (is_array($decoded)) {
                $validated['locations'] = $decoded;
            }
        }

        if (empty($validated['equipment_types']) && ! empty($validated['equipment_types_payload'])) {
            $decoded = json_decode($validated['equipment_types_payload'], true);
            if (is_array($decoded)) {
                $validated['equipment_types'] = $decoded;
            }
        }

        if (empty($validated['equipment_type'])) {
            if (! empty($validated['equipment_types'])) {
                $firstType = $validated['equipment_types'][0]['type'] ?? '';
                $validated['equipment_type'] = EquipmentType::tryFrom($firstType) ?? EquipmentType::OTHER;
            } else {
                $validated['equipment_type'] = EquipmentType::OTHER;
            }
        }

        if (! empty($validated['due_days_after_period']) && empty($validated['due_date'])) {
            $validated['due_date'] = Carbon::parse($validated['start_date'])
                ->addDays((int) $validated['due_days_after_period'])
                ->toDateString();
        }

        $validated['instructions'] = $validated['work_instructions']
            ?? ($validated['description'] ?? null);

        $schedule = $this->pmScheduleService->createSchedule($validated, $request->user());

        return redirect()->route('pm-schedules.show', $schedule)
            ->with('success', "PM Schedule '{$schedule->name}' created successfully.");
    }

    public function edit(PmSchedule $pmSchedule): View
    {
        $locations = Location::orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $frequencies = PmFrequency::cases();
        $equipmentTypes = EquipmentType::cases();

        return view('pm-schedules.edit', [
            'schedule' => $pmSchedule,
            'locations' => $locations,
            'assets' => $assets,
            'frequencies' => $frequencies,
            'equipmentTypes' => $equipmentTypes,
        ]);
    }

    public function update(Request $request, PmSchedule $pmSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'equipment_type' => ['nullable', Rule::enum(EquipmentType::class)],
            'equipment_types' => ['nullable', 'array'],
            'equipment_types.*.type' => ['nullable', 'string', 'max:50'],
            'equipment_types.*.name' => ['nullable', 'string', 'max:150'],
            'equipment_types.*.notes' => ['nullable', 'string', 'max:255'],
            'equipment_types_payload' => ['nullable', 'string'],
            'frequency' => ['required', Rule::enum(PmFrequency::class)],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'locations' => ['nullable', 'array'],
            'locations.*.location_id' => ['nullable'],
            'locations.*.name' => ['nullable', 'string', 'max:150'],
            'locations.*.zone' => ['nullable', 'string', 'max:150'],
            'locations.*.notes' => ['nullable', 'string', 'max:255'],
            'locations_payload' => ['nullable', 'string'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'due_days_after_period' => ['nullable', 'integer', 'min:1', 'max:30'],
            'description' => ['nullable', 'string'],
            'work_instructions' => ['nullable', 'string'],
            'estimated_duration_minutes' => ['nullable', 'integer', 'min:5'],
        ]);

        if (empty($validated['locations']) && ! empty($validated['locations_payload'])) {
            $decoded = json_decode($validated['locations_payload'], true);
            if (is_array($decoded)) {
                $validated['locations'] = $decoded;
            }
        }

        if (empty($validated['equipment_types']) && ! empty($validated['equipment_types_payload'])) {
            $decoded = json_decode($validated['equipment_types_payload'], true);
            if (is_array($decoded)) {
                $validated['equipment_types'] = $decoded;
            }
        }

        if (empty($validated['equipment_type'])) {
            if (! empty($validated['equipment_types'])) {
                $firstType = $validated['equipment_types'][0]['type'] ?? '';
                $validated['equipment_type'] = EquipmentType::tryFrom($firstType) ?? ($pmSchedule->equipment_type ?? EquipmentType::OTHER);
            } else {
                $validated['equipment_type'] = $pmSchedule->equipment_type ?? EquipmentType::OTHER;
            }
        }

        if (! empty($validated['due_days_after_period'])) {
            $validated['due_date'] = Carbon::parse($validated['start_date'])
                ->addDays((int) $validated['due_days_after_period'])
                ->toDateString();
        }

        $validated['instructions'] = $validated['work_instructions']
            ?? ($validated['description'] ?? null);

        $schedule = $this->pmScheduleService->updateSchedule($pmSchedule, $validated);

        return redirect()->route('pm-schedules.show', $schedule)
            ->with('success', "PM Schedule '{$schedule->name}' updated successfully.");
    }

    public function show(PmSchedule $pmSchedule): View
    {
        $schedule = $pmSchedule->load(['asset', 'location', 'creator', 'workOrders' => fn ($q) => $q->latest('created_at')->limit(15)]);

        return view('pm-schedules.show', compact('schedule'));
    }

    public function updateStatus(Request $request, PmSchedule $pmSchedule): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(PmScheduleStatus::class)],
        ]);

        $targetStatus = PmScheduleStatus::from($validated['status']);
        $this->pmScheduleService->updateStatus($pmSchedule, $targetStatus, $request->user());

        return redirect()->route('pm-schedules.show', $pmSchedule)
            ->with('success', "Schedule status updated to {$targetStatus->value}.");
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_date' => ['nullable', 'date'],
        ]);

        $targetDate = ! empty($validated['target_date']) ? Carbon::parse($validated['target_date']) : Carbon::today();
        $generated = $this->pmScheduleService->generateDueWorkOrders($targetDate);

        $count = count($generated);

        return redirect()->route('pm-schedules.index')
            ->with('success', "Dispatched {$count} PM Work Order(s) for {$targetDate->toDateString()}.");
    }
}
