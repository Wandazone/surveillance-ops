<?php

namespace App\Http\Controllers;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Http\Requests\StoreIncidentRequest;
use App\Http\Requests\StoreStakeholderRequest;
use App\Http\Requests\UpdateIncidentStatusRequest;
use App\Http\Requests\UpdateStakeholderRequest;
use App\Models\Incident;
use App\Models\IncidentStakeholder;
use App\Models\Location;
use App\Models\Shift;
use App\Services\EvidencePhotoService;
use App\Services\IncidentEvidenceService;
use App\Services\IncidentReportingService;
use App\Services\IncidentService;
use App\Services\ShiftResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function __construct(
        protected IncidentService $incidentService,
        protected ShiftResolverService $shiftResolver,
        protected IncidentReportingService $reportingService,
        protected EvidencePhotoService $evidencePhotoService,
        protected IncidentEvidenceService $incidentEvidenceService
    ) {}

    /**
     * Display Incident Dashboard & Summary metrics.
     */
    public function summary(Request $request): View
    {
        $this->authorize('incidents.view');

        $now = Carbon::now();
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))
            : $now->copy()->subDays(30);
        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))
            : $now;

        $locationId = $request->filled('location_id') ? (int) $request->input('location_id') : null;

        $metrics = $this->reportingService->getMetrics($startDate, $endDate, $locationId);

        $recentIncidents = Incident::with(['shift', 'location', 'reporter', 'workOrder'])
            ->latest('occurred_at')
            ->take(8)
            ->get();

        $activeIncidents = Incident::with(['shift', 'location', 'reporter'])
            ->whereIn('status', [IncidentStatus::OPEN, IncidentStatus::INVESTIGATING])
            ->latest('occurred_at')
            ->get();

        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('incidents.summary', compact('metrics', 'recentIncidents', 'activeIncidents', 'locations', 'startDate', 'endDate', 'locationId'));
    }

    public function index(Request $request): View|JsonResponse
    {
        $filters = $request->only(['status', 'incident_type', 'severity', 'shift_id', 'location_id', 'search']);
        $incidents = $this->incidentService->getPaginated($filters);

        if ($request->expectsJson()) {
            return response()->json($incidents);
        }

        $shifts = Shift::active()->get();
        $locations = Location::where('is_active', true)->get();

        return view('incidents.index', compact('incidents', 'shifts', 'locations', 'filters'));
    }

    public function create(): View
    {
        $shifts = Shift::active()->get();
        $locations = Location::where('is_active', true)->get();
        $currentShift = $this->shiftResolver->getCurrentShift();
        $types = IncidentType::activeCases();
        $groupedTypes = IncidentType::groupedOptions();
        $typeMetaMap = IncidentType::frontendMetaMap();
        $severities = IncidentSeverity::cases();

        return view('incidents.create', compact('shifts', 'locations', 'currentShift', 'types', 'groupedTypes', 'typeMetaMap', 'severities'));
    }

    public function store(StoreIncidentRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'evidence',
            'incidents',
            'create',
            [],
            false
        );
        $data['evidence_photos'] = $resolvedPhotos['all'];

        $incident = $this->incidentService->createIncident($data, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Incident recorded successfully.',
                'data' => $incident,
            ], 201);
        }

        return redirect()->route('incidents.show', $incident)
            ->with('status', "Incident #{$incident->incident_number} recorded successfully.");
    }

    public function show(Incident $incident): View|JsonResponse
    {
        $incident->load([
            'shift',
            'location',
            'reporter',
            'workOrder.assignee',
            'technicianTicket.assignee',
            'events.actor',
            'stakeholders.updater',
            'stakeholders.updates.actor',
            'supervisorVerifier',
            'evidences.uploader',
            'evidences.chronologies',
            'evidences.tags.creator',
            'chronologies.evidence',
            'chronologies.creator',
        ]);

        if (request()->expectsJson()) {
            return response()->json(['data' => $incident]);
        }

        $nasRootLabel = $this->incidentEvidenceService->configuredRootLabel();
        $emailSummary = $this->reportingService->buildEmailSummary($incident);

        return view('incidents.show', compact('incident', 'nasRootLabel', 'emailSummary'));
    }

    public function updateStatus(UpdateIncidentStatusRequest $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $target = IncidentStatus::from($request->validated('status'));
        $notes = $request->input('resolution_notes') ?: $request->validated('notes');

        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'status_evidence',
            'incidents',
            $target === IncidentStatus::CLOSED ? 'closure' : 'status_update',
            [],
            false
        );

        $updated = $this->incidentService->transitionStatus(
            $incident,
            $target,
            $request->user(),
            $notes,
            $resolvedPhotos['all']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Incident status updated to {$target->label()}.",
                'data' => $updated,
            ]);
        }

        return back()->with('status', "Incident status updated to {$target->label()}.");
    }

    public function updateStakeholder(UpdateStakeholderRequest $request, Incident $incident, IncidentStakeholder $stakeholder): RedirectResponse|JsonResponse
    {
        $this->authorize('incidents.update');

        $data = $request->validated();
        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'stakeholder_evidence',
            'incidents',
            'stakeholder',
            is_array($stakeholder->evidence_photos) ? $stakeholder->evidence_photos : [],
            true
        );
        $data['evidence_photos'] = $resolvedPhotos['all'];
        $data['added_evidence_photos'] = $resolvedPhotos['added'];

        $updated = $this->incidentService->updateStakeholder($stakeholder, $data, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Stakeholder {$stakeholder->department} updated successfully.",
                'data' => $updated,
            ]);
        }

        return back()->with('status', "Stakeholder {$stakeholder->department} updated to {$updated->status->label()}.");
    }

    public function addStakeholder(StoreStakeholderRequest $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $this->authorize('incidents.update');

        $data = $request->validated();
        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'add_stakeholder_evidence',
            'incidents',
            'stakeholder',
            [],
            false
        );
        $data['evidence_photos'] = $resolvedPhotos['all'];

        $stakeholder = $this->incidentService->addStakeholder($incident, $data, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Stakeholder {$stakeholder->department} added successfully.",
                'data' => $stakeholder,
            ], 201);
        }

        return back()->with('status', "Stakeholder {$stakeholder->department} added to incident roster.");
    }

    public function verify(Request $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user->hasRole(['Supervisor', 'SRV Engineer', 'Admin', 'Administrator'])) {
            abort(403, 'Unauthorized to verify surveillance incident.');
        }

        $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'verify_evidence_items_json' => ['nullable', 'string'],
            'verify_evidence_photos' => ['nullable', 'array'],
            'verify_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $user,
            'verify_evidence',
            'incidents',
            'verify',
            [],
            false
        );

        $notes = $request->input('notes');
        $verified = $this->incidentService->verifyIncident($incident, $user, $notes, $resolvedPhotos['all']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Incident verified successfully by Supervisor.',
                'data' => $verified,
            ]);
        }

        return back()->with('status', 'Incident follow-ups verified by Supervisor.');
    }

    public function updateFootage(Request $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $this->authorize('incidents.update');

        $validated = $request->validate([
            'footage_availability' => ['nullable', 'string'],
            'footage_storage_location' => ['nullable', 'string', 'max:255'],
            'footage_reference' => ['nullable', 'string', 'max:255'],
            'footage_time_range' => ['nullable', 'string', 'max:255'],
            'footage_evidence_items_json' => ['nullable', 'string'],
            'footage_evidence_photos' => ['nullable', 'array'],
            'footage_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'footage_evidence_captions' => ['nullable', 'array'],
            'footage_evidence_captions.*' => ['nullable', 'string', 'max:255'],
        ]);

        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'footage_evidence',
            'incidents',
            'footage',
            $incident->normalizedEvidencePhotos(),
            true
        );
        $validated['evidence_photos'] = $resolvedPhotos['all'];
        $validated['added_evidence_photos'] = $resolvedPhotos['added'];

        $updated = $this->incidentService->updateFootageReference($incident, $validated, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'CCTV Footage reference updated successfully.',
                'data' => $updated,
            ]);
        }

        return back()->with('status', 'CCTV Footage reference updated.');
    }

    public function escalate(Request $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $this->authorize('incidents.escalate-to-cm');

        $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'escalate_evidence_items_json' => ['nullable', 'string'],
            'escalate_evidence_photos' => ['nullable', 'array'],
            'escalate_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $resolvedPhotos = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'escalate_evidence',
            'incidents',
            'escalate',
            [],
            false
        );

        $notes = $request->input('notes');
        $workOrder = $this->incidentService->escalateToWorkOrder($incident, $request->user(), $notes, $resolvedPhotos['all']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Incident #{$incident->incident_number} escalated to Work Order #{$workOrder->wo_number}.",
                'data' => $workOrder,
            ], 201);
        }

        return redirect()->route('incidents.show', $incident)
            ->with('status', "Incident escalated to CM Work Order #{$workOrder->wo_number}.");
    }
}
