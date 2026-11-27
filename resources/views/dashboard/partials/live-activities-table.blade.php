@php
    $classificationBadges = [
        'active' => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
        'pending' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
        'requires_attention' => 'bg-red-50 text-red-700 border-red-200 font-semibold dark:bg-red-950/50 dark:text-red-300 dark:border-red-800',
        'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
    ];

    $priorityBadges = [
        'critical' => 'bg-red-100 text-red-800 border-red-300 font-bold dark:bg-red-950/70 dark:text-red-200 dark:border-red-800',
        'high' => 'bg-orange-100 text-orange-800 border-orange-300 font-semibold dark:bg-orange-950/70 dark:text-orange-200 dark:border-orange-800',
        'medium' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
        'low' => 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
    ];
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="border-b border-border bg-surface-muted/80 text-[11px] font-semibold uppercase tracking-wider text-text-secondary">
            <tr>
                <th class="px-3 py-2.5">Reference #</th>
                <th class="px-3 py-2.5">Activity Type</th>
                <th class="px-3 py-2.5">Title / Description</th>
                <th class="px-3 py-2.5">Site / Zone</th>
                <th class="px-3 py-2.5">Requester</th>
                <th class="px-3 py-2.5">Assigned Person / Team</th>
                <th class="px-3 py-2.5">Status &amp; Classification</th>
                <th class="px-3 py-2.5">Priority</th>
                <th class="px-3 py-2.5">Created</th>
                <th class="px-3 py-2.5">Last Updated</th>
                <th class="px-3 py-2.5">Pending Duration</th>
                <th class="px-3 py-2.5">SLA Deadline</th>
                <th class="px-3 py-2.5 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border text-text-primary">
            @forelse ($liveActivities as $activity)
                <tr class="hover:bg-surface-muted/60 transition-colors {{ $activity['classification'] === 'requires_attention' ? 'bg-red-50/20 dark:bg-red-950/10' : '' }}">
                    <td class="px-3 py-2.5 font-mono font-bold whitespace-nowrap">
                        <a href="{{ $activity['detail_url'] }}" class="text-accent hover:underline">
                            {{ $activity['reference_number'] }}
                        </a>
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-md border border-border bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-text-primary">
                            {{ $activity['activity_type'] }}
                        </span>
                    </td>
                    <td class="px-3 py-2.5 max-w-xs">
                        <a href="{{ $activity['detail_url'] }}" class="font-medium text-text-primary hover:text-accent line-clamp-1" title="{{ $activity['title'] }}">
                            {{ $activity['title'] }}
                        </a>
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap text-text-secondary">
                        {{ $activity['site_zone'] }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap text-text-secondary">
                        {{ $activity['requester'] }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap font-medium text-text-primary">
                        {{ $activity['assigned_person_team'] }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <div class="flex flex-col gap-1">
                            <span class="inline-flex w-fit items-center rounded border px-1.5 py-0.5 text-[10px] {{ $classificationBadges[$activity['classification']] ?? $classificationBadges['active'] }}">
                                {{ $activity['classification_substate'] }}
                            </span>
                            <span class="text-[10px] text-text-secondary">{{ $activity['status_label'] }}</span>
                        </div>
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap">
                        <span class="inline-flex items-center rounded border px-1.5 py-0.5 text-[10px] uppercase {{ $priorityBadges[$activity['priority_key']] ?? $priorityBadges['medium'] }}">
                            {{ $activity['priority_label'] }}
                        </span>
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap text-[11px] text-text-secondary">
                        {{ $activity['created_at']?->format('d M Y H:i') ?? '—' }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap text-[11px] text-text-secondary">
                        {{ $activity['updated_at']?->diffForHumans() ?? '—' }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] {{ $activity['is_overdue'] ? 'font-bold text-red-600 dark:text-red-400' : 'text-text-secondary' }}">
                        {{ $activity['pending_duration_label'] }}
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] {{ $activity['is_overdue'] ? 'font-bold text-red-600 dark:text-red-400' : 'text-text-secondary' }}">
                        {{ $activity['sla_deadline'] }}
                        @if ($activity['is_overdue'])
                            <span class="ml-1 rounded bg-red-100 px-1 py-0.5 text-[9px] font-bold uppercase text-red-700 dark:bg-red-950 dark:text-red-300">Overdue</span>
                        @endif
                    </td>
                    <td class="px-3 py-2.5 whitespace-nowrap text-right">
                        <a href="{{ $activity['detail_url'] }}" class="inline-flex items-center gap-1 rounded-md border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-accent shadow-2xs hover:bg-surface-muted transition-colors">
                            Open &rarr;
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-text-primary">No operational activities match the selected filters</p>
                        <p class="mt-1 text-xs text-text-secondary">Adjust the module, status, priority, or date range filters above to view more records.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($liveActivities->hasPages())
    <div class="border-t border-border px-4 py-3">
        {{ $liveActivities->links() }}
    </div>
@endif

