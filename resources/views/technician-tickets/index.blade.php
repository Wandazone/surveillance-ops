<x-layouts.app title="CM Ticketing — SRV Operation" :breadcrumbs="['CM Ticketing' => null]">
    <x-page-header
        title="Corrective Maintenance (CM) Ticketing"
        description="Comprehensive surveillance defect reporting, technician work queue, pending triage, and resolution lifecycle."
    >
        @can('technician-tickets.create')
            <x-slot:actions>
                <a href="{{ route('technician-tickets.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New CM Ticket
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Operational KPI Metric Cards --}}
    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
        <a href="{{ route('technician-tickets.index', ['queue' => 'open_queue']) }}"
            class="block rounded-lg border border-slate-200 bg-white p-3.5 shadow-xs transition-colors hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700">
            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Total Active</div>
            <div class="mt-1 text-2xl font-bold text-slate-900 dark:text-white">{{ $statistics['total_active'] ?? 0 }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">CM Tickets</div>
        </a>
        <a href="{{ route('technician-tickets.index', ['status' => 'open', 'all' => 1]) }}"
            class="block rounded-lg border border-amber-200 bg-amber-50/40 p-3.5 shadow-xs transition-colors hover:border-amber-300 dark:border-amber-900/50 dark:bg-amber-950/20 dark:hover:border-amber-700">
            <div class="text-[11px] font-semibold text-amber-800 uppercase tracking-wider dark:text-amber-400">Open / Waiting</div>
            <div class="mt-1 text-2xl font-bold text-amber-700 dark:text-amber-300">{{ $statistics['open'] ?? 0 }}</div>
            <div class="text-[11px] text-amber-600/80 mt-0.5 dark:text-amber-400/80">Pending triage/claim</div>
        </a>
        <a href="{{ route('technician-tickets.index', ['status' => 'in_progress', 'all' => 1]) }}"
            class="block rounded-lg border border-blue-200 bg-blue-50/40 p-3.5 shadow-xs transition-colors hover:border-blue-300 dark:border-blue-900/50 dark:bg-blue-950/20 dark:hover:border-blue-700">
            <div class="text-[11px] font-semibold text-blue-800 uppercase tracking-wider dark:text-blue-400">In Progress</div>
            <div class="mt-1 text-2xl font-bold text-blue-700 dark:text-blue-300">{{ $statistics['in_progress'] ?? 0 }}</div>
            <div class="text-[11px] text-blue-600/80 mt-0.5 dark:text-blue-400/80">Active field repairs</div>
        </a>
        <a href="{{ route('technician-tickets.index', ['status' => 'pending', 'all' => 1]) }}"
            class="block rounded-lg border border-orange-200 bg-orange-50/40 p-3.5 shadow-xs transition-colors hover:border-orange-300 dark:border-orange-900/50 dark:bg-orange-950/20 dark:hover:border-orange-700">
            <div class="text-[11px] font-semibold text-orange-800 uppercase tracking-wider dark:text-orange-400">Pending Obstacle</div>
            <div class="mt-1 text-2xl font-bold text-orange-700 dark:text-orange-300">{{ $statistics['pending'] ?? 0 }}</div>
            <div class="text-[11px] text-orange-600/80 mt-0.5 dark:text-orange-400/80">Avg {{ $statistics['avg_pending_aging_hours'] ?? 0 }}h aging</div>
        </a>
        <a href="{{ route('technician-tickets.index', ['status' => 'resolved', 'all' => 1]) }}"
            class="block rounded-lg border border-purple-200 bg-purple-50/40 p-3.5 shadow-xs transition-colors hover:border-purple-300 dark:border-purple-900/50 dark:bg-purple-950/20 dark:hover:border-purple-700">
            <div class="text-[11px] font-semibold text-purple-800 uppercase tracking-wider dark:text-purple-400">Awaiting Verification</div>
            <div class="mt-1 text-2xl font-bold text-purple-700 dark:text-purple-300">{{ $statistics['resolved'] ?? 0 }}</div>
            <div class="text-[11px] text-purple-600/80 mt-0.5 dark:text-purple-400/80">Engineer Check Needed</div>
        </a>
        <a href="{{ route('technician-tickets.index', ['status' => 'closed', 'all' => 1]) }}"
            class="block rounded-lg border border-emerald-200 bg-emerald-50/40 p-3.5 shadow-xs transition-colors hover:border-emerald-300 dark:border-emerald-900/50 dark:bg-emerald-950/20 dark:hover:border-emerald-700">
            <div class="text-[11px] font-semibold text-emerald-800 uppercase tracking-wider dark:text-emerald-400">Closed / Verified</div>
            <div class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-300">{{ $statistics['closed'] ?? 0 }}</div>
            <div class="text-[11px] text-emerald-600/80 mt-0.5 dark:text-emerald-400/80">Avg MTTR: {{ $statistics['avg_mttr_hours'] ?? 0 }}h</div>
        </a>
    </div>

    {{-- Contextual Queue Navigation Tabs --}}
    <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-slate-200 pb-2 dark:border-slate-800">
        <a href="{{ route('technician-tickets.index', ['all' => 1]) }}"
            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ empty($filters['queue']) && empty($filters['deleted_only']) ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
            All Tickets
        </a>

        @can('technician-tickets.execute')
            <a href="{{ route('technician-tickets.index', ['queue' => 'open_queue']) }}"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ($filters['queue'] ?? '') === 'open_queue' ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                CM Work Queue
            </a>
            <a href="{{ route('technician-tickets.index', ['queue' => 'my_queue']) }}"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ($filters['queue'] ?? '') === 'my_queue' ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                Assigned to Me
            </a>
        @endcan

        @can('technician-tickets.manage')
            <a href="{{ route('technician-tickets.index', ['queue' => 'awaiting_verification']) }}"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ($filters['queue'] ?? '') === 'awaiting_verification' ? 'bg-purple-700 text-white' : 'text-purple-600 hover:bg-purple-50 dark:text-purple-300 dark:hover:bg-purple-950/40' }}">
                Awaiting Verification ({{ $statistics['resolved'] ?? 0 }})
            </a>
        @endcan

        <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}"
            class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ($filters['queue'] ?? '') === 'my_reported' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
            My Reported
        </a>

        @can('technician-tickets.delete')
            <a href="{{ route('technician-tickets.index', ['deleted_only' => 1]) }}"
                class="rounded-md px-3 py-1.5 text-xs font-semibold transition-colors {{ ! empty($filters['deleted_only']) ? 'bg-red-700 text-white' : 'text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-950/40' }}">
                Deleted Tickets ({{ $statistics['deleted_count'] ?? 0 }})
            </a>
        @endcan
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('technician-tickets.index') }}" class="mb-5 rounded-lg border border-slate-200 bg-white p-4 shadow-xs dark:border-slate-800 dark:bg-slate-900">
        @if (! empty($filters['queue']))
            <input type="hidden" name="queue" value="{{ $filters['queue'] }}">
        @endif
        @if (! empty($filters['deleted_only']))
            <input type="hidden" name="deleted_only" value="1">
        @endif

        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-5">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Ticket #, title, desc..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase">Status</label>
                <select name="status" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">All Statuses</option>
                    @foreach (\App\Enums\TechnicianTicketStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase">Source</label>
                <select name="source_type" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">All Sources</option>
                    @foreach (\App\Enums\TicketSourceType::cases() as $src)
                        <option value="{{ $src->value }}" @selected(($filters['source_type'] ?? '') === $src->value)>{{ $src->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase">Priority</label>
                <select name="priority" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">All Priorities</option>
                    @foreach (\App\Enums\TechnicianTicketPriority::cases() as $p)
                        <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 uppercase">Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                    <option value="">All Locations</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['location_id'] ?? '') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            <a href="{{ route('technician-tickets.index') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800">Reset</a>
            <button type="submit" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600">Apply Filters</button>
        </div>
    </form>

    {{-- Ticket Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs dark:border-slate-800 dark:bg-slate-900">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-700 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300">
                    <tr>
                        <th class="px-4 py-3">Ticket #</th>
                        <th class="px-4 py-3">Source & Category</th>
                        <th class="px-4 py-3">Issue Title</th>
                        <th class="px-4 py-3">Zone / Location</th>
                        <th class="px-4 py-3">Technician</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Reported</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                    @forelse ($tickets as $ticket)
                        <tr class="hover:bg-slate-50/60 transition-colors dark:hover:bg-slate-800/50">
                            <td class="px-4 py-3 font-mono font-bold text-primary">
                                <a href="{{ route('technician-tickets.show', $ticket) }}" class="hover:underline">{{ $ticket->ticket_number }}</a>
                                @if ($ticket->reopened_at)
                                    <span class="ml-1 inline-flex rounded bg-purple-100 px-1.5 py-0.2 text-[10px] font-semibold text-purple-800 dark:bg-purple-900/50 dark:text-purple-300">Reopened</span>
                                @endif
                                @if ($ticket->work_order_id)
                                    <div class="mt-0.5">
                                        <a href="{{ route('work-orders.show', $ticket->work_order_id) }}" class="inline-flex items-center gap-1 rounded bg-purple-50 px-1.5 py-0.5 text-[10px] font-medium text-purple-700 hover:bg-purple-100 dark:bg-purple-950/40 dark:text-purple-300 dark:hover:bg-purple-900/60" title="Associated CM Work Order">
                                            WO: {{ $ticket->workOrder?->wo_number ?? '#'.$ticket->work_order_id }}
                                        </a>
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $ticket->source_type === \App\Enums\TicketSourceType::SHIFT_CHECKLIST ? 'bg-cyan-50 text-cyan-800 dark:bg-cyan-950/40 dark:text-cyan-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $ticket->source_type->label() }}
                                </span>
                                <div class="mt-0.5 font-medium text-slate-900 dark:text-white capitalize">{{ str_replace('_', ' ', $ticket->category) }}</div>
                            </td>
                            <td class="px-4 py-3 max-w-xs">
                                <a href="{{ route('technician-tickets.show', $ticket) }}" class="font-medium text-slate-900 hover:text-primary dark:text-white line-clamp-1">{{ $ticket->title }}</a>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-1">{{ $ticket->description }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($ticket->zone)
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $ticket->zone }}</div>
                                @endif
                                @if ($ticket->subzone)
                                    <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $ticket->subzone }}</div>
                                @endif
                                @if ($ticket->location)
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400">{{ $ticket->location->name }}</div>
                                @elseif (! $ticket->zone && ! $ticket->subzone)
                                    <div class="font-medium text-slate-900 dark:text-white">-</div>
                                @endif
                                @if ($ticket->asset)
                                    <div class="text-[11px] font-mono text-primary">{{ $ticket->asset->asset_tag }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($ticket->assignee)
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $ticket->assignee->name }}</div>
                                @else
                                    <span class="inline-flex rounded bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold uppercase {{ $ticket->priority->badgeClasses() }}">
                                    {{ $ticket->priority->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $ticket->status->badgeClasses() }}">
                                    {{ $ticket->status->label() }}
                                </span>
                                @if ($ticket->status === \App\Enums\TechnicianTicketStatus::PENDING && $ticket->pending_reason)
                                    <div class="mt-0.5 text-[10px] text-orange-600 dark:text-orange-400 font-medium truncate max-w-[120px]" title="{{ $ticket->pending_reason->label() }}">
                                        {{ $ticket->pending_reason->label() }}
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-500 whitespace-nowrap">
                                <div>{{ $ticket->reported_at->format('Y-m-d H:i') }}</div>
                                <div class="text-[10px] text-slate-400">by {{ $ticket->reporter?->name ?? 'System' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5 justify-end">
                                    <a href="{{ route('technician-tickets.show', $ticket) }}" class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700" title="View Ticket & History">
                                        View
                                    </a>
                                    @can('technician-tickets.manage')
                                        <a href="{{ route('technician-tickets.edit', $ticket) }}" class="inline-flex items-center gap-1 rounded bg-amber-50 px-2 py-1 text-xs font-medium text-amber-700 hover:bg-amber-100 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800" title="Edit / Correct Data">
                                            Edit
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-slate-400">
                                No CM tickets found matching your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tickets->hasPages())
            <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">
                {{ $tickets->links() }}
            </div>
        @endif
    </div>
</x-layouts.app>
