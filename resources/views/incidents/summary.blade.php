<x-layouts.app title="Incident Dashboard & Summary" :breadcrumbs="['Incident Log' => route('incidents.index'), 'Dashboard & Summary' => null]">
    <x-page-header
        title="Incident Dashboard & Summary"
        description="Real-time surveillance monitoring overview, control room logs, and operational anomaly tracking."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                @can('incidents.create')
                    <a href="{{ route('incidents.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition-colors">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        Create Incident Log
                    </a>
                @endcan
                <a href="{{ route('incidents.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
                    Incident Records
                </a>
                @can('incident-reports.view')
                    <a href="{{ route('reports.incidents') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        Incident Reports
                    </a>
                @endcan
            </div>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('incidents.summary') }}" class="mb-6 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 md:grid-cols-4">
        <div>
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Start Date</label>
            <input
                type="date"
                name="start_date"
                value="{{ $startDate->format('Y-m-d') }}"
                class="w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden"
            />
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">End Date</label>
            <input
                type="date"
                name="end_date"
                value="{{ $endDate->format('Y-m-d') }}"
                class="w-full rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden"
            />
        </div>

        <div>
            <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Location / Surveillance Post</label>
            <select name="location_id" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                <option value="">All Locations</option>
                @foreach ($locations as $loc)
                    <option value="{{ $loc->id }}" @selected($locationId == $loc->id)>{{ $loc->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors">
                Apply Filter
            </button>
            <a href="{{ route('incidents.summary') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">
                Reset
            </a>
        </div>
    </form>

    {{-- Metrics Cards --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Recorded</span>
            <div class="mt-2 font-body text-[28px] font-bold leading-tight tabular-nums text-slate-900 kpi-value">{{ $metrics['total_incidents'] ?? 0 }}</div>
            <p class="mt-1 text-[11px] text-slate-400">Control room entries</p>
        </div>

        <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-4 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Open Incidents</span>
            <div class="mt-2 font-body text-[28px] font-bold leading-tight tabular-nums text-amber-700 kpi-value">{{ $metrics['open_count'] ?? 0 }}</div>
            <p class="mt-1 text-[11px] text-amber-600/80">Pending review / action</p>
        </div>

        <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-4 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-800">Investigating</span>
            <div class="mt-2 font-body text-[28px] font-bold leading-tight tabular-nums text-blue-700 kpi-value">{{ $metrics['by_status']['investigating'] ?? 0 }}</div>
            <p class="mt-1 text-[11px] text-blue-600/80">Active monitoring check</p>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Resolved Incidents</span>
            <div class="mt-2 font-body text-[28px] font-bold leading-tight tabular-nums text-emerald-700 kpi-value">{{ $metrics['resolved_count'] ?? 0 }}</div>
            <p class="mt-1 text-[11px] text-emerald-600/80">Handled / cleared</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Closed Logs</span>
            <div class="mt-2 font-body text-[28px] font-bold leading-tight tabular-nums text-slate-700 kpi-value">{{ $metrics['closed_count'] ?? 0 }}</div>
            <p class="mt-1 text-[11px] text-slate-400">Shift verified & archived</p>
        </div>
    </div>

    {{-- Main Grid: Breakdown & Active Watch --}}
    <div class="grid gap-6 lg:grid-cols-3 mb-6">
        {{-- Distribution by Incident Type --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Incidents by Category</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Surveillance & security occurrence types</p>
            </div>
            <div class="space-y-3">
                @php
                    $typeLabels = [];
                    foreach (\App\Enums\IncidentType::cases() as $t) {
                        $typeLabels[$t->value] = $t->label();
                    }
                @endphp
                @forelse ($metrics['by_type'] as $typeKey => $count)
                    @if ($count > 0)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-medium text-slate-700">{{ $typeLabels[$typeKey] ?? ucfirst(str_replace('_', ' ', $typeKey)) }}</span>
                                <span class="font-bold text-slate-900">{{ $count }}</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full bg-orange-500 rounded-full" style="width: {{ $metrics['total_incidents'] > 0 ? round(($count / $metrics['total_incidents']) * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @endif
                @empty
                    <p class="text-xs text-slate-400 italic">No category data recorded for this range.</p>
                @endforelse
            </div>
        </div>

        {{-- Distribution by Severity --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Incidents by Severity</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Criticality level of logged observations</p>
            </div>
            <div class="space-y-3">
                @php
                    $severityColors = [
                        'low' => 'bg-slate-400',
                        'medium' => 'bg-blue-500',
                        'high' => 'bg-amber-500',
                        'critical' => 'bg-red-500',
                    ];
                @endphp
                @foreach ($metrics['by_severity'] as $sevKey => $count)
                    <div>
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-medium uppercase tracking-wide text-slate-700">{{ ucfirst($sevKey) }}</span>
                            <span class="font-bold text-slate-900">{{ $count }}</span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full {{ $severityColors[$sevKey] ?? 'bg-slate-500' }} rounded-full" style="width: {{ $metrics['total_incidents'] > 0 ? round(($count / $metrics['total_incidents']) * 100) : 0 }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Active Surveillance Watch --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Active Monitoring Watch</h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Currently open or investigating</p>
                </div>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                    {{ $activeIncidents->count() }} Active
                </span>
            </div>

            <div class="space-y-3 overflow-y-auto max-h-72">
                @forelse ($activeIncidents->take(5) as $active)
                    <div class="rounded-lg border border-slate-100 bg-slate-50/60 p-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('incidents.show', $active) }}" class="font-mono font-bold text-primary hover:underline">
                                {{ $active->incident_number }}
                            </a>
                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $active->severity->value === 'critical' ? 'bg-red-100 text-red-700' : ($active->severity->value === 'high' ? 'bg-orange-100 text-orange-700' : 'bg-slate-200 text-slate-700') }}">
                                {{ $active->severity->label() }}
                            </span>
                        </div>
                        <p class="mt-1 font-medium text-slate-800 truncate">{{ $active->title }}</p>
                        <div class="mt-1.5 flex items-center justify-between text-[10px] text-slate-400">
                            <span>{{ $active->location?->name ?? 'Site' }} &bull; {{ $active->shift?->name }}</span>
                            <span>{{ $active->occurred_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="py-6 text-center text-xs text-slate-400">
                        <svg class="mx-auto h-7 w-7 text-emerald-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        All clear. No active unaddressed incidents.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Surveillance Incidents Table --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4 flex items-center justify-between">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Recent Surveillance Logs</h3>
                <p class="text-[11px] text-slate-400 mt-0.5">Latest control room observations and incident logs</p>
            </div>
            <a href="{{ route('incidents.index') }}" class="text-xs font-semibold text-primary hover:underline">
                View All Incident Records &rarr;
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Incident #</th>
                        <th class="px-5 py-3">Occurred</th>
                        <th class="px-5 py-3">Type</th>
                        <th class="px-5 py-3">Title & Location</th>
                        <th class="px-5 py-3">Severity</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($recentIncidents as $inc)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3 font-mono font-bold text-slate-900">
                                <a href="{{ route('incidents.show', $inc) }}" class="text-primary hover:underline">
                                    {{ $inc->incident_number }}
                                </a>
                            </td>
                            <td class="px-5 py-3 text-slate-500">
                                {{ $inc->occurred_at->format('d M Y H:i') }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-800">
                                {{ $inc->incident_type->label() }}
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900">{{ $inc->title }}</p>
                                <span class="text-[11px] text-slate-400">{{ $inc->location?->name ?? 'No Location' }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $inc->severity->value === 'critical' ? 'bg-red-50 text-red-700 border border-red-200' : ($inc->severity->value === 'high' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-50 text-slate-700 border border-slate-200') }}">
                                    {{ $inc->severity->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $inc->status->value === 'open' ? 'bg-amber-50 text-amber-800 border border-amber-200' : ($inc->status->value === 'investigating' ? 'bg-blue-50 text-blue-800 border border-blue-200' : ($inc->status->value === 'resolved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-slate-100 text-slate-700 border border-slate-200')) }}">
                                    {{ $inc->status->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <a href="{{ route('incidents.show', $inc) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-400">
                                No incident records found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
