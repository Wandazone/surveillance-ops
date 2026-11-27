<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\IncidentReportingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SystemIncidentReportController extends Controller
{
    public function __construct(
        protected IncidentReportingService $reportingService
    ) {}

    public function index(Request $request): View
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))
            : Carbon::now()->subDays(6);

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))
            : Carbon::now();

        $locationId = $request->filled('location_id') ? (int) $request->input('location_id') : null;

        $metrics = $this->reportingService->getMetrics($startDate, $endDate, $locationId);
        $locations = Location::where('is_active', true)->get();

        return view('reports.incidents', compact('metrics', 'startDate', 'endDate', 'locationId', 'locations'));
    }

    public function exportCsv(Request $request): Response
    {
        $this->authorize('incident-reports.generate');

        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->input('start_date'))
            : Carbon::now()->subDays(30);

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->input('end_date'))
            : Carbon::now();

        $locationId = $request->filled('location_id') ? (int) $request->input('location_id') : null;

        $csv = $this->reportingService->generateCsv($startDate, $endDate, $locationId);
        $filename = sprintf('incident-report-%s-to-%s.csv', $startDate->format('Ymd'), $endDate->format('Ymd'));

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
