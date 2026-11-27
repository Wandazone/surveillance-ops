<?php

namespace App\Http\Controllers;

use App\Services\OperationalCommandCenterService;
use App\Services\OperatorReadinessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected OperatorReadinessService $readinessService,
        protected OperationalCommandCenterService $commandCenterService
    ) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $profile = $this->commandCenterService->resolveAccessProfile($user, $request->query('persona'));

        $filters = [
            'search' => (string) $request->query('search', ''),
            'classification' => (string) $request->query('classification', 'all'),
            'module' => (string) $request->query('module', ''),
            'status' => (string) $request->query('status', ''),
            'priority' => (string) $request->query('priority', ''),
            'zone' => (string) $request->query('zone', ''),
            'team_id' => (string) $request->query('team_id', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'sort_by' => (string) $request->query('sort_by', 'updated_at'),
            'sort_dir' => (string) $request->query('sort_dir', 'desc'),
            'page' => (int) $request->query('page', 1),
            'persona' => $profile['active_persona'],
        ];

        $globalKpis = $this->commandCenterService->getGlobalKpis($user, $profile);
        $roleData = $this->commandCenterService->getRoleDashboardData($user, $profile, $globalKpis);
        $liveActivitiesResult = $this->commandCenterService->getLiveActivities($user, $profile, $filters, 15);
        $globalTimeline = $this->commandCenterService->getGlobalTimeline($user, $profile, 20);
        $filterOptions = $this->commandCenterService->getFilterOptions($user, $profile);

        $readinessSummary = $this->readinessService->getDashboardSummary();
        $activeReadinessIssues = $this->readinessService->getActiveIssues();
        $lastUpdated = Carbon::now();

        return view('dashboard', [
            'profile' => $profile,
            'globalKpis' => $globalKpis,
            'roleData' => $roleData,
            'liveActivities' => $liveActivitiesResult['paginator'],
            'classificationCounts' => $liveActivitiesResult['classification_counts'],
            'globalTimeline' => $globalTimeline,
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'readinessSummary' => $readinessSummary,
            'activeReadinessIssues' => $activeReadinessIssues,
            'lastUpdated' => $lastUpdated,
        ]);
    }

    public function liveData(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $this->commandCenterService->resolveAccessProfile($user, $request->query('persona'));

        $filters = [
            'search' => (string) $request->query('search', ''),
            'classification' => (string) $request->query('classification', 'all'),
            'module' => (string) $request->query('module', ''),
            'status' => (string) $request->query('status', ''),
            'priority' => (string) $request->query('priority', ''),
            'zone' => (string) $request->query('zone', ''),
            'team_id' => (string) $request->query('team_id', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'sort_by' => (string) $request->query('sort_by', 'updated_at'),
            'sort_dir' => (string) $request->query('sort_dir', 'desc'),
            'page' => (int) $request->query('page', 1),
            'persona' => $profile['active_persona'],
        ];

        $globalKpis = $this->commandCenterService->getGlobalKpis($user, $profile);
        $liveActivitiesResult = $this->commandCenterService->getLiveActivities($user, $profile, $filters, 15);
        $globalTimeline = $this->commandCenterService->getGlobalTimeline($user, $profile, 20);
        $now = Carbon::now();

        $activitiesHtml = view('dashboard.partials.live-activities-table', [
            'liveActivities' => $liveActivitiesResult['paginator'],
            'filters' => $filters,
        ])->render();

        $timelineHtml = view('dashboard.partials.global-timeline', [
            'globalTimeline' => $globalTimeline,
        ])->render();

        return response()->json([
            'status' => 'ok',
            'last_updated_iso' => $now->toIso8601String(),
            'last_updated_label' => $now->format('H:i:s'),
            'kpis' => $globalKpis,
            'classification_counts' => $liveActivitiesResult['classification_counts'],
            'activities_html' => $activitiesHtml,
            'timeline_html' => $timelineHtml,
        ]);
    }
}
