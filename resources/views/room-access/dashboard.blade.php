<x-layouts.app title="Room Access Monitoring Dashboard" :breadcrumbs="['Footage & Room Access' => null, 'Room Access Monitor' => null]">
    <div class="space-y-6">
        {{-- Header & Top Navigation --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-text-primary">Room Access Monitoring Dashboard</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Real-time CCTV Operator Room access control, QR check-in, walk-in registration, and overdue duration alerts.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('public.access-request.create') }}" target="_blank" class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition">
                    Public Request Form ↗
                </a>
                <a href="{{ route('room-access.requests.index') }}" class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition">
                    Access Requests
                </a>
                <a href="{{ route('room-access.visits.index') }}" class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition">
                    Room Visit Log
                </a>
                <a href="#walkin-registration-panel" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition">
                    + Register Walk-in
                </a>
            </div>
        </div>

        {{-- Overdue Visitors Alert Banner --}}
        @if ($overdue_logs->isNotEmpty())
            <div class="rounded-lg border-2 border-rose-500 bg-rose-50/90 p-4 text-xs text-rose-900 shadow-sm dark:border-rose-700 dark:bg-rose-950/50 dark:text-rose-100" role="alert">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="font-bold uppercase tracking-wider text-rose-700 dark:text-rose-300">
                            ⚠️ OVERDUE VISITOR ALERT — {{ $overdue_logs->count() }} Visitor(s) Exceeded Approved Visit Duration
                        </p>
                        <p class="mt-1">
                            Immediate Operator verification and check-out or extension clearance required for:
                            <strong>{{ $overdue_logs->pluck('visitor_name')->join(', ') }}</strong>.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        {{-- 6 Required Monitoring KPI Cards --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Today's Total Visits</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-text-primary kpi-value">{{ $kpis['today_total_visits'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Currently Inside</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-emerald-600 dark:text-emerald-400 kpi-value">{{ $kpis['currently_inside'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 dark:text-slate-300">Completed Visits</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-text-primary kpi-value">{{ $kpis['completed_visits'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">Overdue Visitors</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-rose-600 dark:text-rose-400 kpi-value">{{ $kpis['overdue_visitors'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-600 dark:text-sky-400">Upcoming Approved Visits</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-sky-600 dark:text-sky-400 kpi-value">{{ $kpis['upcoming_approved_visits'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Pending Walk-in Auth</p>
                <p class="mt-1.5 font-body text-[28px] font-bold leading-tight tabular-nums text-amber-600 dark:text-amber-400 kpi-value">{{ $kpis['pending_walk_in_authorization'] }}</p>
            </div>
        </div>

        {{-- Quick Action Bar: QR Check-in --}}
        @can('room-access.manage-visits')
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <form method="POST" action="{{ route('room-access.visits.check-in-qr') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    @csrf
                    <div class="flex-1">
                        <label for="qr_token" class="block text-xs font-bold text-text-primary">Quick Action: Check-in Visitor via Approved QR Code</label>
                        <input type="text" id="qr_token" name="qr_token" required placeholder="Scan or enter QR Code Token (e.g. QR-RAR-20261102-0001-XXXX)" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 font-mono text-xs text-text-primary">
                    </div>
                    <div class="flex-1">
                        <label for="qr_remarks" class="block text-xs font-semibold text-text-secondary">Operator Check-in Remarks (Optional)</label>
                        <input type="text" id="qr_remarks" name="remarks" placeholder="Badge issued / Escorted by..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>
                    <button type="submit" class="rounded-md bg-emerald-600 px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition cursor-pointer">
                        Check-in Visitor (QR)
                    </button>
                </form>
            </div>
        @endcan

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Currently Inside & Overdue Visitors (Quick Check-out & View Visitor Details) --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <div class="flex items-center justify-between border-b border-border pb-2">
                    <h2 class="text-sm font-bold text-text-primary">Currently Inside &amp; Overdue Visitors ({{ $currently_inside_logs->count() }})</h2>
                    <span class="text-[11px] text-text-secondary">Quick Check-out &amp; Details</span>
                </div>

                <div class="space-y-3">
                    @forelse ($currently_inside_logs as $log)
                        <div @class([
                            'rounded-md border p-3 text-xs',
                            'border-rose-400 bg-rose-50/60 dark:border-rose-700 dark:bg-rose-950/30' => $log->status === \App\Enums\RoomVisitStatus::OVERDUE || $log->isOverdue(),
                            'border-border bg-surface-muted/50' => ! ($log->status === \App\Enums\RoomVisitStatus::OVERDUE || $log->isOverdue()),
                        ])>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('room-access.visits.show', $log) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $log->visit_log_number }}</a>
                                        <span class="font-bold text-text-primary">{{ $log->visitor_name }}</span>
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $log->status->badgeClass() }}">
                                            {{ $log->status->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-text-secondary">
                                        {{ strtoupper($log->visitor_type) }} · {{ $log->department_or_company ?: '-' }} · Host: {{ $log->host_pic_name }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-text-secondary">
                                        Checked in: <strong>{{ $log->actual_check_in_at?->format('H:i') }}</strong>
                                        · Planned Out: <strong>{{ $log->planned_check_out_at?->format('H:i') ?: '-' }}</strong>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('room-access.visits.show', $log) }}" class="rounded border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-text-primary hover:bg-surface-muted">
                                        View Visitor Details
                                    </a>
                                    @can('room-access.manage-visits')
                                        <form method="POST" action="{{ route('room-access.visits.check-out', $log) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-900 dark:bg-slate-200 dark:text-slate-900 cursor-pointer">
                                                Check-out Visitor
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-text-secondary">No visitors currently inside the CCTV Operator Room.</p>
                    @endforelse
                </div>
            </div>

            {{-- Upcoming Approved Visits (Quick Manual Check-in) --}}
            <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <div class="flex items-center justify-between border-b border-border pb-2">
                    <h2 class="text-sm font-bold text-text-primary">Upcoming Approved Visits ({{ $upcoming_approved_logs->count() }})</h2>
                    <span class="text-[11px] text-text-secondary">Scheduled Clearance</span>
                </div>

                <div class="space-y-3">
                    @forelse ($upcoming_approved_logs as $log)
                        <div class="rounded-md border border-border bg-surface-muted/50 p-3 text-xs">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('room-access.visits.show', $log) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $log->visit_log_number }}</a>
                                        <span class="font-bold text-text-primary">{{ $log->visitor_name }}</span>
                                        @if ($log->accessRequest)
                                            <span class="font-mono text-[10px] text-text-secondary">({{ $log->accessRequest->request_number }})</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-[11px] text-text-secondary">
                                        {{ strtoupper($log->visitor_type) }} · {{ $log->department_or_company ?: '-' }} · Host: {{ $log->host_pic_name }}
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-text-secondary">
                                        Window: {{ $log->planned_check_in_at?->format('Y-m-d H:i') }} → {{ $log->planned_check_out_at?->format('H:i') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('room-access.visits.show', $log) }}" class="rounded border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-text-primary hover:bg-surface-muted">
                                        View Visitor Details
                                    </a>
                                    @can('room-access.manage-visits')
                                        <form method="POST" action="{{ route('room-access.visits.check-in', $log) }}">
                                            @csrf
                                            <button type="submit" class="rounded bg-emerald-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                                Check-in Visitor
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-text-secondary">No upcoming scheduled visits queued.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- Pending Walk-in Authorizations --}}
        @if ($pending_walk_ins->isNotEmpty())
            <div class="rounded-lg border border-amber-300 bg-amber-50/50 p-5 shadow-2xs dark:border-amber-800 dark:bg-amber-950/20 space-y-3">
                <h2 class="text-sm font-bold text-amber-900 dark:text-amber-200">Pending Walk-in Authorization ({{ $pending_walk_ins->count() }})</h2>
                <div class="space-y-2">
                    @foreach ($pending_walk_ins as $walkIn)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-amber-300 bg-surface p-3 text-xs dark:border-amber-800">
                            <div>
                                <a href="{{ route('room-access.visits.show', $walkIn) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $walkIn->visit_log_number }}</a>
                                <strong class="ml-1 text-text-primary">{{ $walkIn->visitor_name }}</strong>
                                ({{ $walkIn->department_or_company }}) — Host: {{ $walkIn->host_pic_name }}
                                <p class="mt-0.5 text-[11px] text-text-secondary">Justification: {{ $walkIn->walk_in_justification }}</p>
                            </div>
                            @if (auth()->user()->can('room-access.authorize-walkin') || auth()->user()->can('room-access.approve'))
                                <div class="flex items-center gap-2">
                                    <form method="POST" action="{{ route('room-access.visits.authorize-walk-in', $walkIn) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="approve">
                                        <input type="hidden" name="check_in_now" value="1">
                                        <button type="submit" class="rounded bg-emerald-600 px-3 py-1 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                            Authorize &amp; Check-in
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('room-access.visits.authorize-walk-in', $walkIn) }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="rounded bg-rose-600 px-3 py-1 text-xs font-semibold text-white hover:bg-rose-700 cursor-pointer">
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Quick Action Form: Register Walk-in --}}
        @can('room-access.manage-visits')
            <div id="walkin-registration-panel" class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                <div class="border-b border-border pb-2">
                    <h2 class="text-sm font-bold text-text-primary">Register Exceptional Walk-in Visit</h2>
                    <p class="text-[11px] text-text-secondary">Walk-in visits require mandatory justification and authorization. Every entry is logged in the Room Visit Log.</p>
                </div>

                <form method="POST" action="{{ route('room-access.visits.walk-in') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Visitor Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="visitor_name" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Visitor Type <span class="text-rose-500">*</span></label>
                            <select name="visitor_type" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                <option value="internal">Internal</option>
                                <option value="external">External</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Department / Company <span class="text-rose-500">*</span></label>
                            <input type="text" name="department_or_company" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Identity Reference (Employee ID / Badge)</label>
                            <input type="text" name="identity_reference" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Host / PIC <span class="text-rose-500">*</span></label>
                            <input type="text" name="host_pic_name" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Planned Check-out Time</label>
                            <input type="datetime-local" name="planned_check_out_at" value="{{ now()->addHours(2)->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-semibold text-text-primary">Visit Purpose <span class="text-rose-500">*</span></label>
                            <input type="text" name="visit_purpose" required placeholder="Urgent inspection / maintenance support..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-semibold text-text-primary">Walk-in Justification (Mandatory) <span class="text-rose-500">*</span></label>
                            <textarea name="walk_in_justification" rows="2" required placeholder="Explain why prior access request could not be submitted..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-text-primary">
                            <input type="checkbox" name="immediate_check_in" value="1" checked class="rounded border-border text-accent">
                            Immediate Check-in (If authorized)
                        </label>
                        <button type="submit" class="rounded-md bg-accent-solid px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                            Register Walk-in Visitor
                        </button>
                    </div>
                </form>
            </div>
        @endcan
    </div>
</x-layouts.app>

