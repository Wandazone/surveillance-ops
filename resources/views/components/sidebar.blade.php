@php
    $user = auth()->user();
    $isOperator = $user?->hasRole('Operator CCTV') && ! $user?->hasRole('SRV Engineer');
    $isTechnician = $user?->hasRole('Technician') && ! $user?->hasRole('SRV Engineer');

    // Route active states
    $dashboardActive = request()->routeIs('dashboard');
    $kanbanActive = request()->routeIs('kanban*');

    $shiftTeamsActive = request()->routeIs('shift-teams*');
    $shiftRosterActive = request()->routeIs('shift-schedules*');
    $handoverActive = request()->routeIs('integrated-handovers*');
    $shiftGroupActive = $shiftTeamsActive || $shiftRosterActive || $handoverActive;

    $incidentSummaryActive = request()->routeIs('incidents.summary');
    $incidentCreateActive = request()->routeIs('incidents.create');
    $incidentRecordsActive = request()->routeIs('incidents.index') || request()->routeIs('incidents.show');
    $incidentReportsActive = request()->routeIs('reports.incidents*');
    $incidentGroupActive = $incidentSummaryActive || $incidentCreateActive || $incidentRecordsActive || $incidentReportsActive;

    $footageRequestsActive = request()->routeIs('footage-requests*');
    $roomMonitorActive = request()->routeIs('room-access.dashboard');
    $roomRequestsActive = request()->routeIs('room-access.requests*');
    $roomVisitsActive = request()->routeIs('room-access.visits*');
    $footageReportsActive = request()->routeIs('reports.footage-room-access*');
    $footageGroupActive = $footageRequestsActive || $roomMonitorActive || $roomRequestsActive || $roomVisitsActive || $footageReportsActive;

    $cmCreateActive = request()->routeIs('technician-tickets.create');
    $cmOperatorTicketsActive = request()->routeIs('technician-tickets*') && ! $cmCreateActive;
    $cmMyQueueActive = request()->routeIs('technician-tickets*') && request()->query('queue') === 'my_queue';
    $cmOpenQueueActive = request()->routeIs('technician-tickets*') && request()->query('queue') === 'open_queue';
    $cmVerifyQueueActive = request()->routeIs('technician-tickets*') && request()->query('status') === 'resolved';
    $cmMyReportedActive = request()->routeIs('technician-tickets*') && request()->query('queue') === 'my_reported';
    $cmAllActive = request()->routeIs('technician-tickets.index') && ! request()->has('queue') && ! request()->has('status');
    $cmGroupActive = request()->routeIs('technician-tickets*');

    $pmActive = request()->routeIs('pm-schedules*');
    $assetsActive = request()->routeIs('assets*');
    $maintenanceReportsActive = request()->routeIs('reports.maintenance*');
    $opsGroupActive = $pmActive || $assetsActive || $maintenanceReportsActive;

    $navBase = 'group relative flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium transition-colors focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none';
    $navActive = 'bg-accent/10 font-semibold text-accent-text before:absolute before:left-0 before:top-1.5 before:bottom-1.5 before:w-[3px] before:rounded-r-full before:bg-accent-solid dark:bg-blue-500/15 dark:text-blue-300';
    $navIdle = 'text-text-secondary hover:bg-surface-muted hover:text-text-primary';

    $iconActive = 'size-[17px] shrink-0 text-accent-text dark:text-blue-400';
    $iconIdle = 'size-[17px] shrink-0 text-text-secondary/80 transition-colors group-hover:text-text-primary';

    $activeGroups = [
        'shift' => $shiftGroupActive,
        'incidents' => $incidentGroupActive,
        'footage' => $footageGroupActive,
        'cm' => $cmGroupActive,
        'ops' => $opsGroupActive,
    ];
@endphp

<aside
    id="app-sidebar"
    aria-label="Primary Navigation"
    x-data="{
        open: { shift: true, incidents: true, footage: true, cm: false, ops: false },
        init() {
            const active = @js($activeGroups);
            try {
                const saved = JSON.parse(localStorage.getItem('srv_sidebar_groups_v1') || 'null');
                if (saved && typeof saved === 'object') {
                    this.open = { ...this.open, ...saved };
                }
            } catch (e) {}
            Object.keys(active).forEach((key) => {
                if (active[key]) {
                    this.open[key] = true;
                }
            });
        },
        toggle(key) {
            this.open[key] = !this.open[key];
            try {
                localStorage.setItem('srv_sidebar_groups_v1', JSON.stringify(this.open));
            } catch (e) {}
        }
    }"
    class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-border bg-sidebar text-text-primary transition-[width,transform] duration-200 lg:translate-x-0"
