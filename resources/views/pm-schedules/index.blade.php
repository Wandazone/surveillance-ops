<x-layouts.app title="Preventive Maintenance Schedules" :breadcrumbs="['PM Schedules' => null]">
    <x-page-header
        title="Preventive Maintenance (PM) Programs"
        description="Routine maintenance schedules, equipment inspection intervals, and automated work order generation."
    >
        <x-slot:actions>
            @can('pm-schedules.manage')
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('pm-schedules.generate') }}" onsubmit="return confirm('Trigger generation of due PM work orders for today?')">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                            Run PM Generator
                        </button>
                    </form>
                    <a href="{{ route('pm-schedules.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                        New PM Schedule
                    </a>
                </div>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('pm-schedules.index') }}" class="mb-5 rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Program name..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Frequency</label>
                <select name="frequency" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Frequencies</option>
                    @foreach ($frequencies as $f)
                        <option value="{{ $f->value }}" @selected(($filters['frequency'] ?? '') === $f->value)>{{ $f->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Status</label>
                <select name="status" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Locations</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['location_id'] ?? '') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            <a href="{{ route('pm-schedules.index') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
        </div>
    </form>

    {{-- Schedules Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-700">
                    <tr>
                        <th class="px-4 py-3">Schedule Name</th>
                        <th class="px-4 py-3">Equipment Type</th>
                        <th class="px-4 py-3">Target Asset</th>
                        <th class="px-4 py-3">Frequency</th>
                        <th class="px-4 py-3">Start Date</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($schedules as $sched)
                        @php
                            $badgeStyles = [
                                'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'paused' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'retired' => 'bg-slate-100 text-slate-600 border-slate-200',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3 font-medium text-slate-900">
                                <a href="{{ route('pm-schedules.show', $sched) }}" class="hover:underline font-semibold text-primary">{{ $sched->name }}</a>
                                <div class="text-[11px] text-slate-500 font-normal mt-0.5 flex items-center gap-1 dark:text-slate-400">
                                    <svg class="h-3 w-3 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $sched->locations_summary }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-slate-800 dark:text-slate-200">{{ $sched->equipment_types_summary }}</td>
                            <td class="px-4 py-3 font-mono">
                                @if ($sched->asset)
                                    <a href="{{ route('assets.show', $sched->asset) }}" class="font-bold text-slate-800 hover:text-primary dark:text-slate-200">{{ $sched->asset->asset_tag }}</a>
                                @else
                                    <span class="text-slate-400">All {{ $sched->equipment_types_summary }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-800 dark:text-slate-200">{{ $sched->frequency->label() }}</td>
                            <td class="px-4 py-3 text-slate-500 dark:text-slate-400">{{ $sched->start_date->format('Y-m-d') }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $badgeStyles[$sched->status->value] ?? 'bg-slate-50' }}">
                                    {{ $sched->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('pm-schedules.show', $sched) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">View</a>
                                    @can('pm-schedules.manage')
                                        <a href="{{ route('pm-schedules.edit', $sched) }}" class="rounded bg-orange-50 border border-orange-200 px-2 py-1 text-[11px] font-semibold text-orange-700 hover:bg-orange-100 dark:bg-orange-950/40 dark:border-orange-800 dark:text-orange-300">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                No PM schedules defined yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">
            {{ $schedules->links() }}
        </div>
    </div>
</x-layouts.app>
