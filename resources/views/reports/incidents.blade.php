<x-layouts.app title="Incident Reports — Incident Log" :breadcrumbs="['Incident Log' => route('incidents.index'), 'Incident Reports' => null]">
    <x-page-header
        title="System Incident Report & Metrics"
        description="Comprehensive surveillance incident metrics, Mean Time to Escalate (MTTE), and audit export."
    >
        @can('incident-reports.generate')
            <x-slot:actions>
                <a
                    href="{{ route('reports.incidents.export', ['start_date' => $startDate->format('Y-m-d'), 'end_date' => $endDate->format('Y-m-d'), 'location_id' => $locationId]) }}"
                    class="inline-flex items-center gap-2 rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-slate-800 transition-colors"
                >
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                    Export CSV
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Submenu Navigation Tabs --}}
    <div class="mb-5 flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('incidents.summary') }}"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Incident Summary
        </a>
        <a href="{{ route('incidents.index') }}"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
            Incident Records
        </a>
        <a href="{{ route('reports.incidents') }}"
            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white shadow-xs">
            Incident Reports
        </a>
    </div>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('reports.incidents') }}" class="mb-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 md:grid-cols-4">
        <div>
            <label class="block text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1">Start Date</label>
            <input
                type="date"
                name="start_date"
                value="{{ $startDate->format('Y-m-d') }}"
                class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary"
            />
        </div>

        <div>
            <label class="block text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1">End Date</label>
            <input
                type="date"
                name="end_date"
                value="{{ $endDate->format('Y-m-d') }}"
                class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary"
            />
        </div>

        <div>
            <label class="block text-[11px] font-medium uppercase tracking-wider text-slate-500 mb-1">Location Filter</label>
            <select name="location_id" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary">
                <option value="">All Locations</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected($locationId == $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition-colors">
                Apply Filters
            </button>
            <a href="{{ route('reports.incidents') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Reset
            </a>
        </div>
    </form>

    {{-- Top Metrics KPI Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 mb-6">
        <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Total Incidents</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $metrics['total_incidents'] }}</p>
            <p class="mt-1 text-[11px] text-slate-400">Within selected range</p>
        </div>

        <div class="rounded-lg border border-amber-200 bg-amber-50/40 p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-amber-700">Active / In Triage</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-amber-900">{{ $metrics['open_count'] }}</p>
            <p class="mt-1 text-[11px] text-amber-600">Open or Investigating</p>
        </div>

        <div class="rounded-lg border border-purple-200 bg-purple-50/40 p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-purple-700">Escalated to CM</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-purple-900">{{ $metrics['escalated_count'] }}</p>
            <p class="mt-1 text-[11px] text-purple-600">Corrective work orders</p>
        </div>

        <div class="rounded-lg border border-emerald-200 bg-emerald-50/40 p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-emerald-700">Resolved & Closed</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-900">{{ $metrics['resolved_count'] + $metrics['closed_count'] }}</p>
            <p class="mt-1 text-[11px] text-emerald-600">{{ $metrics['resolved_count'] }} resolved, {{ $metrics['closed_count'] }} closed</p>
        </div>

        <div class="rounded-lg border border-blue-200 bg-blue-50/40 p-4 shadow-xs">
            <p class="text-[11px] font-medium uppercase tracking-wider text-blue-700">MTTE (Triage Speed)</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-blue-900">
                @if ($metrics['mean_time_to_escalate_minutes'] !== null)
                    {{ $metrics['mean_time_to_escalate_minutes'] }} <span class="text-xs font-normal text-blue-700">mins</span>
                @else
                    <span class="text-base font-semibold text-slate-400">N/A</span>
                @endif
            </p>
            <p class="mt-1 text-[11px] text-blue-600">Mean Time to Escalate</p>
        </div>
    </div>

    {{-- Breakdown Distributions --}}
    <div class="grid gap-6 lg:grid-cols-2 mb-6">
        {{-- Breakdown by Type --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">Incidents by Equipment Category</h3>
            <div class="mt-4 space-y-3">
                @foreach (\App\Enums\IncidentType::cases() as $t)
                    @php
                        $count = $metrics['by_type'][$t->value] ?? 0;
                        $pct = $metrics['total_incidents'] > 0 ? round(($count / $metrics['total_incidents']) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-medium text-slate-700">{{ $t->label() }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2">
                            <div class="bg-primary h-2 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Breakdown by Severity --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">Incidents by Severity Level</h3>
            <div class="mt-4 space-y-3">
                @php
                    $sevBarColors = [
                        'low' => 'bg-slate-400',
                        'medium' => 'bg-blue-500',
                        'high' => 'bg-amber-500',
                        'critical' => 'bg-red-500',
                    ];
                @endphp
                @foreach (\App\Enums\IncidentSeverity::cases() as $s)
                    @php
                        $count = $metrics['by_severity'][$s->value] ?? 0;
                        $pct = $metrics['total_incidents'] > 0 ? round(($count / $metrics['total_incidents']) * 100, 1) : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-medium text-slate-700">{{ $s->label() }}</span>
                            <span class="font-semibold text-slate-900">{{ $count }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2">
                            <div class="{{ $sevBarColors[$s->value] ?? 'bg-slate-500' }} h-2 rounded-full" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
