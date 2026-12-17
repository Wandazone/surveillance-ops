<?php

namespace App\Services;

use App\Enums\FootageAvailability;
use App\Enums\FootageRequestStatus;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\IntegratedHandoverStatus;
use App\Enums\PmScheduleStatus;
use App\Enums\ReplacementStatus;
use App\Enums\StakeholderStatus;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Enums\WorkOrderStatus;
use App\Models\EquipmentReplacement;
use App\Models\FootageRequest;
use App\Models\HandoverOwnershipTransfer;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IncidentStakeholder;
use App\Models\IncidentStakeholderUpdate;
use App\Models\IntegratedHandover;
use App\Models\Location;
use App\Models\PmSchedule;
use App\Models\RoomVisitLog;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use App\Models\TechnicianTicket;
use App\Models\TicketEvent;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class OperationalCommandCenterService
{
    public function __construct(
        protected OperatorReadinessService $readinessService
    ) {}

    /**
     * Resolve the logged-in user's operational access profile, role persona, and team assignment.
     *
     * @return array{
     *     primary_persona: string,
     *     active_persona: string,
     *     available_personas: list<string>,
     *     persona_label: string,
     *     is_engineer: bool,
     *     is_executive_security: bool,
     *     is_operator: bool,
     *     is_technician: bool,
     *     officer: ShiftOfficer|null,
     *     team: ShiftTeam|null,
     *     team_id: int|null,
     * }
     */
    public function resolveAccessProfile(User $user, ?string $requestedPersona = null): array
    {
        $roleNames = $user->getRoleNames()->all();

        $hasEngineerRole = count(array_intersect($roleNames, [
            'SRV Engineer', 'Surveillance Engineer', 'Engineer', 'Administrator', 'Admin', 'Warehouse', 'Inventory/Warehouse',
        ])) > 0;

        $hasExecutiveRole = count(array_intersect($roleNames, [
            'Executive Security', 'Supervisor', 'Viewer/Reporter', 'Viewer / Management',
        ])) > 0;

        $hasOperatorRole = count(array_intersect($roleNames, [
            'Operator CCTV', 'Operator',
        ])) > 0;

        $hasTechnicianRole = in_array('Technician', $roleNames, true);

        $availablePersonas = [];

        if ($hasEngineerRole || $user->can('technician-tickets.manage') || $user->can('work-orders.manage')) {
            $availablePersonas[] = 'surveillance_engineer';
        }

        if ($hasExecutiveRole || ($hasEngineerRole && $user->can('incidents.view'))) {
            $availablePersonas[] = 'executive_security';
        }

        if ($hasOperatorRole || ($hasEngineerRole && $user->can('shift-handovers.view'))) {
            $availablePersonas[] = 'operator';
        }

        if ($hasTechnicianRole || ($hasEngineerRole && $user->can('work-orders.execute'))) {
            $availablePersonas[] = 'technician';
        }

        if ($availablePersonas === []) {
            if ($user->can('incidents.view')) {
                $availablePersonas[] = 'executive_security';
            } else {
                $availablePersonas[] = 'operator';
            }
        }

        // Determine primary persona based on explicit role assignment
        if ($hasTechnicianRole && ! $hasEngineerRole && ! $hasExecutiveRole) {
            $primaryPersona = 'technician';
        } elseif ($hasOperatorRole && ! $hasEngineerRole && ! $hasExecutiveRole) {
            $primaryPersona = 'operator';
        } elseif ($hasExecutiveRole && ! in_array('SRV Engineer', $roleNames, true) && ! in_array('Surveillance Engineer', $roleNames, true)) {
            $primaryPersona = 'executive_security';
        } elseif (in_array('surveillance_engineer', $availablePersonas, true)) {
            $primaryPersona = 'surveillance_engineer';
        } else {
            $primaryPersona = $availablePersonas[0];
        }

        $activePersona = ($requestedPersona && in_array($requestedPersona, $availablePersonas, true))
            ? $requestedPersona
            : $primaryPersona;

        $officer = ShiftOfficer::with('team')
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        $personaLabels = [
            'surveillance_engineer' => 'Surveillance Engineer — Technical Operations & Ticketing Control',
            'executive_security' => 'Executive Security — Security Operations Oversight',
            'operator' => 'Operator — Control Room Daily Operations',
            'technician' => 'Technician — Technical Work Execution',
        ];

        return [
            'primary_persona' => $primaryPersona,
            'active_persona' => $activePersona,
            'available_personas' => array_values(array_unique($availablePersonas)),
            'persona_label' => $personaLabels[$activePersona] ?? 'Operational Command Center',
            'is_engineer' => in_array('surveillance_engineer', $availablePersonas, true),
            'is_executive_security' => in_array('executive_security', $availablePersonas, true),
            'is_operator' => $primaryPersona === 'operator',
            'is_technician' => $primaryPersona === 'technician',
            'officer' => $officer,
            'team' => $officer?->team,
            'team_id' => $officer?->shift_team_id,
        ];
    }

    /**
     * Build scoped query for WorkOrders visible to the user.
     *
     * @return Builder<WorkOrder>
     */
    protected function scopedWorkOrdersQuery(User $user, array $profile): Builder
    {
        $query = WorkOrder::query();

        if (! $user->can('work-orders.view')) {
            return $query->whereRaw('1 = 0');
        }

        if ($profile['is_technician']) {
            $query->where(function (Builder $q) use ($user): void {
                $q->where('assigned_to', $user->id)
                    ->orWhere('created_by', $user->id);
            });
        } elseif ($profile['is_operator'] && $profile['team_id']) {
            $query->where(function (Builder $q) use ($user, $profile): void {
                $q->where('created_by', $user->id)
                    ->orWhere('operational_team_id', $profile['team_id'])
                    ->orWhereNull('operational_team_id');
            });
        }

        return $query;
    }

    /**
     * Build scoped query for TechnicianTickets (CM Tickets) visible to the user.
     *
     * @return Builder<TechnicianTicket>
     */
    protected function scopedTicketsQuery(User $user, array $profile): Builder
    {
        $query = TechnicianTicket::query();

        if (! $user->can('technician-tickets.view')) {
            return $query->whereRaw('1 = 0');
        }

        if ($profile['is_technician']) {
            $query->where(function (Builder $q) use ($user): void {
                $q->where('assigned_to', $user->id)
                    ->orWhere('reporter_id', $user->id);
            });
        } elseif ($profile['is_operator']) {
            $query->where(function (Builder $q) use ($user, $profile): void {
                $q->where('reporter_id', $user->id);
                if ($profile['team_id']) {
                    $q->orWhereHas('incident', fn (Builder $iq) => $iq->where('operational_team_id', $profile['team_id']));
                }
            });
        }

        return $query;
    }

    /**
     * Build scoped query for Incidents visible to the user.
     *
     * @return Builder<Incident>
     */
    protected function scopedIncidentsQuery(User $user, array $profile): Builder
    {
        $query = Incident::query();

        if (! $user->can('incidents.view')) {
            return $query->whereRaw('1 = 0');
        }

        if ($profile['is_technician']) {
            // Technicians only see incidents linked to their assigned WOs or tickets, or reported by them
            $query->where(function (Builder $q) use ($user): void {
                $q->where('reported_by', $user->id)
                    ->orWhereHas('workOrder', fn (Builder $wq) => $wq->where('assigned_to', $user->id))
                    ->orWhereHas('technicianTickets', fn (Builder $tq) => $tq->where('assigned_to', $user->id));
            });
        } elseif ($profile['is_operator'] && $profile['team_id']) {
            $query->where(function (Builder $q) use ($user, $profile): void {
                $q->where('operational_team_id', $profile['team_id'])
                    ->orWhereNull('operational_team_id')
                    ->orWhere('reported_by', $user->id);
            });
        }

        return $query;
    }

    /**
     * Build scoped query for EquipmentReplacements visible to the user.
     *
     * @return Builder<EquipmentReplacement>
     */
    protected function scopedReplacementsQuery(User $user, array $profile): Builder
    {
        $query = EquipmentReplacement::query();

        if (! $user->can('work-orders.view') && ! $user->can('replacement.request') && ! $user->can('replacement.approve')) {
            return $query->whereRaw('1 = 0');
        }

        if ($profile['is_operator']) {
            return $query->whereRaw('1 = 0');
        }

        if ($profile['is_technician']) {
            $query->where(function (Builder $q) use ($user): void {
                $q->where('requester_id', $user->id)
                    ->orWhere('installed_by', $user->id)
                    ->orWhereHas('workOrder', fn (Builder $wq) => $wq->where('assigned_to', $user->id));
            });
        }

        return $query;
    }

    /**
     * Section 8: Compute Global KPIs and Operational Analytics using actual database records
     * with strict de-duplication across linked modules.
     *
     * @return array<string, mixed>
     */
    public function getGlobalKpis(User $user, array $profile): array
    {
        $today = Carbon::today();
        $now = Carbon::now();

        $woQuery = $this->scopedWorkOrdersQuery($user, $profile);
        $ticketQuery = $this->scopedTicketsQuery($user, $profile);
        $incidentQuery = $this->scopedIncidentsQuery($user, $profile);
        $replacementQuery = $this->scopedReplacementsQuery($user, $profile);

        $openWoStatuses = [
            WorkOrderStatus::DRAFT->value,
            WorkOrderStatus::SUBMITTED->value,
            WorkOrderStatus::ASSIGNED->value,
            WorkOrderStatus::IN_PROGRESS->value,
            WorkOrderStatus::PENDING_APPROVAL->value,
        ];

        $openTicketStatuses = [
            TechnicianTicketStatus::OPEN->value,
            TechnicianTicketStatus::IN_PROGRESS->value,
            TechnicianTicketStatus::PENDING->value,
            TechnicianTicketStatus::RESOLVED->value,
        ];

        $openWoCount = (clone $woQuery)->whereIn('status', $openWoStatuses)->count();
        $openCmTicketsTotal = (clone $ticketQuery)->whereIn('status', $openTicketStatuses)->count();
        // De-duplicate CM Tickets that are already represented by an open Work Order
        $standaloneOpenCmCount = (clone $ticketQuery)
            ->whereIn('status', $openTicketStatuses)
            ->whereNull('work_order_id')
            ->count();
        $linkedOpenCmCount = max(0, $openCmTicketsTotal - $standaloneOpenCmCount);

        $openWoAndCmDeduplicated = $openWoCount + $standaloneOpenCmCount;

        // Active Incidents (plus de-duplicated count for Active Workload)
        $activeIncidentsCount = (clone $incidentQuery)->whereIn('status', IncidentStatus::openValues())->count();
        $unlinkedActiveIncidentsCount = (clone $incidentQuery)
            ->whereIn('status', IncidentStatus::openValues())
            ->whereDoesntHave('workOrder')
            ->whereDoesntHave('technicianTickets')
            ->count();

        // Pending Approvals (Equipment Replacements awaiting SPV approval + Work Orders in pending_approval)
        $pendingReplacementApprovals = (clone $replacementQuery)
            ->where('status', ReplacementStatus::PENDING_APPROVAL->value)
            ->count();
        $pendingWoApprovals = (clone $woQuery)
            ->where('status', WorkOrderStatus::PENDING_APPROVAL->value)
            ->count();
        $pendingApprovalsCount = $pendingReplacementApprovals + $pendingWoApprovals;

        // Active Workload (de-duplicated across WO, standalone CM Ticket, unlinked Incident, and pending Replacement)
        $activeWorkloadCount = $openWoAndCmDeduplicated + $unlinkedActiveIncidentsCount + $pendingReplacementApprovals;

        // Overdue Activities (de-duplicated)
        $overdueWosCount = (clone $woQuery)
            ->whereIn('status', $openWoStatuses)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->count();

        $overdueStandaloneTicketsCount = (clone $ticketQuery)
            ->whereIn('status', $openTicketStatuses)
            ->whereNull('work_order_id')
            ->where(function (Builder $q) use ($today, $now): void {
                $q->where(fn (Builder $sq) => $sq->whereNotNull('expected_follow_up_date')->whereDate('expected_follow_up_date', '<', $today))
                    ->orWhere(fn (Builder $sq) => $sq->whereNull('expected_follow_up_date')->where('reported_at', '<', $now->copy()->subHours(24)));
            })
            ->count();

        $overdueActivitiesCount = $overdueWosCount + $overdueStandaloneTicketsCount;

        // Historical Performance: SLA Compliance, Avg Response Time, Avg Resolution Time
        $completedWos = (clone $woQuery)
            ->whereIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CLOSED->value])
            ->latest('completed_at')
            ->limit(200)
            ->get(['id', 'created_at', 'started_at', 'due_date', 'completed_at', 'closed_at']);

        $closedStandaloneTickets = (clone $ticketQuery)
            ->where('status', TechnicianTicketStatus::CLOSED->value)
            ->whereNull('work_order_id')
            ->latest('closed_at')
            ->limit(200)
            ->get(['id', 'reported_at', 'created_at', 'started_at', 'expected_follow_up_date', 'resolved_at', 'closed_at']);

        $slaMet = 0;
        $slaTotal = 0;
        $responseMinutes = [];
        $resolutionHours = [];

        foreach ($completedWos as $wo) {
            $slaTotal++;
            $doneAt = $wo->completed_at ?? $wo->closed_at;
            if ($wo->due_date && $doneAt) {
                if ($doneAt->toDateString() <= $wo->due_date->toDateString()) {
                    $slaMet++;
                }
            } elseif ($wo->created_at && $doneAt) {
                if ($wo->created_at->floatDiffInHours($doneAt) <= 24.0) {
                    $slaMet++;
                }
            } else {
                $slaMet++;
            }

            if ($wo->created_at && $wo->started_at && $wo->started_at->greaterThanOrEqualTo($wo->created_at)) {
                $responseMinutes[] = $wo->created_at->floatDiffInMinutes($wo->started_at);
            }

            $startRef = $wo->started_at ?? $wo->created_at;
            if ($startRef && $doneAt && $doneAt->greaterThanOrEqualTo($startRef)) {
                $resolutionHours[] = $startRef->floatDiffInHours($doneAt);
            }
        }

        foreach ($closedStandaloneTickets as $t) {
            $slaTotal++;
            $repAt = $t->reported_at ?? $t->created_at;
            $doneAt = $t->resolved_at ?? $t->closed_at;

            if ($t->expected_follow_up_date && $doneAt) {
                if ($doneAt->toDateString() <= $t->expected_follow_up_date->toDateString()) {
                    $slaMet++;
                }
            } elseif ($repAt && $doneAt) {
                if ($repAt->floatDiffInHours($doneAt) <= 24.0) {
                    $slaMet++;
                }
            } else {
                $slaMet++;
            }

            if ($repAt && $t->started_at && $t->started_at->greaterThanOrEqualTo($repAt)) {
                $responseMinutes[] = $repAt->floatDiffInMinutes($t->started_at);
            }

            $startRef = $t->started_at ?? $repAt;
            if ($startRef && $doneAt && $doneAt->greaterThanOrEqualTo($startRef)) {
                $resolutionHours[] = $startRef->floatDiffInHours($doneAt);
            }
        }

        // Also include incident escalation response time if user views incidents primarily
        if ($responseMinutes === [] && $user->can('incidents.view')) {
            $escalatedIncidents = (clone $incidentQuery)
                ->whereNotNull('escalated_at')
                ->latest('occurred_at')
                ->limit(100)
                ->get(['occurred_at', 'escalated_at']);

            foreach ($escalatedIncidents as $inc) {
                if ($inc->occurred_at && $inc->escalated_at && $inc->escalated_at->greaterThanOrEqualTo($inc->occurred_at)) {
                    $responseMinutes[] = $inc->occurred_at->floatDiffInMinutes($inc->escalated_at);
                }
            }
        }

        $slaCompliance = $slaTotal > 0 ? round(($slaMet / $slaTotal) * 100, 1) : 100.0;
        $avgResponseMinutes = count($responseMinutes) > 0 ? round(array_sum($responseMinutes) / count($responseMinutes), 1) : 0.0;
        $avgResolutionHours = count($resolutionHours) > 0 ? round(array_sum($resolutionHours) / count($resolutionHours), 1) : 0.0;

        // Pending Aging (average hours currently pending items have been waiting)
        $pendingDurationsHours = [];

        $pendingTickets = (clone $ticketQuery)
            ->where('status', TechnicianTicketStatus::PENDING->value)
            ->get(['pending_at', 'updated_at', 'created_at']);
        foreach ($pendingTickets as $pt) {
            $ref = $pt->pending_at ?? $pt->updated_at ?? $pt->created_at;
            if ($ref) {
                $pendingDurationsHours[] = max(0.0, $ref->floatDiffInHours($now));
            }
        }

        $pendingWos = (clone $woQuery)
            ->where(function (Builder $q): void {
                $q->where('status', WorkOrderStatus::PENDING_APPROVAL->value)
                    ->orWhereNotNull('waiting_parts_at');
            })
            ->get(['waiting_parts_at', 'updated_at', 'created_at']);
        foreach ($pendingWos as $pw) {
            $ref = $pw->waiting_parts_at ?? $pw->updated_at ?? $pw->created_at;
            if ($ref) {
                $pendingDurationsHours[] = max(0.0, $ref->floatDiffInHours($now));
            }
        }

        $pendingReplacements = (clone $replacementQuery)
            ->where('status', ReplacementStatus::PENDING_APPROVAL->value)
            ->get(['created_at']);
        foreach ($pendingReplacements as $pr) {
            if ($pr->created_at) {
                $pendingDurationsHours[] = max(0.0, $pr->created_at->floatDiffInHours($now));
            }
        }

        $pendingAgingHours = count($pendingDurationsHours) > 0
            ? round(array_sum($pendingDurationsHours) / count($pendingDurationsHours), 1)
            : 0.0;

        // Completed Activities 7-Day Trend
        $completedTrend = [];
        $completedLast7Days = 0;

        for ($i = 6; $i >= 0; $i--) {
            $day = $today->copy()->subDays($i);
            $dayStr = $day->toDateString();

            $woDone = (clone $woQuery)
                ->whereIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CLOSED->value])
                ->whereDate('completed_at', $dayStr)
                ->count();

            $cmDone = (clone $ticketQuery)
                ->where('status', TechnicianTicketStatus::CLOSED->value)
                ->whereNull('work_order_id')
                ->whereDate('closed_at', $dayStr)
                ->count();

            $incDone = (clone $incidentQuery)
                ->whereIn('status', [IncidentStatus::RESOLVED->value, IncidentStatus::CLOSED->value])
                ->whereDoesntHave('workOrder')
                ->whereDate('resolved_at', $dayStr)
                ->count();

            $dayTotal = $woDone + $cmDone + $incDone;
            $completedLast7Days += $dayTotal;

            $completedTrend[] = [
                'date' => $dayStr,
                'label' => $day->format('d M'),
                'count' => $dayTotal,
            ];
        }

        return [
            'active_workload' => $activeWorkloadCount,
            'open_wo_and_cm' => $openWoAndCmDeduplicated,
            'open_wo_count' => $openWoCount,
            'open_cm_count' => $openCmTicketsTotal,
            'standalone_open_cm_count' => $standaloneOpenCmCount,
            'linked_open_cm_count' => $linkedOpenCmCount,
            'active_incidents' => $activeIncidentsCount,
            'pending_approvals' => $pendingApprovalsCount,
            'overdue_activities' => $overdueActivitiesCount,
            'sla_compliance' => $slaCompliance,
            'sla_sample_size' => $slaTotal,
            'avg_response_time_minutes' => $avgResponseMinutes,
            'avg_resolution_time_hours' => $avgResolutionHours,
            'pending_aging_hours' => $pendingAgingHours,
            'pending_items_count' => count($pendingDurationsHours),
            'completed_last_7_days' => $completedLast7Days,
            'completed_trend' => $completedTrend,
        ];
    }

    /**
     * Build role-specific dashboard panels and metrics according to user authorization.
     *
     * @return array<string, mixed>
     */
    public function getRoleDashboardData(User $user, array $profile, array $globalKpis): array
    {
        $data = [];

        if ($profile['is_engineer']) {
            $data['surveillance_engineer'] = $this->buildSurveillanceEngineerData($user, $profile, $globalKpis);
        }

        if ($profile['is_executive_security']) {
            $data['executive_security'] = $this->buildExecutiveSecurityData($user, $profile);
        }

        if (in_array('operator', $profile['available_personas'], true)) {
            $data['operator'] = $this->buildOperatorData($user, $profile);
        }

        if (in_array('technician', $profile['available_personas'], true)) {
            $data['technician'] = $this->buildTechnicianData($user);
        }

        return $data;
    }

    /**
     * Section 2: Surveillance Engineer Dashboard (Technical Operations & Ticketing Control).
     *
     * @return array<string, mixed>
     */
    protected function buildSurveillanceEngineerData(User $user, array $profile, array $globalKpis): array
    {
        $today = Carbon::today();
        $now = Carbon::now();

        $totalWorkOrders = WorkOrder::count();
        $openWorkOrders = WorkOrder::whereIn('status', [
            WorkOrderStatus::DRAFT->value,
            WorkOrderStatus::SUBMITTED->value,
            WorkOrderStatus::ASSIGNED->value,
        ])->count();
        $inProgressWorkOrders = WorkOrder::where('status', WorkOrderStatus::IN_PROGRESS->value)->count();

        $openCmTickets = TechnicianTicket::whereIn('status', [
            TechnicianTicketStatus::OPEN->value,
            TechnicianTicketStatus::IN_PROGRESS->value,
            TechnicianTicketStatus::PENDING->value,
            TechnicianTicketStatus::RESOLVED->value,
        ])->count();

        $unassignedTickets = TechnicianTicket::whereIn('status', [
            TechnicianTicketStatus::OPEN->value,
            TechnicianTicketStatus::IN_PROGRESS->value,
            TechnicianTicketStatus::PENDING->value,
            TechnicianTicketStatus::RESOLVED->value,
        ])->whereNull('assigned_to')->count()
            + WorkOrder::whereIn('status', [
                WorkOrderStatus::DRAFT->value,
                WorkOrderStatus::SUBMITTED->value,
            ])->whereNull('assigned_to')->whereDoesntHave('ticket')->count();

        $overdueTickets = $globalKpis['overdue_activities'];

        $pendingUpdates = TechnicianTicket::where('status', TechnicianTicketStatus::PENDING->value)->count()
            + WorkOrder::where('status', WorkOrderStatus::PENDING_APPROVAL->value)->count();

        // Technician Workload breakdown
        $technicians = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['Technician', 'SRV Engineer', 'Surveillance Engineer']))
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $woCountsByTech = WorkOrder::selectRaw('assigned_to, status, count(*) as total')
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to', 'status')
            ->get()
            ->groupBy('assigned_to');

        $ticketCountsByTech = TechnicianTicket::selectRaw('assigned_to, status, count(*) as total')
            ->whereNotNull('assigned_to')
            ->groupBy('assigned_to', 'status')
            ->get()
            ->groupBy('assigned_to');

        $technicianWorkload = $technicians->map(function (User $tech) use ($woCountsByTech, $ticketCountsByTech): array {
            $woRows = $woCountsByTech->get($tech->id, collect());
            $ticketRows = $ticketCountsByTech->get($tech->id, collect());

            $woMap = $woRows->mapWithKeys(fn ($row) => [
                ($row->status instanceof \BackedEnum ? $row->status->value : (string) $row->status) => (int) $row->total,
            ]);
            $ticketMap = $ticketRows->mapWithKeys(fn ($row) => [
                ($row->status instanceof \BackedEnum ? $row->status->value : (string) $row->status) => (int) $row->total,
            ]);

            $activeWos = (int) ($woMap[WorkOrderStatus::ASSIGNED->value] ?? 0)
                + (int) ($woMap[WorkOrderStatus::IN_PROGRESS->value] ?? 0)
                + (int) ($woMap[WorkOrderStatus::PENDING_APPROVAL->value] ?? 0);

            $activeTickets = (int) ($ticketMap[TechnicianTicketStatus::OPEN->value] ?? 0)
                + (int) ($ticketMap[TechnicianTicketStatus::IN_PROGRESS->value] ?? 0)
                + (int) ($ticketMap[TechnicianTicketStatus::PENDING->value] ?? 0);

            $inProgress = (int) ($woMap[WorkOrderStatus::IN_PROGRESS->value] ?? 0)
                + (int) ($ticketMap[TechnicianTicketStatus::IN_PROGRESS->value] ?? 0);

            $pending = (int) ($woMap[WorkOrderStatus::PENDING_APPROVAL->value] ?? 0)
                + (int) ($ticketMap[TechnicianTicketStatus::PENDING->value] ?? 0);

            $completed = (int) ($woMap[WorkOrderStatus::COMPLETED->value] ?? 0)
                + (int) ($woMap[WorkOrderStatus::CLOSED->value] ?? 0)
                + (int) ($ticketMap[TechnicianTicketStatus::CLOSED->value] ?? 0);

            return [
                'id' => $tech->id,
                'name' => $tech->name,
                'active_wos' => $activeWos,
                'active_tickets' => $activeTickets,
                'in_progress' => $inProgress,
                'pending' => $pending,
                'completed' => $completed,
                'total_active' => $activeWos + $activeTickets,
            ];
        })->values()->all();

        // Equipment Replacement Activities
        $replacementActivities = $user->can('work-orders.view')
            ? EquipmentReplacement::with(['workOrder', 'oldAsset', 'newAsset', 'requestedItem', 'requester'])
                ->latest('updated_at')
                ->limit(6)
                ->get()
            : collect();

        // Active PM Activities
        $activePmSchedules = $user->can('pm-schedules.view')
            ? PmSchedule::with(['location', 'asset'])
                ->where('status', PmScheduleStatus::ACTIVE->value)
                ->orderBy('due_date')
                ->limit(6)
                ->get()
            : collect();

        $activePmWorkOrdersCount = $user->can('work-orders.view')
            ? WorkOrder::where('type', 'PM')
                ->whereNotIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CLOSED->value, WorkOrderStatus::CANCELLED->value])
                ->count()
            : 0;

        // Ticket Escalations
        $ticketEscalations = TechnicianTicket::with(['reporter', 'assignee', 'workOrder', 'incident'])
            ->where(function (Builder $q): void {
                $q->whereNotNull('work_order_id')
                    ->orWhereNotNull('incident_id');
            })
            ->latest('updated_at')
            ->limit(6)
            ->get();

        // Recently Updated Tickets
        $recentlyUpdatedTickets = TechnicianTicket::with(['reporter', 'assignee', 'location', 'workOrder'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        return [
            'total_work_orders' => $totalWorkOrders,
            'open_work_orders' => $openWorkOrders,
            'in_progress_work_orders' => $inProgressWorkOrders,
            'open_cm_tickets' => $openCmTickets,
            'unassigned_tickets' => $unassignedTickets,
            'overdue_tickets' => $overdueTickets,
            'pending_updates' => $pendingUpdates,
            'sla_performance' => $globalKpis['sla_compliance'],
            'technician_workload' => $technicianWorkload,
            'replacement_activities' => $replacementActivities,
            'active_pm_schedules' => $activePmSchedules,
            'active_pm_work_orders_count' => $activePmWorkOrdersCount,
            'ticket_escalations' => $ticketEscalations,
            'recently_updated_tickets' => $recentlyUpdatedTickets,
        ];
    }

    /**
     * Section 3: Executive Security Dashboard (Security Operations Oversight & 4-Team Visibility).
     *
     * @return array<string, mixed>
     */
    protected function buildExecutiveSecurityData(User $user, array $profile): array
    {
        $incQuery = $this->scopedIncidentsQuery($user, $profile);

        $totalActiveIncidents = (clone $incQuery)->whereIn('status', IncidentStatus::openValues())->count();
        $newIncidents = (clone $incQuery)->where('status', IncidentStatus::OPEN->value)->count();
        $underInvestigation = (clone $incQuery)->whereIn('status', [
            IncidentStatus::INVESTIGATING->value,
            IncidentStatus::MONITORING->value,
        ])->count();

        $awaitingFollowUp = (clone $incQuery)
            ->whereIn('status', IncidentStatus::openValues())
            ->where(function (Builder $q): void {
                $q->where('status', IncidentStatus::MONITORING->value)
                    ->orWhereHas('stakeholders', fn (Builder $sq) => $sq->whereIn('status', [
                        StakeholderStatus::CONTACTED->value,
                        StakeholderStatus::ACKNOWLEDGED->value,
                        StakeholderStatus::IN_PROGRESS->value,
                        StakeholderStatus::MONITORING->value,
                    ]));
            })
            ->count();

        $pendingStakeholderActions = IncidentStakeholder::whereHas('incident', function (Builder $iq): void {
            $iq->whereIn('status', IncidentStatus::openValues());
        })->whereIn('status', [
            StakeholderStatus::CONTACTED->value,
            StakeholderStatus::ACKNOWLEDGED->value,
            StakeholderStatus::IN_PROGRESS->value,
            StakeholderStatus::MONITORING->value,
        ])->count();

        $escalatedIncidents = (clone $incQuery)->where(function (Builder $q): void {
            $q->where('status', IncidentStatus::ESCALATED->value)
                ->orWhereNotNull('escalated_at');
        })->count();

        $totalIncidentsAll = (clone $incQuery)->count();
        $resolvedCount = (clone $incQuery)->where('status', IncidentStatus::RESOLVED->value)->count();
        $closedCount = (clone $incQuery)->where('status', IncidentStatus::CLOSED->value)->count();
        $verifiedCount = (clone $incQuery)->whereNotNull('supervisor_verified_at')->count();
        $resolutionRate = $totalIncidentsAll > 0
            ? round((($resolvedCount + $closedCount) / $totalIncidentsAll) * 100, 1)
            : 0.0;

        // Four Security Teams Activity Summary (TEAM_A, TEAM_B, TEAM_C, TEAM_D)
        $teams = ShiftTeam::with(['officers' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('code')
            ->get();

        $teamSummaries = $teams->map(function (ShiftTeam $team): array {
            $officerUserIds = $team->officers->pluck('user_id')->filter()->values()->all();

            $activeIncidentsForTeam = Incident::whereIn('status', IncidentStatus::openValues())
                ->where(function (Builder $q) use ($team, $officerUserIds): void {
                    $q->where('operational_team_id', $team->id);
                    if ($officerUserIds !== []) {
                        $q->orWhereIn('reported_by', $officerUserIds);
                    }
                })
                ->count();

            $totalIncidentsForTeam = Incident::where(function (Builder $q) use ($team, $officerUserIds): void {
                $q->where('operational_team_id', $team->id);
                if ($officerUserIds !== []) {
                    $q->orWhereIn('reported_by', $officerUserIds);
                }
            })->count();

            $latestHandover = IntegratedHandover::with(['currentOfficer'])
                ->where('current_team_id', $team->id)
                ->latest('id')
                ->first();

            return [
                'id' => $team->id,
                'code' => $team->code,
                'name' => $team->name,
                'officers_count' => $team->officers->count(),
                'officers_names' => $team->officers->pluck('name')->join(', ') ?: 'Unassigned',
                'active_incidents' => $activeIncidentsForTeam,
                'total_incidents' => $totalIncidentsForTeam,
                'on_duty' => $latestHandover && $latestHandover->active_team_id === $team->id,
                'latest_handover_status' => $latestHandover?->status?->label() ?? 'No Handover Record',
                'latest_handover_number' => $latestHandover?->handover_number,
            ];
        })->values()->all();

        $recentSecurityActivities = IncidentEvent::with(['incident', 'actor'])
            ->latest('id')
            ->limit(8)
            ->get();

        return [
            'total_active_incidents' => $totalActiveIncidents,
            'new_incidents' => $newIncidents,
            'incidents_under_investigation' => $underInvestigation,
            'incidents_awaiting_followup' => $awaitingFollowUp,
            'pending_stakeholder_actions' => $pendingStakeholderActions,
            'escalated_incidents' => $escalatedIncidents,
            'resolution_stats' => [
                'total' => $totalIncidentsAll,
                'resolved' => $resolvedCount,
                'closed' => $closedCount,
                'verified' => $verifiedCount,
                'resolution_rate' => $resolutionRate,
            ],
            'team_activity_summary' => $teamSummaries,
            'recent_security_activities' => $recentSecurityActivities,
        ];
    }

    /**
     * Section 4: Operator Dashboard (Control Room Daily Operations).
     *
     * @return array<string, mixed>
     */
    protected function buildOperatorData(User $user, array $profile): array
    {
        $today = Carbon::today();
        $incQuery = $this->scopedIncidentsQuery($user, $profile);

        $activeIncidents = (clone $incQuery)->whereIn('status', IncidentStatus::openValues())->count();
        $incidentsReportedToday = (clone $incQuery)->whereDate('occurred_at', $today)->count();

        $pendingIncidentFollowUp = (clone $incQuery)
            ->whereIn('status', IncidentStatus::openValues())
            ->where(function (Builder $q): void {
                $q->whereIn('status', [IncidentStatus::OPEN->value, IncidentStatus::MONITORING->value])
                    ->orWhereHas('stakeholders', fn (Builder $sq) => $sq->whereIn('status', [
                        StakeholderStatus::CONTACTED->value,
                        StakeholderStatus::ACKNOWLEDGED->value,
                        StakeholderStatus::IN_PROGRESS->value,
                        StakeholderStatus::MONITORING->value,
                    ]));
            })
            ->count();

        $readinessSummary = $this->readinessService->getDashboardSummary();
        $activeReadinessIssues = $this->readinessService->getActiveIssues();

        // Shift Handover Status for Operator's Team or Overall Control Room
        $handoverQuery = IntegratedHandover::with(['currentTeam', 'currentOfficer', 'previousTeam', 'nextTeam']);
        if ($profile['team_id']) {
            $handoverQuery->where(function (Builder $q) use ($profile): void {
                $q->where('current_team_id', $profile['team_id'])
                    ->orWhere('previous_team_id', $profile['team_id'])
                    ->orWhere('next_team_id', $profile['team_id']);
            });
        }
        $latestHandover = $handoverQuery->latest('id')->first();
        $pendingHandoversCount = IntegratedHandover::whereIn('status', [
            IntegratedHandoverStatus::DRAFT->value,
            IntegratedHandoverStatus::READY_FOR_HANDOVER->value,
        ])->when($profile['team_id'], fn (Builder $q) => $q->where(function (Builder $sq) use ($profile): void {
            $sq->where('current_team_id', $profile['team_id'])
                ->orWhere('next_team_id', $profile['team_id']);
        }))->count();

        // Visitor & Access Observation Records (derived from actual control room access/visitor observation incidents)
        $visitorAccessRecords = (clone $incQuery)
            ->with(['location', 'reporter'])
            ->whereIn('incident_type', [
                IncidentType::UNAUTHORIZED_ACCESS->value,
                IncidentType::SUSPICIOUS_ACTIVITY->value,
                IncidentType::SHIFT_OBSERVATION->value,
                IncidentType::OPERATIONAL_OBSERVATION->value,
            ])
            ->latest('occurred_at')
            ->limit(5)
            ->get();

        // CCTV Footage Requests & Pending Footage Requests
        $footageRequestsCount = (clone $incQuery)
            ->where(function (Builder $q): void {
                $q->whereIn('footage_availability', [
                    FootageAvailability::AVAILABLE->value,
                    FootageAvailability::PENDING->value,
                ])->orWhereNotNull('footage_reference');
            })
            ->count();

        $pendingFootageRequestsCount = (clone $incQuery)
            ->where('footage_availability', FootageAvailability::PENDING->value)
            ->count();

        $pendingFootageList = (clone $incQuery)
            ->with(['location'])
            ->where('footage_availability', FootageAvailability::PENDING->value)
            ->latest('occurred_at')
            ->limit(5)
            ->get();

        // My Reported Incidents & Tickets
        $myReportedIncidents = Incident::with(['location', 'shift'])
            ->where('reported_by', $user->id)
            ->latest('occurred_at')
            ->limit(5)
            ->get();

        $myReportedIncidentsCount = Incident::where('reported_by', $user->id)->count();

        // Team Operational Activities
        $teamActivities = (clone $incQuery)
            ->with(['location', 'reporter', 'operationalTeam'])
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $dedicatedVisitCount = RoomVisitLog::count();
        $dedicatedFootageTotal = FootageRequest::count();
        $dedicatedFootagePending = FootageRequest::whereNotIn('status', [
            FootageRequestStatus::DELIVERED->value,
            FootageRequestStatus::COMPLETED->value,
            FootageRequestStatus::REJECTED->value,
        ])->count();

        return [
            'active_incidents' => $activeIncidents,
            'incidents_reported_today' => $incidentsReportedToday,
            'pending_incident_followup' => $pendingIncidentFollowUp,
            'readiness_summary' => $readinessSummary,
            'active_readiness_issues' => $activeReadinessIssues,
            'latest_handover' => $latestHandover,
            'pending_handovers_count' => $pendingHandoversCount,
            'visitor_records_count' => $visitorAccessRecords->count() + $dedicatedVisitCount,
            'visitor_records' => $visitorAccessRecords,
            'cctv_footage_requests' => $footageRequestsCount + $dedicatedFootageTotal,
            'pending_footage_requests' => $pendingFootageRequestsCount + $dedicatedFootagePending,
            'pending_footage_list' => $pendingFootageList,
            'my_reported_incidents_count' => $myReportedIncidentsCount,
            'my_reported_incidents' => $myReportedIncidents,
            'team_operational_activities' => $teamActivities,
        ];
    }

    /**
     * Section 5: Technician Dashboard (Technical Work Execution — strictly scoped to logged-in technician).
     *
     * @return array<string, mixed>
     */
    protected function buildTechnicianData(User $user): array
    {
        $today = Carbon::today();
        $next7Days = $today->copy()->addDays(7);

        $openWoStatuses = [
            WorkOrderStatus::ASSIGNED->value,
            WorkOrderStatus::IN_PROGRESS->value,
            WorkOrderStatus::PENDING_APPROVAL->value,
        ];

        $openTicketStatuses = [
            TechnicianTicketStatus::OPEN->value,
            TechnicianTicketStatus::IN_PROGRESS->value,
            TechnicianTicketStatus::PENDING->value,
            TechnicianTicketStatus::RESOLVED->value,
        ];

        $myAssignedWosCount = WorkOrder::where('assigned_to', $user->id)
            ->whereIn('status', $openWoStatuses)
            ->count();

        $myAssignedTicketsCount = TechnicianTicket::where('assigned_to', $user->id)
            ->whereIn('status', $openTicketStatuses)
            ->count();

        $tasksDueToday = WorkOrder::where('assigned_to', $user->id)
            ->whereIn('status', $openWoStatuses)
            ->whereDate('due_date', $today)
            ->count()
            + TechnicianTicket::where('assigned_to', $user->id)
                ->whereIn('status', $openTicketStatuses)
                ->whereNull('work_order_id')
                ->whereDate('expected_follow_up_date', $today)
                ->count();

        $inProgressTasks = WorkOrder::where('assigned_to', $user->id)
            ->where('status', WorkOrderStatus::IN_PROGRESS->value)
            ->count()
            + TechnicianTicket::where('assigned_to', $user->id)
                ->where('status', TechnicianTicketStatus::IN_PROGRESS->value)
                ->whereNull('work_order_id')
                ->count();

        $pendingTasks = WorkOrder::where('assigned_to', $user->id)
            ->where(function (Builder $q): void {
                $q->where('status', WorkOrderStatus::PENDING_APPROVAL->value)
                    ->orWhereNotNull('waiting_parts_at');
            })
            ->count()
            + TechnicianTicket::where('assigned_to', $user->id)
                ->where('status', TechnicianTicketStatus::PENDING->value)
                ->whereNull('work_order_id')
                ->count();

        $overdueTasks = WorkOrder::where('assigned_to', $user->id)
            ->whereIn('status', $openWoStatuses)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->count()
            + TechnicianTicket::where('assigned_to', $user->id)
                ->whereIn('status', $openTicketStatuses)
                ->whereNull('work_order_id')
                ->whereNotNull('expected_follow_up_date')
                ->whereDate('expected_follow_up_date', '<', $today)
                ->count();

        $upcomingDeadlines = WorkOrder::with(['location', 'asset'])
            ->where('assigned_to', $user->id)
            ->whereIn('status', $openWoStatuses)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [$today->toDateString(), $next7Days->toDateString()])
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        $replacementAssignments = EquipmentReplacement::with(['workOrder', 'oldAsset', 'newAsset', 'requestedItem'])
            ->where(function (Builder $q) use ($user): void {
                $q->where('requester_id', $user->id)
                    ->orWhere('installed_by', $user->id)
                    ->orWhereHas('workOrder', fn (Builder $wq) => $wq->where('assigned_to', $user->id));
            })
            ->latest('updated_at')
            ->limit(5)
            ->get();

        $pendingPartsCount = TechnicianTicket::where('assigned_to', $user->id)
            ->where('status', TechnicianTicketStatus::PENDING->value)
            ->where('pending_reason', TicketPendingReason::WAITING_FOR_SPARE_PART->value)
            ->count()
            + WorkOrder::where('assigned_to', $user->id)
                ->whereNotNull('waiting_parts_at')
                ->whereIn('status', $openWoStatuses)
                ->count()
            + EquipmentReplacement::whereHas('workOrder', fn (Builder $wq) => $wq->where('assigned_to', $user->id))
                ->whereIn('status', [ReplacementStatus::PENDING_APPROVAL->value, ReplacementStatus::APPROVED->value, ReplacementStatus::STOCK_ISSUED->value])
                ->count();

        $tasksAwaitingVerification = WorkOrder::where('assigned_to', $user->id)
            ->whereIn('status', [WorkOrderStatus::PENDING_APPROVAL->value, WorkOrderStatus::COMPLETED->value])
            ->count();

        $recentlyCompletedWork = WorkOrder::with(['location', 'asset'])
            ->where('assigned_to', $user->id)
            ->whereIn('status', [WorkOrderStatus::COMPLETED->value, WorkOrderStatus::CLOSED->value])
            ->latest('completed_at')
            ->limit(5)
            ->get();

        return [
            'my_assigned_work_orders' => $myAssignedWosCount,
            'my_assigned_cm_tickets' => $myAssignedTicketsCount,
            'tasks_due_today' => $tasksDueToday,
            'in_progress_tasks' => $inProgressTasks,
            'pending_tasks' => $pendingTasks,
            'overdue_tasks' => $overdueTasks,
            'upcoming_deadlines' => $upcomingDeadlines,
            'replacement_assignments' => $replacementAssignments,
            'pending_parts_count' => $pendingPartsCount,
            'tasks_awaiting_verification' => $tasksAwaitingVerification,
            'recently_completed_work' => $recentlyCompletedWork,
        ];
    }

    /**
     * Section 6 & 7: Consolidate Live Operational Activities across all authorized modules
     * with Activity Classification, Search, Filters, Sorting, and Pagination.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     paginator: LengthAwarePaginator,
     *     classification_counts: array<string, int>,
     * }
     */
    public function getLiveActivities(User $user, array $profile, array $filters = [], int $perPage = 15): array
    {
        $now = Carbon::now();
        $today = Carbon::today();
        $items = collect();

        $moduleFilter = $filters['module'] ?? '';

        // 1 & 2. Work Orders & Preventive Maintenance
        if ($user->can('work-orders.view') && in_array($moduleFilter, ['', 'work_orders', 'preventive_maintenance', 'approval_processes'], true)) {
            $wos = $this->scopedWorkOrdersQuery($user, $profile)
                ->with(['location', 'creator', 'assignee', 'operationalTeam'])
                ->latest('updated_at')
                ->limit(150)
                ->get();

            foreach ($wos as $wo) {
                $isPm = strtoupper((string) $wo->type) === 'PM';
                $modKey = $isPm ? 'preventive_maintenance' : 'work_orders';
                $modLabel = $isPm ? 'Preventive Maintenance' : 'Work Order';

                if ($moduleFilter === 'approval_processes' && $wo->status !== WorkOrderStatus::PENDING_APPROVAL) {
                    continue;
                }
                if ($moduleFilter === 'work_orders' && $isPm) {
                    continue;
                }
                if ($moduleFilter === 'preventive_maintenance' && ! $isPm) {
                    continue;
                }

                $isOverdue = ! in_array($wo->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED], true)
                    && $wo->due_date !== null
                    && $wo->due_date->lt($today);

                $isSlaRisk = ! $isOverdue
                    && ! in_array($wo->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED], true)
                    && $wo->due_date !== null
                    && $wo->due_date->isSameDay($today);

                $isUnassigned = in_array($wo->status, [WorkOrderStatus::DRAFT, WorkOrderStatus::SUBMITTED], true)
                    && $wo->assigned_to === null;

                $noRecentUpdate = ! in_array($wo->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED], true)
                    && $wo->updated_at !== null
                    && $wo->updated_at->lt($now->copy()->subHours(24));

                [$classification, $substate] = $this->classifyWorkOrder($wo, $isOverdue, $isSlaRisk, $isUnassigned, $noRecentUpdate);

                $pendingStart = $wo->waiting_parts_at ?? $wo->created_at;
                $isTerminal = in_array($wo->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED], true);

                $items->push([
                    'uid' => 'wo-'.$wo->id,
                    'reference_number' => $wo->wo_number,
                    'module_key' => $wo->status === WorkOrderStatus::PENDING_APPROVAL && $moduleFilter === 'approval_processes' ? 'approval_processes' : $modKey,
                    'activity_type' => $wo->status === WorkOrderStatus::PENDING_APPROVAL ? 'Approval Process (WO)' : $modLabel,
                    'title' => $wo->title,
                    'site_zone' => $wo->location?->name ?? 'General Site',
                    'requester' => $wo->creator?->name ?? 'System',
                    'assigned_person_team' => $wo->assignee?->name ?? ($wo->operationalTeam?->name ?? 'Unassigned'),
                    'team_id' => $wo->operational_team_id,
                    'status_key' => $wo->status->value,
                    'status_label' => $wo->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => strtolower($wo->priority->value),
                    'priority_label' => $wo->priority->label(),
                    'created_at' => $wo->created_at,
                    'updated_at' => $wo->updated_at ?? $wo->created_at,
                    'pending_duration_minutes' => (! $isTerminal && $pendingStart) ? (int) $pendingStart->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $pendingStart) ? $pendingStart->diffForHumans($now, true) : '—',
                    'sla_deadline' => $wo->due_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $wo->due_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => $isOverdue,
                    'detail_url' => route('work-orders.show', $wo),
                ]);
            }
        }

        // 3. Corrective Maintenance (Technician Tickets)
        if ($user->can('technician-tickets.view') && in_array($moduleFilter, ['', 'corrective_maintenance'], true)) {
            $tickets = $this->scopedTicketsQuery($user, $profile)
                ->with(['location', 'reporter', 'assignee', 'incident.operationalTeam'])
                ->latest('updated_at')
                ->limit(150)
                ->get();

            foreach ($tickets as $ticket) {
                $isTerminal = $ticket->status === TechnicianTicketStatus::CLOSED;
                $isOverdue = ! $isTerminal
                    && $ticket->expected_follow_up_date !== null
                    && $ticket->expected_follow_up_date->lt($today);

                $isSlaRisk = ! $isOverdue
                    && ! $isTerminal
                    && $ticket->expected_follow_up_date !== null
                    && $ticket->expected_follow_up_date->isSameDay($today);

                $isUnassigned = ! $isTerminal && $ticket->assigned_to === null;
                $noRecentUpdate = ! $isTerminal && $ticket->updated_at !== null && $ticket->updated_at->lt($now->copy()->subHours(24));

                [$classification, $substate] = $this->classifyTicket($ticket, $isOverdue, $isSlaRisk, $isUnassigned, $noRecentUpdate);

                $siteZone = $ticket->zone
                    ? trim($ticket->zone.($ticket->subzone ? ' · '.$ticket->subzone : ''))
                    : ($ticket->location?->name ?? 'Control Room');

                $pendingStart = $ticket->pending_at ?? $ticket->reported_at ?? $ticket->created_at;

                $items->push([
                    'uid' => 'cm-'.$ticket->id,
                    'reference_number' => $ticket->ticket_number,
                    'module_key' => 'corrective_maintenance',
                    'activity_type' => 'Corrective Maintenance',
                    'title' => $ticket->title,
                    'site_zone' => $siteZone,
                    'requester' => $ticket->reporter?->name ?? 'Operator',
                    'assigned_person_team' => $ticket->assignee?->name ?? 'Unassigned',
                    'team_id' => $ticket->incident?->operational_team_id,
                    'status_key' => $ticket->status->value,
                    'status_label' => $ticket->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => strtolower($ticket->priority->value),
                    'priority_label' => $ticket->priority->label(),
                    'created_at' => $ticket->reported_at ?? $ticket->created_at,
                    'updated_at' => $ticket->updated_at ?? $ticket->created_at,
                    'pending_duration_minutes' => (! $isTerminal && $pendingStart) ? (int) $pendingStart->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $pendingStart) ? $pendingStart->diffForHumans($now, true) : '—',
                    'sla_deadline' => $ticket->expected_follow_up_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $ticket->expected_follow_up_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => $isOverdue,
                    'detail_url' => route('technician-tickets.show', $ticket),
                ]);
            }
        }

        // 4. Incident Reports
        if ($user->can('incidents.view') && in_array($moduleFilter, ['', 'incident_reports'], true)) {
            $incidents = $this->scopedIncidentsQuery($user, $profile)
                ->with(['location', 'reporter', 'operationalTeam', 'operationalOfficer'])
                ->latest('updated_at')
                ->limit(150)
                ->get();

            foreach ($incidents as $inc) {
                $isTerminal = in_array($inc->status, [IncidentStatus::RESOLVED, IncidentStatus::CLOSED], true);
                $noRecentUpdate = ! $isTerminal && $inc->updated_at !== null && $inc->updated_at->lt($now->copy()->subHours(24));

                [$classification, $substate] = $this->classifyIncident($inc, $noRecentUpdate);

                $assignedDisplay = $inc->operationalTeam?->name
                    ? $inc->operationalTeam->name.($inc->operationalOfficer ? ' · '.$inc->operationalOfficer->name : '')
                    : ($inc->reporter?->name ?? 'Security Control Room');

                $refTime = $inc->occurred_at ?? $inc->created_at;

                $items->push([
                    'uid' => 'inc-'.$inc->id,
                    'reference_number' => $inc->incident_number ?? ('INC-'.$inc->id),
                    'module_key' => 'incident_reports',
                    'activity_type' => 'Incident Report',
                    'title' => $inc->title,
                    'site_zone' => $inc->location?->name ?? 'Surveillance Area',
                    'requester' => $inc->reporter?->name ?? 'Operator',
                    'assigned_person_team' => $assignedDisplay,
                    'team_id' => $inc->operational_team_id,
                    'status_key' => $inc->status->value,
                    'status_label' => $inc->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => strtolower($inc->severity->value),
                    'priority_label' => ucfirst($inc->severity->value),
                    'created_at' => $refTime,
                    'updated_at' => $inc->updated_at ?? $refTime,
                    'pending_duration_minutes' => (! $isTerminal && $refTime) ? (int) $refTime->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $refTime) ? $refTime->diffForHumans($now, true) : '—',
                    'sla_deadline' => $inc->shift_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $inc->shift_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => false,
                    'detail_url' => route('incidents.show', $inc),
                ]);
            }
        }

        // 5 & 6. Equipment Replacement & Approval Processes
        if (! $profile['is_operator'] && $user->can('work-orders.view') && in_array($moduleFilter, ['', 'equipment_replacement', 'approval_processes'], true)) {
            $replacements = $this->scopedReplacementsQuery($user, $profile)
                ->with(['workOrder.location', 'workOrder.assignee', 'requestedItem', 'requester'])
                ->latest('updated_at')
                ->limit(100)
                ->get();

            foreach ($replacements as $rep) {
                if ($moduleFilter === 'approval_processes' && $rep->status !== ReplacementStatus::PENDING_APPROVAL) {
                    continue;
                }

                $isTerminal = in_array($rep->status, [ReplacementStatus::INSTALLED, ReplacementStatus::REJECTED, ReplacementStatus::CANCELLED], true);
                $classification = match ($rep->status) {
                    ReplacementStatus::PENDING_APPROVAL => 'pending',
                    ReplacementStatus::APPROVED, ReplacementStatus::STOCK_ISSUED => 'active',
                    default => 'completed',
                };
                $substate = match ($rep->status) {
                    ReplacementStatus::PENDING_APPROVAL => 'Awaiting Approval',
                    ReplacementStatus::APPROVED, ReplacementStatus::STOCK_ISSUED => 'In Progress',
                    default => 'Completed',
                };

                $items->push([
                    'uid' => 'rep-'.$rep->id,
                    'reference_number' => $rep->replacement_number,
                    'module_key' => $rep->status === ReplacementStatus::PENDING_APPROVAL && $moduleFilter === 'approval_processes' ? 'approval_processes' : 'equipment_replacement',
                    'activity_type' => $rep->status === ReplacementStatus::PENDING_APPROVAL ? 'Approval Process (Replacement)' : 'Equipment Replacement',
                    'title' => ($rep->requestedItem?->name ?? 'Equipment Replacement').' — '.$rep->reason,
                    'site_zone' => $rep->workOrder?->location?->name ?? 'Warehouse / Site',
                    'requester' => $rep->requester?->name ?? 'Technician',
                    'assigned_person_team' => $rep->workOrder?->assignee?->name ?? 'Supervisor Review',
                    'team_id' => null,
                    'status_key' => $rep->status->value,
                    'status_label' => $rep->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => strtolower($rep->workOrder?->priority?->value ?? 'medium'),
                    'priority_label' => $rep->workOrder?->priority?->label() ?? 'Medium',
                    'created_at' => $rep->created_at,
                    'updated_at' => $rep->updated_at ?? $rep->created_at,
                    'pending_duration_minutes' => (! $isTerminal && $rep->created_at) ? (int) $rep->created_at->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $rep->created_at) ? $rep->created_at->diffForHumans($now, true) : '—',
                    'sla_deadline' => $rep->workOrder?->due_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $rep->workOrder?->due_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => false,
                    'detail_url' => route('replacements.show', $rep),
                ]);
            }
        }

        // 7. Shift Handover
        if ($user->can('shift-handovers.view') && in_array($moduleFilter, ['', 'shift_handover'], true)) {
            $handoverQuery = IntegratedHandover::with(['currentTeam', 'currentOfficer', 'nextTeam', 'creator']);
            if ($profile['is_operator'] && $profile['team_id']) {
                $handoverQuery->where(function (Builder $q) use ($profile): void {
                    $q->where('current_team_id', $profile['team_id'])
                        ->orWhere('previous_team_id', $profile['team_id'])
                        ->orWhere('next_team_id', $profile['team_id']);
                });
            }

            $handovers = $handoverQuery->latest('updated_at')->limit(60)->get();

            foreach ($handovers as $ho) {
                $isTerminal = $ho->status === IntegratedHandoverStatus::COMPLETED;
                $classification = match ($ho->status) {
                    IntegratedHandoverStatus::READY_FOR_HANDOVER => 'pending',
                    IntegratedHandoverStatus::DRAFT, IntegratedHandoverStatus::ACKNOWLEDGED, IntegratedHandoverStatus::IN_PROGRESS => 'active',
                    IntegratedHandoverStatus::COMPLETED => 'completed',
                };
                $substate = match ($ho->status) {
                    IntegratedHandoverStatus::READY_FOR_HANDOVER => 'Awaiting User Response',
                    IntegratedHandoverStatus::COMPLETED => 'Completed',
                    default => 'In Progress',
                };

                $items->push([
                    'uid' => 'ho-'.$ho->id,
                    'reference_number' => $ho->handover_number ?? ('HO-'.$ho->id),
                    'module_key' => 'shift_handover',
                    'activity_type' => 'Shift Handover',
                    'title' => 'Shift Duty Handover — '.($ho->currentTeam?->name ?? 'Control Room'),
                    'site_zone' => 'Control Room',
                    'requester' => $ho->currentOfficer?->name ?? ($ho->creator?->name ?? 'Operator'),
                    'assigned_person_team' => $ho->nextTeam?->name ?? ($ho->currentTeam?->name ?? 'Incoming Team'),
                    'team_id' => $ho->current_team_id,
                    'status_key' => $ho->status->value,
                    'status_label' => $ho->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => 'medium',
                    'priority_label' => 'Medium',
                    'created_at' => $ho->created_at,
                    'updated_at' => $ho->updated_at ?? $ho->created_at,
                    'pending_duration_minutes' => (! $isTerminal && $ho->created_at) ? (int) $ho->created_at->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $ho->created_at) ? $ho->created_at->diffForHumans($now, true) : '—',
                    'sla_deadline' => $ho->shift_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $ho->shift_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => false,
                    'detail_url' => route('integrated-handovers.show', $ho),
                ]);
            }
        }

        // 8. Stakeholder Follow-up
        if ($user->can('incidents.view') && ! $profile['is_technician'] && in_array($moduleFilter, ['', 'stakeholder_followup'], true)) {
            $stkQuery = IncidentStakeholder::with(['incident.location', 'incident.operationalTeam', 'updater'])
                ->whereNotIn('status', [StakeholderStatus::NOT_CONTACTED->value, StakeholderStatus::NOT_REQUIRED->value]);

            if ($profile['is_operator'] && $profile['team_id']) {
                $stkQuery->whereHas('incident', function (Builder $iq) use ($user, $profile): void {
                    $iq->where('operational_team_id', $profile['team_id'])
                        ->orWhereNull('operational_team_id')
                        ->orWhere('reported_by', $user->id);
                });
            }

            $stakeholders = $stkQuery->latest('updated_at')->limit(80)->get();

            foreach ($stakeholders as $stk) {
                if (! $stk->incident) {
                    continue;
                }
                $isTerminal = $stk->status === StakeholderStatus::RESOLVED;
                $classification = $isTerminal ? 'completed' : 'pending';
                $substate = $isTerminal ? 'Resolved' : 'Awaiting Stakeholder';
                $refTime = $stk->escalated_at ?? $stk->created_at;

                $items->push([
                    'uid' => 'stk-'.$stk->id,
                    'reference_number' => ($stk->incident->incident_number ?? 'INC-'.$stk->incident_id).'/'.$stk->department,
                    'module_key' => 'stakeholder_followup',
                    'activity_type' => 'Stakeholder Follow-up',
                    'title' => $stk->department.': '.($stk->action_summary ?: $stk->incident->title),
                    'site_zone' => $stk->incident->location?->name ?? 'Surveillance Area',
                    'requester' => $stk->updater?->name ?? 'Security Control Room',
                    'assigned_person_team' => $stk->pic_name ? "{$stk->department} ({$stk->pic_name})" : $stk->department,
                    'team_id' => $stk->incident->operational_team_id,
                    'status_key' => $stk->status->value,
                    'status_label' => $stk->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => strtolower($stk->incident->severity->value),
                    'priority_label' => ucfirst($stk->incident->severity->value),
                    'created_at' => $refTime,
                    'updated_at' => $stk->updated_at ?? $refTime,
                    'pending_duration_minutes' => (! $isTerminal && $refTime) ? (int) $refTime->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $refTime) ? $refTime->diffForHumans($now, true) : '—',
                    'sla_deadline' => $stk->incident->shift_date?->format('Y-m-d') ?? '—',
                    'sla_deadline_sort' => $stk->incident->shift_date?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => false,
                    'detail_url' => route('incidents.show', $stk->incident),
                ]);
            }
        }

        // 9. Footage Requests
        if ($user->can('footage-requests.view') && ! $profile['is_technician'] && in_array($moduleFilter, ['', 'footage_requests'], true)) {
            $footageQuery = FootageRequest::with(['requester', 'assignedEngineer', 'operationalTeam']);

            if ($profile['is_operator'] && $profile['team_id']) {
                $footageQuery->where(function (Builder $q) use ($user, $profile): void {
                    $q->where('operational_team_id', $profile['team_id'])
                        ->orWhereNull('operational_team_id')
                        ->orWhere('requested_by', $user->id);
                });
            }

            $footageRequests = $footageQuery->latest('updated_at')->limit(80)->get();

            foreach ($footageRequests as $fr) {
                $isTerminal = in_array($fr->status, [
                    FootageRequestStatus::DELIVERED,
                    FootageRequestStatus::COMPLETED,
                    FootageRequestStatus::REJECTED,
                ], true);

                $classification = match ($fr->status) {
                    FootageRequestStatus::SUBMITTED,
                    FootageRequestStatus::PROCESSING => 'active',
                    FootageRequestStatus::VERIFICATION,
                    FootageRequestStatus::APPROVAL,
                    FootageRequestStatus::READY_FOR_REVIEW => 'pending',
                    FootageRequestStatus::COMPLETED,
                    FootageRequestStatus::DELIVERED,
                    FootageRequestStatus::REJECTED => 'completed',
                };

                $substate = match ($fr->status) {
                    FootageRequestStatus::SUBMITTED => 'New',
                    FootageRequestStatus::PROCESSING => 'In Progress',
                    FootageRequestStatus::VERIFICATION,
                    FootageRequestStatus::APPROVAL => 'Awaiting Approval',
                    FootageRequestStatus::READY_FOR_REVIEW => 'Ready for Review',
                    FootageRequestStatus::DELIVERED,
                    FootageRequestStatus::COMPLETED => 'Delivered / Completed',
                    FootageRequestStatus::REJECTED => 'Rejected',
                };

                $isOverdue = $fr->isOverdue();
                if ($isOverdue && ! $isTerminal) {
                    $classification = 'requires_attention';
                    $substate = 'Overdue';
                }

                $items->push([
                    'uid' => 'fr-'.$fr->id,
                    'reference_number' => $fr->request_number ?? ('FR-'.$fr->id),
                    'module_key' => 'footage_requests',
                    'activity_type' => 'Footage Request',
                    'title' => $fr->purpose.' ('.$fr->requester_name.')',
                    'site_zone' => $fr->incident_location ?? ($fr->camera_location ?? 'Control Room Archive'),
                    'requester' => $fr->requester_name.' ('.ucfirst($fr->requester_type).')',
                    'assigned_person_team' => $fr->assignedEngineer?->name ?? ($fr->operationalTeam?->name ?? 'Operator On Duty'),
                    'team_id' => $fr->operational_team_id,
                    'status_key' => $fr->status->value,
                    'status_label' => $fr->status->label(),
                    'classification' => $classification,
                    'classification_substate' => $substate,
                    'priority_key' => $isOverdue ? 'urgent' : 'medium',
                    'priority_label' => $isOverdue ? 'Urgent' : 'Medium',
                    'created_at' => $fr->created_at,
                    'updated_at' => $fr->updated_at ?? $fr->created_at,
                    'pending_duration_minutes' => (! $isTerminal && $fr->created_at) ? (int) $fr->created_at->diffInMinutes($now) : 0,
                    'pending_duration_label' => (! $isTerminal && $fr->created_at) ? $fr->created_at->diffForHumans($now, true) : '—',
                    'sla_deadline' => $fr->sla_due_at?->format('d M H:i') ?? '—',
                    'sla_deadline_sort' => $fr->sla_due_at?->timestamp ?? PHP_INT_MAX,
                    'is_overdue' => $isOverdue,
                    'detail_url' => route('footage-requests.show', $fr),
                ]);
            }
        }

        // Compute Classification Counts BEFORE applying classification filter tab
        $filteredBeforeClassification = $this->applyActivityFilters($items, array_merge($filters, ['classification' => '']));

        $classificationCounts = [
            'all' => $filteredBeforeClassification->count(),
            'active' => $filteredBeforeClassification->where('classification', 'active')->count(),
            'pending' => $filteredBeforeClassification->where('classification', 'pending')->count(),
            'requires_attention' => $filteredBeforeClassification->where('classification', 'requires_attention')->count(),
            'completed' => $filteredBeforeClassification->where('classification', 'completed')->count(),
        ];

        $filtered = $this->applyActivityFilters($items, $filters);

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'updated_at';
        $sortDir = strtolower($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $priorityRank = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1];

        $sorted = $filtered->sortBy(function (array $item) use ($sortBy, $priorityRank) {
            return match ($sortBy) {
                'created_at' => $item['created_at']?->timestamp ?? 0,
                'priority' => $priorityRank[$item['priority_key']] ?? 0,
                'pending_duration' => $item['pending_duration_minutes'],
                'sla_deadline' => $item['sla_deadline_sort'],
                'reference_number' => $item['reference_number'],
                default => $item['updated_at']?->timestamp ?? 0,
            };
        }, SORT_REGULAR, $sortDir === 'desc')->values();

        $currentPage = max(1, (int) ($filters['page'] ?? 1));
        $slice = $sorted->slice(($currentPage - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $slice,
            $sorted->count(),
            $perPage,
            $currentPage,
            ['path' => route('dashboard'), 'query' => $filters]
        );

        return [
            'paginator' => $paginator,
            'classification_counts' => $classificationCounts,
        ];
    }

    /**
     * Apply search, status, priority, site/zone, team, date range, and classification filters.
     *
     * @param  Collection<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    protected function applyActivityFilters(Collection $items, array $filters): Collection
    {
        return $items->filter(function (array $item) use ($filters): bool {
            if (! empty($filters['classification']) && $filters['classification'] !== 'all') {
                if ($item['classification'] !== $filters['classification']) {
                    return false;
                }
            }

            if (! empty($filters['status'])) {
                if ($item['status_key'] !== $filters['status']) {
                    return false;
                }
            }

            if (! empty($filters['priority'])) {
                if ($item['priority_key'] !== strtolower((string) $filters['priority'])) {
                    return false;
                }
            }

            if (! empty($filters['zone'])) {
                if (stripos((string) $item['site_zone'], (string) $filters['zone']) === false) {
                    return false;
                }
            }

            if (! empty($filters['team_id'])) {
                if ((int) ($item['team_id'] ?? 0) !== (int) $filters['team_id']) {
                    return false;
                }
            }

            if (! empty($filters['date_from']) && $item['created_at']) {
                if ($item['created_at']->toDateString() < $filters['date_from']) {
                    return false;
                }
            }

            if (! empty($filters['date_to']) && $item['created_at']) {
                if ($item['created_at']->toDateString() > $filters['date_to']) {
                    return false;
                }
            }

            if (! empty($filters['search'])) {
                $needle = strtolower(trim((string) $filters['search']));
                $haystack = strtolower(implode(' ', [
                    $item['reference_number'],
                    $item['activity_type'],
                    $item['title'],
                    $item['site_zone'],
                    $item['requester'],
                    $item['assigned_person_team'],
                    $item['status_label'],
                    $item['classification_substate'],
                ]));

                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        });
    }

    /**
     * Classify a WorkOrder into Section 7 groups (Active, Pending, Requires Attention, Completed).
     *
     * @return array{0: string, 1: string}
     */
    protected function classifyWorkOrder(WorkOrder $wo, bool $isOverdue, bool $isSlaRisk, bool $isUnassigned, bool $noRecentUpdate): array
    {
        if (in_array($wo->status, [WorkOrderStatus::COMPLETED, WorkOrderStatus::CLOSED, WorkOrderStatus::CANCELLED], true)) {
            return ['completed', $wo->status === WorkOrderStatus::CLOSED ? 'Closed' : 'Completed'];
        }

        if ($isOverdue) {
            return ['requires_attention', 'Overdue'];
        }

        if ($isSlaRisk) {
            return ['requires_attention', 'SLA at Risk'];
        }

        if ($wo->status === WorkOrderStatus::PENDING_APPROVAL) {
            return ['pending', 'Awaiting Approval'];
        }

        if ($wo->waiting_parts_at !== null) {
            return ['pending', 'Awaiting Parts / Equipment'];
        }

        if ($isUnassigned) {
            return ['requires_attention', 'Unassigned'];
        }

        if ($noRecentUpdate) {
            return ['requires_attention', 'No Recent Update'];
        }

        return match ($wo->status) {
            WorkOrderStatus::DRAFT, WorkOrderStatus::SUBMITTED => ['active', 'New'],
            WorkOrderStatus::ASSIGNED => ['active', 'Assigned'],
            default => ['active', 'In Progress'],
        };
    }

    /**
     * Classify a TechnicianTicket into Section 7 groups.
     *
     * @return array{0: string, 1: string}
     */
    protected function classifyTicket(TechnicianTicket $ticket, bool $isOverdue, bool $isSlaRisk, bool $isUnassigned, bool $noRecentUpdate): array
    {
        if ($ticket->status === TechnicianTicketStatus::CLOSED) {
            return ['completed', 'Closed'];
        }

        if ($ticket->status === TechnicianTicketStatus::RESOLVED) {
            return ['pending', 'Awaiting Approval'];
        }

        if ($isOverdue) {
            return ['requires_attention', 'Overdue'];
        }

        if ($isSlaRisk) {
            return ['requires_attention', 'SLA at Risk'];
        }

        if ($ticket->status === TechnicianTicketStatus::PENDING) {
            $substate = match ($ticket->pending_reason) {
                TicketPendingReason::WAITING_FOR_SPARE_PART => 'Awaiting Parts / Equipment',
                TicketPendingReason::WAITING_FOR_APPROVAL => 'Awaiting Approval',
                TicketPendingReason::WAITING_FOR_USER_CONFIRMATION, TicketPendingReason::WAITING_FOR_AREA_ACCESS => 'Awaiting User Response',
                TicketPendingReason::WAITING_FOR_VENDOR => 'Awaiting Stakeholder',
                default => 'Awaiting Technician',
            };

            return ['pending', $substate];
        }

        if ($isUnassigned) {
            return ['requires_attention', 'Unassigned'];
        }

        if ($noRecentUpdate) {
            return ['requires_attention', 'No Recent Update'];
        }

        return match ($ticket->status) {
            TechnicianTicketStatus::OPEN => ['active', 'New'],
            default => ['active', 'In Progress'],
        };
    }

    /**
     * Classify an Incident into Section 7 groups.
     *
     * @return array{0: string, 1: string}
     */
    protected function classifyIncident(Incident $inc, bool $noRecentUpdate): array
    {
        if ($inc->status === IncidentStatus::RESOLVED) {
            return ['completed', 'Resolved'];
        }

        if ($inc->status === IncidentStatus::CLOSED) {
            return ['completed', 'Closed'];
        }

        if ($inc->status === IncidentStatus::ESCALATED) {
            return ['requires_attention', 'Escalated'];
        }

        if ($noRecentUpdate) {
            return ['requires_attention', 'No Recent Update'];
        }

        return match ($inc->status) {
            IncidentStatus::OPEN => ['active', 'New'],
            IncidentStatus::INVESTIGATING => ['active', 'Under Investigation'],
            IncidentStatus::MONITORING => ['active', 'Awaiting Follow-up'],
            default => ['active', 'Active'],
        };
    }

    /**
     * Section 9: Global Activity Timeline from real append-only audit event tables,
     * filtered strictly by the logged-in user's permissions and record scope.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getGlobalTimeline(User $user, array $profile, int $limit = 20): Collection
    {
        $events = collect();

        // 1. WorkOrderEvents
        if ($user->can('work-orders.view')) {
            $woEventQuery = WorkOrderEvent::with(['workOrder', 'actor'])->latest('id')->limit($limit);
            if ($profile['is_technician']) {
                $woEventQuery->whereHas('workOrder', fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id));
            } elseif ($profile['is_operator'] && $profile['team_id']) {
                $woEventQuery->whereHas('workOrder', fn (Builder $q) => $q->where('created_by', $user->id)->orWhere('operational_team_id', $profile['team_id']));
            }

            foreach ($woEventQuery->get() as $ev) {
                if (! $ev->workOrder) {
                    continue;
                }
                $events->push([
                    'id' => 'woe-'.$ev->id,
                    'category' => $this->normalizeEventCategory($ev->event_type, $ev->to_status),
                    'module' => strtoupper((string) $ev->workOrder->type) === 'PM' ? 'Preventive Maintenance' : 'Work Order',
                    'reference_number' => $ev->workOrder->wo_number,
                    'actor_name' => $ev->actor?->name ?? 'System',
                    'description' => $ev->notes ?: ("Status changed to {$ev->to_status}"),
                    'timestamp' => $ev->created_at,
                    'url' => route('work-orders.show', $ev->workOrder),
                ]);
            }
        }

        // 2. TicketEvents
        if ($user->can('technician-tickets.view')) {
            $ticketEventQuery = TicketEvent::with(['ticket', 'actor'])->latest('id')->limit($limit);
            if ($profile['is_technician']) {
                $ticketEventQuery->whereHas('ticket', fn (Builder $q) => $q->where('assigned_to', $user->id)->orWhere('reporter_id', $user->id));
            } elseif ($profile['is_operator']) {
                $ticketEventQuery->whereHas('ticket', fn (Builder $q) => $q->where('reporter_id', $user->id));
            }

            foreach ($ticketEventQuery->get() as $ev) {
                if (! $ev->ticket) {
                    continue;
                }
                $events->push([
                    'id' => 'tke-'.$ev->id,
                    'category' => $this->normalizeEventCategory($ev->event_type, $ev->to_status),
                    'module' => 'CM Ticket',
                    'reference_number' => $ev->ticket->ticket_number,
                    'actor_name' => $ev->actor?->name ?? 'System',
                    'description' => $ev->notes ?: ("Ticket event: {$ev->event_type}"),
                    'timestamp' => $ev->created_at,
                    'url' => $ev->ticket->trashed() ? null : route('technician-tickets.show', $ev->ticket),
                ]);
            }
        }

        // 3. IncidentEvents
        if ($user->can('incidents.view')) {
            $incEventQuery = IncidentEvent::with(['incident', 'actor'])->latest('id')->limit($limit);
            if ($profile['is_technician']) {
                $incEventQuery->whereHas('incident', function (Builder $q) use ($user): void {
                    $q->where('reported_by', $user->id)
                        ->orWhereHas('workOrder', fn (Builder $wq) => $wq->where('assigned_to', $user->id));
                });
            } elseif ($profile['is_operator'] && $profile['team_id']) {
                $incEventQuery->whereHas('incident', function (Builder $q) use ($user, $profile): void {
                    $q->where('operational_team_id', $profile['team_id'])
                        ->orWhereNull('operational_team_id')
                        ->orWhere('reported_by', $user->id);
                });
            }

            foreach ($incEventQuery->get() as $ev) {
                if (! $ev->incident) {
                    continue;
                }
                $events->push([
                    'id' => 'ine-'.$ev->id,
                    'category' => $this->normalizeEventCategory($ev->event_type, $ev->to_status),
                    'module' => 'Incident Report',
                    'reference_number' => $ev->incident->incident_number ?? ('INC-'.$ev->incident_id),
                    'actor_name' => $ev->actor?->name ?? 'System',
                    'description' => $ev->notes ?: ("Incident {$ev->event_type}"),
                    'timestamp' => $ev->created_at,
                    'url' => route('incidents.show', $ev->incident),
                ]);
            }

            // 4. Stakeholder Updates
            if (! $profile['is_technician']) {
                $stkUpdateQuery = IncidentStakeholderUpdate::with(['incident', 'stakeholder', 'actor'])->latest('id')->limit(10);
                if ($profile['is_operator'] && $profile['team_id']) {
                    $stkUpdateQuery->whereHas('incident', fn (Builder $q) => $q->where('operational_team_id', $profile['team_id'])->orWhereNull('operational_team_id'));
                }

                foreach ($stkUpdateQuery->get() as $up) {
                    if (! $up->incident) {
                        continue;
                    }
                    $dept = $up->stakeholder?->department ?? 'Stakeholder';
                    $events->push([
                        'id' => 'stu-'.$up->id,
                        'category' => 'Stakeholder Updated',
                        'module' => 'Stakeholder Coordination',
                        'reference_number' => ($up->incident->incident_number ?? 'INC-'.$up->incident_id).' · '.$dept,
                        'actor_name' => $up->actor?->name ?? 'Operator',
                        'description' => $up->action_taken ?: ($up->notes ?: "Updated {$dept} status to {$up->to_status?->label()}"),
                        'timestamp' => $up->created_at,
                        'url' => route('incidents.show', $up->incident),
                    ]);
                }
            }
        }

        // 5. Handover Ownership Transfers
        if ($user->can('shift-handovers.view') && ! $profile['is_technician']) {
            $hoTransfers = HandoverOwnershipTransfer::with(['handover', 'actor', 'newTeam'])->latest('id')->limit(8)->get();
            foreach ($hoTransfers as $tr) {
                $events->push([
                    'id' => 'hot-'.$tr->id,
                    'category' => 'Reassigned',
                    'module' => 'Shift Handover',
                    'reference_number' => $tr->record_reference ?: ($tr->handover?->handover_number ?? 'HO-'.$tr->integrated_handover_id),
                    'actor_name' => $tr->actor?->name ?? 'Operator',
                    'description' => $tr->notes ?: ('Operational ownership transferred to '.($tr->newTeam?->name ?? 'Incoming Team')),
                    'timestamp' => $tr->transferred_at ?? $tr->created_at,
                    'url' => $tr->handover ? route('integrated-handovers.show', $tr->handover) : null,
                ]);
            }
        }

        return $events
            ->sortByDesc(fn (array $e) => $e['timestamp']?->timestamp ?? 0)
            ->take($limit)
            ->values();
    }

    /**
     * Map raw event_type / to_status into Section 9 canonical timeline event labels.
     */
    protected function normalizeEventCategory(?string $eventType, ?string $toStatus): string
    {
        $type = strtolower((string) $eventType);
        $status = strtolower((string) $toStatus);

        return match (true) {
            str_contains($type, 'photo') || str_contains($type, 'evidence') || str_contains($type, 'footage') => 'Evidence Uploaded',
            str_contains($type, 'stakeholder') => 'Stakeholder Updated',
            str_contains($type, 'escalat') || $status === 'escalated' => 'Escalated',
            str_contains($type, 'reassign') => 'Reassigned',
            str_contains($type, 'assign') || $status === 'assigned' => 'Assigned',
            str_contains($type, 'start') || $status === 'in_progress' => 'Work Started',
            str_contains($type, 'pending') || $status === 'pending' || $status === 'pending_approval' => 'Pending',
            str_contains($type, 'approv') || str_contains($type, 'verif') => 'Approved',
            str_contains($type, 'complet') || str_contains($type, 'resolv') || in_array($status, ['completed', 'resolved'], true) => 'Work Completed',
            str_contains($type, 'clos') || $status === 'closed' => 'Closed',
            str_contains($type, 'creat') => 'Activity Created',
            default => 'Status Changed',
        };
    }

    /**
     * Return filter dropdown options for Live Operational Activities.
     *
     * @return array<string, mixed>
     */
    public function getFilterOptions(User $user, array $profile): array
    {
        $modules = [];
        if ($user->can('work-orders.view') && ! $profile['is_operator']) {
            $modules['work_orders'] = 'Maintenance Work Orders';
            $modules['preventive_maintenance'] = 'Preventive Maintenance';
            $modules['equipment_replacement'] = 'Equipment Replacement';
            $modules['approval_processes'] = 'Approval Processes';
        }
        if ($user->can('technician-tickets.view')) {
            $modules['corrective_maintenance'] = 'Corrective Maintenance (CM)';
        }
        if ($user->can('incidents.view')) {
            $modules['incident_reports'] = 'Incident Reports';
            if (! $profile['is_technician']) {
                $modules['stakeholder_followup'] = 'Stakeholder Follow-up';
            }
        }
        if ($user->can('shift-handovers.view') && ! $profile['is_technician']) {
            $modules['shift_handover'] = 'Shift Handover';
        }
        if ($user->can('footage-requests.view') && ! $profile['is_technician']) {
            $modules['footage_requests'] = 'Footage Requests';
        }

        $locations = Location::orderBy('name')->pluck('name')->all();
        $zones = array_values(array_unique(array_merge(TechnicianTicket::ZONES, $locations)));

        $teams = ShiftTeam::orderBy('code')->get(['id', 'code', 'name']);

        return [
            'modules' => $modules,
            'zones' => $zones,
            'teams' => $teams,
            'statuses' => [
                'open' => 'Open / New',
                'draft' => 'Draft',
                'submitted' => 'Submitted',
                'assigned' => 'Assigned',
                'in_progress' => 'In Progress',
                'investigating' => 'Under Investigation',
                'monitoring' => 'Monitoring / Follow-up',
                'pending' => 'Pending',
                'pending_approval' => 'Pending Approval',
                'ready_for_handover' => 'Ready for Handover',
                'escalated' => 'Escalated',
                'resolved' => 'Resolved',
                'completed' => 'Completed',
                'closed' => 'Closed',
            ],
            'priorities' => [
                'critical' => 'Critical',
                'high' => 'High',
                'medium' => 'Medium',
                'low' => 'Low',
            ],
        ];
    }
}