>
    {{-- Sidebar Brand Header --}}
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-border px-4">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3 focus-visible:rounded-md focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none" title="SRV Operation Dashboard">
            <x-brand-logo size="md" />
            <div data-sidebar-collapsible class="min-w-0 truncate">
                <p class="truncate font-heading text-[16px] font-bold leading-tight tracking-tight text-text-primary">SRV Operation</p>
                <p class="truncate font-body text-[11px] font-medium text-text-secondary">Surveillance Operations</p>
            </div>
        </a>
        <button data-sidebar-close class="cursor-pointer rounded-md p-1.5 text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary lg:hidden" type="button" aria-label="Close navigation">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    {{-- Main Navigation Menu --}}
    <nav class="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-2.5 py-3 font-body">
        {{-- Core Workspace --}}
        <div class="space-y-0.5">
            <a href="{{ route('dashboard') }}" title="Dashboard" class="{{ $navBase }} {{ $dashboardActive ? $navActive : $navIdle }}" aria-current="{{ $dashboardActive ? 'page' : 'false' }}">
                <svg class="{{ $dashboardActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                <span data-sidebar-collapsible class="truncate">Dashboard</span>
            </a>

            @can('kanban.view')
                <a href="{{ route('kanban') }}" title="Kanban Board" class="{{ $navBase }} {{ $kanbanActive ? $navActive : $navIdle }}" aria-current="{{ $kanbanActive ? 'page' : 'false' }}">
                    <svg class="{{ $kanbanActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="5" height="15" rx="1"/></svg>
                    <span data-sidebar-collapsible class="truncate">Kanban Board</span>
                </a>
            @endcan
        </div>

        {{-- SHIFT OPERATIONS --}}
        @if (! $isTechnician)
            <div class="pt-3">
                <div data-sidebar-collapsed-divider class="mx-2 my-2 hidden border-t border-border"></div>
                <button
                    type="button"
                    data-sidebar-collapsible
                    @click="toggle('shift')"
                    :aria-expanded="String(open.shift)"
                    class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wider text-text-secondary uppercase transition-colors hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                >
                    <span>Shift Operations</span>
                    <svg class="size-3.5 transition-transform duration-150" :class="open.shift ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>

                <div data-sidebar-group-items x-show="open.shift" class="mt-0.5 space-y-0.5">
                    @if (! $isOperator && ! $isTechnician && auth()->user()->can('shifts.view'))
                        <a href="{{ route('shift-teams.index') }}" title="Shift Teams & Petugas" class="{{ $navBase }} {{ $shiftTeamsActive ? $navActive : $navIdle }}" aria-current="{{ $shiftTeamsActive ? 'page' : 'false' }}">
                            <svg class="{{ $shiftTeamsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2"/><path d="M16 11h5M18.5 8.5v5"/></svg>
                            <span data-sidebar-collapsible class="truncate">Shift Teams</span>
                        </a>

                        <a href="{{ route('shift-schedules.index') }}" title="Shift Roster" class="{{ $navBase }} {{ $shiftRosterActive ? $navActive : $navIdle }}" aria-current="{{ $shiftRosterActive ? 'page' : 'false' }}">
                            <svg class="{{ $shiftRosterActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M8 14h3M8 17h5"/></svg>
                            <span data-sidebar-collapsible class="truncate">Shift Roster</span>
                        </a>
                    @endif

                    @can('shift-handovers.view')
                        <a href="{{ route('integrated-handovers.index') }}" title="HandOver Shift" class="{{ $navBase }} {{ $handoverActive ? $navActive : $navIdle }}" aria-current="{{ $handoverActive ? 'page' : 'false' }}">
                            <svg class="{{ $handoverActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h10M4 17h16"/><circle cx="18" cy="12" r="2"/></svg>
                            <span data-sidebar-collapsible class="truncate">HandOver Shift</span>
                        </a>
                    @endcan
                </div>
            </div>
        @endif

        {{-- INCIDENT LOG --}}
        @can('incidents.view')
            <div class="pt-3">
                <div data-sidebar-collapsed-divider class="mx-2 my-2 hidden border-t border-border"></div>
                <button
                    type="button"
                    data-sidebar-collapsible
                    @click="toggle('incidents')"
                    :aria-expanded="String(open.incidents)"
                    class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wider text-text-secondary uppercase transition-colors hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                >
                    <span>Incident Log</span>
                    <svg class="size-3.5 transition-transform duration-150" :class="open.incidents ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>

                <div data-sidebar-group-items x-show="open.incidents" class="mt-0.5 space-y-0.5">
                    <a href="{{ route('incidents.summary') }}" title="Incident Summary" class="{{ $navBase }} {{ $incidentSummaryActive ? $navActive : $navIdle }}" aria-current="{{ $incidentSummaryActive ? 'page' : 'false' }}">
                        <svg class="{{ $incidentSummaryActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><line x1="14" y1="17.5" x2="21" y2="17.5"/><line x1="17.5" y1="14" x2="17.5" y2="21"/></svg>
                        <span data-sidebar-collapsible class="truncate">Incident Summary</span>
                    </a>

                    @can('incidents.create')
                        <a href="{{ route('incidents.create') }}" title="Create Incident Log" class="{{ $navBase }} {{ $incidentCreateActive ? $navActive : $navIdle }}" aria-current="{{ $incidentCreateActive ? 'page' : 'false' }}">
                            <svg class="{{ $incidentCreateActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            <span data-sidebar-collapsible class="truncate">Create Incident Log</span>
                        </a>
                    @endcan

                    <a href="{{ route('incidents.index') }}" title="Incident Records" class="{{ $navBase }} {{ $incidentRecordsActive ? $navActive : $navIdle }}" aria-current="{{ $incidentRecordsActive ? 'page' : 'false' }}">
                        <svg class="{{ $incidentRecordsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span data-sidebar-collapsible class="truncate">Incident Records</span>
                    </a>

                    @can('incident-reports.view')
                        <a href="{{ route('reports.incidents') }}" title="Incident Reports" class="{{ $navBase }} {{ $incidentReportsActive ? $navActive : $navIdle }}" aria-current="{{ $incidentReportsActive ? 'page' : 'false' }}">
                            <svg class="{{ $incidentReportsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span data-sidebar-collapsible class="truncate">Incident Reports</span>
                        </a>
                    @endcan
                </div>
            </div>
        @endcan

        {{-- FOOTAGE & ROOM ACCESS --}}
        @canany(['footage-requests.view', 'room-access.view'])
            <div class="pt-3">
                <div data-sidebar-collapsed-divider class="mx-2 my-2 hidden border-t border-border"></div>
                <button
                    type="button"
                    data-sidebar-collapsible
                    @click="toggle('footage')"
                    :aria-expanded="String(open.footage)"
                    class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wider text-text-secondary uppercase transition-colors hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                >
                    <span>Footage &amp; Access</span>
                    <svg class="size-3.5 transition-transform duration-150" :class="open.footage ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>

                <div data-sidebar-group-items x-show="open.footage" class="mt-0.5 space-y-0.5">
                    @can('footage-requests.view')
                        <a href="{{ route('footage-requests.index') }}" title="Footage Requests" class="{{ $navBase }} {{ $footageRequestsActive ? $navActive : $navIdle }}" aria-current="{{ $footageRequestsActive ? 'page' : 'false' }}">
                            <svg class="{{ $footageRequestsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                            <span data-sidebar-collapsible class="truncate">Footage Requests</span>
                        </a>
                    @endcan

                    @can('room-access.view')
                        <a href="{{ route('room-access.dashboard') }}" title="Room Access Monitor" class="{{ $navBase }} {{ $roomMonitorActive ? $navActive : $navIdle }}" aria-current="{{ $roomMonitorActive ? 'page' : 'false' }}">
                            <svg class="{{ $roomMonitorActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span data-sidebar-collapsible class="truncate">Room Access Monitor</span>
                        </a>

                        <a href="{{ route('room-access.requests.index') }}" title="Access Requests" class="{{ $navBase }} {{ $roomRequestsActive ? $navActive : $navIdle }}" aria-current="{{ $roomRequestsActive ? 'page' : 'false' }}">
                            <svg class="{{ $roomRequestsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16h10"/></svg>
                            <span data-sidebar-collapsible class="truncate">Access Requests</span>
                        </a>

                        <a href="{{ route('room-access.visits.index') }}" title="Room Visit Log" class="{{ $navBase }} {{ $roomVisitsActive ? $navActive : $navIdle }}" aria-current="{{ $roomVisitsActive ? 'page' : 'false' }}">
                            <svg class="{{ $roomVisitsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                            <span data-sidebar-collapsible class="truncate">Room Visit Log</span>
                        </a>
                    @endcan

                    @can('room-access.reports')
                        <a href="{{ route('reports.footage-room-access') }}" title="Footage & Access Reports" class="{{ $navBase }} {{ $footageReportsActive ? $navActive : $navIdle }}" aria-current="{{ $footageReportsActive ? 'page' : 'false' }}">
                            <svg class="{{ $footageReportsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                            <span data-sidebar-collapsible class="truncate">Access Reports</span>
                        </a>
                    @endcan
                </div>
            </div>
        @endcanany

        {{-- CM TICKET (Corrective Maintenance) --}}
        @can('technician-tickets.view')
            <div class="pt-3">
                <div data-sidebar-collapsed-divider class="mx-2 my-2 hidden border-t border-border"></div>
                <button
                    type="button"
                    data-sidebar-collapsible
                    @click="toggle('cm')"
                    :aria-expanded="String(open.cm)"
                    class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wider text-text-secondary uppercase transition-colors hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                >
                    <span>CM Ticket</span>
                    <svg class="size-3.5 transition-transform duration-150" :class="open.cm ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                </button>

                <div data-sidebar-group-items x-show="open.cm" class="mt-0.5 space-y-0.5">
                    @can('technician-tickets.create')
                        <a href="{{ route('technician-tickets.create') }}" title="Create CM Ticket" class="{{ $navBase }} {{ $cmCreateActive ? $navActive : $navIdle }}" aria-current="{{ $cmCreateActive ? 'page' : 'false' }}">
                            <svg class="{{ $cmCreateActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 4v16m8-8H4"/></svg>
                            <span data-sidebar-collapsible class="truncate">Create CM Ticket</span>
                        </a>
                    @endcan

                    @if ($isOperator)
                        <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}" title="My Reported Tickets" class="{{ $navBase }} {{ $cmOperatorTicketsActive ? $navActive : $navIdle }}" aria-current="{{ $cmOperatorTicketsActive ? 'page' : 'false' }}">
                            <svg class="{{ $cmOperatorTicketsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                            <span data-sidebar-collapsible class="truncate">My Reported Tickets</span>
                        </a>
                    @else
                        @can('technician-tickets.execute')
                            <a href="{{ route('technician-tickets.index', ['queue' => 'my_queue']) }}" title="Assigned to Me" class="{{ $navBase }} {{ $cmMyQueueActive ? $navActive : $navIdle }}" aria-current="{{ $cmMyQueueActive ? 'page' : 'false' }}">
                                <svg class="{{ $cmMyQueueActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <span data-sidebar-collapsible class="truncate">Assigned to Me</span>
                            </a>

                            <a href="{{ route('technician-tickets.index', ['queue' => 'open_queue']) }}" title="CM Work Queue" class="{{ $navBase }} {{ $cmOpenQueueActive ? $navActive : $navIdle }}" aria-current="{{ $cmOpenQueueActive ? 'page' : 'false' }}">
                                <svg class="{{ $cmOpenQueueActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                <span data-sidebar-collapsible class="truncate">CM Work Queue</span>
                            </a>
                        @endcan

                        @can('technician-tickets.manage')
                            <a href="{{ route('technician-tickets.index', ['status' => 'resolved', 'all' => 1]) }}" title="Verification Queue" class="{{ $navBase }} {{ $cmVerifyQueueActive ? $navActive : $navIdle }}" aria-current="{{ $cmVerifyQueueActive ? 'page' : 'false' }}">
                                <svg class="{{ $cmVerifyQueueActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                                <span data-sidebar-collapsible class="truncate">Verification Queue</span>
                            </a>
                        @endcan

                        <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}" title="My Reported Tickets" class="{{ $navBase }} {{ $cmMyReportedActive ? $navActive : $navIdle }}" aria-current="{{ $cmMyReportedActive ? 'page' : 'false' }}">
                            <svg class="{{ $cmMyReportedActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                            <span data-sidebar-collapsible class="truncate">My Reported Tickets</span>
                        </a>

                        @can('technician-tickets.manage')
                            <a href="{{ route('technician-tickets.index') }}" title="All CM Tickets" class="{{ $navBase }} {{ $cmAllActive ? $navActive : $navIdle }}" aria-current="{{ $cmAllActive ? 'page' : 'false' }}">
                                <svg class="{{ $cmAllActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                                <span data-sidebar-collapsible class="truncate">All CM Tickets</span>
                            </a>
                        @endcan
                    @endif
                </div>
            </div>
        @endcan

        {{-- MAINTENANCE, ASSETS & REPORTS --}}
        @if (! $isOperator)
            @canany(['pm-schedules.view', 'assets.view', 'maintenance-reports.view'])
                <div class="pt-3">
                    <div data-sidebar-collapsed-divider class="mx-2 my-2 hidden border-t border-border"></div>
                    <button
                        type="button"
                        data-sidebar-collapsible
                        @click="toggle('ops')"
                        :aria-expanded="String(open.ops)"
                        class="flex w-full cursor-pointer items-center justify-between rounded-md px-2.5 py-1 text-[11px] font-bold tracking-wider text-text-secondary uppercase transition-colors hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                    >
                        <span>Maintenance &amp; Assets</span>
                        <svg class="size-3.5 transition-transform duration-150" :class="open.ops ? 'rotate-90' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                    </button>

                    <div data-sidebar-group-items x-show="open.ops" class="mt-0.5 space-y-0.5">
                        @can('pm-schedules.view')
                            <a href="{{ route('pm-schedules.index') }}" title="PM Schedules" class="{{ $navBase }} {{ $pmActive ? $navActive : $navIdle }}" aria-current="{{ $pmActive ? 'page' : 'false' }}">
                                <svg class="{{ $pmActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                <span data-sidebar-collapsible class="truncate">PM Schedules</span>
                            </a>
                        @endcan

                        @can('assets.view')
                            <a href="{{ route('assets.index') }}" title="Asset Tracking" class="{{ $navBase }} {{ $assetsActive ? $navActive : $navIdle }}" aria-current="{{ $assetsActive ? 'page' : 'false' }}">
                                <svg class="{{ $assetsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2" y="4" width="20" height="6" rx="1.5"/><rect x="2" y="14" width="20" height="6" rx="1.5"/><circle cx="6" cy="7" r="1"/><circle cx="6" cy="17" r="1"/></svg>
                                <span data-sidebar-collapsible class="truncate">Asset Tracking</span>
                            </a>
                        @endcan

                        @can('maintenance-reports.view')
                            <a href="{{ route('reports.maintenance') }}" title="Maintenance Reports" class="{{ $navBase }} {{ $maintenanceReportsActive ? $navActive : $navIdle }}" aria-current="{{ $maintenanceReportsActive ? 'page' : 'false' }}">
                                <svg class="{{ $maintenanceReportsActive ? $iconActive : $iconIdle }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                                <span data-sidebar-collapsible class="truncate">Maintenance Reports</span>
                            </a>
                        @endcan
                    </div>
                </div>
            @endcanany
        @endif
    </nav>

    {{-- Functional Collapse Rail Footer --}}
    <div class="hidden shrink-0 border-t border-border p-2.5 lg:block">
        <button
            type="button"
            data-sidebar-collapse
            data-sidebar-footer-btn
            aria-label="Collapse or expand sidebar"
            aria-expanded="true"
            title="Collapse or expand sidebar"
            class="flex w-full cursor-pointer items-center gap-2.5 rounded-md px-2.5 py-1.5 text-xs font-medium text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
        >
            <svg data-sidebar-collapse-icon class="size-4 shrink-0 transition-transform duration-200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="m11 17-5-5 5-5" /><path d="M18 17V7" />
            </svg>
            <span data-sidebar-collapsible class="truncate">Collapse Sidebar</span>
        </button>
    </div>
</aside>
