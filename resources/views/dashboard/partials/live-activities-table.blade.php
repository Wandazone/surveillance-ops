@php
    $classificationBadges = [
        'active' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/60 dark:text-blue-200 dark:border-blue-800',
        'pending' => 'bg-amber-50 text-amber-900 border-amber-200 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
        'requires_attention' => 'bg-red-50 text-red-800 border-red-200 font-semibold dark:bg-red-950/60 dark:text-red-200 dark:border-red-800',
        'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
    ];

    $priorityBadges = [
        'critical' => 'bg-red-100 text-red-900 border-red-300 font-bold dark:bg-red-950/80 dark:text-red-200 dark:border-red-800',
        'high' => 'bg-orange-100 text-orange-900 border-orange-300 font-semibold dark:bg-orange-950/80 dark:text-orange-200 dark:border-orange-800',
        'medium' => 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/60 dark:text-sky-200 dark:border-sky-800',
        'low' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:border-slate-700',
    ];
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="border-b border-border bg-surface-muted/80 text-[11px] font-semibold tracking-wider text-text-secondary uppercase">
            <tr>
                <th scope="col" class="py-3 pr-3.5 pl-5">Reference #</th>
                <th scope="col" class="px-3.5 py-3">Activity Type</th>
                <th scope="col" class="px-3.5 py-3">Title / Description</th>
                <th scope="col" class="px-3.5 py-3">Site / Zone</th>
                <th scope="col" class="px-3.5 py-3">Requester</th>
                <th scope="col" class="px-3.5 py-3">Assigned Person / Team</th>
                <th scope="col" class="px-3.5 py-3">Status &amp; Classification</th>
                <th scope="col" class="px-3.5 py-3">Priority</th>
                <th scope="col" class="px-3.5 py-3">Created</th>
                <th scope="col" class="px-3.5 py-3">Last Updated</th>
                <th scope="col" class="px-3.5 py-3">Pending Duration</th>
                <th scope="col" class="px-3.5 py-3">SLA Deadline</th>
                <th scope="col" class="py-3 pr-5 pl-3.5 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border text-text-primary">
            @forelse ($liveActivities as $activity)
                <tr class="transition-colors hover:bg-surface-muted/60 {{ $activity['classification'] === 'requires_attention' ? 'bg-red-50/30 dark:bg-red-950/15' : '' }}">
                    <td class="py-3 pr-3.5 pl-5 font-mono font-bold whitespace-nowrap">
                        <a href="{{ $activity['detail_url'] }}" class="text-accent-text hover:underline">
                            {{ $activity['reference_number'] }}
                        </a>
                    </td>
                    <td class="px-3.5 py-3 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-md border border-border bg-surface-muted px-2 py-0.5 text-[11px] font-medium text-text-primary">
                            {{ $activity['activity_type'] }}
                        </span>
                    </td>
                    <td class="max-w-xs px-3.5 py-3">
                        <a href="{{ $activity['detail_url'] }}" class="line-clamp-1 font-medium text-text-primary transition-colors hover:text-accent-text" title="{{ $activity['title'] }}">
                            {{ $activity['title'] }}
                        </a>
                    </td>
                    <td class="px-3.5 py-3 whitespace-nowrap text-text-secondary">
                        {{ $activity['site_zone'] }}
                    </td>
                    <td class="px-3.5 py-3 whitespace-nowrap text-text-secondary">
                        {{ $activity['requester'] }}
                    </td>
                    <td class="px-3.5 py-3 font-medium whitespace-nowrap text-text-primary">
                        {{ $activity['assigned_person_team'] }}
                    </td>
                    <td class="px-3.5 py-3 whitespace-nowrap">
                        <div class="flex flex-col gap-1">
                            <span class="inline-flex w-fit items-center rounded-md border px-2 py-0.5 text-[11px] leading-4 {{ $classificationBadges[$activity['classification']] ?? $classificationBadges['active'] }}">
                                {{ $activity['classification_substate'] }}
                            </span>
                            <span class="text-[11px] text-text-secondary">{{ $activity['status_label'] }}</span>
                        </div>
                    </td>
                    <td class="px-3.5 py-3 whitespace-nowrap">
                        <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] leading-4 uppercase {{ $priorityBadges[$activity['priority_key']] ?? $priorityBadges['medium'] }}">
                            {{ $activity['priority_label'] }}
                        </span>
                    </td>
                    <td class="px-3.5 py-3 text-xs whitespace-nowrap tabular-nums text-text-secondary">
                        {{ $activity['created_at']?->format('d M Y H:i') ?? '—' }}
                    </td>
                    <td class="px-3.5 py-3 text-xs whitespace-nowrap tabular-nums text-text-secondary">
                        {{ $activity['updated_at']?->diffForHumans() ?? '—' }}
                    </td>
                    <td class="px-3.5 py-3 font-mono text-xs whitespace-nowrap tabular-nums {{ $activity['is_overdue'] ? 'font-bold text-red-700 dark:text-red-400' : 'text-text-secondary' }}">
                        {{ $activity['pending_duration_label'] }}
                    </td>
                    <td class="px-3.5 py-3 font-mono text-xs whitespace-nowrap tabular-nums {{ $activity['is_overdue'] ? 'font-bold text-red-700 dark:text-red-400' : 'text-text-secondary' }}">
                        <span>{{ $activity['sla_deadline'] }}</span>
                        @if ($activity['is_overdue'])
                            <span class="ml-1.5 rounded bg-red-100 px-1.5 py-0.5 font-sans text-[11px] font-bold text-red-800 uppercase dark:bg-red-950 dark:text-red-200">Overdue</span>
                        @endif
                    </td>
                    <td class="py-3 pr-5 pl-3.5 text-right whitespace-nowrap">
                        <a href="{{ $activity['detail_url'] }}" class="inline-flex items-center gap-1 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent-text shadow-2xs transition-colors hover:border-accent/50 hover:bg-surface-muted">
                            Open &rarr;
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-text-primary">No operational activities match the selected filters</p>
                        <p class="mt-1.5 text-xs text-text-secondary">Adjust the module, status, priority, or date range filters above to view more records.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($liveActivities->hasPages())
    <div class="border-t border-border px-5 py-3.5">
        {{ $liveActivities->links() }}
    </div>
@endif
