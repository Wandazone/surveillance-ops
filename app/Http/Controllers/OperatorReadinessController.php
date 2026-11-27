<?php

namespace App\Http\Controllers;

use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Http\Requests\StoreReadinessCheckRequest;
use App\Models\Location;
use App\Models\OperatorReadinessCheck;
use App\Models\OperatorReadinessItem;
use App\Models\Shift;
use App\Services\OperatorReadinessService;
use App\Services\ShiftResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorReadinessController extends Controller
{
    public function __construct(
        protected OperatorReadinessService $readinessService,
        protected ShiftResolverService $shiftResolver
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('readiness-checks.view');

        $filters = $request->only(['shift_id', 'date', 'status']);
        $checks = $this->readinessService->getPaginated($filters);
        $shifts = Shift::active()->get();
        $dashboardSummary = $this->readinessService->getDashboardSummary();
        $activeIssues = $this->readinessService->getActiveIssues();

        if ($request->expectsJson()) {
            return response()->json([
                'checks' => $checks,
                'dashboard_summary' => $dashboardSummary,
                'active_issues' => $activeIssues,
            ]);
        }

        return view('readiness.index', compact('checks', 'shifts', 'filters', 'dashboardSummary', 'activeIssues'));
    }

    public function create(): View
    {
        $this->authorize('readiness-checks.create');

        $currentShift = $this->shiftResolver->getCurrentShift();
        $shifts = Shift::active()->get();
        $locations = Location::where('is_active', true)->get();
        $items = ReadinessCheckItem::cases();
        $statuses = ReadinessItemStatus::cases();

        return view('readiness.create', compact('currentShift', 'shifts', 'locations', 'items', 'statuses'));
    }

    public function store(StoreReadinessCheckRequest $request): RedirectResponse|JsonResponse
    {
        $check = $this->readinessService->recordCheck($request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Readiness Check #{$check->check_number} recorded successfully.",
                'data' => $check,
            ], 201);
        }

        return redirect()->route('readiness-checks.show', $check)
            ->with('status', "Shift Readiness Check #{$check->check_number} recorded. Technician tickets have been updated/dispatched.");
    }

    public function show(OperatorReadinessCheck $check): View|JsonResponse
    {
        $this->authorize('readiness-checks.view');

        $check->load(['shift', 'operator', 'location', 'items.workOrder.assignee', 'items.verifier', 'items.incident']);

        if (request()->expectsJson()) {
            return response()->json(['data' => $check]);
        }

        return view('readiness.show', compact('check'));
    }

    public function verify(Request $request, OperatorReadinessItem $item): RedirectResponse|JsonResponse
    {
        $this->authorize('readiness-checks.verify');

        $notes = $request->input('verification_notes');

        try {
            $updated = $this->readinessService->verifyItemReady($item, $request->user(), $notes);
        } catch (BusinessRuleViolation $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => ['code' => 'business_rule_violation', 'message' => $e->getMessage()],
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage())->withErrors(['verification' => $e->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Equipment {$item->item_key->label()} has been verified ready.",
                'data' => $updated,
            ]);
        }

        return back()->with('status', "Equipment {$item->item_key->label()} verified ready for operation.");
    }
}
