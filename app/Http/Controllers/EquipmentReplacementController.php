<?php

namespace App\Http\Controllers;

use App\Enums\OldEquipmentDisposition;
use App\Enums\ReplacementStatus;
use App\Models\Asset;
use App\Models\EquipmentReplacement;
use App\Models\Item;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Services\EquipmentReplacementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EquipmentReplacementController extends Controller
{
    public function __construct(
        protected EquipmentReplacementService $replacementService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'work_order_id', 'old_asset_id']);
        $replacements = $this->replacementService->getPaginated($filters, 15);
        $statuses = ReplacementStatus::cases();

        return view('replacements.index', compact('replacements', 'statuses', 'filters'));
    }

    public function create(Request $request): View
    {
        $workOrders = WorkOrder::where('type', 'CM')
            ->whereNotIn('status', ['completed', 'closed'])
            ->with(['asset', 'location'])
            ->latest('id')
            ->get();

        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $selectedWorkOrderId = $request->query('work_order_id');
        $selectedAssetId = $request->query('asset_id');

        return view('replacements.create', compact('workOrders', 'assets', 'items', 'selectedWorkOrderId', 'selectedAssetId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'work_order_id' => ['required', 'exists:work_orders,id'],
            'old_asset_id' => ['required', 'exists:assets,id'],
            'requested_item_id' => ['required', 'exists:items,id'],
            'quantity' => ['nullable', 'integer', 'min:1'],
            'reason' => ['required', 'string'],
            'diagnosis' => ['required', 'string'],
            'device_condition' => ['required', 'string'],
            'operational_impact' => ['required', 'string'],
        ]);

        $replacement = $this->replacementService->createRequest($validated, $request->user());

        return redirect()->route('replacements.show', $replacement)
            ->with('success', "Replacement request #{$replacement->replacement_number} submitted for supervisor review.");
    }

    public function show(EquipmentReplacement $equipmentReplacement): View
    {
        $replacement = $equipmentReplacement->load([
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

        $warehouses = Warehouse::where('is_active', true)->get();
        $dispositions = OldEquipmentDisposition::cases();
        $availableAssets = Asset::where('equipment_type', $replacement->oldAsset?->equipment_type)
            ->where('id', '!=', $replacement->old_asset_id)
            ->where('status', 'operational')
            ->get();

        return view('replacements.show', compact('replacement', 'warehouses', 'dispositions', 'availableAssets'));
    }

    public function approve(Request $request, EquipmentReplacement $equipmentReplacement): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string'],
        ]);

        $this->replacementService->approve($equipmentReplacement, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('replacements.show', $equipmentReplacement)
            ->with('success', "Replacement #{$equipmentReplacement->replacement_number} approved.");
    }

    public function reject(Request $request, EquipmentReplacement $equipmentReplacement): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string'],
        ]);

        $this->replacementService->reject($equipmentReplacement, $request->user(), $validated['reason']);

        return redirect()->route('replacements.show', $equipmentReplacement)
            ->with('success', "Replacement #{$equipmentReplacement->replacement_number} rejected.");
    }

    public function install(Request $request, EquipmentReplacement $equipmentReplacement): RedirectResponse
    {
        $validated = $request->validate([
            'new_asset_id' => ['nullable', 'exists:assets,id'],
            'main_warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $this->replacementService->issueAndInstall($equipmentReplacement, $validated, $request->user());

        return redirect()->route('replacements.show', $equipmentReplacement)
            ->with('success', 'Stock deducted, defective unit quarantined to damaged warehouse, and replacement installed.');
    }

    public function inspect(Request $request, EquipmentReplacement $equipmentReplacement): RedirectResponse
    {
        $validated = $request->validate([
            'disposition' => ['required', Rule::enum(OldEquipmentDisposition::class)],
            'notes' => ['nullable', 'string'],
        ]);

        $disposition = OldEquipmentDisposition::from($validated['disposition']);
        $this->replacementService->inspectOldDevice($equipmentReplacement, $disposition, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('replacements.show', $equipmentReplacement)
            ->with('success', "Old equipment disposition recorded as '{$disposition->value}'.");
    }
}
