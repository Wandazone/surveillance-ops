@php
    $categoryStyles = [
        'Activity Created' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
        'Assigned' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800',
        'Reassigned' => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
        'Work Started' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
        'Pending' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
        'Escalated' => 'bg-red-50 text-red-700 border-red-200 font-semibold dark:bg-red-950/50 dark:text-red-300 dark:border-red-800',
        'Stakeholder Updated' => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800',
        'Evidence Uploaded' => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800',
        'Work Completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
        'Approved' => 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-950/70 dark:text-emerald-200 dark:border-emerald-800',
        'Closed' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    ];
@endphp

<div class="divide-y divide-border">
    @forelse ($globalTimeline as $event)
        <div class="flex items-start justify-between gap-4 px-5 py-3.5 hover:bg-surface-muted/40 transition-colors">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded border px-2 py-0.5 text-[10px] font-semibold {{ $categoryStyles[$event['category']] ?? 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ $event['category'] }}
                    </span>
                    <span class="rounded bg-surface-muted px-1.5 py-0.5 text-[10px] font-medium text-text-secondary">
                        {{ $event['module'] }}
                    </span>
                    @if (! empty($event['url']))
                        <a href="{{ $event['url'] }}" class="font-mono text-xs font-bold text-accent hover:underline">
                            {{ $event['reference_number'] }}
                        </a>
                    @else
                        <span class="font-mono text-xs font-bold text-text-primary">{{ $event['reference_number'] }}</span>
                    @endif
                </div>
                <p class="mt-1 text-xs text-text-primary line-clamp-2">{{ $event['description'] }}</p>
                <p class="mt-1 text-[11px] text-text-secondary">
                    Actor: <strong class="font-medium text-text-primary">{{ $event['actor_name'] }}</strong>
                </p>
            </div>
            <div class="shrink-0 text-right">
                <p class="font-mono text-[11px] font-medium text-text-secondary">
                    {{ $event['timestamp']?->format('d M H:i') ?? '—' }}
                </p>
                <p class="mt-0.5 text-[10px] text-text-secondary">
                    {{ $event['timestamp']?->diffForHumans() ?? '' }}
                </p>
            </div>
        </div>
    @empty
        <div class="px-5 py-8 text-center">
            <p class="text-xs font-medium text-text-secondary">No operational timeline events recorded yet within your scope.</p>
        </div>
    @endforelse
</div>

