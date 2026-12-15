<x-layouts.app title="Work Orders (PM & CM)" :breadcrumbs="['Work Orders' => null]">
    <x-page-header
        title="Maintenance Work Orders"
        description="Unified operations queue for Preventive (PM) inspections and Corrective (CM) repairs."
    >
        <x-slot:actions>
            @can('kanban.view')
                <a href="{{ route('kanban') }}" class="rounded border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                    Open Kanban Board
                </a>
            @endcan
            @can('work-orders.create')
                <a href="{{ route('work-orders.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New Work Order
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    {{-- Contextual Tabs --}}
    <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('work-orders.index') }}"
            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ empty($filters['deleted_only']) ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            All Active Work Orders
        </a>

        @can('work-orders.delete')
            <a href="{{ route('work-orders.index', ['deleted_only' => 1]) }}"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ! empty($filters['deleted_only']) ? 'bg-red-700 text-white' : 'text-red-600 hover:bg-red-50' }}">
                Deleted Work Orders (Trash)
            </a>
        @endcan
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('work-orders.index') }}" class="mb-5 rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
        @if (! empty($filters['deleted_only']))
            <input type="hidden" name="deleted_only" value="1">
        @endif
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-5">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="WO #, title..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Type</label>
                <select name="type" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Types (PM & CM)</option>
                    <option value="PM" @selected(($filters['type'] ?? '') === 'PM')>Preventive Maintenance (PM)</option>
                    <option value="CM" @selected(($filters['type'] ?? '') === 'CM')>Corrective Maintenance (CM)</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Status</label>
                <select name="status" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Statuses</option>
                    @foreach (\App\Enums\WorkOrderStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Priority</label>
                <select name="priority" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Priorities</option>
                    @foreach (\App\Enums\WorkOrderPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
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
            <a href="{{ route('work-orders.index') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
        </div>
    </form>

    {{-- Work Orders Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-700">
                    <tr>
                        <th class="px-4 py-3">WO Number</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Title</th>
                        <th class="px-4 py-3">Asset</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Assignee</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($workOrders as $wo)
                        @php
                            $badgeStyles = [
                                'draft' => 'bg-slate-100 text-slate-600',
                                'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'assigned' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'in_progress' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
                                'pending_approval' => 'bg-purple-50 text-purple-700 border-purple-200',
                                'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'closed' => 'bg-slate-100 text-slate-600 border-slate-200',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-primary">
                                <a href="{{ route('work-orders.show', $wo) }}" class="hover:underline">{{ $wo->wo_number }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $wo->type === 'PM' ? 'bg-sky-100 text-sky-800' : 'bg-orange-100 text-orange-800' }}">
                                    {{ $wo->type }}
                                </span>
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $wo->title }}</td>
                            <td class="px-4 py-3 font-mono">
                                @if ($wo->asset)
                                    <a href="{{ route('assets.show', $wo->asset) }}" class="font-bold text-slate-800 hover:text-primary">{{ $wo->asset->asset_tag }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $wo->location?->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $wo->assignee?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3">
                                <span class="font-semibold {{ $wo->priority->value === 'critical' ? 'text-red-600' : ($wo->priority->value === 'high' ? 'text-orange-600' : 'text-slate-600') }}">
                                    {{ $wo->priority->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $badgeStyles[$wo->status->value] ?? 'bg-slate-50' }}">
                                    {{ $wo->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <a href="{{ route('work-orders.show', $wo) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                                    @can('work-orders.manage')
                                        <a href="{{ route('work-orders.edit', $wo) }}" class="rounded bg-amber-50 px-2 py-1 text-[11px] font-semibold text-amber-700 hover:bg-amber-100 border border-amber-200">Edit</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">
                                No work orders found matching the filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">
            {{ $workOrders->links() }}
        </div>
    </div>
</x-layouts.app>
