<x-layouts.app title="Maintenance Reports & KPI" :breadcrumbs="['Maintenance Reports' => null]">
    <x-page-header
        title="Maintenance Reports & Operations KPI"
        description="Preventive vs. Corrective Maintenance analytics, MTTR, MTTE, compliance rates, and backlog tracking."
    >
        <x-slot:actions>
            <a href="{{ route('reports.maintenance.export', request()->all()) }}" class="inline-flex items-center gap-2 rounded-md bg-slate-800 px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-slate-700 transition-colors">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>
                Export Safe CSV
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('reports.maintenance') }}" class="mb-6 rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Start Date</label>
                <input type="date" name="start_date" value="{{ $filters['start_date'] ?? $metrics['period']['start_date'] }}" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">End Date</label>
                <input type="date" name="end_date" value="{{ $filters['end_date'] ?? $metrics['period']['end_date'] }}" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                    <option value="">All Locations</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['location_id'] ?? '') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Asset</label>
                <select name="asset_id" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                    <option value="">All Assets</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(($filters['asset_id'] ?? '') == $asset->id)>[{{ $asset->asset_tag }}] {{ $asset->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            <a href="{{ route('reports.maintenance') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="rounded bg-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark">Apply Filter</button>
        </div>
    </form>

    {{-- PM Performance Section --}}
    <div class="mb-6">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3 flex items-center gap-2">
            <span class="rounded bg-sky-100 text-sky-800 px-2 py-0.5 text-[10px]">PM</span>
            Preventive Maintenance Key Performance Indicators
        </h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- PM Compliance Rate --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">PM Compliance Rate</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold {{ $metrics['pm']['compliance_rate'] >= 90 ? 'text-emerald-600' : ($metrics['pm']['compliance_rate'] >= 75 ? 'text-amber-600' : 'text-red-600') }}">
                        {{ $metrics['pm']['compliance_rate'] }}%
                    </span>
                    <span class="text-xs text-slate-400">on-time</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Target &ge; 90% completion on or before due date</p>
            </div>

            {{-- PM Completion Rate --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">PM Completion Rate</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900">{{ $metrics['pm']['completion_rate'] }}%</span>
                    <span class="text-xs text-slate-400">({{ $metrics['pm']['completed'] }}/{{ $metrics['pm']['due_in_period'] ?: $metrics['pm']['total'] }})</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Completed jobs over scheduled PM jobs</p>
            </div>

            {{-- Overdue PMs --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Overdue PM Work Orders</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold {{ $metrics['pm']['overdue'] > 0 ? 'text-red-600' : 'text-emerald-600' }}">
                        {{ $metrics['pm']['overdue'] }}
                    </span>
                    <span class="text-xs text-slate-400">past due date</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Pending inspections requiring immediate dispatch</p>
            </div>

            {{-- Unassigned PMs --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Unassigned PM Orders</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900">{{ $metrics['pm']['unassigned'] }}</span>
                    <span class="text-xs text-slate-400">unassigned</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Awaiting engineer assignment</p>
            </div>
        </div>
    </div>

    {{-- CM Performance & Recovery Section --}}
    <div class="mb-6">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3 flex items-center gap-2">
            <span class="rounded bg-orange-100 text-orange-800 px-2 py-0.5 text-[10px]">CM</span>
            Corrective Maintenance Key Performance Indicators
        </h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- MTTR --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Mean Time to Repair (MTTR)</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-primary">{{ $metrics['cm']['mttr_hours'] }}</span>
                    <span class="text-xs text-slate-400">hours</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Work started to work completed interval</p>
            </div>

            {{-- MTTE --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Mean Time to Escalate (MTTE)</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900">{{ $metrics['cm']['mtte_minutes'] }}</span>
                    <span class="text-xs text-slate-400">minutes</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Incident logged to CM escalation</p>
            </div>

            {{-- Open CM Backlog --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Open CM Work Orders Backlog</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold {{ $metrics['cm']['backlog'] > 5 ? 'text-amber-600' : 'text-slate-900' }}">
                        {{ $metrics['cm']['backlog'] }}
                    </span>
                    <span class="text-xs text-slate-400">active jobs</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">In triage, assigned, or under repair</p>
            </div>

            {{-- Waiting for Spare Parts --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Waiting for Spare Parts</span>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="text-2xl font-bold text-slate-900">{{ $metrics['cm']['waiting_parts'] }}</span>
                    <span class="text-xs text-slate-400">orders</span>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Bottlenecks awaiting inventory delivery</p>
            </div>
        </div>
    </div>

    {{-- Maintenance Ratio & Distribution --}}
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">PM vs. CM Maintenance Ratio</h3>
            <p class="text-xs text-slate-600 mb-4">
                Total Maintenance Jobs in Period: <strong>{{ $metrics['ratio']['total_jobs'] }}</strong>
            </p>

            <div class="h-4 w-full rounded-full bg-slate-100 overflow-hidden flex">
                <div class="bg-sky-500 h-full transition-all" style="width: {{ $metrics['ratio']['pm_percentage'] }}%"></div>
                <div class="bg-orange-500 h-full transition-all" style="width: {{ $metrics['ratio']['cm_percentage'] }}%"></div>
            </div>

            <div class="mt-4 flex items-center justify-between text-xs">
                <div class="flex items-center gap-2">
                    <span class="size-3 rounded-full bg-sky-500"></span>
                    <span class="font-medium text-slate-800">Preventive Maintenance:</span>
                    <span class="font-bold text-slate-900">{{ $metrics['ratio']['pm_count'] }} ({{ $metrics['ratio']['pm_percentage'] }}%)</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="size-3 rounded-full bg-orange-500"></span>
                    <span class="font-medium text-slate-800">Corrective Maintenance:</span>
                    <span class="font-bold text-slate-900">{{ $metrics['ratio']['cm_count'] }} ({{ $metrics['ratio']['cm_percentage'] }}%)</span>
                </div>
            </div>

            <div class="mt-4 rounded bg-slate-50 p-3 text-[11px] text-slate-500 border border-slate-100">
                Note: Work order counts represent task distribution and do not imply direct cost ratio.
            </div>
        </div>

        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">Technician Defect Tickets Pipeline</h3>
            <div class="flex items-baseline gap-2 mt-2">
                <span class="text-3xl font-bold text-slate-900">{{ $metrics['tickets']['open_backlog'] }}</span>
                <span class="text-xs text-slate-500">open tickets pending resolution</span>
            </div>
            <p class="mt-2 text-xs text-slate-600">
                Operator and technician reported tickets that have not reached terminal closure. Technician tickets escalated to CM Work Orders are tracked through the unified maintenance queue.
            </p>
            <div class="mt-4 pt-3 border-t border-slate-100">
                <a href="{{ route('technician-tickets.index') }}" class="text-xs font-semibold text-primary hover:underline">
                    View Technical Ticket Backlog &rarr;
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
