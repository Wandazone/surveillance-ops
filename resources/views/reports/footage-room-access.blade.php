<x-layouts.app title="Footage & Room Access Reports" :breadcrumbs="['Footage & Room Access' => null, 'Reporting & Audit' => null]">
    <div class="space-y-6">
        {{-- Header & Export Actions --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-text-primary">Footage Request &amp; CCTV Room Access Reports</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Operational analytics, Internal vs External breakdown, visit duration analysis, pending/overdue monitoring, and immutable approval audit logs.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('reports.footage-room-access.export-excel', ['period' => $period]) }}" class="inline-flex items-center gap-1.5 rounded-md border border-emerald-600 bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition">
                    Export Excel (.CSV)
                </a>
                <a href="{{ route('reports.footage-room-access.export-pdf', ['period' => $period]) }}" class="inline-flex items-center gap-1.5 rounded-md border border-rose-600 bg-rose-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-rose-700 transition">
                    Export PDF
                </a>
            </div>
        </div>

        {{-- Period Selector Tabs (Daily, Weekly, Monthly, Yearly) --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-border bg-surface p-3 shadow-2xs">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['daily' => 'Daily Report', 'weekly' => 'Weekly Report', 'monthly' => 'Monthly Report', 'yearly' => 'Yearly Report'] as $key => $label)
                    <a href="{{ route('reports.footage-room-access', ['period' => $key]) }}" @class([
                        'rounded-md px-3.5 py-1.5 text-xs font-semibold transition',
                        'bg-accent-solid text-white shadow-xs' => $period === $key,
                        'text-text-secondary hover:bg-surface-muted hover:text-text-primary' => $period !== $key,
                    ])>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="text-xs font-mono text-text-secondary">
                Window: {{ $from->format('Y-m-d H:i') }} → {{ $to->format('Y-m-d H:i') }}
            </div>
        </div>

        {{-- 1. Footage Request Statistics & Internal vs External Breakdown --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Footage Request Statistics</h2>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Total Requests</p>
                        <p class="mt-1 text-xl font-bold text-text-primary">{{ $footage_stats['total'] }}</p>
                    </div>
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Internal vs External</p>
                        <p class="mt-1 text-sm font-bold text-text-primary">
                            {{ $footage_stats['internal'] }} Int / {{ $footage_stats['external'] }} Ext
                        </p>
                    </div>
                    <div class="rounded bg-emerald-50 p-3 dark:bg-emerald-950/30">
                        <p class="text-emerald-700 dark:text-emerald-300">Approved / Completed</p>
                        <p class="mt-1 text-lg font-bold text-emerald-800 dark:text-emerald-200">
                            {{ $footage_stats['approved'] }} / {{ $footage_stats['completed'] }}
                        </p>
                    </div>
                    <div class="rounded bg-rose-50 p-3 dark:bg-rose-950/30">
                        <p class="text-rose-700 dark:text-rose-300">Rejected / Overdue</p>
                        <p class="mt-1 text-lg font-bold text-rose-800 dark:text-rose-200">
                            {{ $footage_stats['rejected'] }} / {{ $footage_stats['overdue'] }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- 2. Room Access Request & Internal vs External Statistics --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Internal vs External Access Statistics</h2>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Access Requests</p>
                        <p class="mt-1 text-xl font-bold text-text-primary">{{ $access_stats['total'] }}</p>
                    </div>
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Internal vs External</p>
                        <p class="mt-1 text-sm font-bold text-text-primary">
                            {{ $access_stats['internal'] }} Int / {{ $access_stats['external'] }} Ext
                        </p>
                    </div>
                    <div class="rounded bg-emerald-50 p-3 dark:bg-emerald-950/30">
                        <p class="text-emerald-700 dark:text-emerald-300">Approved Passes</p>
                        <p class="mt-1 text-lg font-bold text-emerald-800 dark:text-emerald-200">{{ $access_stats['approved'] }}</p>
                    </div>
                    <div class="rounded bg-rose-50 p-3 dark:bg-rose-950/30">
                        <p class="text-rose-700 dark:text-rose-300">Rejected Requests</p>
                        <p class="mt-1 text-lg font-bold text-rose-800 dark:text-rose-200">{{ $access_stats['rejected'] }}</p>
                    </div>
                </div>
            </div>

            {{-- 3. Room Visit Statistics & Visit Duration Analysis --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Room Visit &amp; Duration Analysis</h2>
                <div class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Total Visits (Walk-ins)</p>
                        <p class="mt-1 text-xl font-bold text-text-primary">
                            {{ $visit_stats['total'] }} <span class="text-xs font-normal text-text-secondary">({{ $visit_stats['walk_ins'] }} walk-in)</span>
                        </p>
                    </div>
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Visit Int vs Ext</p>
                        <p class="mt-1 text-sm font-bold text-text-primary">
                            {{ $visit_stats['internal'] }} Int / {{ $visit_stats['external'] }} Ext
                        </p>
                    </div>
                    <div class="rounded bg-indigo-50 p-3 dark:bg-indigo-950/30">
                        <p class="text-indigo-700 dark:text-indigo-300">Avg Visit Duration</p>
                        <p class="mt-1 text-lg font-bold text-indigo-900 dark:text-indigo-200">{{ $visit_stats['avg_duration_minutes'] }} mins</p>
                    </div>
                    <div class="rounded bg-surface-muted p-3">
                        <p class="text-text-secondary">Min / Max Duration</p>
                        <p class="mt-1 text-sm font-bold text-text-primary">
                            {{ $visit_stats['min_duration_minutes'] }}m / {{ $visit_stats['max_duration_minutes'] }}m
                        </p>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Most Frequent Departments / Companies & Pending / Overdue Monitoring --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Most Frequent Departments / Companies</h2>
                <div class="space-y-2">
                    @forelse ($top_departments_companies as $item)
                        <div class="flex items-center justify-between rounded border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                            <div>
                                <span class="font-semibold text-text-primary">{{ $item['name'] }}</span>
                                <span class="ml-2 rounded bg-surface px-1.5 py-0.5 text-[10px] font-semibold uppercase text-text-secondary">{{ $item['visitor_type'] }}</span>
                            </div>
                            <span class="font-mono font-bold text-accent-text">{{ $item['visits_count'] }} visit(s)</span>
                        </div>
                    @empty
                        <p class="text-xs text-text-secondary">No department or company visit records for this period.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Pending &amp; Overdue Request Monitoring</h2>
                <div class="space-y-2 text-xs">
                    @forelse ($overdue_visit_logs as $ov)
                        <div class="flex items-center justify-between rounded border border-rose-300 bg-rose-50/60 px-3 py-2 dark:border-rose-800 dark:bg-rose-950/30">
                            <div>
                                <span class="font-mono font-bold text-rose-700 dark:text-rose-300">{{ $ov->visit_log_number }}</span>
                                <strong class="ml-1 text-text-primary">{{ $ov->visitor_name }}</strong>
                                <span class="text-text-secondary">(Overdue since {{ $ov->planned_check_out_at?->format('Y-m-d H:i') }})</span>
                            </div>
                            <a href="{{ route('room-access.visits.show', $ov) }}" class="font-semibold text-accent-text hover:underline">Inspect →</a>
                        </div>
                    @empty
                    @endforelse

                    @forelse ($pending_footage->take(5) as $pf)
                        <div class="flex items-center justify-between rounded border border-border bg-surface-muted/50 px-3 py-2">
                            <div>
                                <span class="font-mono font-bold text-accent-text">{{ $pf->request_number }}</span>
                                <span class="ml-1 font-medium text-text-primary">{{ $pf->requester_name }}</span>
                                <span class="ml-1 text-text-secondary">({{ $pf->status->label() }} · {{ $pf->pendingAgingHours() }}h)</span>
                            </div>
                            <a href="{{ route('footage-requests.show', $pf) }}" class="font-semibold text-accent-text hover:underline">Open →</a>
                        </div>
                    @empty
                        <p class="text-xs text-text-secondary">No pending footage requests.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- 5. Approval and Rejection Audit History --}}
        <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
            <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Approval, Rejection &amp; Release Audit History</h2>
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-text-secondary mb-2">Footage Request Approvals, Rejections &amp; Releases</h3>
                    <div class="space-y-2">
                        @forelse ($footage_decision_events as $ev)
                            <div class="rounded border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-accent-text">{{ $ev->footageRequest?->request_number }} — {{ $ev->event_type }}</span>
                                    <span class="font-mono text-[10px] text-text-secondary">{{ $ev->created_at?->format('Y-m-d H:i:s') }}</span>
                                </div>
                                <p class="mt-0.5 text-text-primary">{{ $ev->notes }}</p>
                                <p class="text-[10px] text-text-secondary">Actor: {{ $ev->actor?->name ?: 'System' }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-text-secondary">No footage approval/release events recorded.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-text-secondary mb-2">Room Access Request Approvals &amp; Reviews</h3>
                    <div class="space-y-2">
                        @forelse ($access_decision_events as $ev)
                            <div class="rounded border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono font-bold text-accent-text">{{ $ev->accessRequest?->request_number }} — {{ $ev->event_type }}</span>
                                    <span class="font-mono text-[10px] text-text-secondary">{{ $ev->created_at?->format('Y-m-d H:i:s') }}</span>
                                </div>
                                <p class="mt-0.5 text-text-primary">{{ $ev->notes }}</p>
                                <p class="text-[10px] text-text-secondary">Actor: {{ $ev->actor_name ?: ($ev->actor?->name ?: 'System') }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-text-secondary">No room access approval events recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

