<x-layouts.app title="Shift Handover" :breadcrumbs="['Shift Handover' => null]">
    <x-page-header
        title="Shift Handover"
        description="Formal two-party shift transfer between outgoing and incoming control room operators."
    >
        @can('shift-handovers.create')
            <x-slot:actions>
                <a href="{{ route('handovers.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Prepare Handover
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('handovers.index') }}" class="mb-5 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 md:grid-cols-4">
        <div>
            <label class="block text-[11px] font-medium text-slate-500 uppercase tracking-wider mb-1">Status</label>
            <select name="status" class="w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary">
                <option value="">All Statuses</option>
                @foreach (\App\Enums\ShiftHandoverStatus::cases() as $st)
                    <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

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

        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition-colors">
                Filter
            </button>
            <a href="{{ route('handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                Reset
            </a>
        </div>
    </form>

    {{-- Handover Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <table class="w-full text-left text-xs">
            <thead class="border-b border-slate-200 bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Handover #</th>
                    <th class="px-4 py-3">Shift Date</th>
                    <th class="px-4 py-3">From Shift</th>
                    <th class="px-4 py-3">To Shift</th>
                    <th class="px-4 py-3">Outgoing Operator</th>
                    <th class="px-4 py-3">Incoming Operator</th>
                    <th class="px-4 py-3">Carried Incidents</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-slate-700">
                @forelse ($handovers as $ho)
                    <tr class="hover:bg-slate-50/50 transition-colors">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900">
                            <a href="{{ route('handovers.show', $ho) }}" class="text-primary hover:underline">
                                {{ $ho->handover_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">
                            {{ $ho->shift_date->format('d M Y') }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-800">
                            {{ $ho->fromShift?->name }}
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-800">
                            {{ $ho->toShift?->name }}
                        </td>
                        <td class="px-4 py-3">
                            <span class="font-medium text-slate-900">{{ $ho->outgoingOperator?->name }}</span>
                            @if ($ho->submitted_at)
                                <p class="text-[10px] text-slate-400">{{ $ho->submitted_at->format('H:i') }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if ($ho->incomingOperator)
                                <span class="font-medium text-slate-900">{{ $ho->incomingOperator->name }}</span>
                                @if ($ho->accepted_at)
                                    <p class="text-[10px] text-emerald-600">Accepted {{ $ho->accepted_at->format('H:i') }}</p>
                                @endif
                            @else
                                <span class="text-slate-400 italic">Pending Acceptance</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                {{ $ho->carried_incidents_count }} open
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @php
                                $hoColors = [
                                    'draft' => 'bg-slate-100 text-slate-700 border-slate-200',
                                    'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
                                    'accepted' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                    'rejected' => 'bg-red-50 text-red-700 border-red-200',
                                ];
                            @endphp
                            <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold {{ $hoColors[$ho->status->value] ?? 'bg-slate-100' }}">
                                {{ $ho->status->label() }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('handovers.show', $ho) }}" class="rounded-md border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-12 text-center text-slate-400">
                            <svg class="mx-auto size-8 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="m16 16 2 2 4-4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <p class="mt-2 text-xs font-medium">No shift handovers found.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if ($handovers->hasPages())
            <div class="border-t border-slate-200 px-4 py-3">
                {{ $handovers->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
