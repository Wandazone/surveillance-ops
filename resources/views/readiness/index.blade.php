<x-layouts.app title="Operator Readiness Checklist" :breadcrumbs="['Readiness Checks' => null]">
    <x-page-header
        title="Operator Device & System Readiness"
        description="Shift readiness inspections, environmental controls, and technician maintenance ticketing."
    >
        @can('readiness-checks.create')
            <x-slot:actions>
                <a href="{{ route('readiness-checks.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New Shift Readiness Check
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- 4 Component Status Overview Cards --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $statusCardColors = [
                'normal' => ['border' => 'border-emerald-200', 'bg' => 'bg-emerald-50/40', 'text' => 'text-emerald-700', 'badge' => 'bg-emerald-100 text-emerald-800'],
                'problem' => ['border' => 'border-red-200', 'bg' => 'bg-red-50/40', 'text' => 'text-red-700', 'badge' => 'bg-red-100 text-red-800 font-bold'],
                'unable_to_check' => ['border' => 'border-amber-200', 'bg' => 'bg-amber-50/40', 'text' => 'text-amber-700', 'badge' => 'bg-amber-100 text-amber-800'],
                'not_checked' => ['border' => 'border-slate-200', 'bg' => 'bg-slate-50', 'text' => 'text-slate-600', 'badge' => 'bg-slate-100 text-slate-600'],
            ];

            $itemIcons = [
                'room_temperature' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
                'radio_devices' => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
                'monitors' => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
                'camera_views' => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
            ];
        @endphp

        @foreach ($dashboardSummary as $key => $comp)
            @php $c = $statusCardColors[$comp['status']] ?? $statusCardColors['not_checked']; @endphp
            <div class="rounded-lg border {{ $c['border'] }} {{ $c['bg'] }} p-4 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="rounded-full p-2 bg-white text-slate-700 shadow-xs">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            {!! $itemIcons[$key] ?? '' !!}
                        </svg>
                    </span>
                    <span class="rounded px-2 py-0.5 text-[10px] uppercase font-semibold {{ $c['badge'] }}">
                        {{ $comp['status_label'] }}
                    </span>
                </div>
                <h4 class="mt-3 text-xs font-semibold text-slate-900">{{ $comp['label'] }}</h4>
                <p class="mt-1 text-[11px] text-slate-500">Checked: {{ $comp['last_checked_at'] }}</p>

                @if ($comp['active_wo_number'])
                    <div class="mt-3 pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                        <span class="font-mono font-bold text-primary">{{ $comp['active_wo_number'] }}</span>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-700">{{ $comp['active_wo_status'] }}</span>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Active Unresolved Issues & Tickets Table --}}
    @if (count($activeIssues) > 0)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50/20 p-5 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                <div class="flex items-center gap-2">
                    <svg class="size-4 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900">Active Unresolved Equipment Issues & Technician Tickets</h3>
                </div>
                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                    {{ count($activeIssues) }} pending
                </span>
            </div>

            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 border-b border-amber-200/40">
                        <tr>
                            <th class="py-2 px-3">Check #</th>
                            <th class="py-2 px-3">Component</th>
                            <th class="py-2 px-3">Status</th>
                            <th class="py-2 px-3">Issue Details</th>
                            <th class="py-2 px-3">Technician Ticket</th>
                            <th class="py-2 px-3">WO Status</th>
                            <th class="py-2 px-3">Verification</th>
                            <th class="py-2 px-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amber-100 text-slate-800">
                        @foreach ($activeIssues as $issue)
                            <tr class="hover:bg-amber-50/50">
                                <td class="py-2.5 px-3 font-mono font-semibold text-slate-900">
                                    <a href="{{ route('readiness-checks.show', $issue->check) }}" class="text-primary hover:underline">
                                        {{ $issue->check?->check_number }}
                                    </a>
                                </td>
                                <td class="py-2.5 px-3 font-medium">{{ $issue->item_key->label() }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $issue->status->value === 'problem' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $issue->status->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 max-w-xs truncate" title="{{ $issue->issue_details }}">{{ $issue->issue_details }}</td>
                                <td class="py-2.5 px-3 font-mono font-semibold text-primary">
                                    {{ $issue->workOrder?->wo_number ?? '-' }}
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] uppercase font-semibold text-slate-700">
                                        {{ $issue->workOrder?->status->label() ?? 'Pending' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">
                                    <span class="rounded px-1.5 py-0.5 text-[10px] uppercase font-semibold {{ $issue->verification_status->value === 'verified' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $issue->verification_status->label() }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-right">
                                    <a href="{{ route('readiness-checks.show', $issue->check) }}" class="rounded border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">
                                        Inspect
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('readiness-checks.index') }}" class="mb-5 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 md:grid-cols-4">
        <div>
            <label class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Shift</label>
            <select name="shift_id" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary">
                <option value="">All Shifts</option>
                @foreach ($shifts as $sh)
                    <option value="{{ $sh->id }}" @selected(($filters['shift_id'] ?? '') == $sh->id)>{{ $sh->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Date</label>
            <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary" />
        </div>

        <div>
            <label class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Status Filter</label>
            <select name="status" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary">
                <option value="">All Statuses</option>
                @foreach (\App\Enums\ReadinessItemStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition-colors">
                Filter
            </button>
            <a href="{{ route('readiness-checks.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Reset
            </a>
        </div>
    </form>

    {{-- Readiness Checks Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Check #</th>
                    <th class="px-4 py-3">Date &amp; Time</th>
                    <th class="px-4 py-3">Shift</th>
                    <th class="px-4 py-3">Operator</th>
                    <th class="px-4 py-3">Location</th>
                    <th class="px-4 py-3">Item Overview</th>
                    <th class="px-4 py-3">Technician Tickets</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse ($checks as $chk)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900">
                            <a href="{{ route('readiness-checks.show', $chk) }}" class="text-primary hover:underline">
                                {{ $chk->check_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $chk->checked_at->format('d M Y H:i') }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-800">
                            {{ $chk->shift?->name }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $chk->operator?->name }}</span>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $chk->location?->name ?? 'Control Room' }}
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                @foreach ($chk->items as $it)
                                    @php
                                        $badgeColor = match($it->status->value) {
                                            'normal' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'problem' => 'bg-red-50 text-red-700 border-red-200 font-bold',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                    @endphp
                                    <span class="rounded border px-1.5 py-0.5 text-[9px] uppercase {{ $badgeColor }}" title="{{ $it->item_key->label() }}: {{ $it->status->label() }}">
                                        {{ substr($it->item_key->value, 0, 3) }}: {{ $it->status->value === 'normal' ? 'OK' : 'ERR' }}
                                    </span>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-[11px]">
                            @php
                                $wos = $chk->items->filter(fn($i) => $i->workOrder)->pluck('workOrder.wo_number')->unique();
                            @endphp
                            @if ($wos->count() > 0)
                                <div class="flex flex-col gap-0.5">
                                    @foreach ($wos as $num)
                                        <span class="text-primary font-semibold">{{ $num }}</span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('readiness-checks.show', $chk) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                            <p class="text-xs font-medium">No readiness checks recorded yet.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($checks->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $checks->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
