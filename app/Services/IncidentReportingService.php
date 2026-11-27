<?php

namespace App\Services;

use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Models\Incident;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class IncidentReportingService
{
    /**
     * Get aggregate report metrics for a specific date range and optional location.
     *
     * @return array{
     *     total_incidents: int,
     *     open_count: int,
     *     resolved_count: int,
     *     escalated_count: int,
     *     closed_count: int,
     *     mean_time_to_escalate_minutes: float|null,
     *     by_type: array<string, int>,
     *     by_severity: array<string, int>,
     *     by_status: array<string, int>,
     * }
     */
    public function getMetrics(CarbonInterface $startDate, CarbonInterface $endDate, ?int $locationId = null): array
    {
        $query = Incident::query()
            ->whereBetween('occurred_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId));

        $incidents = $query->get();
        $total = $incidents->count();

        $byType = [];
        foreach (IncidentType::cases() as $type) {
            $byType[$type->value] = 0;
        }

        $bySeverity = [];
        foreach (IncidentSeverity::cases() as $sev) {
            $bySeverity[$sev->value] = 0;
        }

        $byStatus = [];
        foreach (IncidentStatus::cases() as $stat) {
            $byStatus[$stat->value] = 0;
        }

        $escalationDurations = [];

        foreach ($incidents as $inc) {
            $typeKey = $inc->incident_type->value;
            $sevKey = $inc->severity->value;
            $statKey = $inc->status->value;

            $byType[$typeKey] = ($byType[$typeKey] ?? 0) + 1;
            $bySeverity[$sevKey] = ($bySeverity[$sevKey] ?? 0) + 1;
            $byStatus[$statKey] = ($byStatus[$statKey] ?? 0) + 1;

            if ($inc->escalated_at && $inc->occurred_at) {
                $escalationDurations[] = $inc->occurred_at->diffInMinutes($inc->escalated_at);
            }
        }

        $mtte = count($escalationDurations) > 0
            ? round(array_sum($escalationDurations) / count($escalationDurations), 1)
            : null;

        return [
            'total_incidents' => $total,
            'open_count' => ($byStatus[IncidentStatus::OPEN->value] ?? 0) + ($byStatus[IncidentStatus::INVESTIGATING->value] ?? 0),
            'resolved_count' => $byStatus[IncidentStatus::RESOLVED->value] ?? 0,
            'escalated_count' => $byStatus[IncidentStatus::ESCALATED->value] ?? 0,
            'closed_count' => $byStatus[IncidentStatus::CLOSED->value] ?? 0,
            'mean_time_to_escalate_minutes' => $mtte,
            'by_type' => $byType,
            'by_severity' => $bySeverity,
            'by_status' => $byStatus,
        ];
    }

    /**
     * Generate CSV export content for incidents within a period.
     */
    public function generateCsv(CarbonInterface $startDate, CarbonInterface $endDate, ?int $locationId = null): string
    {
        $incidents = Incident::query()
            ->with(['shift', 'location', 'reporter', 'workOrder'])
            ->whereBetween('occurred_at', [$startDate->startOfDay(), $endDate->endOfDay()])
            ->when($locationId, fn (Builder $q) => $q->where('location_id', $locationId))
            ->orderBy('occurred_at')
            ->get();

        $output = fopen('php://temp', 'r+');

        // Headers
        fputcsv($output, [
            'Incident Number',
            'Occurred At',
            'Shift',
            'Shift Date',
            'Location',
            'Equipment Reference',
            'Title',
            'Type',
            'Severity',
            'Status',
            'Reported By',
            'Escalated CM Work Order',
            'Escalated At',
            'Resolved At',
        ]);

        foreach ($incidents as $inc) {
            fputcsv($output, [
                $inc->incident_number,
                $inc->occurred_at->toDateTimeString(),
                $inc->shift?->name,
                $inc->shift_date->toDateString(),
                $inc->location?->name ?? '-',
                $inc->equipment_reference ?? '-',
                $inc->title,
                $inc->incident_type->label(),
                $inc->severity->label(),
                $inc->status->label(),
                $inc->reporter?->name,
                $inc->workOrder?->wo_number ?? '-',
                $inc->escalated_at?->toDateTimeString() ?? '-',
                $inc->resolved_at?->toDateTimeString() ?? '-',
            ]);
        }

        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);

        return $csv ?: '';
    }
}
