<?php

namespace App\Http\Controllers;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Services\WorkOrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class KanbanController extends Controller
{
    public function __construct(
        protected WorkOrderService $workOrderService
    ) {}

    /**
     * Display the Kanban work order board view or JSON representation.
     */
    public function index(Request $request): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return $this->data();
        }

        $columns = $this->workOrderService->getKanbanData();

        return view('kanban', compact('columns'));
    }

    /**
     * Return JSON data for the Kanban work order columns and lifecycle states.
     */
    public function data(): JsonResponse
    {
        $columns = $this->workOrderService->getKanbanData();

        return response()->json([
            'data' => [
                'columns' => $columns,
            ],
        ]);
    }

    /**
     * Transition a work order to a target Kanban lifecycle state.
     */
    public function transition(Request $request, WorkOrder $workOrder): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', new Enum(WorkOrderStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $target = WorkOrderStatus::from($validated['status']);
        $notes = $validated['notes'] ?? null;

        $updated = $this->workOrderService->transitionStatus($workOrder, $target, $request->user(), $notes);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Work order transitioned to {$target->label()}.",
                'data' => $updated,
            ]);
        }

        return back()->with('status', "Work order #{$workOrder->wo_number} transitioned to {$target->label()}.");
    }
}
