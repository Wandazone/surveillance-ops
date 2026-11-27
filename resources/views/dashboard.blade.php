<x-layouts.app title="Operational Command Center" :breadcrumbs="['Operational Command Center' => null]">
    @php
        $personaTitles = [
            'surveillance_engineer' => 'Surveillance Engineer',
            'executive_security' => 'Executive Security',
            'operator' => 'Operator CCTV',
            'technician' => 'Technician',
        ];
    @endphp

    <div
        x-data="{
            isRefreshing: false,
            connectionStatus: 'connected',
            errorMessage: null,
            lastUpdatedLabel: @js($lastUpdated->format('H:i:s')),
            refreshIntervalSeconds: 30,
            timerId: null,
            abortController: null,
            kpis: @js($globalKpis),
            classificationCounts: @js($classificationCounts),
            filters: @js($filters),
            init() {
                this.startTimer();
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden && this.refreshIntervalSeconds > 0) {
                        this.refreshLiveData();
                    }
                });
            },
            startTimer() {
                if (this.timerId) clearInterval(this.timerId);
                if (this.refreshIntervalSeconds <= 0) {
                    this.connectionStatus = 'paused';
                    return;
                }
                this.connectionStatus = 'connected';
                this.timerId = setInterval(() => {
                    if (!document.hidden) {
                        this.refreshLiveData();
                    }
                }, this.refreshIntervalSeconds * 1000);
            },
            setClassification(group) {
                this.filters.classification = group;
                this.filters.page = 1;
                this.refreshLiveData(true);
            },
            resetFilters() {
                this.filters.search = '';
                this.filters.classification = 'all';
                this.filters.module = '';
                this.filters.status = '';
                this.filters.priority = '';
                this.filters.zone = '';
                this.filters.team_id = '';
                this.filters.date_from = '';
                this.filters.date_to = '';
                this.filters.sort_by = 'updated_at';
                this.filters.sort_dir = 'desc';
                this.filters.page = 1;
                this.refreshLiveData(true);
            },
            async refreshLiveData(syncUrl = false) {
                if (this.isRefreshing) return;
                this.isRefreshing = true;
                this.errorMessage = null;

                if (this.abortController) {
                    this.abortController.abort();
                }
                this.abortController = new AbortController();

                const params = new URLSearchParams();
                Object.entries(this.filters).forEach(([key, val]) => {
                    if (val !== null && val !== undefined && String(val) !== '') {
                        params.set(key, String(val));
                    }
                });

                if (syncUrl && window.history && window.history.replaceState) {
                    const nextUrl = '{{ route('dashboard') }}' + (params.toString() ? '?' + params.toString() : '');
                    window.history.replaceState({}, '', nextUrl);
                }

                try {
                    const response = await fetch('{{ route('dashboard.live-data') }}?' + params.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: this.abortController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Failed to refresh live command center data (HTTP ' + response.status + ')');
                    }

                    const payload = await response.json();
                    this.lastUpdatedLabel = payload.last_updated_label;
                    this.kpis = payload.kpis;
                    this.classificationCounts = payload.classification_counts;

                    const tableContainer = document.getElementById('live-activities-table-container');
                    if (tableContainer && payload.activities_html) {
                        tableContainer.innerHTML = payload.activities_html;
                    }

                    const timelineContainer = document.getElementById('global-timeline-container');
                    if (timelineContainer && payload.timeline_html) {
                        timelineContainer.innerHTML = payload.timeline_html;
                    }

                    this.connectionStatus = this.refreshIntervalSeconds > 0 ? 'connected' : 'paused';
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        this.connectionStatus = 'error';
                        this.errorMessage = err.message || 'Unable to reach server for live refresh.';
                    }
                } finally {
                    this.isRefreshing = false;
                }
            }
        }"
    >
        {{-- Command Center Header & Real-Time Status Bar --}}
        <x-page-header
            title="Role-Based Operational Command Center"
            :description="$profile['persona_label']"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    {{-- Connection Status Pill --}}
                    <div class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 shadow-2xs">
                        <span
                            class="size-2 rounded-full"
                            :class="{
                                'bg-emerald-500 animate-pulse': connectionStatus === 'connected' && !isRefreshing,
                                'bg-accent animate-ping': isRefreshing,
                                'bg-amber-500': connectionStatus === 'paused',
                                'bg-red-500': connectionStatus === 'error'
                            }"
                        ></span>
                        <span class="font-semibold text-text-primary" x-text="isRefreshing ? 'Refreshing...' : (connectionStatus === 'connected' ? 'Live Connected' : (connectionStatus === 'paused' ? 'Auto-Refresh Paused' : 'Connection Error'))">
                            Live Connected
                        </span>
                        <span class="text-text-secondary">· Updated <span class="font-mono font-semibold text-text-primary" x-text="lastUpdatedLabel">{{ $lastUpdated->format('H:i:s') }}</span></span>
                    </div>

                    {{-- Configurable Polling Interval --}}
                    <label class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-2.5 py-1 text-text-secondary">
                        <span class="text-[11px] font-medium">Refresh:</span>
                        <select
                            x-model.number="refreshIntervalSeconds"
                            @change="startTimer()"
                            aria-label="Automatic refresh interval"
                            class="bg-transparent text-xs font-semibold text-text-primary outline-none cursor-pointer"
                        >
                            <option value="15">15s</option>
                            <option value="30">30s</option>
                            <option value="60">60s</option>
                            <option value="0">Paused</option>
                        </select>
                    </label>

                    <button
                        type="button"
                        @click="refreshLiveData()"
                        :disabled="isRefreshing"
                        class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 font-semibold text-text-primary shadow-2xs hover:bg-surface-muted disabled:opacity-50 cursor-pointer"
                    >
                        <svg class="size-3.5" :class="{ 'animate-spin text-accent': isRefreshing }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                        Refresh Now
                    </button>
                </div>
            </x-slot:actions>
        </x-page-header>

        {{-- Refresh Error Banner --}}
        <div x-cloak x-show="errorMessage" class="mb-5 flex items-center justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs text-red-800 dark:border-red-800/60 dark:bg-red-950/50 dark:text-red-200" role="alert">
            <div class="flex items-center gap-2">
                <span class="size-2 rounded-full bg-red-500"></span>
                <span x-text="errorMessage"></span>
            </div>
            <button type="button" @click="refreshLiveData()" class="rounded bg-red-600 px-2.5 py-1 font-semibold text-white hover:bg-red-700 cursor-pointer">
                Retry
            </button>
        </div>

        {{-- Role Persona Focus Switcher (when user is authorized for multiple role views) --}}
        @if (count($profile['available_personas']) > 1)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface px-4 py-2.5 shadow-2xs">
                <span class="text-xs font-semibold text-text-secondary">Authorized Command Center Views:</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach ($profile['available_personas'] as $personaKey)
                        <a
                            href="{{ route('dashboard', ['persona' => $personaKey]) }}"
                            @class([
                                'rounded-md px-3 py-1.5 text-xs font-semibold transition-colors',
                                'bg-accent text-white shadow-2xs' => $profile['active_persona'] === $personaKey,
                                'bg-surface-muted text-text-secondary hover:text-text-primary' => $profile['active_persona'] !== $personaKey,
                            ])
                        >
                            {{ $personaTitles[$personaKey] ?? ucfirst($personaKey) }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 8. KPI AND OPERATIONAL ANALYTICS (Current Workload vs Historical Performance) --}}
        <section aria-label="KPI and Operational Analytics" class="mb-8 space-y-4">
            <div class="grid gap-4 lg:grid-cols-2">
                {{-- Current Active Workload (De-duplicated) --}}
                <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-border pb-2.5">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-text-primary">Current Operational Workload</h2>
                            <p class="text-[11px] text-text-secondary">De-duplicated real-time active workload within your authorization scope</p>
                        </div>
                        <span class="rounded bg-orange-50 px-2 py-0.5 text-[10px] font-bold uppercase text-accent dark:bg-orange-950/50">Live Snapshot</span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Active Workload</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-text-primary kpi-value" x-text="kpis.active_workload">{{ $globalKpis['active_workload'] }}</p>
                            <p class="text-[10px] text-text-secondary">De-duplicated total</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Open WO &amp; CM</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-accent kpi-value" x-text="kpis.open_wo_and_cm">{{ $globalKpis['open_wo_and_cm'] }}</p>
                            <p class="text-[10px] text-text-secondary">{{ $globalKpis['open_wo_count'] }} WO · {{ $globalKpis['standalone_open_cm_count'] }} CM</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Active Incidents</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-blue-600 dark:text-blue-400 kpi-value" x-text="kpis.active_incidents">{{ $globalKpis['active_incidents'] }}</p>
                            <p class="text-[10px] text-text-secondary">Open / Investigating</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Pending Approvals</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-amber-600 dark:text-amber-400 kpi-value" x-text="kpis.pending_approvals">{{ $globalKpis['pending_approvals'] }}</p>
                            <p class="text-[10px] text-text-secondary">SPV / Replacement</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Overdue Activities</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums kpi-value {{ $globalKpis['overdue_activities'] > 0 ? 'text-red-600 dark:text-red-400' : 'text-emerald-600 dark:text-emerald-400' }}" x-text="kpis.overdue_activities">{{ $globalKpis['overdue_activities'] }}</p>
                            <p class="text-[10px] text-text-secondary">Past SLA / Due Date</p>
                        </div>
                    </div>
                </div>

                {{-- Historical Performance & Completed Trend --}}
                <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                    <div class="flex items-center justify-between border-b border-border pb-2.5">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wider text-text-primary">Historical SLA &amp; Resolution Analytics</h2>
                            <p class="text-[11px] text-text-secondary">Calculated from actual timestamps across completed records</p>
                        </div>
                        <span class="rounded bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">
                            7d Completed: {{ $globalKpis['completed_last_7_days'] }}
                        </span>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-5">
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">SLA Compliance</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-emerald-600 dark:text-emerald-400 kpi-value"><span x-text="kpis.sla_compliance">{{ $globalKpis['sla_compliance'] }}</span>%</p>
                            <p class="text-[10px] text-text-secondary">Sample: {{ $globalKpis['sla_sample_size'] }} records</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Avg Response Time</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-text-primary kpi-value"><span x-text="kpis.avg_response_time_minutes">{{ $globalKpis['avg_response_time_minutes'] }}</span>m</p>
                            <p class="text-[10px] text-text-secondary">Report to Start</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Avg Resolution Time</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-text-primary kpi-value"><span x-text="kpis.avg_resolution_time_hours">{{ $globalKpis['avg_resolution_time_hours'] }}</span>h</p>
                            <p class="text-[10px] text-text-secondary">Start to Completion</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Pending Aging</p>
                            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-amber-600 dark:text-amber-400 kpi-value"><span x-text="kpis.pending_aging_hours">{{ $globalKpis['pending_aging_hours'] }}</span>h</p>
                            <p class="text-[10px] text-text-secondary">{{ $globalKpis['pending_items_count'] }} pending item(s)</p>
                        </div>
                        <div class="rounded-md bg-surface-muted/70 p-3">
                            <p class="text-[10px] font-semibold uppercase text-text-secondary">Completed Trend</p>
                            <div class="mt-2 flex items-end gap-1 h-7">
                                @php
                                    $maxTrend = max(1, collect($globalKpis['completed_trend'])->max('count') ?? 1);
                                @endphp
                                @foreach ($globalKpis['completed_trend'] as $pt)
                                    @php $barHeight = max(15, (int) round(($pt['count'] / $maxTrend) * 100)); @endphp
                                    <div class="flex-1 flex flex-col items-center" title="{{ $pt['label'] }}: {{ $pt['count'] }} completed">
                                        <div class="w-full rounded-t bg-accent/80" style="height: {{ $barHeight }}%"></div>
                                    </div>
                                @endforeach
                            </div>
                            <p class="mt-1 text-[9px] text-text-secondary">Last 7 days</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 2, 3, 4, 5. ROLE-SPECIFIC COMMAND PANELS --}}
        @include('dashboard.partials.role-panels')

        {{-- Control Room CCTV Device & Environment Readiness Checklist --}}
        @if (isset($readinessSummary) && ($profile['active_persona'] === 'operator' || $profile['is_engineer']))
            <div class="mb-8">
                <div class="mb-3 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-text-primary">CCTV Monitoring Checklist &amp; Environment Readiness</h2>
                        <p class="text-xs text-text-secondary">Hasil pemeriksaan terakhir kesiapan sistem control room per shift</p>
                    </div>
                    @can('readiness-checks.view')
                        <a href="{{ route('readiness-checks.index') }}" class="text-xs font-semibold text-text-secondary hover:text-accent hover:underline">
                            Arsip pemeriksaan perangkat &rarr;
                        </a>
                    @endcan
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @php
                        $cardColors = [
                            'normal' => ['border' => 'border-emerald-200 dark:border-emerald-800/60', 'bg' => 'bg-emerald-50/30 dark:bg-emerald-950/30', 'badge' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200', 'dot' => 'bg-emerald-500'],
                            'problem' => ['border' => 'border-red-200 dark:border-red-800/60', 'bg' => 'bg-red-50/40 dark:bg-red-950/30', 'badge' => 'bg-red-100 text-red-800 font-bold dark:bg-red-900/50 dark:text-red-200', 'dot' => 'bg-red-500'],
                            'unable_to_check' => ['border' => 'border-amber-200 dark:border-amber-800/60', 'bg' => 'bg-amber-50/30 dark:bg-amber-950/30', 'badge' => 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-200', 'dot' => 'bg-amber-500'],
                            'not_checked' => ['border' => 'border-border', 'bg' => 'bg-surface-muted', 'badge' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300', 'dot' => 'bg-slate-400'],
                        ];

                        $itemIcons = [
                            'room_temperature' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
                            'radio_devices' => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
                            'monitors' => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
                            'camera_views' => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
                        ];
                    @endphp

                    @foreach ($readinessSummary as $k => $c)
                        @php $cfg = $cardColors[$c['status']] ?? $cardColors['not_checked']; @endphp
                        <div class="rounded-lg border {{ $cfg['border'] }} {{ $cfg['bg'] }} p-4 shadow-xs">
                            <div class="flex items-center justify-between">
                                <span class="rounded-full bg-surface p-2 text-text-primary shadow-xs" aria-hidden="true">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        {!! $itemIcons[$k] ?? '' !!}
                                    </svg>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded px-2 py-0.5 text-[10px] font-semibold uppercase {{ $cfg['badge'] }}">
                                    <span class="size-1.5 rounded-full {{ $cfg['dot'] }}" aria-hidden="true"></span>
                                    {{ $c['status_label'] }}
                                </span>
                            </div>
                            <h3 class="mt-3 text-xs font-bold text-text-primary">{{ $c['label'] }}</h3>
                            <p class="mt-0.5 text-[11px] text-text-secondary">Checked: {{ $c['last_checked_at'] }}</p>

                            @if ($c['active_wo_number'])
                                <div class="mt-3 pt-2 border-t border-border flex items-center justify-between text-[11px]">
                                    <span class="font-mono font-bold text-accent">{{ $c['active_wo_number'] }}</span>
                                    <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[10px] text-text-secondary uppercase font-medium">{{ $c['active_wo_status'] }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 6 & 7. LIVE OPERATIONAL ACTIVITIES — GLOBAL DASHBOARD COMPONENT --}}
        <section id="live-operational-activities" aria-label="Live Operational Activities" class="mb-8 rounded-lg border border-border bg-surface shadow-xs">
            <div class="border-b border-border px-5 py-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="size-2.5 rounded-full bg-accent"></span>
                            <h2 class="text-base font-bold tracking-tight text-text-primary">Live Operational Activities</h2>
                        </div>
                        <p class="mt-0.5 text-xs text-text-secondary">
                            Consolidated ongoing records across Work Orders, Preventive Maintenance, CM Tickets, Incident Reports, Equipment Replacements, Approvals, Shift Handovers, and Stakeholder Follow-ups.
                        </p>
                    </div>

                    {{-- Section 7: Activity Classification Tabs --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach ([
                            ['all', 'All Accessible', 'bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-200'],
                            ['active', 'Active', 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200'],
                            ['pending', 'Pending', 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200'],
                            ['requires_attention', 'Requires Attention', 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200'],
                            ['completed', 'Completed', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200'],
                        ] as [$groupKey, $groupLabel, $badgeClass])
                            <button
                                type="button"
                                @click="setClassification('{{ $groupKey }}')"
                                :class="filters.classification === '{{ $groupKey }}' ? 'bg-accent text-white border-accent' : 'bg-surface-muted text-text-secondary border-border hover:text-text-primary'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs font-semibold transition-colors cursor-pointer"
                            >
                                <span>{{ $groupLabel }}</span>
                                <span
                                    class="rounded-full px-1.5 py-0.2 text-[10px] font-bold"
                                    :class="filters.classification === '{{ $groupKey }}' ? 'bg-white/20 text-white' : '{{ $badgeClass }}'"
                                    x-text="classificationCounts['{{ $groupKey }}'] ?? 0"
                                >
                                    {{ $classificationCounts[$groupKey] ?? 0 }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Bar (Search, Module, Status, Priority, Site/Zone, Assigned Team, Date Range, Sorting) --}}
                <form method="GET" action="{{ route('dashboard') }}" @submit.prevent="filters.page = 1; refreshLiveData(true)" class="mt-4 grid gap-2.5 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-9">
                    <input type="hidden" name="persona" :value="filters.persona">
                    <input type="hidden" name="classification" :value="filters.classification">

                    <div class="xl:col-span-2">
                        <label class="sr-only" for="live-search">Search activities</label>
                        <input
                            id="live-search"
                            type="search"
                            name="search"
                            x-model="filters.search"
                            @input.debounce.400ms="filters.page = 1; refreshLiveData(true)"
                            placeholder="Search Ref #, title, site, requester..."
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                    </div>

                    <div>
                        <label class="sr-only" for="live-module">Module filter</label>
                        <select
                            id="live-module"
                            name="module"
                            x-model="filters.module"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="">All Modules</option>
                            @foreach ($filterOptions['modules'] as $modKey => $modName)
                                <option value="{{ $modKey }}">{{ $modName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="live-status">Status filter</label>
                        <select
                            id="live-status"
                            name="status"
                            x-model="filters.status"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="">All Statuses</option>
                            @foreach ($filterOptions['statuses'] as $stKey => $stLabel)
                                <option value="{{ $stKey }}">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="live-priority">Priority filter</label>
                        <select
                            id="live-priority"
                            name="priority"
                            x-model="filters.priority"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="">All Priorities</option>
                            @foreach ($filterOptions['priorities'] as $prKey => $prLabel)
                                <option value="{{ $prKey }}">{{ $prLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="live-zone">Site / Zone filter</label>
                        <select
                            id="live-zone"
                            name="zone"
                            x-model="filters.zone"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="">All Sites / Zones</option>
                            @foreach ($filterOptions['zones'] as $zoneName)
                                <option value="{{ $zoneName }}">{{ $zoneName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="live-team">Assigned Team filter</label>
                        <select
                            id="live-team"
                            name="team_id"
                            x-model="filters.team_id"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="">All Teams</option>
                            @foreach ($filterOptions['teams'] as $teamOpt)
                                <option value="{{ $teamOpt->id }}">{{ $teamOpt->name }} ({{ $teamOpt->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="sr-only" for="live-sort">Sort by</label>
                        <select
                            id="live-sort"
                            name="sort_by"
                            x-model="filters.sort_by"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs text-text-primary outline-none focus:border-accent"
                        >
                            <option value="updated_at">Sort: Last Updated</option>
                            <option value="created_at">Sort: Created Date</option>
                            <option value="priority">Sort: Priority</option>
                            <option value="pending_duration">Sort: Pending Duration</option>
                            <option value="sla_deadline">Sort: SLA Deadline</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="submit" class="flex-1 rounded-md bg-accent px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark cursor-pointer">
                            Apply
                        </button>
                        <button type="button" @click="resetFilters()" class="rounded-md border border-border bg-surface-muted px-2.5 py-1.5 text-xs font-medium text-text-secondary hover:text-text-primary cursor-pointer">
                            Reset
                        </button>
                    </div>
                </form>
            </div>

            <div id="live-activities-table-container">
                @include('dashboard.partials.live-activities-table', ['liveActivities' => $liveActivities, 'filters' => $filters])
            </div>
        </section>

        {{-- 9. GLOBAL ACTIVITY TIMELINE --}}
        <section id="global-activity-timeline" aria-label="Global Activity Timeline" class="mb-8 rounded-lg border border-border bg-surface shadow-xs">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-text-primary">Global Activity Timeline</h2>
                    <p class="mt-0.5 text-xs text-text-secondary">
                        Append-only operational audit events (Created, Assigned, Reassigned, Status Changed, Work Started, Pending, Escalated, Stakeholder Updated, Evidence Uploaded, Completed, Approved, Closed).
                    </p>
                </div>
                <span class="rounded bg-surface-muted px-2.5 py-1 font-mono text-[11px] font-semibold text-text-secondary">Immutable Audit Feed</span>
            </div>

            <div id="global-timeline-container">
                @include('dashboard.partials.global-timeline', ['globalTimeline' => $globalTimeline])
            </div>
        </section>

        {{-- Foundation Phase & Delivery Boundary --}}
        <section class="mt-6 overflow-hidden rounded-lg border border-border bg-surface">
            <div class="border-b border-border px-5 py-4 sm:px-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-text-primary">Foundation phase</h2>
                        <p class="mt-1 text-[13px] text-text-secondary">System status and delivery boundary</p>
                    </div>
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide text-emerald-700 dark:text-emerald-300">
                        <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        Operational
                    </span>
                </div>
            </div>
            <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-[1fr_280px]">
                <div>
                    <p class="max-w-3xl text-[13px] leading-6 text-text-secondary">Authentication, authorization, organizational master foundations, and the role-based operational command center are active. Shift handovers, incident management, CM ticketing, work orders, equipment replacements, and operator readiness checks are integrated into the live activity pipeline.</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        @foreach (['Laravel 12', 'PHP 8.3', 'Blade', 'Tailwind CSS', 'Permission RBAC', 'Live Command Center'] as $technology)
                            <span class="rounded-md bg-surface-muted px-2.5 py-1.5 text-xs font-medium text-text-secondary">{{ $technology }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-md bg-surface-muted p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.09em] text-text-secondary">Active Operation Modules</p>
                    <p class="mt-2 text-sm font-semibold text-text-primary">Command Center &amp; Readiness</p>
                    <p class="mt-1 text-xs leading-5 text-text-secondary">Role-based KPIs, Live Operational Activities, and Global Audit Timeline.</p>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
