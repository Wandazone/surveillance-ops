<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use App\Services\WorkOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkOrderController extends Controller
{
    public function __construct(
        protected WorkOrderService $workOrderService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('work-orders.view');

        $filters = $request->only(['status', 'priority', 'type', 'assigned_to', 'location_id', 'search', 'deleted_only']);
        $workOrders = $this->workOrderService->getPaginated($filters, 15);
        $locations = Location::orderBy('name')->get();
        $engineers = User::role(['SRV Engineer', 'Supervisor', 'Technician'])->get();

        return view('work-orders.index', compact('workOrders', 'locations', 'engineers', 'filters'));
    }

    public function create(): View
    {
        $locations = Location::orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $engineers = User::role(['SRV Engineer', 'Supervisor'])->get();
        $priorities = WorkOrderPriority::cases();

        return view('work-orders.create', compact('locations', 'assets', 'engineers', 'priorities'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:PM,CM'],
            'priority' => ['required', Rule::enum(WorkOrderPriority::class)],
            'description' => ['required', 'string'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $workOrder = $this->workOrderService->createWorkOrder($validated, $request->user());

        if (! empty($validated['asset_id'])) {
            $workOrder->asset_id = $validated['asset_id'];
        }
        if (! empty($validated['due_date'])) {
            $workOrder->due_date = $validated['due_date'];
        }
        $workOrder->saveQuietly();

        return redirect()->route('work-orders.show', $workOrder)
            ->with('success', "Work Order #{$workOrder->wo_number} created successfully.");
    }

    public function show(WorkOrder $workOrder): View
    {
        $workOrder->load([
            'creator',
            'assignee',
            'location',
            'asset',
            'ticket',
            'incident',
            'pmSchedule',
            'sourceWorkOrder',
            'derivedWorkOrders',
            'checklists.checker',
            'replacements.requestedItem',
            'events.actor',
        ]);

        $engineers = User::role(['Technician', 'SRV Engineer', 'Supervisor'])->orderBy('name')->get();
        $statuses = WorkOrderStatus::cases();

        return view('work-orders.show', compact('workOrder', 'engineers', 'statuses'));
    }

    public function submitChecklists(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'checklists' => ['required', 'array'],
            'checklists.*.id' => ['required', 'exists:pm_work_order_checklists,id'],
            'checklists.*.is_passed' => ['required', 'boolean'],
            'checklists.*.measurement_value' => ['nullable', 'string', 'max:100'],
            'checklists.*.technician_notes' => ['nullable', 'string'],
            'create_cm_on_defect' => ['nullable', 'boolean'],
        ]);

        $result = $this->workOrderService->submitPmChecklists(
            $workOrder,
            $validated['checklists'],
            $request->user(),
            (bool) ($validated['create_cm_on_defect'] ?? true)
        );

        $msg = 'Checklist recorded successfully.';
        if (! empty($result['cm_work_order'])) {
            $msg .= " Defect escalated to CM Work Order #{$result['cm_work_order']->wo_number}.";
        }

        return redirect()->route('work-orders.show', $workOrder)->with('success', $msg);
    }

    public function recordTechnicalDetails(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'diagnosis' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
            'test_results' => ['nullable', 'string'],
            'final_condition' => ['nullable', 'string'],
            'parts_used' => ['nullable', 'string'],
            'waiting_parts' => ['nullable', 'boolean'],
            'mark_completed' => ['nullable', 'boolean'],
        ]);

        $this->workOrderService->recordTechnicalDetails($workOrder, $validated, $request->user());

        if (! empty($validated['mark_completed'])) {
            $notes = ! empty($validated['action_taken']) ? $validated['action_taken'] : (! empty($validated['diagnosis']) ? $validated['diagnosis'] : 'Pekerjaan perbaikan selesai dilaksanakan.');
            $this->workOrderService->transitionStatus($workOrder, WorkOrderStatus::COMPLETED, $request->user(), $notes);

            return redirect()->route('work-orders.show', $workOrder)
                ->with('success', 'Perbaikan teknis berhasil dicatat dan status Work Order telah diselesaikan (COMPLETED).');
        }

        return redirect()->route('work-orders.show', $workOrder)
            ->with('success', 'Technical repair details updated successfully.');
    }

    public function transition(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(WorkOrderStatus::class)],
            'notes' => ['nullable', 'string'],
        ]);

        $target = WorkOrderStatus::from($validated['status']);
        $this->workOrderService->transitionStatus($workOrder, $target, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('work-orders.show', $workOrder)
            ->with('success', "Work Order status changed to {$target->label()}.");
    }

    public function assign(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $engineer = User::findOrFail($validated['assigned_to']);
        $this->workOrderService->assign($workOrder, $engineer, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('work-orders.show', $workOrder)
            ->with('success', "Work Order assigned to {$engineer->name}.");
    }

    /**
     * Show edit form for Work Order correction.
     */
    public function edit(WorkOrder $workOrder): View
    {
        $this->authorize('update', $workOrder);

        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $engineers = User::role(['Technician', 'SRV Engineer', 'Supervisor'])->orderBy('name')->get();
        $priorities = WorkOrderPriority::cases();
        $statuses = WorkOrderStatus::cases();
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        return view('work-orders.edit', compact(
            'workOrder',
            'locations',
            'assets',
            'engineers',
            'priorities',
            'statuses',
            'items',
            'warehouses'
        ));
    }

    /**
     * Update/correct Work Order with mandatory reason and audit trail.
     */
    public function update(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('update', $workOrder);

        $validated = $request->validate([
            'correction_reason' => ['required', 'string', 'min:3', 'max:1000'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['required', Rule::enum(WorkOrderPriority::class)],
            'status' => ['required', Rule::enum(WorkOrderStatus::class)],
            'location_id' => ['nullable', 'exists:locations,id'],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'scheduled_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'diagnosis' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
            'test_results' => ['nullable', 'string'],
            'final_condition' => ['nullable', 'string'],
            'parts_used' => ['nullable', 'string'],
            'spare_parts_items' => ['nullable', 'array'],
            'spare_parts_items.*.item_id' => ['required_with:spare_parts_items', 'exists:items,id'],
            'spare_parts_items.*.quantity' => ['required_with:spare_parts_items', 'numeric', 'min:0'],
            'spare_parts_items.*.warehouse_id' => ['nullable', 'exists:warehouses,id'],
        ]);

        try {
            $this->workOrderService->updateWorkOrder(
                $workOrder,
                $validated,
                $request->user(),
                $validated['correction_reason']
            );
        } catch (BusinessRuleViolation $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()->route('work-orders.show', $workOrder)
            ->with('success', "Work Order #{$workOrder->wo_number} corrected successfully with audit log.");
    }

    /**
     * Soft delete work order with mandatory reason and validation.
     */
    public function destroy(Request $request, WorkOrder $workOrder): RedirectResponse
    {
        $this->authorize('delete', $workOrder);

        $validated = $request->validate([
            'delete_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        try {
            $this->workOrderService->softDeleteWorkOrder($workOrder, $validated['delete_reason'], $request->user());
        } catch (BusinessRuleViolation $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('work-orders.index')
            ->with('success', "Work Order #{$workOrder->wo_number} soft-deleted. Audit trail preserved.");
    }

    /**
     * Restore soft-deleted work order.
     */
    public function restore(Request $request, int $id): RedirectResponse
    {
        if (! $request->user()->can('work-orders.restore') && ! $request->user()->can('work-orders.manage')) {
            abort(403, 'Only Supervisor or Admin can restore deleted work orders.');
        }

        $validated = $request->validate([
            'restore_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $restored = $this->workOrderService->restoreWorkOrder($id, $validated['restore_reason'] ?? 'Restored by supervisor', $request->user());
        } catch (BusinessRuleViolation $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('work-orders.show', $restored)
            ->with('success', "Work Order #{$restored->wo_number} restored successfully.");
    }
}
