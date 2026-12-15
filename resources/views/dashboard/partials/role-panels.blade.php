@php
    $activePersona = $profile['active_persona'];
@endphp

{{-- 2. SURVEILLANCE ENGINEER DASHBOARD (Technical Operations & Ticketing Control) --}}
@if ($activePersona === 'surveillance_engineer' && isset($roleData['surveillance_engineer']))
    @php $eng = $roleData['surveillance_engineer']; @endphp
    <section aria-label="Surveillance Engineer Command Panel" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-surface px-5 py-4 shadow-2xs">
            <div class="flex min-w-0 items-center gap-3.5">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-accent-text dark:bg-orange-950/60">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold tracking-tight text-text-primary">Surveillance Engineer — Technical Operations &amp; Ticketing Control</h2>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">Full ticketing authorization, technician workload distribution, SLA performance, and maintenance oversight.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @can('work-orders.create')
                    <a href="{{ route('work-orders.create') }}" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                        + Create Work Order
                    </a>
                @endcan
                @can('kanban.view')
                    <a href="{{ route('kanban') }}" class="rounded-md border border-border bg-surface-muted px-3.5 py-2 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface">
                        Open Kanban Board
                    </a>
                @endcan
            </div>
        </div>

        {{-- Engineer KPI Grid --}}
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
            @foreach ([
                ['Total Work Orders', $eng['total_work_orders'], route('work-orders.index'), 'text-text-primary'],
                ['Open Work Orders', $eng['open_work_orders'], route('work-orders.index', ['status' => 'submitted']), 'text-blue-700 dark:text-blue-400'],
                ['In Progress Work Orders', $eng['in_progress_work_orders'], route('work-orders.index', ['status' => 'in_progress']), 'text-accent-text'],
                ['Open CM Tickets', $eng['open_cm_tickets'], route('technician-tickets.index', ['queue' => 'open_queue']), 'text-amber-700 dark:text-amber-400'],
                ['Unassigned Tickets', $eng['unassigned_tickets'], route('technician-tickets.index', ['queue' => 'open_queue']), $eng['unassigned_tickets'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-text-primary'],
                ['Overdue Tickets', $eng['overdue_tickets'], route('dashboard', ['classification' => 'requires_attention']), $eng['overdue_tickets'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'],
                ['Pending Updates', $eng['pending_updates'], route('technician-tickets.index', ['status' => 'pending']), 'text-amber-700 dark:text-amber-400'],
                ['SLA Performance', $eng['sla_performance'].'%', route('reports.maintenance'), 'text-emerald-700 dark:text-emerald-400'],
            ] as [$label, $val, $href, $colorClass])
                <a href="{{ $href }}" class="flex flex-col justify-between gap-2.5 rounded-lg border border-border bg-surface p-4 shadow-2xs transition-colors hover:border-accent/60 hover:bg-surface-muted/40">
                    <p class="text-[11px] font-semibold leading-4 tracking-wider text-text-secondary uppercase">{{ $label }}</p>
                    <p class="text-2xl leading-none font-bold tracking-tight tabular-nums {{ $colorClass }}">{{ $val }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Technician Workload --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Technician Workload</h3>
                        <p class="mt-0.5 text-xs text-text-secondary">Active Work Orders and CM Tickets per field technician</p>
                    </div>
                    <a href="{{ route('technician-tickets.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">Manage Queue &rarr;</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-border bg-surface-muted/70 text-[11px] font-semibold tracking-wider text-text-secondary uppercase">
                            <tr>
                                <th scope="col" class="py-2.5 pr-3 pl-5">Technician</th>
                                <th scope="col" class="px-3 py-2.5 text-center">Active WOs</th>
                                <th scope="col" class="px-3 py-2.5 text-center">Active CM</th>
                                <th scope="col" class="px-3 py-2.5 text-center">In Progress</th>
                                <th scope="col" class="px-3 py-2.5 text-center">Pending</th>
                                <th scope="col" class="py-2.5 pr-5 pl-3 text-center">Completed</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border">
                            @forelse ($eng['technician_workload'] as $tw)
                                <tr class="transition-colors hover:bg-surface-muted/50">
                                    <td class="py-3 pr-3 pl-5 font-medium text-text-primary">
                                        <a href="{{ route('technician-tickets.index', ['assigned_to' => $tw['id']]) }}" class="transition-colors hover:text-accent-text hover:underline">
                                            {{ $tw['name'] }}
                                        </a>
                                    </td>
                                    <td class="px-3 py-3 text-center font-mono font-semibold tabular-nums text-text-primary">{{ $tw['active_wos'] }}</td>
                                    <td class="px-3 py-3 text-center font-mono font-semibold tabular-nums text-accent-text">{{ $tw['active_tickets'] }}</td>
                                    <td class="px-3 py-3 text-center font-mono tabular-nums text-text-primary">{{ $tw['in_progress'] }}</td>
                                    <td class="px-3 py-3 text-center font-mono font-semibold tabular-nums text-amber-700 dark:text-amber-400">{{ $tw['pending'] }}</td>
                                    <td class="py-3 pr-5 pl-3 text-center font-mono font-semibold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $tw['completed'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-xs text-text-secondary">No active technicians found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recently Updated Tickets & Ticket Escalations --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Recently Updated Tickets &amp; Ticket Escalations</h3>
                        <p class="mt-0.5 text-xs tabular-nums text-text-secondary">Latest CM ticket activity and escalated maintenance dispatches ({{ count($eng['ticket_escalations']) }} escalated)</p>
                    </div>
                    <a href="{{ route('technician-tickets.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">All Tickets &rarr;</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($eng['recently_updated_tickets'] as $t)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('technician-tickets.show', $t) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $t->ticket_number }}</a>
                                    <span class="rounded-md border px-2 py-0.5 text-[11px] font-medium {{ $t->status->badgeClasses() }}">{{ $t->status->label() }}</span>
                                    @if ($t->workOrder)
                                        <a href="{{ route('work-orders.show', $t->workOrder) }}" class="rounded-md border border-purple-200 bg-purple-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-purple-800 hover:underline dark:border-purple-800/60 dark:bg-purple-950/50 dark:text-purple-300">
                                            WO: {{ $t->workOrder->wo_number }}
                                        </a>
                                    @endif
                                </div>
                                <p class="mt-1 truncate text-text-primary">{{ $t->title }}</p>
                            </div>
                            <div class="shrink-0 text-right text-xs text-text-secondary">
                                <p class="font-medium text-text-primary">{{ $t->assignee?->name ?? 'Unassigned' }}</p>
                                <p class="mt-0.5 text-[11px] tabular-nums">{{ $t->updated_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-text-secondary">No CM tickets recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Equipment Replacement Activities --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Equipment Replacement Activities</h3>
                        <p class="mt-0.5 text-xs text-text-secondary">Hardware swap requests, supervisor approvals, and damaged-goods intake</p>
                    </div>
                    <a href="{{ route('replacements.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">View Replacements &rarr;</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($eng['replacement_activities'] as $rep)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('replacements.show', $rep) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $rep->replacement_number }}</a>
                                    <span class="rounded-md border border-border bg-surface-muted px-2 py-0.5 text-[11px] font-semibold text-text-secondary">{{ $rep->status->label() }}</span>
                                </div>
                                <p class="mt-1 truncate text-text-primary">{{ $rep->requestedItem?->name ?? 'Device Swap' }} — {{ $rep->reason }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-text-secondary">{{ $rep->requester?->name ?? 'Technician' }}</span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-text-secondary">No equipment replacement requests recorded yet.</div>
                    @endforelse
                </div>
            </div>

            {{-- Active PM Activities --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Active PM Activities</h3>
                        <p class="mt-0.5 text-xs tabular-nums text-text-secondary">{{ $eng['active_pm_work_orders_count'] }} open PM work order(s) &amp; active preventive schedules</p>
                    </div>
                    @can('pm-schedules.view')
                        <a href="{{ route('pm-schedules.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">PM Schedules &rarr;</a>
                    @endcan
                </div>
                <div class="divide-y divide-border">
                    @forelse ($eng['active_pm_schedules'] as $pm)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('pm-schedules.show', $pm) }}" class="block truncate font-semibold text-text-primary transition-colors hover:text-accent-text hover:underline">{{ $pm->name }}</a>
                                <p class="mt-0.5 text-xs text-text-secondary">{{ $pm->location?->name ?? 'All Sites' }} · {{ $pm->frequency->label() }}</p>
                            </div>
                            <span class="shrink-0 font-mono text-xs tabular-nums text-text-secondary">Due: {{ $pm->due_date?->format('Y-m-d') ?? '—' }}</span>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-text-secondary">No active PM schedules configured.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endif

{{-- 3. EXECUTIVE SECURITY DASHBOARD (Security Operations Oversight) --}}
@if (($activePersona === 'executive_security' || $profile['is_executive_security']) && isset($roleData['executive_security']) && ($activePersona === 'executive_security' || $activePersona === 'surveillance_engineer'))
    @php $sec = $roleData['executive_security']; @endphp
    <section aria-label="Executive Security Command Panel" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-surface px-5 py-4 shadow-2xs">
            <div class="flex min-w-0 items-center gap-3.5">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-400">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold tracking-tight text-text-primary">Executive Security — Security Operations Oversight</h2>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">Cross-team incident monitoring across 4 Security teams, stakeholder coordination, and operational resolution statistics.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @can('incidents.view')
                    <a href="{{ route('incidents.summary') }}" class="rounded-md border border-border bg-surface-muted px-3.5 py-2 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface">
                        Incident Summary
                    </a>
                @endcan
                @can('incident-reports.view')
                    <a href="{{ route('reports.incidents') }}" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                        Operational Reports
                    </a>
                @endcan
            </div>
        </div>

        {{-- Executive Security KPI Grid --}}
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ([
                ['Total Active Incidents', $sec['total_active_incidents'], route('incidents.index'), 'text-text-primary'],
                ['New Incidents', $sec['new_incidents'], route('incidents.index', ['status' => 'open']), 'text-blue-700 dark:text-blue-400'],
                ['Incidents Under Investigation', $sec['incidents_under_investigation'], route('incidents.index', ['status' => 'investigating']), 'text-amber-700 dark:text-amber-400'],
                ['Incidents Awaiting Follow-up', $sec['incidents_awaiting_followup'], route('incidents.index', ['status' => 'monitoring']), 'text-orange-700 dark:text-orange-400'],
                ['Pending Stakeholder Actions', $sec['pending_stakeholder_actions'], route('dashboard', ['module' => 'stakeholder_followup']), 'text-purple-700 dark:text-purple-400'],
                ['Escalated Incidents', $sec['escalated_incidents'], route('incidents.index', ['status' => 'escalated']), 'text-red-700 dark:text-red-400'],
                ['Incident Resolution Statistics', $sec['resolution_stats']['resolution_rate'].'%', route('reports.incidents'), 'text-emerald-700 dark:text-emerald-400'],
            ] as [$label, $val, $href, $colorClass])
                <a href="{{ $href }}" class="flex flex-col justify-between gap-2.5 rounded-lg border border-border bg-surface p-4 shadow-2xs transition-colors hover:border-accent/60 hover:bg-surface-muted/40">
                    <p class="text-[11px] font-semibold leading-4 tracking-wider text-text-secondary uppercase">{{ $label }}</p>
                    <p class="text-2xl leading-none font-bold tracking-tight tabular-nums {{ $colorClass }}">{{ $val }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-[1.3fr_1fr]">
            {{-- Team Activity Summary (4 Security Teams) --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Team Activity Summary (4 Security Teams)</h3>
                        <p class="mt-0.5 text-xs text-text-secondary">Shift duty status, assigned personnel, and incident workload across Security teams</p>
                    </div>
                    @can('shifts.view')
                        <a href="{{ route('shift-teams.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">Shift Teams &rarr;</a>
                    @endcan
                </div>
                <div class="grid gap-3.5 p-5 sm:grid-cols-2">
                    @forelse ($sec['team_activity_summary'] as $team)
                        <div class="flex flex-col justify-between rounded-lg border border-border/80 bg-surface-muted/50 p-4">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate text-xs font-bold text-text-primary">{{ $team['name'] }} ({{ $team['code'] }})</span>
                                    @if ($team['on_duty'])
                                        <span class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-900 uppercase dark:bg-emerald-950 dark:text-emerald-300">On Duty</span>
                                    @else
                                        <span class="shrink-0 rounded-full bg-slate-200/80 px-2 py-0.5 text-[11px] font-medium text-slate-800 dark:bg-slate-800 dark:text-slate-200">{{ $team['latest_handover_status'] }}</span>
                                    @endif
                                </div>
                                <p class="mt-1.5 truncate text-xs text-text-secondary" title="{{ $team['officers_names'] }}">
                                    Officers ({{ $team['officers_count'] }}): {{ $team['officers_names'] }}
                                </p>
                            </div>
                            <div class="mt-3.5 flex items-center justify-between border-t border-border pt-2.5 text-xs text-text-secondary">
                                <span>Active Incidents: <strong class="font-mono tabular-nums text-accent-text">{{ $team['active_incidents'] }}</strong></span>
                                <span>Total Handled: <strong class="font-mono tabular-nums text-text-primary">{{ $team['total_incidents'] }}</strong></span>
                            </div>
                        </div>
                    @empty
                        <p class="col-span-2 py-6 text-center text-xs text-text-secondary">No shift teams configured.</p>
                    @endforelse
                </div>
            </div>

            {{-- Recent Security Activities & Operational Reports --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                    <div class="min-w-0">
                        <h3 class="text-sm font-semibold tracking-tight text-text-primary">Recent Security Activities</h3>
                        <p class="mt-0.5 text-xs tabular-nums text-text-secondary">Resolved: {{ $sec['resolution_stats']['resolved'] }} · Closed: {{ $sec['resolution_stats']['closed'] }} · Verified: {{ $sec['resolution_stats']['verified'] }}</p>
                    </div>
                    @can('incident-reports.view')
                        <a href="{{ route('reports.incidents') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">Operational Reports &rarr;</a>
                    @endcan
                </div>
                <div class="divide-y divide-border">
                    @forelse ($sec['recent_security_activities'] as $ev)
                        <div class="flex items-center justify-between gap-4 px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="min-w-0 flex-1">
                                @if ($ev->incident)
                                    <a href="{{ route('incidents.show', $ev->incident) }}" class="font-mono font-bold text-accent-text hover:underline">
                                        {{ $ev->incident->incident_number ?? ('INC-'.$ev->incident_id) }}
                                    </a>
                                @endif
                                <p class="mt-0.5 truncate text-text-primary">{{ $ev->notes ?: $ev->event_type }}</p>
                            </div>
                            <div class="shrink-0 text-right text-xs text-text-secondary">
                                <p class="font-medium text-text-primary">{{ $ev->actor?->name ?? 'Operator' }}</p>
                                <p class="mt-0.5 text-[11px] tabular-nums">{{ $ev->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="px-5 py-8 text-center text-xs text-text-secondary">No recent security activities logged.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endif

{{-- 4. OPERATOR DASHBOARD (Control Room Daily Operations) --}}
@if ($activePersona === 'operator' && isset($roleData['operator']))
    @php $opr = $roleData['operator']; @endphp
    <section aria-label="Operator Command Panel" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-surface px-5 py-4 shadow-2xs">
            <div class="flex min-w-0 items-center gap-3.5">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="flex flex-wrap items-center gap-2 text-sm font-bold tracking-tight text-text-primary">
                        <span>Operator Dashboard — Control Room Daily Operations</span>
                        @if ($profile['team'])
                            <span class="rounded-md bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-900 dark:bg-blue-950 dark:text-blue-200">{{ $profile['team']->name }}</span>
                        @endif
                    </h2>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">Daily CCTV monitoring checklist, shift handover status, footage requests, visitor/access observations, and incident reporting.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @can('incidents.create')
                    <a href="{{ route('incidents.create') }}" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                        + Create Incident Log
                    </a>
                @endcan
                @can('technician-tickets.create')
                    <a href="{{ route('technician-tickets.create') }}" class="rounded-md border border-border bg-surface-muted px-3.5 py-2 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface">
                        + Create CM Ticket
                    </a>
                @endcan
            </div>
        </div>

        {{-- Operator KPI Grid --}}
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
            @foreach ([
                ['Active Incidents', $opr['active_incidents'], route('incidents.index', ['status' => 'open']), 'text-accent-text'],
                ['Incidents Reported Today', $opr['incidents_reported_today'], route('incidents.index'), 'text-blue-700 dark:text-blue-400'],
                ['Pending Incident Follow-up', $opr['pending_incident_followup'], route('incidents.index', ['status' => 'monitoring']), 'text-amber-700 dark:text-amber-400'],
                ['Shift Handover Status', $opr['latest_handover']?->status?->label() ?? 'Ready', route('integrated-handovers.index'), 'text-emerald-700 dark:text-emerald-400'],
                ['Visitor Records', $opr['visitor_records_count'], route('room-access.dashboard'), 'text-text-primary'],
                ['CCTV Footage Requests', $opr['cctv_footage_requests'], route('footage-requests.index'), 'text-indigo-700 dark:text-indigo-400'],
                ['Pending Footage Requests', $opr['pending_footage_requests'], route('footage-requests.index', ['status' => 'submitted']), $opr['pending_footage_requests'] > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-text-primary'],
                ['My Reported Incidents', $opr['my_reported_incidents_count'], route('incidents.index', ['reported_by' => auth()->id()]), 'text-text-primary'],
            ] as [$label, $val, $href, $colorClass])
                <a href="{{ $href }}" class="flex flex-col justify-between gap-2.5 rounded-lg border border-border bg-surface p-4 shadow-2xs transition-colors hover:border-accent/60 hover:bg-surface-muted/40">
                    <p class="text-[11px] font-semibold leading-4 tracking-wider text-text-secondary uppercase">{{ $label }}</p>
                    <p class="truncate text-xl leading-tight font-bold tracking-tight tabular-nums {{ $colorClass }}">{{ $val }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- My Reported Incidents --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">My Reported Incidents</h3>
                    <a href="{{ route('incidents.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">View All</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($opr['my_reported_incidents'] as $inc)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('incidents.show', $inc) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $inc->incident_number ?? ('INC-'.$inc->id) }}</a>
                                <span class="shrink-0 text-[11px] font-semibold text-text-secondary">{{ $inc->status->label() }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $inc->title }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No incidents reported by you yet.</p>
                    @endforelse
                </div>
            </div>

            {{-- Visitor Records & Access Observations --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">Visitor Records &amp; Access Log</h3>
                    <a href="{{ route('room-access.dashboard') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">Access Logs</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($opr['visitor_records'] as $vr)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('incidents.show', $vr) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $vr->incident_number ?? ('INC-'.$vr->id) }}</a>
                                <span class="shrink-0 text-[11px] text-text-secondary">{{ $vr->location?->name ?? 'Gate / Site' }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $vr->title }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No visitor or access observation records logged.</p>
                    @endforelse
                </div>
            </div>

            {{-- Team Operational Activities & Pending Footage Requests --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">Team Operational Activities</h3>
                    <a href="{{ route('integrated-handovers.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">Handovers</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($opr['team_operational_activities'] as $ta)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('incidents.show', $ta) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $ta->incident_number ?? ('INC-'.$ta->id) }}</a>
                                <span class="shrink-0 text-[11px] text-text-secondary">{{ $ta->footage_availability?->label() ?? '' }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $ta->title }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No team activities recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endif

{{-- 5. TECHNICIAN DASHBOARD (Technical Work Execution) --}}
@if ($activePersona === 'technician' && isset($roleData['technician']))
    @php $tech = $roleData['technician']; @endphp
    <section aria-label="Technician Command Panel" class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-surface px-5 py-4 shadow-2xs">
            <div class="flex min-w-0 items-center gap-3.5">
                <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400">
                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 class="text-sm font-bold tracking-tight text-text-primary">Technician Dashboard — Technical Work Execution</h2>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">Personal assigned work orders, CM tickets, due deadlines, replacement assignments, and verification status.</p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <a href="{{ route('technician-tickets.index', ['queue' => 'my_queue']) }}" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                    My Assigned Queue
                </a>
                <a href="{{ route('work-orders.index', ['assigned_to' => auth()->id()]) }}" class="rounded-md border border-border bg-surface-muted px-3.5 py-2 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface">
                    My Work Orders
                </a>
            </div>
        </div>

        {{-- Technician KPI Grid --}}
        <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
            @foreach ([
                ['My Assigned Work Orders', $tech['my_assigned_work_orders'], route('work-orders.index', ['assigned_to' => auth()->id()]), 'text-text-primary'],
                ['My Assigned CM Tickets', $tech['my_assigned_cm_tickets'], route('technician-tickets.index', ['queue' => 'my_queue']), 'text-accent-text'],
                ['Tasks Due Today', $tech['tasks_due_today'], route('work-orders.index', ['assigned_to' => auth()->id()]), 'text-blue-700 dark:text-blue-400'],
                ['In Progress Tasks', $tech['in_progress_tasks'], route('technician-tickets.index', ['queue' => 'my_queue']), 'text-sky-700 dark:text-sky-400'],
                ['Pending Tasks', $tech['pending_tasks'], route('technician-tickets.index', ['status' => 'pending']), 'text-amber-700 dark:text-amber-400'],
                ['Overdue Tasks', $tech['overdue_tasks'], route('dashboard', ['classification' => 'requires_attention']), $tech['overdue_tasks'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400'],
                ['Pending Parts / Equipment', $tech['pending_parts_count'], route('replacements.index'), 'text-orange-700 dark:text-orange-400'],
                ['Tasks Awaiting Verification', $tech['tasks_awaiting_verification'], route('work-orders.index', ['assigned_to' => auth()->id()]), 'text-purple-700 dark:text-purple-400'],
            ] as [$label, $val, $href, $colorClass])
                <a href="{{ $href }}" class="flex flex-col justify-between gap-2.5 rounded-lg border border-border bg-surface p-4 shadow-2xs transition-colors hover:border-accent/60 hover:bg-surface-muted/40">
                    <p class="text-[11px] font-semibold leading-4 tracking-wider text-text-secondary uppercase">{{ $label }}</p>
                    <p class="text-2xl leading-none font-bold tracking-tight tabular-nums {{ $colorClass }}">{{ $val }}</p>
                </a>
            @endforeach
        </div>

        <div class="grid gap-5 lg:grid-cols-3">
            {{-- Upcoming Deadlines --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">Upcoming Deadlines</h3>
                    <span class="shrink-0 text-xs text-text-secondary">Next 7 Days</span>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($tech['upcoming_deadlines'] as $wo)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('work-orders.show', $wo) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $wo->wo_number }}</a>
                                <span class="shrink-0 font-mono text-[11px] tabular-nums text-text-secondary">Due: {{ $wo->due_date?->format('Y-m-d') }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $wo->title }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No upcoming deadlines in the next 7 days.</p>
                    @endforelse
                </div>
            </div>

            {{-- Equipment Replacement Assignments --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">Equipment Replacement Assignments</h3>
                    <a href="{{ route('replacements.index') }}" class="shrink-0 text-xs font-semibold text-accent-text hover:underline">All Replacements</a>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($tech['replacement_assignments'] as $rep)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('replacements.show', $rep) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $rep->replacement_number }}</a>
                                <span class="shrink-0 text-[11px] font-semibold text-text-secondary">{{ $rep->status->label() }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $rep->requestedItem?->name ?? 'Equipment Swap' }} — {{ $rep->reason }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No equipment replacement assignments.</p>
                    @endforelse
                </div>
            </div>

            {{-- Recently Completed Work --}}
            <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
                <div class="flex items-center justify-between gap-3 border-b border-border px-5 py-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-text-primary">Recently Completed Work</h3>
                    <span class="shrink-0 text-xs font-medium text-emerald-700 dark:text-emerald-400">Verified &amp; Closed</span>
                </div>
                <div class="divide-y divide-border">
                    @forelse ($tech['recently_completed_work'] as $wo)
                        <div class="px-5 py-3 text-xs transition-colors hover:bg-surface-muted/50">
                            <div class="flex items-center justify-between gap-2">
                                <a href="{{ route('work-orders.show', $wo) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $wo->wo_number }}</a>
                                <span class="shrink-0 text-[11px] tabular-nums text-text-secondary">{{ $wo->completed_at?->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1 truncate text-text-primary">{{ $wo->title }}</p>
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-text-secondary">No recently completed work orders yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endif
