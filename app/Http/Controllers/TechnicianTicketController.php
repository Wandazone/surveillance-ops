<?php

namespace App\Http\Controllers;

use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Exceptions\BusinessRuleViolation;
use App\Models\Asset;
use App\Models\Item;
use App\Models\Location;
use App\Models\TechnicianTicket;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\EvidencePhotoService;
use App\Services\TechnicianTicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TechnicianTicketController extends Controller
{
    public function __construct(
        protected TechnicianTicketService $ticketService,
        protected EvidencePhotoService $evidencePhotoService
    ) {}

    /**
     * Display ticket listing with role-based contextual queues and statistics.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorize('technician-tickets.view');

        $filters = $request->only([
            'status',
            'priority',
            'category',
            'source_type',
            'location_id',
            'asset_id',
            'assigned_to',
            'search',
            'queue',
            'deleted_only',
        ]);

        $user = $request->user();

        // If user is Operator CCTV and no specific queue requested, show my reported tickets by default
        if ($user->hasRole('Operator CCTV') && empty($filters['queue']) && ! $request->has('all') && empty($filters['status'])) {
            $filters['queue'] = 'my_reported';
        }

        // If user is Technician and no specific queue requested, default to CM work queue
        if ($user->hasRole('Technician') && empty($filters['queue']) && ! $request->has('all') && empty($filters['status'])) {
            $filters['queue'] = 'open_queue';
        }

        $tickets = $this->ticketService->getPaginated($filters, 15, $user);
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $technicians = User::role(['Technician', 'SRV Engineer'])->orderBy('name')->get();
        $statistics = $this->ticketService->getStatistics();

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $tickets,
                'statistics' => $statistics,
            ]);
        }

        return view('technician-tickets.index', compact('tickets', 'locations', 'technicians', 'filters', 'statistics'));
    }

    /**
     * Show form to create a new ticket from operator finding/complaint.
     */
    public function create(Request $request): View
    {
        $this->authorize('technician-tickets.create');

        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $zones = TechnicianTicket::ZONES;
        $priorities = TechnicianTicketPriority::cases();
        $selectedAssetId = $request->query('asset_id');
        $selectedIncidentId = $request->query('incident_id');

        $categories = [
            'camera' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'nvr_dvr' => 'NVR / DVR Malfunction',
            'monitor' => 'Monitor / Display Issue',
            'network' => 'Network / Switch / Connectivity Issue',
            'server_storage' => 'Server / Storage / System Malfunction',
            'hardware' => 'Hardware / Power / Adapter Malfunction',
            'software' => 'Software / Application Issue',
            'other' => 'Other Technical Defect',
        ];

        return view('technician-tickets.create', compact('locations', 'assets', 'zones', 'priorities', 'categories', 'selectedAssetId', 'selectedIncidentId'));
    }

    /**
     * Store newly created operator complaint ticket.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->authorize('technician-tickets.create');

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'priority' => ['required', Rule::enum(TechnicianTicketPriority::class)],
            'description' => ['required', 'string'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'zone' => ['nullable', 'string', Rule::in(TechnicianTicket::ZONES)],
            'subzone' => ['nullable', 'string', 'max:150'],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'incident_id' => ['nullable', 'exists:incidents,id'],
            'impact' => ['nullable', 'string', 'in:low,medium,high,critical'],
            'operational_notes' => ['nullable', 'string'],
            'evidence_before_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_before_photos' => ['nullable', 'array'],
            'evidence_before_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_before_captions' => ['nullable', 'array'],
            'evidence_before_captions.*' => ['nullable', 'string', 'max:255'],
            'evidence_before_items_json' => ['nullable', 'string'],
            'evidence_url' => ['nullable', 'string', 'max:255'],
            'evidence_before_url' => ['nullable', 'string', 'max:255'],
        ]);

        $resolved = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'evidence_before',
            'tickets',
            'before',
            [],
            false,
            'evidence_before_photo'
        );

        $validated['evidence_photos'] = $resolved['all'];
        if (empty($validated['evidence_before_url']) && ! empty($resolved['all'][0]['url'])) {
            $validated['evidence_before_url'] = $resolved['all'][0]['url'];
        }

        $ticket = $this->ticketService->createTicket($validated, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$ticket->ticket_number} successfully registered.",
                'data' => $ticket,
            ], 201);
        }

        return redirect()->route('technician-tickets.index', ['queue' => 'my_reported'])
            ->with('success', "CM Ticket #{$ticket->ticket_number} created and dispatched to the maintenance queue.");
    }

    /**
     * Display ticket details, audit trail, and role action controls.
     */
    public function show(TechnicianTicket $technicianTicket): View|JsonResponse
    {
        $this->authorize('technician-tickets.view');

        $ticket = $technicianTicket->load([
            'reporter',
            'assignee',
            'asset',
            'location',
            'incident',
            'readinessCheck',
            'readinessItem',
            'workOrder',
            'events.actor',
            'closer',
            'pendingUser',
            'reopener',
            'deleter',
        ]);

        $pendingReasons = TicketPendingReason::cases();
        $technicians = User::role(['Technician', 'SRV Engineer'])->orderBy('name')->get();
        $items = Item::with('variants')->orderBy('name')->get();
        $warehouses = Warehouse::orderBy('name')->get();

        if (request()->expectsJson()) {
            return response()->json(['data' => $ticket]);
        }

        return view('technician-tickets.show', compact('ticket', 'pendingReasons', 'technicians', 'items', 'warehouses'));
    }

    /**
     * Technician starts work on ticket (OPEN -> IN_PROGRESS).
     */
    public function start(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('technician-tickets.execute');

        try {
            $updated = $this->ticketService->startWork($technicianTicket, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Work started on Ticket #{$updated->ticket_number}.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', "Ticket status updated to IN PROGRESS. Work started by {$request->user()->name}.");
    }

    /**
     * Technician marks ticket as PENDING with required reason.
     */
    public function markPending(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('technician-tickets.execute');

        $validated = $request->validate([
            'pending_reason' => ['required', 'string'],
            'pending_description' => [
                Rule::requiredIf(fn () => $request->input('pending_reason') === TicketPendingReason::OTHER->value),
                'nullable',
                'string',
            ],
            'required_follow_up_action' => ['nullable', 'string'],
            'expected_follow_up_date' => ['nullable', 'date'],
            'pending_evidence_photos' => ['nullable', 'array'],
            'pending_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pending_evidence_captions' => ['nullable', 'array'],
            'pending_evidence_captions.*' => ['nullable', 'string', 'max:255'],
            'pending_evidence_items_json' => ['nullable', 'string'],
        ]);

        $resolved = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'pending_evidence',
            'tickets',
            'pending',
            [],
            false
        );
        $validated['added_evidence_photos'] = $resolved['added'] ?: $resolved['all'];

        try {
            $updated = $this->ticketService->markPending($technicianTicket, $validated, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$updated->ticket_number} marked as PENDING.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('warning', "Ticket marked as PENDING ({$updated->pending_reason?->value}).");
    }

    /**
     * Technician resumes work on pending ticket (PENDING -> IN_PROGRESS).
     */
    public function resume(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('technician-tickets.execute');

        $notes = $request->input('notes');

        try {
            $updated = $this->ticketService->resumeWork($technicianTicket, $request->user(), $notes);
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Work resumed on Ticket #{$updated->ticket_number}.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', 'Obstacle resolved. Ticket resumed to IN PROGRESS.');
    }

    /**
     * Technician updates technical inspection details, root cause, and progress.
     */
    public function updateTechnical(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('technician-tickets.execute');

        $validated = $request->validate([
            'diagnosis' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
            'evidence_before_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_photos' => ['nullable', 'array'],
            'evidence_after_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_captions' => ['nullable', 'array'],
            'evidence_after_captions.*' => ['nullable', 'string', 'max:255'],
            'evidence_after_items_json' => ['nullable', 'string'],
            'evidence_before_url' => ['nullable', 'string', 'max:255'],
            'evidence_after_url' => ['nullable', 'string', 'max:255'],
            'spare_parts_used' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('evidence_before_photo')) {
            $item = $this->evidencePhotoService->storeUploadedFile(
                $request->file('evidence_before_photo'),
                $request->user(),
                'tickets',
                'before'
            );
            $validated['evidence_before_url'] = $item['url'];
        }

        $resolvedAfter = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'evidence_after',
            'tickets',
            'inspection',
            $technicianTicket->normalizedEvidencePhotos('after'),
            true,
            'evidence_after_photo'
        );

        $beforePhotos = $technicianTicket->normalizedEvidencePhotos('before');
        $validated['evidence_photos'] = array_values(array_merge($beforePhotos, $resolvedAfter['all']));
        $validated['added_evidence_photos'] = $resolvedAfter['added'];

        if (! empty($resolvedAfter['added'])) {
            $lastAdded = end($resolvedAfter['added']);
            $validated['evidence_after_url'] = $lastAdded['url'] ?? ($validated['evidence_after_url'] ?? null);
        } elseif ($request->filled('evidence_after_items_json')) {
            $lastAfter = ! empty($resolvedAfter['all']) ? end($resolvedAfter['all']) : null;
            $validated['evidence_after_url'] = $lastAfter['url'] ?? null;
        }

        try {
            $updated = $this->ticketService->updateTechnicalDetails($technicianTicket, $validated, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Technical details updated successfully.',
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', 'Technical progress and diagnosis updated.');
    }

    /**
     * Technician closes ticket upon completion with mandatory diagnosis & resolution.
     */
    public function close(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        if ($request->user()->hasRole('Operator CCTV') || ! $request->user()->can('technician-tickets.close')) {
            abort(403, 'Operator CCTV is strictly prohibited from closing technician maintenance tickets.');
        }

        $validated = $request->validate([
            'diagnosis' => ['required', 'string'],
            'action_taken' => ['required', 'string'],
            'resolution_notes' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'evidence_after_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'close_evidence_photos' => ['nullable', 'array'],
            'close_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'close_evidence_captions' => ['nullable', 'array'],
            'close_evidence_captions.*' => ['nullable', 'string', 'max:255'],
            'close_evidence_items_json' => ['nullable', 'string'],
            'evidence_after_photos' => ['nullable', 'array'],
            'evidence_after_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_captions' => ['nullable', 'array'],
            'evidence_after_captions.*' => ['nullable', 'string', 'max:255'],
            'evidence_after_items_json' => ['nullable', 'string'],
            'evidence_after_url' => ['nullable', 'string', 'max:255'],
            'spare_parts_used' => ['nullable'],
            'spare_parts_text' => ['nullable', 'string'],
            'spare_parts_items' => ['nullable', 'array'],
            'spare_parts_items.*.item_id' => ['nullable', 'integer'],
            'spare_parts_items.*.name' => ['nullable', 'string'],
            'spare_parts_items.*.quantity' => ['nullable', 'numeric'],
            'spare_parts_items.*.unit' => ['nullable', 'string'],
            'spare_parts_items.*.warehouse_id' => ['nullable', 'integer'],
            'recommendations' => ['nullable', 'string'],
        ]);

        $prefix = ($request->filled('close_evidence_items_json') || $request->hasFile('close_evidence_photos'))
            ? 'close_evidence'
            : 'evidence_after';

        $resolvedClose = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            $prefix,
            'tickets',
            'closure',
            $technicianTicket->normalizedEvidencePhotos('after'),
            true,
            'evidence_after_photo'
        );

        $beforePhotos = $technicianTicket->normalizedEvidencePhotos('before');
        $validated['evidence_photos'] = array_values(array_merge($beforePhotos, $resolvedClose['all']));
        $validated['added_evidence_photos'] = $resolvedClose['added'];

        if (! empty($resolvedClose['added'])) {
            $lastAdded = end($resolvedClose['added']);
            $validated['evidence_after_url'] = $lastAdded['url'] ?? ($validated['evidence_after_url'] ?? null);
        } elseif ($request->filled("{$prefix}_items_json")) {
            $lastAfter = ! empty($resolvedClose['all']) ? end($resolvedClose['all']) : null;
            $validated['evidence_after_url'] = $lastAfter['url'] ?? null;
        }

        if (! empty($validated['spare_parts_text']) && empty($validated['spare_parts_used'])) {
            $validated['spare_parts_used'] = array_map('trim', explode(',', $validated['spare_parts_text']));
        }

        try {
            $updated = $this->ticketService->closeTicket($technicianTicket, $validated, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$updated->ticket_number} successfully closed.",
                'data' => $updated,
            ]);
        }

        $message = $updated->status === TechnicianTicketStatus::CLOSED
            ? "Ticket #{$updated->ticket_number} verified and officially CLOSED."
            : "Ticket #{$updated->ticket_number} submitted for Surveillance Engineer verification.";

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', $message);
    }

    /**
     * Surveillance Engineer / Supervisor verifies resolved ticket and closes it.
     */
    public function verify(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $notes = $request->input('verification_notes');

        try {
            $updated = $this->ticketService->verifyTicket($technicianTicket, $notes, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$updated->ticket_number} verified and closed.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', "Ticket #{$updated->ticket_number} berhasil diverifikasi dan ditutup resmi oleh Surveillance Engineer.");
    }

    /**
     * Surveillance Engineer requests revision from technician.
     */
    public function requestRevision(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $request->validate([
            'revision_reason' => ['required', 'string'],
        ]);

        $reason = $request->input('revision_reason');

        try {
            $updated = $this->ticketService->requestRevision($technicianTicket, $reason, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$updated->ticket_number} returned for revision.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('warning', "Ticket #{$updated->ticket_number} dikembalikan ke teknisi untuk perbaikan revisi.");
    }

    /**
     * Surveillance Engineer reopens a closed ticket with mandatory reason.
     */
    public function reopen(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        if (! $request->user()->can('technician-tickets.reopen') && ! $request->user()->can('technician-tickets.manage')) {
            abort(403, 'Only Surveillance Engineer is authorized to reopen closed tickets.');
        }

        $validated = $request->validate([
            'reopen_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'reopen_evidence_photos' => ['nullable', 'array'],
            'reopen_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'reopen_evidence_captions' => ['nullable', 'array'],
            'reopen_evidence_captions.*' => ['nullable', 'string', 'max:255'],
            'reopen_evidence_items_json' => ['nullable', 'string'],
        ]);

        $resolvedReopen = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'reopen_evidence',
            'tickets',
            'reopen',
            [],
            false
        );

        try {
            $updated = $this->ticketService->reopenTicket(
                $technicianTicket,
                $validated['reopen_reason'],
                $request->user(),
                $resolvedReopen['added'] ?: $resolvedReopen['all']
            );
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket #{$updated->ticket_number} has been reopened.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('info', "Ticket #{$updated->ticket_number} reopened. Technician queue notified.");
    }

    /**
     * Surveillance Engineer assigns or reassigns technician.
     */
    public function assign(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        if (! $request->user()->can('technician-tickets.assign') && ! $request->user()->can('technician-tickets.manage')) {
            abort(403, 'Unauthorized to assign tickets.');
        }

        $validated = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $technician = User::findOrFail($validated['assigned_to']);

        try {
            $updated = $this->ticketService->assignTechnician($technicianTicket, $technician, $request->user(), $validated['notes'] ?? null);
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket assigned to {$technician->name}.",
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', "Assigned to {$technician->name}.");
    }

    /**
     * Show edit form for CM Ticket correction.
     */
    public function edit(TechnicianTicket $technicianTicket): View
    {
        $this->authorize('update', $technicianTicket);

        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();
        $zones = TechnicianTicket::ZONES;
        $priorities = TechnicianTicketPriority::cases();
        $statuses = TechnicianTicketStatus::cases();
        $technicians = User::role(['Technician', 'SRV Engineer', 'Supervisor'])->orderBy('name')->get();
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $warehouses = Warehouse::where('is_active', true)->orderBy('name')->get();

        $categories = [
            'camera' => 'Camera (Offline / Blur / Black screen / Abnormal image)',
            'nvr_dvr' => 'NVR / DVR Malfunction',
            'monitor' => 'Monitor / Display Issue',
            'network' => 'Network / Switch / Connectivity Issue',
            'server_storage' => 'Server / Storage / System Malfunction',
            'hardware' => 'Hardware / Power / Adapter Malfunction',
            'software' => 'Software / Application Issue',
            'other' => 'Other Technical Defect',
        ];

        return view('technician-tickets.edit', compact(
            'technicianTicket',
            'locations',
            'assets',
            'zones',
            'priorities',
            'statuses',
            'technicians',
            'items',
            'warehouses',
            'categories'
        ));
    }

    /**
     * Update/correct CM ticket with mandatory reason and audit trail.
     */
    public function update(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $technicianTicket);

        $validated = $request->validate([
            'correction_reason' => ['required', 'string', 'min:3', 'max:1000'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'priority' => ['required', Rule::enum(TechnicianTicketPriority::class)],
            'status' => ['required', Rule::enum(TechnicianTicketStatus::class)],
            'impact' => ['nullable', 'string', 'in:low,medium,high,critical'],
            'description' => ['required', 'string'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'zone' => ['nullable', 'string', Rule::in(TechnicianTicket::ZONES)],
            'subzone' => ['nullable', 'string', 'max:150'],
            'asset_id' => ['nullable', 'exists:assets,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'operational_notes' => ['nullable', 'string'],
            'evidence_before_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_before_photos' => ['nullable', 'array'],
            'evidence_before_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_before_captions' => ['nullable', 'array'],
            'evidence_before_captions.*' => ['nullable', 'string', 'max:255'],
            'evidence_before_items_json' => ['nullable', 'string'],
            'evidence_after_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_photos' => ['nullable', 'array'],
            'evidence_after_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'evidence_after_captions' => ['nullable', 'array'],
            'evidence_after_captions.*' => ['nullable', 'string', 'max:255'],
            'evidence_after_items_json' => ['nullable', 'string'],
            'evidence_before_url' => ['nullable', 'string', 'max:255'],
            'evidence_after_url' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['nullable', 'string'],
            'root_cause' => ['nullable', 'string'],
            'action_taken' => ['nullable', 'string'],
            'recommendations' => ['nullable', 'string'],
            'spare_parts_used' => ['nullable', 'string'],
            'spare_parts_items' => ['nullable', 'array'],
            'spare_parts_items.*.item_id' => ['required_with:spare_parts_items', 'exists:items,id'],
            'spare_parts_items.*.quantity' => ['required_with:spare_parts_items', 'numeric', 'min:0'],
            'spare_parts_items.*.warehouse_id' => ['nullable', 'exists:warehouses,id'],
        ]);

        $resolvedBefore = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'evidence_before',
            'tickets',
            'before',
            $technicianTicket->normalizedEvidencePhotos('before'),
            true,
            'evidence_before_photo'
        );

        $resolvedAfter = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'evidence_after',
            'tickets',
            'after',
            $technicianTicket->normalizedEvidencePhotos('after'),
            true,
            'evidence_after_photo'
        );

        $validated['evidence_photos'] = array_values(array_merge($resolvedBefore['all'], $resolvedAfter['all']));
        $validated['added_evidence_photos'] = array_values(array_merge($resolvedBefore['added'], $resolvedAfter['added']));

        if (! empty($resolvedBefore['added'])) {
            $lastBeforeAdded = end($resolvedBefore['added']);
            $validated['evidence_before_url'] = $lastBeforeAdded['url'] ?? ($validated['evidence_before_url'] ?? null);
        } elseif ($request->filled('evidence_before_items_json')) {
            $validated['evidence_before_url'] = $resolvedBefore['all'][0]['url'] ?? null;
        }

        if (! empty($resolvedAfter['added'])) {
            $lastAfterAdded = end($resolvedAfter['added']);
            $validated['evidence_after_url'] = $lastAfterAdded['url'] ?? ($validated['evidence_after_url'] ?? null);
        } elseif ($request->filled('evidence_after_items_json')) {
            $lastAfter = ! empty($resolvedAfter['all']) ? end($resolvedAfter['all']) : null;
            $validated['evidence_after_url'] = $lastAfter['url'] ?? null;
        }

        try {
            $updated = $this->ticketService->correctTicket(
                $technicianTicket,
                $validated,
                $request->user(),
                $validated['correction_reason']
            );
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ticket corrected successfully.',
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', "Ticket #{$technicianTicket->ticket_number} corrected successfully with audit log.");
    }

    /**
     * Surveillance Engineer soft-deletes ticket with mandatory reason.
     */
    public function destroy(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        if (! $request->user()->can('technician-tickets.delete') && ! $request->user()->can('technician-tickets.manage')) {
            abort(403, 'Only Surveillance Engineer can delete tickets.');
        }

        $validated = $request->validate([
            'delete_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $this->ticketService->softDeleteTicket($technicianTicket, $validated['delete_reason'], $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Ticket deleted successfully.']);
        }

        return redirect()->route('technician-tickets.index')
            ->with('success', "Ticket #{$technicianTicket->ticket_number} soft-deleted. Audit trail preserved.");
    }

    /**
     * Surveillance Engineer restores a soft-deleted ticket.
     */
    public function restore(Request $request, int $id): RedirectResponse|JsonResponse
    {
        if (! $request->user()->can('technician-tickets.restore') && ! $request->user()->can('technician-tickets.manage')) {
            abort(403, 'Only Surveillance Engineer can restore deleted tickets.');
        }

        $validated = $request->validate([
            'restore_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $restored = $this->ticketService->restoreTicket($id, $validated['restore_reason'] ?? 'Restored by engineer', $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ticket restored successfully.',
                'data' => $restored,
            ]);
        }

        return redirect()->route('technician-tickets.show', $restored)
            ->with('success', "Ticket #{$restored->ticket_number} restored successfully.");
    }

    /**
     * Surveillance Engineer workflow override.
     */
    public function override(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        if (! $request->user()->can('technician-tickets.manage')) {
            abort(403, 'Only Surveillance Engineer can override ticket parameters.');
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'priority' => ['nullable', Rule::enum(TechnicianTicketPriority::class)],
            'status' => ['nullable', Rule::enum(TechnicianTicketStatus::class)],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'description' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $updated = $this->ticketService->overrideWorkflow($technicianTicket, $validated, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Ticket parameters overridden successfully.',
                'data' => $updated,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', 'Ticket parameters updated by Surveillance Engineer.');
    }

    /**
     * Escalate ticket to a CM Work Order.
     */
    public function escalate(Request $request, TechnicianTicket $technicianTicket): RedirectResponse|JsonResponse
    {
        $this->authorize('work-orders.create');

        $validated = $request->validate([
            'priority' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'escalate_evidence_photos' => ['nullable', 'array'],
            'escalate_evidence_photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'escalate_evidence_captions' => ['nullable', 'array'],
            'escalate_evidence_captions.*' => ['nullable', 'string', 'max:255'],
            'escalate_evidence_items_json' => ['nullable', 'string'],
        ]);

        $resolved = $this->evidencePhotoService->resolveFromRequest(
            $request,
            $request->user(),
            'escalate_evidence',
            'tickets',
            'escalate',
            [],
            false
        );
        $validated['added_evidence_photos'] = $resolved['added'] ?: $resolved['all'];

        try {
            $workOrder = $this->ticketService->escalateToWorkOrder($technicianTicket, $validated, $request->user());
        } catch (BusinessRuleViolation $e) {
            return $this->handleViolation($request, $e);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => "Ticket escalated to CM Work Order #{$workOrder->wo_number}.",
                'data' => $workOrder,
            ]);
        }

        return redirect()->route('technician-tickets.show', $technicianTicket)
            ->with('success', "Ticket escalated to CM Work Order #{$workOrder->wo_number}.");
    }

    /**
     * Handle business rule violations cleanly across JSON or Session redirects.
     */
    protected function handleViolation(Request $request, BusinessRuleViolation $e): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'error' => [
                    'code' => 'business_rule_violation',
                    'message' => $e->getMessage(),
                ],
            ], 422);
        }

        return back()->withInput()->with('error', $e->getMessage())->withErrors(['workflow' => $e->getMessage()]);
    }
}
