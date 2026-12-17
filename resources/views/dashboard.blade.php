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
                    {{-- Connection Status Readout --}}
                    <div
                        aria-live="polite"
                        class="inline-flex items-center gap-2 border-r border-border pr-3 py-1"
                    >
                        <span
                            aria-hidden="true"
                            class="size-2 shrink-0 rounded-full"
                            :class="{
                                'bg-emerald-500 animate-pulse motion-reduce:animate-none': connectionStatus === 'connected' && !isRefreshing,
                                'bg-accent animate-ping motion-reduce:animate-none': isRefreshing,
                                'bg-amber-500': connectionStatus === 'paused',
                                'bg-red-500': connectionStatus === 'error'
                            }"
                        ></span>
                        <span
                            class="font-semibold text-text-primary"
                            x-text="isRefreshing ? 'Refreshing…' : (connectionStatus === 'connected' ? 'Live Connected' : (connectionStatus === 'paused' ? 'Auto-Refresh Paused' : 'Connection Error'))"
                        >
                            Live Connected
                        </span>
                        <span class="text-text-secondary">
                            · <span class="font-mono font-medium tabular-nums text-text-primary" x-text="lastUpdatedLabel">{{ $lastUpdated->format('H:i:s') }}</span>
                        </span>
                    </div>

                    {{-- Configurable Polling Interval --}}
                    <label class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-2.5 py-1.5 text-text-secondary transition-colors focus-within:border-accent focus-within:ring-2 focus-within:ring-focus-ring/30">
                        <span class="text-xs font-medium">Interval:</span>
                        <select
                            x-model.number="refreshIntervalSeconds"
                            @change="startTimer()"
                            aria-label="Automatic refresh interval"
                            class="cursor-pointer rounded bg-surface text-xs font-semibold text-text-primary focus-visible:outline-none"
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
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg aria-hidden="true" class="size-3.5 shrink-0" :class="{ 'animate-spin motion-reduce:animate-none text-accent-text': isRefreshing }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                        Refresh Now
                    </button>
                </div>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-8">
        {{-- Refresh Error Banner --}}
        <div x-cloak x-show="errorMessage" class="flex flex-wrap items-center justify-between gap-3 border-y border-red-200 bg-red-50 px-4 py-3 text-xs text-red-900 dark:border-red-800/60 dark:bg-red-950/50 dark:text-red-200" role="alert">
            <div class="flex min-w-0 items-center gap-2.5">
                <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-red-600 dark:bg-red-400"></span>
                <span x-text="errorMessage"></span>
            </div>
            <button type="button" @click="refreshLiveData()" class="cursor-pointer rounded-md bg-red-700 px-3 py-1.5 font-semibold text-white transition-colors hover:bg-red-800">
                Retry
            </button>
        </div>

        {{-- Role Persona Focus Switcher (flat underline tab bar, no card box) --}}
        @if (count($profile['available_personas']) > 1)
            <nav aria-label="Authorized Command Center Views" class="-mt-2 flex flex-wrap items-center justify-between gap-4 border-b border-border">
                <div class="flex flex-wrap items-center gap-5">
                    @foreach ($profile['available_personas'] as $personaKey)
                        <a
                            href="{{ route('dashboard', ['persona' => $personaKey]) }}"
                            @if ($profile['active_persona'] === $personaKey) aria-current="page" @endif
                            @class([
                                'relative -mb-px border-b-2 py-2.5 text-xs font-semibold transition-colors',
                                'border-accent-solid text-accent-text' => $profile['active_persona'] === $personaKey,
                                'border-transparent text-text-secondary hover:border-border hover:text-text-primary' => $profile['active_persona'] !== $personaKey,
                            ])
                        >
                            {{ $personaTitles[$personaKey] ?? ucfirst($personaKey) }}
                        </a>
                    @endforeach
                </div>
                <span class="hidden pb-2 text-[11px] font-medium text-text-secondary sm:inline">Authorized Command Center Views</span>
            </nav>
        @endif

        {{-- 8. KPI AND OPERATIONAL ANALYTICS (Flat Hairline Metric Ledger, Zero Nested Boxes) --}}
        <section aria-label="KPI and Operational Analytics" class="border-y border-border bg-surface">
            {{-- Band 1: Current Active Workload (De-duplicated) --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border bg-surface-muted/40 px-4 py-2.5 sm:px-5">
                <div class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-0.5">
                    <h2 class="text-xs font-bold tracking-tight text-text-primary">Current Operational Workload</h2>
                    <p class="text-[11px] text-text-secondary">De-duplicated real-time active workload within your authorization scope</p>
                </div>
                <span class="shrink-0 font-mono text-[11px] font-semibold text-accent-text uppercase">Live Snapshot</span>
            </div>
            <div class="grid grid-cols-2 divide-x divide-y divide-border sm:grid-cols-3 lg:grid-cols-5 lg:divide-y-0">
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Active Workload</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary" x-text="kpis.active_workload">{{ $globalKpis['active_workload'] }}</p>
                    <p class="text-[11px] leading-4 text-text-secondary">De-duplicated total</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Open WO &amp; CM</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-accent-text" x-text="kpis.open_wo_and_cm">{{ $globalKpis['open_wo_and_cm'] }}</p>
                    <p class="text-[11px] leading-4 tabular-nums text-text-secondary">{{ $globalKpis['open_wo_count'] }} WO · {{ $globalKpis['standalone_open_cm_count'] }} CM</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Active Incidents</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-blue-700 dark:text-blue-400" x-text="kpis.active_incidents">{{ $globalKpis['active_incidents'] }}</p>
                    <p class="text-[11px] leading-4 text-text-secondary">Open / Investigating</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Pending Approvals</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-amber-700 dark:text-amber-400" x-text="kpis.pending_approvals">{{ $globalKpis['pending_approvals'] }}</p>
                    <p class="text-[11px] leading-4 text-text-secondary">SPV / Replacement</p>
                </div>
                <div class="col-span-2 flex flex-col justify-between gap-2 px-4 py-4 sm:col-span-1 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Overdue Activities</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums {{ $globalKpis['overdue_activities'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400' }}" x-text="kpis.overdue_activities">{{ $globalKpis['overdue_activities'] }}</p>
                    <p class="text-[11px] leading-4 text-text-secondary">Past SLA / Due Date</p>
                </div>
            </div>

            {{-- Band 2: Historical SLA & Resolution Analytics --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-y border-border bg-surface-muted/40 px-4 py-2.5 sm:px-5">
                <div class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-0.5">
                    <h2 class="text-xs font-bold tracking-tight text-text-primary">Historical SLA &amp; Resolution Analytics</h2>
                    <p class="text-[11px] text-text-secondary">Calculated from actual timestamps across completed records</p>
                </div>
                <span class="shrink-0 font-mono text-[11px] font-semibold tabular-nums text-emerald-700 uppercase dark:text-emerald-400">
                    7d Completed: {{ $globalKpis['completed_last_7_days'] }}
                </span>
            </div>
            <div class="grid grid-cols-2 divide-x divide-y divide-border sm:grid-cols-3 lg:grid-cols-5 lg:divide-y-0">
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">SLA Compliance</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-emerald-700 dark:text-emerald-400"><span x-text="kpis.sla_compliance">{{ $globalKpis['sla_compliance'] }}</span>%</p>
                    <p class="text-[11px] leading-4 tabular-nums text-text-secondary">Sample: {{ $globalKpis['sla_sample_size'] }} records</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Avg Response Time</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary"><span x-text="kpis.avg_response_time_minutes">{{ $globalKpis['avg_response_time_minutes'] }}</span>m</p>
                    <p class="text-[11px] leading-4 text-text-secondary">Report to Start</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Avg Resolution Time</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary"><span x-text="kpis.avg_resolution_time_hours">{{ $globalKpis['avg_resolution_time_hours'] }}</span>h</p>
                    <p class="text-[11px] leading-4 text-text-secondary">Start to Completion</p>
                </div>
                <div class="flex flex-col justify-between gap-2 px-4 py-4 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Pending Aging</p>
                    <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-amber-700 dark:text-amber-400"><span x-text="kpis.pending_aging_hours">{{ $globalKpis['pending_aging_hours'] }}</span>h</p>
                    <p class="text-[11px] leading-4 tabular-nums text-text-secondary">{{ $globalKpis['pending_items_count'] }} pending item(s)</p>
                </div>
                <div class="col-span-2 flex flex-col justify-between gap-2 px-4 py-4 sm:col-span-1 sm:px-5">
                    <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Completed Trend</p>
                    <div class="flex h-8 items-end gap-1.5" role="img" aria-label="Completed items trend over the last 7 days">
                        @php
                            $maxTrend = max(1, collect($globalKpis['completed_trend'])->max('count') ?? 1);
                        @endphp
                        @foreach ($globalKpis['completed_trend'] as $pt)
                            @php $barHeight = max(18, (int) round(($pt['count'] / $maxTrend) * 100)); @endphp
                            <div class="flex h-full flex-1 flex-col justify-end" title="{{ $pt['label'] }}: {{ $pt['count'] }} completed">
                                <div class="w-full rounded-t-xs bg-accent-solid/85 dark:bg-accent/85" style="height: {{ $barHeight }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-[11px] leading-4 text-text-secondary">Last 7 days</p>
                </div>
            </div>
        </section>

        {{-- 2, 3, 4, 5. ROLE-SPECIFIC COMMAND PANELS --}}
        @include('dashboard.partials.role-panels')

        {{-- Control Room CCTV Device & Environment Readiness Rail (Flat 1-Row Status Strip) --}}
        @if (isset($readinessSummary) && ($profile['active_persona'] === 'operator' || $profile['is_engineer']))
            <section aria-label="CCTV Monitoring Checklist and Environment Readiness">
                <div class="flex flex-wrap items-end justify-between gap-3 pb-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-text-primary">CCTV Monitoring Checklist &amp; Environment Readiness</h2>
                        <p class="mt-0.5 text-xs leading-5 text-text-secondary">Hasil pemeriksaan terakhir kesiapan sistem control room per shift</p>
                    </div>
                    @can('readiness-checks.view')
                        <a href="{{ route('readiness-checks.index') }}" class="shrink-0 text-xs font-semibold text-accent-text transition-colors hover:underline">
                            Arsip pemeriksaan perangkat
                        </a>
                    @endcan
                </div>

                @php
                    $railStyles = [
                        'normal' => ['cell' => '', 'text' => 'text-emerald-700 dark:text-emerald-400', 'dot' => 'bg-emerald-600 dark:bg-emerald-400'],
                        'problem' => ['cell' => 'bg-red-50/60 dark:bg-red-950/25', 'text' => 'font-bold text-red-700 dark:text-red-400', 'dot' => 'bg-red-600 dark:bg-red-400'],
                        'unable_to_check' => ['cell' => 'bg-amber-50/50 dark:bg-amber-950/20', 'text' => 'text-amber-700 dark:text-amber-400', 'dot' => 'bg-amber-600 dark:bg-amber-400'],
                        'not_checked' => ['cell' => '', 'text' => 'text-text-secondary', 'dot' => 'bg-slate-400'],
                    ];
                @endphp

                <div class="grid divide-y divide-border border-y border-border bg-surface sm:grid-cols-2 sm:divide-x sm:divide-y-0 xl:grid-cols-4">
                    @foreach ($readinessSummary as $k => $c)
                        @php $cfg = $railStyles[$c['status']] ?? $railStyles['not_checked']; @endphp
                        <div class="flex flex-col justify-between gap-2 px-4 py-3.5 sm:px-5 {{ $cfg['cell'] }}">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-semibold text-text-primary">{{ $c['label'] }}</h3>
                                <span class="inline-flex shrink-0 items-center gap-1.5 text-[11px] font-semibold uppercase {{ $cfg['text'] }}">
                                    <span class="size-1.5 rounded-full {{ $cfg['dot'] }}" aria-hidden="true"></span>
                                    {{ $c['status_label'] }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-2 text-[11px] text-text-secondary">
                                <span class="tabular-nums">Checked: {{ $c['last_checked_at'] }}</span>
                                @if ($c['active_wo_number'])
                                    <span class="font-mono font-bold text-accent-text">{{ $c['active_wo_number'] }}</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 6 & 7. LIVE OPERATIONAL ACTIVITIES: PRIMARY FOCAL POINT (Flat Edge-to-Edge Ledger) --}}
        <section id="live-operational-activities" aria-label="Live Operational Activities">
            <div class="flex flex-col gap-3 pb-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-accent"></span>
                        <h2 class="text-base font-bold tracking-tight text-text-primary">Live Operational Activities</h2>
                    </div>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">
                        Consolidated ongoing records across Work Orders, Preventive Maintenance, CM Tickets, Incident Reports, Equipment Replacements, Approvals, Shift Handovers, and Stakeholder Follow-ups.
                    </p>
                </div>

                {{-- Section 7: Activity Classification Tabs (Flat Hairline Underline Tabs) --}}
                <div class="flex shrink-0 flex-wrap items-center gap-4 border-b border-border lg:border-b-0" role="group" aria-label="Filter activities by classification">
                    @foreach ([
                        ['all', 'All Accessible'],
                        ['active', 'Active'],
                        ['pending', 'Pending'],
                        ['requires_attention', 'Requires Attention'],
                        ['completed', 'Completed'],
                    ] as [$groupKey, $groupLabel])
                        <button
                            type="button"
                            @click="setClassification('{{ $groupKey }}')"
                            :aria-pressed="filters.classification === '{{ $groupKey }}'"
                            :class="filters.classification === '{{ $groupKey }}' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                            class="inline-flex cursor-pointer items-center gap-1.5 border-b-2 pb-2 text-xs font-semibold transition-colors"
                        >
                            <span>{{ $groupLabel }}</span>
                            <span
                                class="font-mono text-[11px] font-bold tabular-nums"
                                :class="filters.classification === '{{ $groupKey }}' ? 'text-accent-text' : 'text-text-secondary'"
                                x-text="classificationCounts['{{ $groupKey }}'] ?? 0"
                            >
                                {{ $classificationCounts[$groupKey] ?? 0 }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="border-y border-border bg-surface">
                {{-- Integrated Filter Toolbar --}}
                <form method="GET" action="{{ route('dashboard') }}" @submit.prevent="filters.page = 1; refreshLiveData(true)" class="grid gap-2.5 border-b border-border bg-surface-muted/40 px-4 py-3 sm:grid-cols-2 sm:px-5 lg:grid-cols-12">
                    <input type="hidden" name="persona" :value="filters.persona">
                    <input type="hidden" name="classification" :value="filters.classification">

                    <div class="sm:col-span-2 lg:col-span-4">
                        <label class="sr-only" for="live-search">Search activities</label>
                        <input
                            id="live-search"
                            type="search"
                            name="search"
                            autocomplete="off"
                            x-model="filters.search"
                            @input.debounce.400ms="filters.page = 1; refreshLiveData(true)"
                            placeholder="Search Ref #, title, site, requester…"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary placeholder:text-text-secondary/80 transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-module">Module filter</label>
                        <select
                            id="live-module"
                            name="module"
                            x-model="filters.module"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Modules</option>
                            @foreach ($filterOptions['modules'] as $modKey => $modName)
                                <option value="{{ $modKey }}">{{ $modName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-status">Status filter</label>
                        <select
                            id="live-status"
                            name="status"
                            x-model="filters.status"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Statuses</option>
                            @foreach ($filterOptions['statuses'] as $stKey => $stLabel)
                                <option value="{{ $stKey }}">{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <label class="sr-only" for="live-priority">Priority filter</label>
                        <select
                            id="live-priority"
                            name="priority"
                            x-model="filters.priority"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Priorities</option>
                            @foreach ($filterOptions['priorities'] as $prKey => $prLabel)
                                <option value="{{ $prKey }}">{{ $prLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-zone">Site / Zone filter</label>
                        <select
                            id="live-zone"
                            name="zone"
                            x-model="filters.zone"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Sites / Zones</option>
                            @foreach ($filterOptions['zones'] as $zoneName)
                                <option value="{{ $zoneName }}">{{ $zoneName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-team">Assigned Team filter</label>
                        <select
                            id="live-team"
                            name="team_id"
                            x-model="filters.team_id"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">All Teams</option>
                            @foreach ($filterOptions['teams'] as $teamOpt)
                                <option value="{{ $teamOpt->id }}">{{ $teamOpt->name }} ({{ $teamOpt->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-sort">Sort by</label>
                        <select
                            id="live-sort"
                            name="sort_by"
                            x-model="filters.sort_by"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface px-3 py-1.5 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="updated_at">Sort: Last Updated</option>
                            <option value="created_at">Sort: Created Date</option>
                            <option value="priority">Sort: Priority</option>
                            <option value="pending_duration">Sort: Pending Duration</option>
                            <option value="sla_deadline">Sort: SLA Deadline</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 lg:col-span-3">
                        <button type="submit" class="flex-1 cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                            Apply
                        </button>
                        <button type="button" @click="resetFilters()" class="cursor-pointer rounded-md border border-border bg-surface px-3.5 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:border-text-secondary/40 hover:text-text-primary">
                            Reset
                        </button>
                    </div>
                </form>

                <div id="live-activities-table-container">
                    @include('dashboard.partials.live-activities-table', ['liveActivities' => $liveActivities, 'filters' => $filters])
                </div>
            </div>
        </section>

        {{-- 9. GLOBAL ACTIVITY TIMELINE (Flat Hairline Audit Stream) --}}
        <section id="global-activity-timeline" aria-label="Global Activity Timeline">
            <div class="flex flex-wrap items-end justify-between gap-3 pb-3">
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-text-primary">Global Activity Timeline</h2>
                    <p class="mt-0.5 text-xs leading-5 text-text-secondary">
                        Append-only operational audit events (Created, Assigned, Reassigned, Status Changed, Work Started, Pending, Escalated, Stakeholder Updated, Evidence Uploaded, Completed, Approved, Closed).
                    </p>
                </div>
                <span class="shrink-0 font-mono text-[11px] font-semibold text-text-secondary">Immutable Audit Feed</span>
            </div>

            <div id="global-timeline-container" class="border-y border-border bg-surface">
                @include('dashboard.partials.global-timeline', ['globalTimeline' => $globalTimeline])
            </div>
        </section>

        {{-- Foundation Phase & Delivery Boundary (Quiet System Footer Strip) --}}
        <footer aria-label="Foundation phase" class="border-t border-border pt-5 pb-2">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-xs font-semibold text-text-primary">Foundation phase</h2>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 uppercase dark:text-emerald-400">
                            <span class="size-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                            Operational
                        </span>
                    </div>
                    <p class="mt-1 max-w-3xl text-xs leading-5 text-text-secondary">
                        Role-based KPIs, Live Operational Activities, Shift Handovers, Incidents, CM Ticketing, Work Orders, Equipment Replacements, and Readiness Checks are active on the live pipeline.
                    </p>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-medium text-text-secondary">
                    @foreach (['Laravel 12', 'PHP 8.3', 'Blade', 'Tailwind CSS', 'Permission RBAC'] as $technology)
                        <span>{{ $technology }}</span>
                    @endforeach
                </div>
            </div>
        </footer>
        </div>
    </div>
</x-layouts.app>
