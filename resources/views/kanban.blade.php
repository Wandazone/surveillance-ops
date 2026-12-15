<x-layouts.app title="Kanban Work Order" :breadcrumbs="['Kanban Work Order' => null]">
    <x-page-header
        title="Kanban Work Order"
        description="Operational board for tracking Corrective Maintenance (CM) lifecycle stages. Restricted to Supervisor and SRV Engineer roles."
    >
        <x-slot:actions>
            @can('work-orders.view')
                <a href="{{ route('work-orders.index') }}" class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-primary shadow-2xs transition hover:bg-surface-muted">
                    <svg class="size-3.5 text-text-secondary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    Table View
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $columnStyles = [
            'draft' => ['badge' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'],
            'submitted' => ['badge' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800'],
            'assigned' => ['badge' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/60 dark:text-blue-300 dark:border-blue-800'],
            'in_progress' => ['badge' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/60 dark:text-orange-300 dark:border-orange-800'],
            'pending_approval' => ['badge' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/60 dark:text-purple-300 dark:border-purple-800'],
            'completed' => ['badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800'],
            'closed' => ['badge' => 'bg-slate-200 text-slate-800 border-slate-300 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700'],
        ];

        $priorityBadges = [
            'low' => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300',
            'medium' => 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
            'high' => 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300',
            'critical' => 'bg-red-100 text-red-700 font-bold dark:bg-red-950/60 dark:text-red-300',
        ];
    @endphp

    <div class="mt-4 overflow-x-auto pb-6">
        <div class="flex gap-4 min-w-[1400px]">
            @foreach ($columns as $columnKey => $column)
                <section aria-label="{{ $column['title'] }} column" class="flex flex-col w-72 shrink-0 rounded-lg border border-border bg-surface-muted/70 p-3" data-column-id="{{ $column['id'] }}">
                    <div class="flex items-center justify-between pb-2 border-b border-border">
                        <div class="flex items-center gap-2">
                            <h2 class="text-xs font-semibold text-text-primary tracking-tight">{{ $column['title'] }}</h2>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums border {{ $columnStyles[$column['id']]['badge'] ?? 'bg-slate-100 text-slate-700' }}">
                                {{ $column['count'] ?? count($column['items'] ?? []) }}
                            </span>
                        </div>
                    </div>
                    <p class="pt-1 text-[11px] text-text-secondary">{{ $column['description'] ?? '' }}</p>

                    <div class="mt-3 flex-1 space-y-2.5 min-h-[300px] rounded-md border border-dashed border-border bg-surface/50 p-2">
                        @forelse ($column['items'] ?? [] as $item)
                            <article class="rounded-lg border border-border bg-surface p-3 shadow-xs hover:shadow-sm transition-shadow">
                                <div class="flex items-center justify-between">
                                    @can('work-orders.view')
                                        <a href="{{ route('work-orders.show', $item['id']) }}" class="font-mono text-[11px] font-bold text-text-primary hover:text-accent-text hover:underline">
                                            {{ $item['wo_number'] }}
                                        </a>
                                    @else
                                        <span class="font-mono text-[11px] font-bold text-text-primary">{{ $item['wo_number'] }}</span>
                                    @endcan
                                    <span class="rounded px-1.5 py-0.5 text-[11px] uppercase tracking-wide {{ $priorityBadges[$item['priority']] ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $item['priority_label'] }}
                                    </span>
                                </div>

                                <h3 class="mt-1.5 text-xs font-semibold text-text-primary line-clamp-2">{{ $item['title'] }}</h3>

                                <div class="mt-2 space-y-1 text-[11px] text-text-secondary">
                                    <div class="flex items-center gap-1.5">
                                        <svg class="size-3.5 text-text-secondary/70 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span class="truncate">{{ $item['location'] }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <svg class="size-3.5 text-text-secondary/70 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                        <span class="truncate">{{ $item['assignee'] }}</span>
                                    </div>
                                    @if (!empty($item['incident_number']))
                                        <div class="flex items-center gap-1.5 pt-0.5 text-accent-text font-medium">
                                            <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                            <span class="font-mono text-[10px]">Inc: {{ $item['incident_number'] }}</span>
                                        </div>
                                    @endif
                                </div>

                                {{-- Keyboard-Accessible Quick Transition Actions --}}
                                @can('work-orders.execute')
                                    <div class="mt-3 pt-2 border-t border-border flex items-center justify-between text-[11px]">
                                        <span class="text-text-secondary text-[10px]">{{ $item['created_at'] }}</span>
                                        <details class="relative">
                                            <summary class="cursor-pointer rounded px-1.5 py-0.5 font-semibold text-accent-text hover:bg-surface-muted list-none select-none">
                                                Move &rsaquo;
                                            </summary>
                                            <div class="absolute right-0 bottom-full mb-1 z-20 w-44 rounded-md border border-border bg-surface py-1 shadow-lg text-xs">
                                                <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-text-secondary">Move to</p>
                                                @foreach (\App\Enums\WorkOrderStatus::cases() as $targetState)
                                                    @if ($targetState->value !== $column['id'])
                                                        <form method="POST" action="{{ route('kanban.transition', $item['id']) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="{{ $targetState->value }}">
                                                            <button
                                                                type="submit"
                                                                class="w-full text-left px-3 py-1.5 hover:bg-surface-muted text-text-primary cursor-pointer"
                                                                onclick="return confirm('Move {{ $item['wo_number'] }} to {{ $targetState->label() }}?')"
                                                            >
                                                                {{ $targetState->label() }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </details>
                                    </div>
                                @endcan
                            </article>
                        @empty
                            <div class="flex h-full flex-col items-center justify-center py-10 text-center">
                                <svg class="size-6 text-text-secondary/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                                    <path d="M9 3v18M9 9h12"/>
                                </svg>
                                <p class="mt-2 text-xs font-medium text-text-secondary">No work orders</p>
                            </div>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-layouts.app>
