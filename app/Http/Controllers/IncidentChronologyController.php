<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendIncidentEmailRequest;
use App\Http\Requests\StoreIncidentChronologyRequest;
use App\Http\Requests\UpdateIncidentChronologyRequest;
use App\Models\Incident;
use App\Models\IncidentChronology;
use App\Services\IncidentChronologyService;
use App\Services\IncidentReportingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class IncidentChronologyController extends Controller
{
    public function __construct(
        protected IncidentChronologyService $chronologyService,
        protected IncidentReportingService $reportingService
    ) {}

    public function store(StoreIncidentChronologyRequest $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $entry = $this->chronologyService->createEntry($incident, $request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Chronology entry added.',
                'data' => $entry,
            ], 201);
        }

        return redirect()
            ->route('incidents.show', ['incident' => $incident, 'panel' => 'chronology'])
            ->with('status', 'Chronology entry added to timeline.');
    }

    public function update(
        UpdateIncidentChronologyRequest $request,
        Incident $incident,
        IncidentChronology $chronology
    ): RedirectResponse|JsonResponse {
        $updated = $this->chronologyService->updateEntry($chronology, $request->validated(), $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Chronology entry updated.',
                'data' => $updated,
            ]);
        }

        return redirect()
            ->route('incidents.show', ['incident' => $incident, 'panel' => 'chronology'])
            ->with('status', 'Chronology entry updated.');
    }

    public function destroy(
        Request $request,
        Incident $incident,
        IncidentChronology $chronology
    ): RedirectResponse|JsonResponse {
        $this->authorize('manageChronology', $incident);

        $this->chronologyService->deleteEntry($chronology, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Chronology entry deleted.',
            ]);
        }

        return redirect()
            ->route('incidents.show', ['incident' => $incident, 'panel' => 'chronology'])
            ->with('status', 'Chronology entry removed.');
    }

    public function exportPdf(Request $request, Incident $incident): Response
    {
        $this->authorize('exportChronologyPdf', $incident);

        $result = $this->reportingService->generateChronologyPdf($incident, $request->user());

        return response($result['binary'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function sendEmail(SendIncidentEmailRequest $request, Incident $incident): RedirectResponse|JsonResponse
    {
        $result = $this->reportingService->sendReportEmail(
            $incident,
            $request->toEmails(),
            $request->ccEmails(),
            $request->validated('intro_notes') ?? null,
            $request->boolean('attach_pdf', true),
            $request->user()
        );

        $count = count($result['to']);
        $message = "Laporan insiden berhasil dikirim ke {$count} penerima email.";

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'data' => $result,
            ]);
        }

        return redirect()
            ->route('incidents.show', ['incident' => $incident, 'panel' => 'chronology'])
            ->with('status', $message);
    }
}
