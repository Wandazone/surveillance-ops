<?php

namespace App\Http\Controllers;

use App\Enums\FootageRequestStatus;
use App\Models\FootageRequest;
use App\Models\Location;
use App\Models\User;
use App\Services\FootageRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class FootageRequestController extends Controller
{
    public function __construct(
        protected FootageRequestService $footageRequestService
    ) {}

    /**
     * Display a listing of Footage Requests.
     */
    public function index(Request $request): View
    {
        $query = FootageRequest::with(['requester', 'assignedEngineer', 'approver'])
            ->latest();

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhere('requester_name', 'like', "%{$search}%")
                    ->orWhere('incident_location', 'like', "%{$search}%")
                    ->orWhere('camera_id', 'like', "%{$search}%")
                    ->orWhere('purpose', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($requesterType = $request->input('requester_type')) {
            $query->where('requester_type', $requesterType);
        }

        if ($request->boolean('overdue')) {
            $query->whereNotIn('status', [
                FootageRequestStatus::DELIVERED->value,
                FootageRequestStatus::COMPLETED->value,
                FootageRequestStatus::REJECTED->value,
            ])->whereNotNull('sla_due_at')->where('sla_due_at', '<', Carbon::now());
        }

        $footageRequests = $query->paginate(15)->withQueryString();

        $summary = [
            'total' => FootageRequest::count(),
            'pending_approval' => FootageRequest::whereIn('status', [
                FootageRequestStatus::SUBMITTED->value,
                FootageRequestStatus::VERIFICATION->value,
                FootageRequestStatus::APPROVAL->value,
            ])->count(),
            'processing' => FootageRequest::whereIn('status', [
                FootageRequestStatus::PROCESSING->value,
                FootageRequestStatus::READY_FOR_REVIEW->value,
            ])->count(),
            'completed' => FootageRequest::whereIn('status', [
                FootageRequestStatus::DELIVERED->value,
                FootageRequestStatus::COMPLETED->value,
            ])->count(),
            'overdue' => FootageRequest::whereNotIn('status', [
                FootageRequestStatus::DELIVERED->value,
                FootageRequestStatus::COMPLETED->value,
                FootageRequestStatus::REJECTED->value,
            ])->whereNotNull('sla_due_at')->where('sla_due_at', '<', Carbon::now())->count(),
        ];

        return view('footage-requests.index', compact('footageRequests', 'summary'));
    }

    /**
     * Show the form for creating a new Footage Request.
     */
    public function create(): View
    {
        $locations = Location::orderBy('name')->get();
        $engineers = User::role(['SRV Engineer', 'Surveillance Engineer', 'Supervisor'])->orderBy('name')->get();

        return view('footage-requests.create', compact('locations', 'engineers'));
    }

    /**
     * Store a newly created Footage Request.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'requester_type' => ['required', 'in:internal,external'],
            'requester_name' => ['required', 'string', 'max:150'],
            'employee_id' => ['nullable', 'string', 'max:80'],
            'company_organization' => ['nullable', 'string', 'max:150'],
            'department' => ['nullable', 'string', 'max:120'],
            'contact_number' => ['required', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:150'],
            'incident_at' => ['required', 'date'],
            'incident_location' => ['required', 'string', 'max:180'],
            'camera_location' => ['nullable', 'string', 'max:180'],
            'camera_id' => ['nullable', 'string', 'max:100'],
            'footage_start_at' => ['required', 'date'],
            'footage_end_at' => ['required', 'date', 'after_or_equal:footage_start_at'],
            'purpose' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'assigned_engineer_id' => ['nullable', 'exists:users,id'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $footageRequest = $this->footageRequestService->createRequest(
            $validated,
            $request->user(),
            $request
        );

        return redirect()
            ->route('footage-requests.show', $footageRequest)
            ->with('success', "Footage Request {$footageRequest->request_number} submitted successfully.");
    }

    /**
     * Display the specified Footage Request.
     */
    public function show(FootageRequest $footageRequest): View
    {
        $footageRequest->load(['requester', 'verifier', 'approver', 'assignedEngineer', 'deliverer', 'events.actor']);
        $engineers = User::role(['SRV Engineer', 'Surveillance Engineer', 'Supervisor'])->orderBy('name')->get();

        return view('footage-requests.show', compact('footageRequest', 'engineers'));
    }

    /**
     * Transition a Footage Request along the controlled workflow.
     */
    public function transition(Request $request, FootageRequest $footageRequest): RedirectResponse
    {
        $validated = $request->validate([
            'target_status' => ['required', 'string'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
            'assigned_engineer_id' => ['nullable', 'exists:users,id'],
            'footage_storage_location' => ['nullable', 'string', 'max:255'],
            'processing_notes' => ['nullable', 'string', 'max:4000'],
            'delivery_method' => ['nullable', 'string', 'max:100'],
            'evidence_photos' => ['nullable', 'array'],
            'evidence_photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $targetStatus = FootageRequestStatus::from($validated['target_status']);
        $user = $request->user();

        // Enforce permission per stage
        $authorized = match ($targetStatus) {
            FootageRequestStatus::VERIFICATION => $user->can('footage-requests.verify'),
            FootageRequestStatus::APPROVAL => $user->can('footage-requests.verify') || $user->can('footage-requests.approve'),
            FootageRequestStatus::PROCESSING => $user->can('footage-requests.approve') || $user->can('footage-requests.process'),
            FootageRequestStatus::READY_FOR_REVIEW => $user->can('footage-requests.process'),
            FootageRequestStatus::DELIVERED => $user->can('footage-requests.deliver'),
            FootageRequestStatus::COMPLETED => $user->can('footage-requests.deliver') || $user->can('footage-requests.process'),
            FootageRequestStatus::REJECTED => $user->can('footage-requests.approve') || $user->can('footage-requests.verify'),
            default => false,
        };

        if (! $authorized) {
            abort(403, 'You do not have permission to perform this footage request workflow transition.');
        }

        $this->footageRequestService->transitionStatus(
            $footageRequest,
            $targetStatus,
            $user,
            $validated,
            $request
        );

        return redirect()
            ->route('footage-requests.show', $footageRequest)
            ->with('success', "Footage Request updated to {$targetStatus->label()}.");
    }

    /**
     * Assign or update the Surveillance Engineer on a Footage Request.
     */
    public function assignEngineer(Request $request, FootageRequest $footageRequest): RedirectResponse
    {
        if (! $request->user()->can('footage-requests.process') && ! $request->user()->can('footage-requests.approve')) {
            abort(403, 'Unauthorized to assign a Surveillance Engineer.');
        }

        $validated = $request->validate([
            'assigned_engineer_id' => ['required', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->footageRequestService->assignEngineer(
            $footageRequest,
            (int) $validated['assigned_engineer_id'],
            $request->user(),
            $validated['notes'] ?? null,
            $request
        );

        return redirect()
            ->route('footage-requests.show', $footageRequest)
            ->with('success', 'Surveillance Engineer assigned successfully.');
    }

    /**
     * Controlled Footage Release / Download endpoint.
     * Restricts access unless approved and records an immutable audit event.
     */
    public function downloadFootage(Request $request, FootageRequest $footageRequest): Response
    {
        if (! $request->user()->can('footage-requests.download') && ! $request->user()->can('footage-requests.deliver')) {
            abort(403, 'You are not authorized to access or download footage.');
        }

        $event = $this->footageRequestService->recordAccessOrDownload(
            $footageRequest,
            $request->user(),
            'footage_downloaded',
            'Controlled footage package accessed/downloaded.',
            $request
        );

        $manifest = implode("\n", [
            '===================================================================',
            'SRV-OPS CONTROLLED CCTV FOOTAGE RELEASE MANIFEST',
            '===================================================================',
            'Request ID         : '.$footageRequest->request_number,
            'Requester          : '.$footageRequest->requester_name.' ('.strtoupper($footageRequest->requester_type).')',
            'Department/Org     : '.($footageRequest->department ?: $footageRequest->company_organization ?: '-'),
            'Incident Location  : '.$footageRequest->incident_location,
            'Camera ID/Location : '.($footageRequest->camera_id ?: '-').' / '.($footageRequest->camera_location ?: '-'),
            'Footage Range      : '.$footageRequest->footage_start_at?->format('Y-m-d H:i:s').' to '.$footageRequest->footage_end_at?->format('Y-m-d H:i:s'),
            'Approval Status    : '.strtoupper($footageRequest->approval_status),
            'Approved By        : '.($footageRequest->approver?->name ?: 'Authorized Approver').' at '.$footageRequest->approved_at?->format('Y-m-d H:i:s'),
            'Storage Location   : '.($footageRequest->footage_storage_location ?: '-'),
            'Delivery Method    : '.($footageRequest->delivery_method ?: '-'),
            'Accessed By        : '.$request->user()->name.' (User ID #'.$request->user()->id.')',
            'Access Audit ID    : #'.$event->id.' at '.$event->created_at?->format('Y-m-d H:i:s'),
            '===================================================================',
            'CONFIDENTIAL: Unauthorized redistribution is strictly prohibited.',
        ]);

        $filename = $footageRequest->request_number.'-release-manifest.txt';

        return response($manifest, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
