<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShiftHandoverRequest;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\ShiftHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Services\OperatorReadinessService;
use App\Services\ShiftHandoverService;
use App\Services\ShiftResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftHandoverController extends Controller
{
    public function __construct(
        protected ShiftHandoverService $handoverService,
        protected ShiftResolverService $shiftResolver
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->only(['status', 'shift_id', 'date']);
        $handovers = $this->handoverService->getPaginated($filters);

        if ($request->expectsJson()) {
            return response()->json($handovers);
        }

        $shifts = Shift::active()->get();

        return view('handovers.index', compact('handovers', 'shifts', 'filters'));
    }

    public function create(Request $request): View
    {
        $currentShift = $this->shiftResolver->getCurrentShift();
        $followingShift = $currentShift ? $this->shiftResolver->getFollowingShift($currentShift) : null;
        $shifts = Shift::active()->get();
        $officers = ShiftOfficer::active()->with('team')->orderBy('name')->get();

        // Identity of the logged-in operator comes from the officer master, and the
        // handover target comes from the next roster slot, so nothing is retyped.
        $myOfficer = ShiftOfficer::active()->with('team')->where('user_id', $request->user()->id)->first();
        $mySchedule = $myOfficer
            ? ShiftSchedule::query()
                ->where('shift_officer_id', $myOfficer->id)
                ->whereIn('status', ['scheduled', 'active'])
                ->where('scheduled_end_time', '>=', now())
                ->orderBy('scheduled_take_time')
                ->first()
            : null;
        $nextSchedule = $mySchedule
            ? ShiftSchedule::query()
                ->with(['team', 'officer'])
                ->where('scheduled_take_time', '>', $mySchedule->scheduled_take_time)
                ->orderBy('scheduled_take_time')
                ->first()
            : null;
        $checklistItems = ShiftHandover::CHECKLIST_ITEMS;
        $openIncidents = Incident::open()->get();
        $activeReadinessIssues = app(OperatorReadinessService::class)->getActiveIssues();

        return view('handovers.create', compact(
            'currentShift', 'followingShift', 'shifts', 'officers', 'myOfficer', 'mySchedule', 'nextSchedule',
            'checklistItems', 'openIncidents', 'activeReadinessIssues'
        ));
    }

    public function store(StoreShiftHandoverRequest $request): RedirectResponse|JsonResponse
    {
        $handover = $this->handoverService->createDraft($request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Shift handover draft created.',
                'data' => $handover,
            ], 201);
        }

        return redirect()->route('handovers.show', $handover)
            ->with('status', "Handover #{$handover->handover_number} draft created.");
    }

    public function show(ShiftHandover $handover): View|JsonResponse
    {
        $handover->load(['fromShift', 'toShift', 'outgoingOperator', 'incomingOperator', 'carriedIncidents']);
        $activeReadinessIssues = app(OperatorReadinessService::class)->getActiveIssues();

        if (request()->expectsJson()) {
            return response()->json([
                'data' => $handover,
                'active_readiness_issues' => $activeReadinessIssues,
            ]);
        }

        return view('handovers.show', compact('handover', 'activeReadinessIssues'));
    }

    public function submit(Request $request, ShiftHandover $handover): RedirectResponse|JsonResponse
    {
        $this->authorize('shift-handovers.submit');

        $submitted = $this->handoverService->submit($handover, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Handover submitted successfully. Open incidents have been captured in the snapshot.',
                'data' => $submitted,
            ]);
        }

        return back()->with('status', 'Handover submitted successfully. Awaiting incoming operator acceptance.');
    }

    public function accept(Request $request, ShiftHandover $handover): RedirectResponse|JsonResponse
    {
        $this->authorize('shift-handovers.accept');

        $notes = $request->input('notes');
        $accepted = $this->handoverService->accept($handover, $request->user(), $notes);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Shift handover accepted and verified.',
                'data' => $accepted,
            ]);
        }

        return back()->with('status', 'Shift handover accepted and verified.');
    }

    public function reject(Request $request, ShiftHandover $handover): RedirectResponse|JsonResponse
    {
        $this->authorize('shift-handovers.accept');

        $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $rejected = $this->handoverService->reject($handover, $request->user(), $request->input('reason'));

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Shift handover rejected with remarks.',
                'data' => $rejected,
            ]);
        }

        return back()->with('status', 'Shift handover rejected with remarks.');
    }
}
