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
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    {{-- Connection Status Pill --}}
                    <div
                        aria-live="polite"
                        class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 shadow-2xs"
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
                            · Updated <span class="font-mono font-semibold tabular-nums text-text-primary" x-text="lastUpdatedLabel">{{ $lastUpdated->format('H:i:s') }}</span>
                        </span>
                    </div>

                    {{-- Configurable Polling Interval --}}
                    <label class="inline-flex items-center gap-2 rounded-md border border-border bg-surface px-3 py-1.5 text-text-secondary shadow-2xs transition-colors focus-within:border-accent focus-within:ring-2 focus-within:ring-focus-ring/30">
                        <span class="text-xs font-medium">Refresh:</span>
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
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 font-semibold text-text-primary shadow-2xs transition-colors hover:border-text-secondary/40 hover:bg-surface-muted disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <svg aria-hidden="true" class="size-3.5 shrink-0" :class="{ 'animate-spin motion-reduce:animate-none text-accent-text': isRefreshing }" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/></svg>
                        Refresh Now
                    </button>
                </div>
            </x-slot:actions>
        </x-page-header>

        <div class="space-y-6">
        {{-- Refresh Error Banner --}}
        <div x-cloak x-show="errorMessage" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-900 dark:border-red-800/60 dark:bg-red-950/50 dark:text-red-200" role="alert">
            <div class="flex min-w-0 items-center gap-2.5">
                <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-red-600 dark:bg-red-400"></span>
                <span x-text="errorMessage"></span>
            </div>
            <button type="button" @click="refreshLiveData()" class="cursor-pointer rounded-md bg-red-700 px-3 py-1.5 font-semibold text-white transition-colors hover:bg-red-800">
                Retry
            </button>
        </div>

        {{-- Role Persona Focus Switcher (when user is authorized for multiple role views) --}}
        @if (count($profile['available_personas']) > 1)
            <nav aria-label="Authorized Command Center Views" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-border bg-surface px-5 py-3 shadow-2xs">
                <span class="text-xs font-semibold text-text-secondary">Authorized Command Center Views:</span>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach ($profile['available_personas'] as $personaKey)
                        <a
                            href="{{ route('dashboard', ['persona' => $personaKey]) }}"
                            @if ($profile['active_persona'] === $personaKey) aria-current="page" @endif
                            @class([
                                'rounded-md px-3 py-1.5 text-xs font-semibold transition-colors',
                                'bg-accent-solid text-white shadow-2xs hover:bg-accent-solid-hover' => $profile['active_persona'] === $personaKey,
                                'border border-border bg-surface-muted text-text-secondary hover:border-text-secondary/40 hover:text-text-primary' => $profile['active_persona'] !== $personaKey,
                            ])
                        >
                            {{ $personaTitles[$personaKey] ?? ucfirst($personaKey) }}
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif

        {{-- 8. KPI AND OPERATIONAL ANALYTICS (Current Workload vs Historical Performance) --}}
        <section aria-label="KPI and Operational Analytics" class="space-y-4">
            {{-- Current Active Workload (De-duplicated) --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-3.5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold tracking-tight text-text-primary">Current Operational Workload</h2>
                        <p class="mt-0.5 text-xs leading-5 text-text-secondary">De-duplicated real-time active workload within your authorization scope</p>
                    </div>
                    <span class="shrink-0 rounded-md border border-orange-200 bg-orange-50 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-orange-800 uppercase dark:border-orange-800/60 dark:bg-orange-950/50 dark:text-orange-300">Live Snapshot</span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Active Workload</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary" x-text="kpis.active_workload">{{ $globalKpis['active_workload'] }}</p>
                        <p class="text-[11px] leading-4 text-text-secondary">De-duplicated total</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Open WO &amp; CM</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-accent-text" x-text="kpis.open_wo_and_cm">{{ $globalKpis['open_wo_and_cm'] }}</p>
                        <p class="text-[11px] leading-4 tabular-nums text-text-secondary">{{ $globalKpis['open_wo_count'] }} WO · {{ $globalKpis['standalone_open_cm_count'] }} CM</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Active Incidents</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-blue-700 dark:text-blue-400" x-text="kpis.active_incidents">{{ $globalKpis['active_incidents'] }}</p>
                        <p class="text-[11px] leading-4 text-text-secondary">Open / Investigating</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Pending Approvals</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-amber-700 dark:text-amber-400" x-text="kpis.pending_approvals">{{ $globalKpis['pending_approvals'] }}</p>
                        <p class="text-[11px] leading-4 text-text-secondary">SPV / Replacement</p>
                    </div>
                    <div class="col-span-2 flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5 sm:col-span-1">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Overdue Activities</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums {{ $globalKpis['overdue_activities'] > 0 ? 'text-red-700 dark:text-red-400' : 'text-emerald-700 dark:text-emerald-400' }}" x-text="kpis.overdue_activities">{{ $globalKpis['overdue_activities'] }}</p>
                        <p class="text-[11px] leading-4 text-text-secondary">Past SLA / Due Date</p>
                    </div>
                </div>
            </div>

            {{-- Historical Performance & Completed Trend --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-3.5">
                    <div class="min-w-0">
                        <h2 class="text-sm font-bold tracking-tight text-text-primary">Historical SLA &amp; Resolution Analytics</h2>
                        <p class="mt-0.5 text-xs leading-5 text-text-secondary">Calculated from actual timestamps across completed records</p>
                    </div>
                    <span class="shrink-0 rounded-md border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold tracking-wide tabular-nums text-emerald-800 uppercase dark:border-emerald-800/60 dark:bg-emerald-950/50 dark:text-emerald-300">
                        7d Completed: {{ $globalKpis['completed_last_7_days'] }}
                    </span>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3.5 sm:grid-cols-3 lg:grid-cols-5">
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">SLA Compliance</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-emerald-700 dark:text-emerald-400"><span x-text="kpis.sla_compliance">{{ $globalKpis['sla_compliance'] }}</span>%</p>
                        <p class="text-[11px] leading-4 tabular-nums text-text-secondary">Sample: {{ $globalKpis['sla_sample_size'] }} records</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Avg Response Time</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary"><span x-text="kpis.avg_response_time_minutes">{{ $globalKpis['avg_response_time_minutes'] }}</span>m</p>
                        <p class="text-[11px] leading-4 text-text-secondary">Report to Start</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Avg Resolution Time</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-text-primary"><span x-text="kpis.avg_resolution_time_hours">{{ $globalKpis['avg_resolution_time_hours'] }}</span>h</p>
                        <p class="text-[11px] leading-4 text-text-secondary">Start to Completion</p>
                    </div>
                    <div class="flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5">
                        <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Pending Aging</p>
                        <p class="kpi-value font-body text-[28px] leading-none font-bold tracking-tight tabular-nums text-amber-700 dark:text-amber-400"><span x-text="kpis.pending_aging_hours">{{ $globalKpis['pending_aging_hours'] }}</span>h</p>
                        <p class="text-[11px] leading-4 tabular-nums text-text-secondary">{{ $globalKpis['pending_items_count'] }} pending item(s)</p>
                    </div>
                    <div class="col-span-2 flex flex-col justify-between gap-2 rounded-lg border border-border/80 bg-surface-muted/70 p-3.5 sm:col-span-1">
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
            </div>
        </section>

        {{-- 2, 3, 4, 5. ROLE-SPECIFIC COMMAND PANELS --}}
        @include('dashboard.partials.role-panels')

        {{-- Control Room CCTV Device & Environment Readiness Checklist --}}
        @if (isset($readinessSummary) && ($profile['active_persona'] === 'operator' || $profile['is_engineer']))
            <section aria-label="CCTV Monitoring Checklist and Environment Readiness" class="space-y-3.5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold tracking-tight text-text-primary">CCTV Monitoring Checklist &amp; Environment Readiness</h2>
                        <p class="mt-0.5 text-xs leading-5 text-text-secondary">Hasil pemeriksaan terakhir kesiapan sistem control room per shift</p>
                    </div>
                    @can('readiness-checks.view')
                        <a href="{{ route('readiness-checks.index') }}" class="shrink-0 text-xs font-semibold text-accent-text transition-colors hover:underline">
                            Arsip pemeriksaan perangkat &rarr;
                        </a>
                    @endcan
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @php
                        $cardColors = [
                            'normal' => ['border' => 'border-emerald-200 dark:border-emerald-800/60', 'bg' => 'bg-emerald-50/40 dark:bg-emerald-950/30', 'badge' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/60 dark:text-emerald-200', 'dot' => 'bg-emerald-600 dark:bg-emerald-400'],
                            'problem' => ['border' => 'border-red-200 dark:border-red-800/60', 'bg' => 'bg-red-50/50 dark:bg-red-950/30', 'badge' => 'bg-red-100 text-red-900 font-bold dark:bg-red-900/60 dark:text-red-200', 'dot' => 'bg-red-600 dark:bg-red-400'],
                            'unable_to_check' => ['border' => 'border-amber-200 dark:border-amber-800/60', 'bg' => 'bg-amber-50/40 dark:bg-amber-950/30', 'badge' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/60 dark:text-amber-200', 'dot' => 'bg-amber-600 dark:bg-amber-400'],
                            'not_checked' => ['border' => 'border-border', 'bg' => 'bg-surface-muted', 'badge' => 'bg-slate-200/80 text-slate-800 dark:bg-slate-800 dark:text-slate-200', 'dot' => 'bg-slate-500 dark:bg-slate-400'],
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
                        <div class="rounded-lg border {{ $cfg['border'] }} {{ $cfg['bg'] }} p-4 shadow-2xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full border border-border/60 bg-surface p-2 text-text-primary shadow-2xs" aria-hidden="true">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        {!! $itemIcons[$k] ?? '' !!}
                                    </svg>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-md px-2 py-0.5 text-[11px] font-semibold uppercase {{ $cfg['badge'] }}">
                                    <span class="size-1.5 rounded-full {{ $cfg['dot'] }}" aria-hidden="true"></span>
                                    {{ $c['status_label'] }}
                                </span>
                            </div>
                            <h3 class="mt-3.5 text-sm font-semibold text-text-primary">{{ $c['label'] }}</h3>
                            <p class="mt-1 text-xs tabular-nums text-text-secondary">Checked: {{ $c['last_checked_at'] }}</p>

                            @if ($c['active_wo_number'])
                                <div class="mt-3 flex items-center justify-between gap-2 border-t border-border pt-2.5 text-xs">
                                    <span class="font-mono font-bold text-accent-text">{{ $c['active_wo_number'] }}</span>
                                    <span class="rounded-md bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-text-secondary uppercase">{{ $c['active_wo_status'] }}</span>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 6 & 7. LIVE OPERATIONAL ACTIVITIES — GLOBAL DASHBOARD COMPONENT --}}
        <section id="live-operational-activities" aria-label="Live Operational Activities" class="overflow-hidden rounded-lg border border-border bg-surface shadow-xs">
            <div class="border-b border-border px-5 py-4">
                <div class="flex flex-col gap-3.5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span aria-hidden="true" class="size-2.5 shrink-0 rounded-full bg-accent"></span>
                            <h2 class="text-base font-bold tracking-tight text-text-primary">Live Operational Activities</h2>
                        </div>
                        <p class="mt-1 text-xs leading-5 text-text-secondary">
                            Consolidated ongoing records across Work Orders, Preventive Maintenance, CM Tickets, Incident Reports, Equipment Replacements, Approvals, Shift Handovers, and Stakeholder Follow-ups.
                        </p>
                    </div>

                    {{-- Section 7: Activity Classification Tabs --}}
                    <div class="flex shrink-0 flex-wrap items-center gap-2" role="group" aria-label="Filter activities by classification">
                        @foreach ([
                            ['all', 'All Accessible', 'bg-slate-200 text-slate-800 dark:bg-slate-800 dark:text-slate-200'],
                            ['active', 'Active', 'bg-blue-100 text-blue-900 dark:bg-blue-950 dark:text-blue-200'],
                            ['pending', 'Pending', 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200'],
                            ['requires_attention', 'Requires Attention', 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200'],
                            ['completed', 'Completed', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200'],
                        ] as [$groupKey, $groupLabel, $badgeClass])
                            <button
                                type="button"
                                @click="setClassification('{{ $groupKey }}')"
                                :aria-pressed="filters.classification === '{{ $groupKey }}'"
                                :class="filters.classification === '{{ $groupKey }}' ? 'bg-accent-solid text-white border-accent-solid hover:bg-accent-solid-hover' : 'bg-surface-muted text-text-secondary border-border hover:border-text-secondary/40 hover:text-text-primary'"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-semibold transition-colors"
                            >
                                <span>{{ $groupLabel }}</span>
                                <span
                                    class="rounded-full px-1.5 py-0.5 text-[11px] leading-none font-bold tabular-nums"
                                    :class="filters.classification === '{{ $groupKey }}' ? 'bg-white/20 text-white' : '{{ $badgeClass }}'"
                                    x-text="classificationCounts['{{ $groupKey }}'] ?? 0"
                                >
                                    {{ $classificationCounts[$groupKey] ?? 0 }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Bar (Search, Module, Status, Priority, Site/Zone, Assigned Team, Sorting) --}}
                <form method="GET" action="{{ route('dashboard') }}" @submit.prevent="filters.page = 1; refreshLiveData(true)" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary placeholder:text-text-secondary/80 transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                    </div>

                    <div class="lg:col-span-3">
                        <label class="sr-only" for="live-module">Module filter</label>
                        <select
                            id="live-module"
                            name="module"
                            x-model="filters.module"
                            @change="filters.page = 1; refreshLiveData(true)"
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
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
                            class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary transition-colors focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="updated_at">Sort: Last Updated</option>
                            <option value="created_at">Sort: Created Date</option>
                            <option value="priority">Sort: Priority</option>
                            <option value="pending_duration">Sort: Pending Duration</option>
                            <option value="sla_deadline">Sort: SLA Deadline</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2 lg:col-span-3">
                        <button type="submit" class="flex-1 cursor-pointer rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                            Apply
                        </button>
                        <button type="button" @click="resetFilters()" class="cursor-pointer rounded-md border border-border bg-surface-muted px-3.5 py-2 text-xs font-semibold text-text-secondary transition-colors hover:border-text-secondary/40 hover:text-text-primary">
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
        <section id="global-activity-timeline" aria-label="Global Activity Timeline" class="overflow-hidden rounded-lg border border-border bg-surface shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4">
                <div class="min-w-0">
                    <h2 class="text-base font-bold tracking-tight text-text-primary">Global Activity Timeline</h2>
                    <p class="mt-1 text-xs leading-5 text-text-secondary">
                        Append-only operational audit events (Created, Assigned, Reassigned, Status Changed, Work Started, Pending, Escalated, Stakeholder Updated, Evidence Uploaded, Completed, Approved, Closed).
                    </p>
                </div>
                <span class="shrink-0 rounded-md border border-border bg-surface-muted px-2.5 py-1 font-mono text-[11px] font-semibold text-text-secondary">Immutable Audit Feed</span>
            </div>

            <div id="global-timeline-container">
                @include('dashboard.partials.global-timeline', ['globalTimeline' => $globalTimeline])
            </div>
        </section>

        {{-- Foundation Phase & Delivery Boundary --}}
        <section aria-label="Foundation phase" class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
            <div class="border-b border-border px-5 py-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold tracking-tight text-text-primary">Foundation phase</h2>
                        <p class="mt-0.5 text-xs leading-5 text-text-secondary">System status and delivery boundary</p>
                    </div>
                    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold tracking-wide text-emerald-800 uppercase dark:border-emerald-800/60 dark:bg-emerald-950/60 dark:text-emerald-300">
                        <span class="size-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        Operational
                    </span>
                </div>
            </div>
            <div class="grid gap-6 p-5 lg:grid-cols-[1fr_280px]">
                <div class="min-w-0">
                    <p class="max-w-3xl text-[13px] leading-6 text-text-secondary">Authentication, authorization, organizational master foundations, and the role-based operational command center are active. Shift handovers, incident management, CM ticketing, work orders, equipment replacements, and operator readiness checks are integrated into the live activity pipeline.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach (['Laravel 12', 'PHP 8.3', 'Blade', 'Tailwind CSS', 'Permission RBAC', 'Live Command Center'] as $technology)
                            <span class="rounded-md border border-border/80 bg-surface-muted px-2.5 py-1 text-xs font-medium text-text-secondary">{{ $technology }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-lg border border-border/80 bg-surface-muted p-4">
                    <p class="text-[11px] font-semibold tracking-[0.08em] text-text-secondary uppercase">Active Operation Modules</p>
                    <p class="mt-2 text-sm font-semibold text-text-primary">Command Center &amp; Readiness</p>
                    <p class="mt-1 text-xs leading-5 text-text-secondary">Role-based KPIs, Live Operational Activities, and Global Audit Timeline.</p>
                </div>
            </div>
        </section>
        </div>
    </div>
</x-layouts.app>
