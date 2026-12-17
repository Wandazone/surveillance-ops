@php
    $categoryStyles = [
        'Activity Created' => 'text-blue-700 dark:text-blue-400',
        'Assigned' => 'text-indigo-700 dark:text-indigo-400',
        'Reassigned' => 'text-purple-700 dark:text-purple-400',
        'Work Started' => 'text-sky-700 dark:text-sky-400',
        'Pending' => 'text-amber-700 dark:text-amber-400',
        'Escalated' => 'font-bold text-red-700 dark:text-red-400',
        'Stakeholder Updated' => 'text-teal-700 dark:text-teal-400',
        'Evidence Uploaded' => 'text-orange-700 dark:text-orange-400',
        'Work Completed' => 'text-emerald-700 dark:text-emerald-400',
        'Approved' => 'font-semibold text-emerald-700 dark:text-emerald-400',
        'Closed' => 'text-text-secondary',
    ];
@endphp

<div class="divide-y divide-border">
    @forelse ($globalTimeline as $event)
        <div class="grid gap-2 px-4 py-3 text-xs transition-colors hover:bg-surface-muted/50 sm:grid-cols-[120px_1fr_auto] sm:items-baseline sm:gap-4 sm:px-5">
            <div class="font-mono text-[11px] font-medium tabular-nums text-text-secondary">
                {{ $event['timestamp']?->format('d M H:i') ?? '-' }}
            </div>
            <div class="min-w-0">
                <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-1">
                    <span class="text-[11px] font-semibold uppercase {{ $categoryStyles[$event['category']] ?? 'text-text-secondary' }}">
                        {{ $event['category'] }}
                    </span>
                    <span class="text-[11px] text-text-secondary">{{ $event['module'] }}</span>
                    @if (! empty($event['url']))
                        <a href="{{ $event['url'] }}" class="font-mono text-xs font-bold text-accent-text hover:underline">
                            {{ $event['reference_number'] }}
                        </a>
                    @else
                        <span class="font-mono text-xs font-bold text-text-primary">{{ $event['reference_number'] }}</span>
                    @endif
                </div>
                <p class="mt-1 line-clamp-2 text-xs leading-5 text-text-primary">{{ $event['description'] }}</p>
            </div>
            <div class="shrink-0 text-left text-[11px] text-text-secondary sm:text-right">
                <span class="font-medium text-text-primary">{{ $event['actor_name'] }}</span>
                <span class="ml-1.5 tabular-nums sm:ml-0 sm:block">{{ $event['timestamp']?->diffForHumans() ?? '' }}</span>
            </div>
        </div>
    @empty
        <div class="px-5 py-8 text-center">
            <p class="text-xs font-medium text-text-secondary">No operational timeline events recorded yet within your scope.</p>
        </div>
    @endforelse
</div>
