@php
    $user = auth()->user();
    $isOperator = $user?->hasRole('Operator CCTV') && ! $user?->hasRole('SRV Engineer');
    $isTechnician = $user?->hasRole('Technician') && ! $user?->hasRole('SRV Engineer');
    $isEngineer = $user?->hasRole('SRV Engineer') || $user?->hasRole('Administrator') || $user?->hasRole('Supervisor');
@endphp

<aside id="app-sidebar" aria-label="Primary Navigation" class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-white/[0.06] bg-sidebar text-slate-300 transition-[width,transform] duration-200 lg:translate-x-0">
    {{-- Sidebar Brand Header --}}
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/[0.06] px-4">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 overflow-hidden" title="SRV Operation Dashboard">
            <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-accent-solid text-white shadow-sm shadow-orange-950/20" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/>
                    <circle cx="12" cy="13" r="4"/>
                </svg>
            </div>
            <div data-sidebar-collapsible class="truncate">
                <p class="font-heading text-[18px] font-bold tracking-tight text-white">SRV Operation</p>
                <p class="font-body text-[11px] font-medium text-slate-400">Surveillance Operations</p>
            </div>
        </a>
        <button data-sidebar-close class="rounded-md p-2 text-slate-400 hover:bg-white/5 hover:text-white lg:hidden cursor-pointer" type="button" aria-label="Close navigation">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 6 12 12M18 6 6 18" /></svg>
        </button>
    </div>

    {{-- Main Navigation Menu --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 text-[13px] font-medium font-body space-y-1">
        {{-- Dashboard --}}
        <a href="{{ route('dashboard') }}" title="Dashboard" @class([
            'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
            'bg-accent-solid text-white shadow-xs' => request()->routeIs('dashboard'),
            'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('dashboard'),
        ]) aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}">
            <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <span data-sidebar-collapsible class="truncate">Dashboard</span>
        </a>

        @can('kanban.view')
            <a href="{{ route('kanban') }}" title="Kanban Board" @class([
                'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                'bg-accent-solid text-white shadow-xs' => request()->routeIs('kanban*'),
                'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('kanban*'),
            ]) aria-current="{{ request()->routeIs('kanban*') ? 'page' : 'false' }}">
                <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="5" height="18" rx="1"/><rect x="10" y="3" width="5" height="12" rx="1"/><rect x="17" y="3" width="5" height="15" rx="1"/></svg>
                <span data-sidebar-collapsible class="truncate">Kanban Board</span>
            </a>
        @endcan

        {{-- OPERATIONAL SHIFT SECTION (For Operator CCTV & SRV Engineer) --}}
        @if (! $isTechnician)
            <div data-sidebar-collapsible class="pt-4 pb-1">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Shift Operations</p>
            </div>

            @if (! $isOperator && ! $isTechnician && auth()->user()->can('shifts.view'))
                <a href="{{ route('shift-teams.index') }}" title="Shift Teams & Petugas" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('shift-teams*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('shift-teams*'),
                ]) aria-current="{{ request()->routeIs('shift-teams*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="7" r="4"/><path d="M3 21v-2a6 6 0 0 1 12 0v2"/><path d="M16 11h5M18.5 8.5v5"/></svg>
                    <span data-sidebar-collapsible class="truncate">Shift Teams &amp; Petugas</span>
                </a>
            @endif

            @if (! $isOperator && ! $isTechnician && auth()->user()->can('shifts.view'))
                <a href="{{ route('shift-schedules.index') }}" title="Shift Roster" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('shift-schedules*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('shift-schedules*'),
                ]) aria-current="{{ request()->routeIs('shift-schedules*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/><path d="M8 14h3M8 17h5"/></svg>
                    <span data-sidebar-collapsible class="truncate">Shift Roster</span>
                </a>
            @endif

            @can('shift-handovers.view')
                <a href="{{ route('integrated-handovers.index') }}" title="HandOver Shift" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('integrated-handovers*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('integrated-handovers*'),
                ]) aria-current="{{ request()->routeIs('integrated-handovers*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7h16M4 12h10M4 17h16"/><circle cx="18" cy="12" r="2"/></svg>
                    <span data-sidebar-collapsible class="truncate">HandOver Shift</span>
                </a>
            @endcan
        @endif

        {{-- INCIDENT LOG SECTION (Surveillance & Control Room Monitoring) --}}
        @can('incidents.view')
            <div data-sidebar-collapsible class="pt-4 pb-1">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Incident Log</p>
            </div>

            <a href="{{ route('incidents.summary') }}" title="Incident Summary" @class([
                'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                'bg-accent-solid text-white shadow-xs' => request()->routeIs('incidents.summary'),
                'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('incidents.summary'),
            ]) aria-current="{{ request()->routeIs('incidents.summary') ? 'page' : 'false' }}">
                <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><line x1="14" y1="17.5" x2="21" y2="17.5"/><line x1="17.5" y1="14" x2="17.5" y2="21"/></svg>
                <span data-sidebar-collapsible class="truncate">Incident Summary</span>
            </a>

            @can('incidents.create')
                <a href="{{ route('incidents.create') }}" title="Create Incident Log" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('incidents.create'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('incidents.create'),
                ]) aria-current="{{ request()->routeIs('incidents.create') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span data-sidebar-collapsible class="truncate">Create Incident Log</span>
                </a>
            @endcan

            <a href="{{ route('incidents.index') }}" title="Incident Records" @class([
                'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                'bg-accent-solid text-white shadow-xs' => request()->routeIs('incidents.index') || request()->routeIs('incidents.show'),
                'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! (request()->routeIs('incidents.index') || request()->routeIs('incidents.show')),
            ]) aria-current="{{ request()->routeIs('incidents.index') ? 'page' : 'false' }}">
                <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span data-sidebar-collapsible class="truncate">Incident Records</span>
            </a>

            @can('incident-reports.view')
                <a href="{{ route('reports.incidents') }}" title="Incident Reports" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('reports.incidents*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('reports.incidents*'),
                ]) aria-current="{{ request()->routeIs('reports.incidents*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span data-sidebar-collapsible class="truncate">Incident Reports</span>
                </a>
            @endcan
        @endcan

        {{-- FOOTAGE & CCTV ROOM ACCESS MANAGEMENT --}}
        @canany(['footage-requests.view', 'room-access.view'])
            <div data-sidebar-collapsible class="pt-4 pb-1">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Footage &amp; Room Access</p>
            </div>

            @can('footage-requests.view')
                <a href="{{ route('footage-requests.index') }}" title="Footage Requests" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('footage-requests*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('footage-requests*'),
                ]) aria-current="{{ request()->routeIs('footage-requests*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                    <span data-sidebar-collapsible class="truncate">Footage Requests</span>
                </a>
            @endcan

            @can('room-access.view')
                <a href="{{ route('room-access.dashboard') }}" title="Room Access Monitor" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('room-access.dashboard'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('room-access.dashboard'),
                ]) aria-current="{{ request()->routeIs('room-access.dashboard') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span data-sidebar-collapsible class="truncate">Room Access Monitor</span>
                </a>

                <a href="{{ route('room-access.requests.index') }}" title="Access Requests" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('room-access.requests*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('room-access.requests*'),
                ]) aria-current="{{ request()->routeIs('room-access.requests*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M15 8h2M15 12h2M7 16h10"/></svg>
                    <span data-sidebar-collapsible class="truncate">Access Requests</span>
                </a>

                <a href="{{ route('room-access.visits.index') }}" title="Room Visit Log" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('room-access.visits*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('room-access.visits*'),
                ]) aria-current="{{ request()->routeIs('room-access.visits*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                    <span data-sidebar-collapsible class="truncate">Room Visit Log</span>
                </a>
            @endcan

            @can('room-access.reports')
                <a href="{{ route('reports.footage-room-access') }}" title="Footage & Access Reports" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('reports.footage-room-access*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('reports.footage-room-access*'),
                ]) aria-current="{{ request()->routeIs('reports.footage-room-access*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"/><path d="M22 12A10 10 0 0 0 12 2v10z"/></svg>
                    <span data-sidebar-collapsible class="truncate">Footage &amp; Access Reports</span>
                </a>
            @endcan
        @endcanany

        {{-- CM TICKET SECTION (Corrective Maintenance) --}}
        @can('technician-tickets.view')
            <div data-sidebar-collapsible class="pt-4 pb-1">
                <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">CM Ticket</p>
            </div>

            @can('technician-tickets.create')
                <a href="{{ route('technician-tickets.create') }}" title="Create CM Ticket" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('technician-tickets.create'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('technician-tickets.create'),
                ]) aria-current="{{ request()->routeIs('technician-tickets.create') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 4v16m8-8H4"/></svg>
                    <span data-sidebar-collapsible class="truncate">Create CM Ticket</span>
                </a>
            @endcan

            {{-- For Operator: My Reported Tickets --}}
            @if ($isOperator)
                <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}" title="My Reported Tickets" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('technician-tickets*') && ! request()->routeIs('technician-tickets.create'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! (request()->routeIs('technician-tickets*') && ! request()->routeIs('technician-tickets.create')),
                ]) aria-current="{{ request()->routeIs('technician-tickets*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                    <span data-sidebar-collapsible class="truncate">My Reported Tickets</span>
                </a>
            @else
                {{-- For Technician / Engineer --}}
                @can('technician-tickets.execute')
                    <a href="{{ route('technician-tickets.index', ['queue' => 'my_queue']) }}" title="Assigned to Me" @class([
                        'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                        'bg-accent-solid text-white shadow-xs' => request()->routeIs('technician-tickets*') && request()->query('queue') === 'my_queue',
                        'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! (request()->routeIs('technician-tickets*') && request()->query('queue') === 'my_queue'),
                    ])>
                        <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span data-sidebar-collapsible class="truncate">Assigned to Me</span>
                    </a>

                    <a href="{{ route('technician-tickets.index', ['queue' => 'open_queue']) }}" title="CM Work Queue" @class([
                        'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                        'bg-accent-solid text-white shadow-xs' => request()->routeIs('technician-tickets*') && (request()->query('queue') === 'open_queue' || empty(request()->query('queue')) && ! request()->routeIs('technician-tickets.create')),
                        'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! (request()->routeIs('technician-tickets*') && (request()->query('queue') === 'open_queue' || empty(request()->query('queue')) && ! request()->routeIs('technician-tickets.create'))),
                    ])>
                        <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        <span data-sidebar-collapsible class="truncate">CM Work Queue</span>
                    </a>
                @endcan

                @can('technician-tickets.manage')
                    <a href="{{ route('technician-tickets.index', ['status' => 'resolved', 'all' => 1]) }}" title="Verification Queue" @class([
                        'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                        'bg-accent-solid text-white shadow-xs' => request()->query('status') === 'resolved',
                        'text-slate-300 hover:bg-white/[0.06] hover:text-white' => request()->query('status') !== 'resolved',
                    ])>
                        <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>
                        <span data-sidebar-collapsible class="truncate">Verification Queue</span>
                    </a>
                @endcan

                <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}" title="My Reported Tickets" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->query('queue') === 'my_reported',
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => request()->query('queue') !== 'my_reported',
                ])>
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                    <span data-sidebar-collapsible class="truncate">My Reported Tickets</span>
                </a>

                @can('technician-tickets.manage')
                    <a href="{{ route('technician-tickets.index') }}" title="All CM Tickets" @class([
                        'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                        'bg-accent-solid text-white shadow-xs' => request()->routeIs('technician-tickets.index') && empty(request()->query('queue')),
                        'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! (request()->routeIs('technician-tickets.index') && empty(request()->query('queue'))),
                    ])>
                        <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                        <span data-sidebar-collapsible class="truncate">All CM Tickets</span>
                    </a>
                @endcan
            @endif
        @endcan

        {{-- PREVENTIVE MAINTENANCE SCHEDULES (Technician & SRV Engineer only) --}}
        @if (! $isOperator)
            @can('pm-schedules.view')
                <div data-sidebar-collapsible class="pt-4 pb-1">
                    <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Preventive Maintenance</p>
                </div>

                <a href="{{ route('pm-schedules.index') }}" title="PM Schedules" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('pm-schedules*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('pm-schedules*'),
                ]) aria-current="{{ request()->routeIs('pm-schedules*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span data-sidebar-collapsible class="truncate">PM Schedules</span>
                </a>
            @endcan

            @can('assets.view')
                <div data-sidebar-collapsible class="pt-4 pb-1">
                    <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Asset &amp; Inventory</p>
                </div>

                <a href="{{ route('assets.index') }}" title="Asset Tracking" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('assets*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('assets*'),
                ]) aria-current="{{ request()->routeIs('assets*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></svg>
                    <span data-sidebar-collapsible class="truncate">Asset Tracking</span>
                </a>
            @endcan

            @can('maintenance-reports.view')
                <div data-sidebar-collapsible class="pt-4 pb-1">
                    <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">Reports &amp; KPI</p>
                </div>

                <a href="{{ route('reports.maintenance') }}" title="Maintenance Reports" @class([
                    'flex items-center gap-3 rounded-md px-3 py-2 font-medium transition-colors',
                    'bg-accent-solid text-white shadow-xs' => request()->routeIs('reports.maintenance*'),
                    'text-slate-300 hover:bg-white/[0.06] hover:text-white' => ! request()->routeIs('reports.maintenance*'),
                ]) aria-current="{{ request()->routeIs('reports.maintenance*') ? 'page' : 'false' }}">
                    <svg class="size-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span data-sidebar-collapsible class="truncate">Maintenance Reports</span>
                </a>
            @endcan
        @endif
    </nav>

    {{-- System Status Footer --}}
    <div data-sidebar-collapsible class="shrink-0 border-t border-white/[0.06] px-4 py-3">
        <div class="rounded-lg bg-white/[0.04] px-3 py-2">
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-medium text-slate-300">SRV Operation</span>
                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-400">
                    <span class="size-1.5 rounded-full bg-emerald-400" aria-hidden="true"></span>
                    Online
                </span>
            </div>
        </div>
    </div>
</aside>
