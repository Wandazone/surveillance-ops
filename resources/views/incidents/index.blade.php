<x-layouts.app title="Incident Records — Incident Log" :breadcrumbs="['Incident Log' => route('incidents.index'), 'Incident Records' => null]">
    <x-page-header
        title="Surveillance Incident Records"
        description="Comprehensive log of control room monitoring observations, security events, and operational anomalies."
    >
        @can('incidents.create')
            <x-slot:actions>
                <a href="{{ route('incidents.create') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Create Incident Log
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
            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white shadow-xs">
            Incident Records
        </a>
        @can('incident-reports.view')
            <a href="{{ route('reports.incidents') }}"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100 transition-colors">
                Incident Reports
            </a>
        @endcan
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('incidents.index') }}" class="mb-5 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 md:grid-cols-5">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Status</label>
            <select name="status" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                <option value="">All Statuses</option>
                @foreach (\App\Enums\IncidentStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="filter-incident-type" class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Incident Type</label>
            <select id="filter-incident-type" name="incident_type" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                <option value="">All Types</option>
                @foreach (\App\Enums\IncidentType::groupedOptions() as $group)
                    <optgroup label="{{ $group['label'] }}">
                        @foreach ($group['options'] as $opt)
                            <option value="{{ $opt['value'] }}" @selected(($filters['incident_type'] ?? '') === $opt['value'])>{{ $opt['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
                @if (! empty($filters['incident_type']) && ! in_array($filters['incident_type'], \App\Enums\IncidentType::activeValues(), true))
                    <option value="{{ $filters['incident_type'] }}" selected>{{ \App\Enums\IncidentType::labelFor($filters['incident_type']) }}</option>
                @endif
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Severity</label>
            <select name="severity" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                <option value="">All Severities</option>
                @foreach (\App\Enums\IncidentSeverity::cases() as $sv)
                    <option value="{{ $sv->value }}" @selected(($filters['severity'] ?? '') === $sv->value)>{{ $sv->label() }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Shift</label>
            <select name="shift_id" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                <option value="">All Shifts</option>
                @foreach ($shifts as $sh)
                    <option value="{{ $sh->id }}" @selected(($filters['shift_id'] ?? '') == $sh->id)>{{ $sh->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition-colors">
                Filter
            </button>
            <a href="{{ route('incidents.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Reset
            </a>
        </div>
    </form>

    {{-- Incident Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Incident #</th>
                    <th class="px-4 py-3">Occurred</th>
                    <th class="px-4 py-3">Shift</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Title / Details</th>
                    <th class="px-4 py-3">Severity</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Linked CM</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse ($incidents as $inc)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-4 py-3 font-mono font-bold text-slate-900">
                            <a href="{{ route('incidents.show', $inc) }}" class="text-primary hover:underline">
                                {{ $inc->incident_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            {{ $inc->occurred_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700">
                                {{ $inc->shift?->code ?? 'Shift' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-800">
                            {{ $inc->incidentTypeLabel() }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $inc->title }}</p>
                            @if ($inc->location)
                                <p class="text-[11px] text-slate-400">{{ $inc->location->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $sevColors = [
                                    'low' => 'bg-slate-100 text-slate-700',
                                    'medium' => 'bg-blue-50 text-blue-700 border-blue-200',
                                    'high' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'critical' => 'bg-red-50 text-red-700 border-red-200',
                                ];
                            @endphp
                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $sevColors[$inc->severity->value] ?? 'bg-slate-100' }}">
                                {{ $inc->severity->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $statusColors = [
                                    'open' => 'bg-amber-50 text-amber-800 border-amber-200',
                                    'investigating' => 'bg-blue-50 text-blue-800 border-blue-200',
                                    'escalated' => 'bg-purple-50 text-purple-800 border-purple-200',
                                    'resolved' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                    'closed' => 'bg-slate-100 text-slate-700 border-slate-200',
                                ];
                            @endphp
                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $statusColors[$inc->status->value] ?? 'bg-slate-100' }}">
                                {{ $inc->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px]">
                            @if ($inc->technicianTicket)
                                <a href="{{ route('technician-tickets.show', $inc->technicianTicket) }}" class="font-bold text-blue-600 hover:underline">
                                    {{ $inc->technicianTicket->ticket_number }}
                                </a>
                            @elseif ($inc->workOrder)
                                <span class="font-semibold text-purple-700">{{ $inc->workOrder->wo_number }}</span>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('incidents.show', $inc) }}" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                            <svg class="mx-auto size-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                            <p class="mt-2 text-xs font-medium">No incidents found matching current filters.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($incidents->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $incidents->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
