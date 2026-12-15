<x-layouts.app title="PM Schedule: {{ $schedule->name }}" :breadcrumbs="['PM Schedules' => route('pm-schedules.index'), $schedule->name => null]">
    <x-page-header
        title="{{ $schedule->name }}"
        description="Frequency: {{ $schedule->frequency->label() }} • Equipment: {{ $schedule->equipment_type?->label() }} • Created by {{ $schedule->creator?->name }}"
    />

    @php
        $badgeStyles = [
            'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'paused' => 'bg-amber-50 text-amber-700 border-amber-200',
            'retired' => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    @endphp

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        {{-- Overview Card --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Program Parameters</h3>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase {{ $badgeStyles[$schedule->status->value] ?? 'bg-slate-50' }}">
                        {{ $schedule->status->label() }}
                    </span>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
                    <div>
                        <dt class="text-slate-500">Frequency</dt>
                        <dd class="font-bold text-slate-900">{{ $schedule->frequency->label() }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Equipment Coverage</dt>
                        <dd class="font-semibold text-slate-900">{{ $schedule->equipment_types_summary }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Target Asset</dt>
                        <dd class="font-mono font-medium text-slate-900">
                            @if ($schedule->asset)
                                <a href="{{ route('assets.show', $schedule->asset) }}" class="text-primary hover:underline">{{ $schedule->asset->asset_tag }}</a>
                            @else
                                <span class="text-slate-500">All {{ $schedule->equipment_types_summary }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Location Summary</dt>
                        <dd class="text-slate-900 font-semibold">{{ $schedule->locations_summary }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Effective Start</dt>
                        <dd class="text-slate-900">{{ $schedule->start_date->format('Y-m-d') }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Due Days Offset</dt>
                        <dd class="text-slate-900">
                            @if ($schedule->due_date)
                                +{{ $schedule->start_date->diffInDays($schedule->due_date) }} days ({{ $schedule->due_date->format('Y-m-d') }})
                            @else
                                Standard
                            @endif
                        </dd>
                    </div>
                </dl>

                {{-- Covered Equipment Types Array --}}
                @php
                    $coveredEquipmentTypes = $schedule->covered_equipment_types;
                @endphp
                <div class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-blue-100 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z" />
                                </svg>
                            </span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Covered Equipment Types Array ({{ count($coveredEquipmentTypes) }} Tipe Perangkat)
                            </h4>
                        </div>
                        @can('pm-schedules.manage')
                            <a href="{{ route('pm-schedules.edit', $schedule) }}" class="text-[11px] font-semibold text-primary hover:underline">
                                Edit Tipe &rarr;
                            </a>
                        @endcan
                    </div>

                    @if (! empty($coveredEquipmentTypes))
                        <div class="overflow-x-auto rounded border border-slate-200 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-slate-200 bg-slate-100/70 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800">
                                    <tr>
                                        <th class="px-3 py-2 w-8 text-center">#</th>
                                        <th class="px-3 py-2">Nama Perangkat / Tipe</th>
                                        <th class="px-3 py-2">Kategori Key</th>
                                        <th class="px-3 py-2">Catatan / Target Spesifikasi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($coveredEquipmentTypes as $i => $eqItem)
                                        <tr class="hover:bg-white dark:hover:bg-slate-800/50">
                                            <td class="px-3 py-2 text-center text-slate-400 font-mono text-[11px]">{{ $i + 1 }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-900 dark:text-white">
                                                {{ $eqItem['name'] }}
                                            </td>
                                            <td class="px-3 py-2">
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    {{ $eqItem['type'] }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2 text-slate-500 dark:text-slate-400">
                                                {{ $eqItem['notes'] ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-slate-400 italic">Mencakup perangkat umum.</p>
                    @endif
                </div>

                {{-- Covered Locations Array --}}
                @php
                    $coveredLocations = $schedule->covered_locations;
                @endphp
                <div class="mt-5 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-5 w-5 items-center justify-center rounded bg-orange-100 text-orange-600 dark:bg-orange-950/60 dark:text-orange-400">
                                <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">
                                Covered Locations Array ({{ count($coveredLocations) }} Lokasi / Area)
                            </h4>
                        </div>
                        @can('pm-schedules.manage')
                            <a href="{{ route('pm-schedules.edit', $schedule) }}" class="text-[11px] font-semibold text-primary hover:underline">
                                Edit Lokasi &rarr;
                            </a>
                        @endcan
                    </div>

                    @if (! empty($coveredLocations))
                        <div class="overflow-x-auto rounded border border-slate-200 bg-slate-50/50 dark:border-slate-800 dark:bg-slate-800/30">
                            <table class="w-full text-left text-xs">
                                <thead class="border-b border-slate-200 bg-slate-100/70 font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-800">
                                    <tr>
                                        <th class="px-3 py-2 w-8 text-center">#</th>
                                        <th class="px-3 py-2">Nama Lokasi / Area</th>
                                        <th class="px-3 py-2">Zona / Sub-lokasi</th>
                                        <th class="px-3 py-2">Target Titik / Catatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @foreach ($coveredLocations as $i => $covLoc)
                                        <tr class="hover:bg-white dark:hover:bg-slate-800/50">
                                            <td class="px-3 py-2 text-center text-slate-400 font-mono text-[11px]">{{ $i + 1 }}</td>
                                            <td class="px-3 py-2 font-medium text-slate-900 dark:text-white">
                                                {{ $covLoc['name'] }}
                                            </td>
                                            <td class="px-3 py-2 text-slate-600 dark:text-slate-300">
                                                {{ $covLoc['zone'] ?: '-' }}
                                            </td>
                                            <td class="px-3 py-2 text-slate-500 dark:text-slate-400">
                                                {{ $covLoc['notes'] ?: '-' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-xs text-slate-400 italic">Berlaku untuk seluruh lokasi secara umum (tanpa rincian sub-lokasi khusus).</p>
                    @endif
                </div>

                @if ($schedule->instructions)
                    <div class="mt-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                        <h4 class="text-xs font-semibold text-slate-700 dark:text-slate-300">Standard Operating Instructions</h4>
                        <p class="mt-1 text-xs text-slate-800 whitespace-pre-line bg-slate-50 rounded p-3 border border-slate-100 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-200">{{ $schedule->instructions }}</p>
                    </div>
                @endif
            </div>

            {{-- Inspection Checklist Template Preview --}}
            <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-3 dark:border-slate-800">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Checklist Template for {{ $schedule->equipment_types_summary }}</h3>
                </div>
                <div class="p-5">
                    @php
                        $pmService = app(\App\Services\PmScheduleService::class);
                        $template = $schedule->checklist_template ?? $pmService->getChecklistTemplateForTypes($schedule->covered_equipment_types);
                    @endphp
                    <ul class="divide-y divide-slate-100 text-xs">
                        @foreach ($template as $item)
                            <li class="py-2.5 flex items-center justify-between">
                                <div>
                                    <span class="font-medium text-slate-800">{{ $item['task_description'] }}</span>
                                    @if ($item['requires_measurement'])
                                        <span class="ml-2 rounded bg-blue-50 text-blue-700 px-1.5 py-0.5 text-[10px] font-mono">Measurement ({{ $item['measurement_unit'] }})</span>
                                    @endif
                                </div>
                                <div>
                                    @if ($item['is_mandatory'])
                                        <span class="rounded bg-red-50 text-red-700 border border-red-200 px-1.5 py-0.5 text-[10px] font-bold uppercase">Mandatory</span>
                                    @else
                                        <span class="rounded bg-slate-50 text-slate-500 px-1.5 py-0.5 text-[10px]">Optional</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Generated Work Orders History --}}
            <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Generated Work Orders History</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-700">
                            <tr>
                                <th class="px-4 py-2.5">WO Number</th>
                                <th class="px-4 py-2.5">Period Key</th>
                                <th class="px-4 py-2.5">Due Date</th>
                                <th class="px-4 py-2.5">Status</th>
                                <th class="px-4 py-2.5">Completed At</th>
                                <th class="px-4 py-2.5 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($schedule->workOrders as $wo)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2 font-mono font-bold text-primary">{{ $wo->wo_number }}</td>
                                    <td class="px-4 py-2 font-mono text-[11px]">{{ $wo->scheduled_period_key }}</td>
                                    <td class="px-4 py-2">{{ $wo->due_date?->format('Y-m-d') ?? '-' }}</td>
                                    <td class="px-4 py-2">{{ $wo->status->label() }}</td>
                                    <td class="px-4 py-2 text-slate-500">{{ $wo->completed_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                    <td class="px-4 py-2 text-right">
                                        <a href="{{ route('work-orders.show', $wo) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-4 text-center text-slate-400">No work orders have been dispatched for this schedule yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Control Sidebar --}}
        <div class="space-y-4">
            @can('pm-schedules.manage')
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs dark:bg-slate-900 dark:border-slate-800">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Program Management</h4>
                    <p class="text-[11px] text-slate-500 mt-1 dark:text-slate-400">Ubah interval, SOP, atau sesuaikan array daftar lokasi yang dicakup program ini.</p>
                    <a href="{{ route('pm-schedules.edit', $schedule) }}" class="mt-3 flex items-center justify-center gap-1.5 w-full rounded bg-primary py-2 text-xs font-semibold text-white hover:bg-primary-dark shadow-xs">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span>Edit Program &amp; Lokasi</span>
                    </a>
                </div>

                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs dark:bg-slate-900 dark:border-slate-800">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Schedule Controls</h4>
                    <p class="text-[11px] text-slate-500 mt-1 dark:text-slate-400">Paused schedules will stop generating automatic recurring work orders until reactivated.</p>
                    <form method="POST" action="{{ route('pm-schedules.update-status', $schedule) }}" class="mt-3 space-y-2">
                        @csrf
                        @method('PATCH')
                        <select name="status" class="w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                            @foreach (\App\Enums\PmScheduleStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected($schedule->status === $st)>Set to {{ $st->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full rounded bg-slate-800 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">Update Lifecycle Status</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</x-layouts.app>
