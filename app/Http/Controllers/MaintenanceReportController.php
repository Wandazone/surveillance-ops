<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Location;
use App\Services\MaintenanceKpiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MaintenanceReportController extends Controller
{
    public function __construct(
        protected MaintenanceKpiService $kpiService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['start_date', 'end_date', 'location_id', 'asset_id', 'assigned_to']);
        $metrics = $this->kpiService->getKpiMetrics($filters);
        $locations = Location::orderBy('name')->get();
        $assets = Asset::where('status', '!=', 'disposed')->orderBy('asset_tag')->get();

        return view('reports.maintenance', compact('metrics', 'locations', 'assets', 'filters'));
    }

    public function exportCsv(Request $request): Response
    {
        $filters = $request->only(['start_date', 'end_date', 'type', 'location_id']);
        $csvContent = $this->kpiService->exportCsv($filters);

        $filename = sprintf('maintenance-report-%s.csv', Carbon::now()->format('Ymd-His'));

        return response($csvContent, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
