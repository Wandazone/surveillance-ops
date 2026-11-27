<?php

namespace App\Services;

use App\Enums\WorkOrderStatus;
use App\Models\Incident;
use App\Models\TechnicianTicket;
use App\Models\WorkOrder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MaintenanceKpiService
{
    /**
     * Compute comprehensive PM, CM, and integrated maintenance KPIs.
     *
     * @param  array{
     *     start_date?: string|null,
     *     end_date?: string|null,
     *     location_id?: int|string|null,
     *     asset_id?: int|string|null,
     *     assigned_to?: int|string|null,
     * }  $filters
     * @return array<string, mixed>
     */
    public function getKpiMetrics(array $filters = []): array
    {
        $startDate = ! empty($filters['start_date']) ? Carbon::parse($filters['start_date'])->startOfDay() : Carbon::now()->subDays(30)->startOfDay();
        $endDate = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        // Base WorkOrder queries filtered by date range and optional criteria
        $baseWoQuery = function (Builder $query) use ($filters, $startDate, $endDate): void {
            $query->whereBetween('created_at', [$startDate, $endDate])
                ->when(! empty($filters['location_id']), fn ($q) => $q->where('location_id', $filters['location_id']))
                ->when(! empty($filters['asset_id']), fn ($q) => $q->where('asset_id', $filters['asset_id']))
                ->when(! empty($filters['assigned_to']), fn ($q) => $q->where('assigned_to', $filters['assigned_to']));
        };

        // 1. PM Metrics
        $pmQuery = WorkOrder::where('type', 'PM')->where($baseWoQuery);
        $totalPm = (clone $pmQuery)->count();
        $pmCompleted = (clone $pmQuery)->whereIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])->count();

        // PM Due in period: where due_date is in period, or created_at in period if due_date is null
        $pmDueQuery = WorkOrder::where('type', 'PM')
            ->where(function ($q) use ($startDate, $endDate): void {
                $q->whereBetween('due_date', [$startDate->toDateString(), $endDate->toDateString()])
                    ->orWhere(fn ($sq) => $sq->whereNull('due_date')->whereBetween('created_at', [$startDate, $endDate]));
            })
            ->when(! empty($filters['location_id']), fn ($q) => $q->where('location_id', $filters['location_id']))
            ->when(! empty($filters['asset_id']), fn ($q) => $q->where('asset_id', $filters['asset_id']))
            ->when(! empty($filters['assigned_to']), fn ($q) => $q->where('assigned_to', $filters['assigned_to']));

        $pmDueCount = (clone $pmDueQuery)->count();

        // PM Completed on time (completed_at <= due_date + 1 day or completed_at <= due_date)
        $pmCompletedOnTime = (clone $pmDueQuery)
            ->whereIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])
            ->where(function ($q): void {
                $q->whereRaw('DATE(completed_at) <= due_date')
                    ->orWhereNull('due_date');
            })
            ->count();

        $pmCompletedInDue = (clone $pmDueQuery)
            ->whereIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])
            ->count();

        $pmComplianceRate = $pmDueCount > 0
            ? round(($pmCompletedOnTime / $pmDueCount) * 100, 2)
            : ($totalPm > 0 && $pmCompleted > 0 ? 100.0 : 0.0);

        $pmCompletionRate = $pmDueCount > 0
            ? round(($pmCompletedInDue / $pmDueCount) * 100, 2)
            : ($totalPm > 0 ? round(($pmCompleted / $totalPm) * 100, 2) : 0.0);

        $pmOverdue = WorkOrder::where('type', 'PM')
            ->whereNotIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])
            ->whereNotNull('due_date')
            ->where('due_date', '<', Carbon::today()->toDateString())
            ->count();

        $pmUnassigned = (clone $pmQuery)->whereNull('assigned_to')->count();

        // 2. CM Metrics & MTTR
        $cmQuery = WorkOrder::where('type', 'CM')->where($baseWoQuery);
        $totalCm = (clone $cmQuery)->count();
        $cmCompletedWos = (clone $cmQuery)
            ->whereIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])
            ->get();
        $cmCompletedCount = $cmCompletedWos->count();

        // MTTR Calculation: average duration in hours between started_at and completed_at
        $validMttrDurations = [];
        foreach ($cmCompletedWos as $wo) {
            if ($wo->started_at && $wo->completed_at && $wo->completed_at->greaterThanOrEqualTo($wo->started_at)) {
                $validMttrDurations[] = $wo->started_at->floatDiffInHours($wo->completed_at);
            } elseif ($wo->created_at && $wo->completed_at && $wo->completed_at->greaterThanOrEqualTo($wo->created_at)) {
                // Fallback to creation if started_at missing
                $validMttrDurations[] = $wo->created_at->floatDiffInHours($wo->completed_at);
            }
        }

        $mttrHours = count($validMttrDurations) > 0
            ? round(array_sum($validMttrDurations) / count($validMttrDurations), 2)
            : 0.0;

        // MTTE Calculation: Incident creation to Work Order escalation (in minutes)
        $escalatedIncidents = Incident::whereNotNull('escalated_to_work_order_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('workOrder')
            ->get();

        $mtteDurations = [];
        foreach ($escalatedIncidents as $inc) {
            if ($inc->workOrder && $inc->workOrder->created_at->greaterThanOrEqualTo($inc->created_at)) {
                $mtteDurations[] = $inc->created_at->floatDiffInMinutes($inc->workOrder->created_at);
            }
        }

        $mtteMinutes = count($mtteDurations) > 0
            ? round(array_sum($mtteDurations) / count($mtteDurations), 2)
            : 0.0;

        $cmWaitingParts = (clone $cmQuery)->whereNotNull('waiting_parts_at')->count();
        $cmBacklog = (clone $cmQuery)->whereNotIn('status', [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED])->count();

        // 3. Maintenance Ratio (PM vs CM)
        $totalMaintenance = $totalPm + $totalCm;
        $pmRatio = $totalMaintenance > 0 ? round(($totalPm / $totalMaintenance) * 100, 1) : 0.0;
        $cmRatio = $totalMaintenance > 0 ? round(($totalCm / $totalMaintenance) * 100, 1) : 0.0;

        // 4. Technician Tickets Backlog
        $ticketBacklog = TechnicianTicket::whereNotIn('status', ['closed', 'cancelled'])->count();

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
            'pm' => [
                'total' => $totalPm,
                'completed' => $pmCompleted,
                'due_in_period' => $pmDueCount,
                'compliance_rate' => $pmComplianceRate,
                'completion_rate' => $pmCompletionRate,
                'overdue' => $pmOverdue,
                'unassigned' => $pmUnassigned,
            ],
            'cm' => [
                'total' => $totalCm,
                'completed' => $cmCompletedCount,
                'backlog' => $cmBacklog,
                'mttr_hours' => $mttrHours,
                'mtte_minutes' => $mtteMinutes,
                'waiting_parts' => $cmWaitingParts,
            ],
            'ratio' => [
                'total_jobs' => $totalMaintenance,
                'pm_count' => $totalPm,
                'cm_count' => $totalCm,
                'pm_percentage' => $pmRatio,
                'cm_percentage' => $cmRatio,
            ],
            'tickets' => [
                'open_backlog' => $ticketBacklog,
            ],
        ];
    }

    /**
     * Export maintenance work orders as safe CSV to prevent formula injection.
     * Sanitizes values that start with `=`, `+`, `-`, `@`, `\t`, `\r`.
     */
    public function exportCsv(array $filters = []): string
    {
        $startDate = ! empty($filters['start_date']) ? Carbon::parse($filters['start_date'])->startOfDay() : Carbon::now()->subDays(90)->startOfDay();
        $endDate = ! empty($filters['end_date']) ? Carbon::parse($filters['end_date'])->endOfDay() : Carbon::now()->endOfDay();

        $workOrders = WorkOrder::with(['location', 'asset', 'assignee', 'creator'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when(! empty($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(! empty($filters['location_id']), fn ($q) => $q->where('location_id', $filters['location_id']))
            ->latest('id')
            ->get();

        $rows = [];
        $rows[] = ['WO Number', 'Type', 'Title', 'Status', 'Priority', 'Asset Tag', 'Location', 'Assigned To', 'Due Date', 'Created At', 'Completed At'];

        foreach ($workOrders as $wo) {
            $rows[] = [
                $this->sanitizeCsvField($wo->wo_number),
                $this->sanitizeCsvField($wo->type),
                $this->sanitizeCsvField($wo->title),
                $this->sanitizeCsvField($wo->status->label()),
                $this->sanitizeCsvField($wo->priority->label()),
                $this->sanitizeCsvField($wo->asset?->asset_tag ?? '-'),
                $this->sanitizeCsvField($wo->location?->name ?? '-'),
                $this->sanitizeCsvField($wo->assignee?->name ?? 'Unassigned'),
                $this->sanitizeCsvField($wo->due_date?->format('Y-m-d') ?? '-'),
                $this->sanitizeCsvField($wo->created_at->format('Y-m-d H:i')),
                $this->sanitizeCsvField($wo->completed_at?->format('Y-m-d H:i') ?? '-'),
            ];
        }

        $output = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($output, $row);
        }
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv ?: '';
    }

    /**
     * Escape spreadsheet formula triggers to eliminate CSV formula injection vulnerabilities.
     */
    public function sanitizeCsvField(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $dangerousPrefixes = ['=', '+', '-', '@', "\t", "\r"];
        $firstChar = substr($value, 0, 1);

        if (in_array($firstChar, $dangerousPrefixes, true)) {
            return "'".$value;
        }

        return $value;
    }
}
