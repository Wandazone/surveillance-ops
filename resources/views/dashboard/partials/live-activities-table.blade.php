@php
    $classificationBadges = [
        'active' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/60 dark:text-blue-200 dark:border-blue-800',
        'pending' => 'bg-amber-50 text-amber-900 border-amber-200 dark:bg-amber-950/60 dark:text-amber-200 dark:border-amber-800',
        'requires_attention' => 'bg-red-50 text-red-800 border-red-200 font-semibold dark:bg-red-950/60 dark:text-red-200 dark:border-red-800',
        'completed' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-200 dark:border-emerald-800',
    ];

    $priorityStyles = [
        'critical' => 'font-bold text-red-700 dark:text-red-400',
        'high' => 'font-semibold text-orange-700 dark:text-orange-400',
        'medium' => 'font-medium text-sky-700 dark:text-sky-400',
        'low' => 'text-text-secondary',
    ];
@endphp

<div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="border-b border-border bg-surface-muted/30 text-[11px] font-semibold tracking-wider text-text-secondary uppercase">
            <tr>
                <th scope="col" class="py-2.5 pr-3 pl-4 sm:pl-5">Reference #</th>
                <th scope="col" class="px-3 py-2.5">Activity Type</th>
                <th scope="col" class="px-3 py-2.5">Title / Description</th>
                <th scope="col" class="px-3 py-2.5">Site / Zone</th>
                <th scope="col" class="px-3 py-2.5">Requester</th>
                <th scope="col" class="px-3 py-2.5">Assigned Person / Team</th>
                <th scope="col" class="px-3 py-2.5">Status &amp; Classification</th>
                <th scope="col" class="px-3 py-2.5">Priority</th>
                <th scope="col" class="px-3 py-2.5">Created</th>
                <th scope="col" class="px-3 py-2.5">Last Updated</th>
                <th scope="col" class="px-3 py-2.5">Pending Duration</th>
                <th scope="col" class="px-3 py-2.5">SLA Deadline</th>
                <th scope="col" class="py-2.5 pr-4 pl-3 text-right sm:pr-5">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border text-text-primary">
            @forelse ($liveActivities as $activity)
                <tr class="transition-colors hover:bg-surface-muted/50 {{ $activity['classification'] === 'requires_attention' ? 'bg-red-50/30 dark:bg-red-950/15' : '' }}">
                    <td class="py-3 pr-3 pl-4 font-mono font-bold whitespace-nowrap sm:pl-5">
                        <a href="{{ $activity['detail_url'] }}" class="text-accent-text hover:underline">
                            {{ $activity['reference_number'] }}
                        </a>
                    </td>
                    <td class="px-3 py-3 text-xs whitespace-nowrap text-text-secondary">
                        {{ $activity['activity_type'] }}
                    </td>
                    <td class="max-w-xs px-3 py-3">
                        <a href="{{ $activity['detail_url'] }}" class="line-clamp-1 font-medium text-text-primary transition-colors hover:text-accent-text hover:underline" title="{{ $activity['title'] }}">
                            {{ $activity['title'] }}
                        </a>
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap text-text-secondary">
                        {{ $activity['site_zone'] }}
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap text-text-secondary">
                        {{ $activity['requester'] }}
                    </td>
                    <td class="px-3 py-3 font-medium whitespace-nowrap text-text-primary">
                        {{ $activity['assigned_person_team'] }}
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap">
                        <div class="flex flex-col gap-0.5">
                            <span class="inline-flex w-fit items-center rounded border px-1.5 py-0.5 text-[11px] leading-none {{ $classificationBadges[$activity['classification']] ?? $classificationBadges['active'] }}">
                                {{ $activity['classification_substate'] }}
                            </span>
                            <span class="text-[11px] text-text-secondary">{{ $activity['status_label'] }}</span>
                        </div>
                    </td>
                    <td class="px-3 py-3 text-[11px] whitespace-nowrap uppercase {{ $priorityStyles[$activity['priority_key']] ?? $priorityStyles['medium'] }}">
                        {{ $activity['priority_label'] }}
                    </td>
                    <td class="px-3 py-3 text-xs whitespace-nowrap tabular-nums text-text-secondary">
                        {{ $activity['created_at']?->format('d M Y H:i') ?? '-' }}
                    </td>
                    <td class="px-3 py-3 text-xs whitespace-nowrap tabular-nums text-text-secondary">
                        {{ $activity['updated_at']?->diffForHumans() ?? '-' }}
                    </td>
                    <td class="px-3 py-3 font-mono text-xs whitespace-nowrap tabular-nums {{ $activity['is_overdue'] ? 'font-bold text-red-700 dark:text-red-400' : 'text-text-secondary' }}">
                        {{ $activity['pending_duration_label'] }}
                    </td>
                    <td class="px-3 py-3 font-mono text-xs whitespace-nowrap tabular-nums {{ $activity['is_overdue'] ? 'font-bold text-red-700 dark:text-red-400' : 'text-text-secondary' }}">
                        <span>{{ $activity['sla_deadline'] }}</span>
                        @if ($activity['is_overdue'])
                            <span class="ml-1.5 font-sans text-[11px] font-bold text-red-700 uppercase dark:text-red-400">Overdue</span>
                        @endif
                    </td>
                    <td class="py-3 pr-4 pl-3 text-right whitespace-nowrap sm:pr-5">
                        <a href="{{ $activity['detail_url'] }}" class="text-xs font-semibold text-accent-text transition-colors hover:underline">
                            Open
                        </a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="px-5 py-12 text-center">
                        <p class="text-sm font-semibold text-text-primary">No operational activities match the selected filters</p>
                        <p class="mt-1 text-xs text-text-secondary">Adjust the module, status, priority, or date range filters above to view more records.</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($liveActivities->hasPages())
    <div class="border-t border-border px-4 py-3 sm:px-5">
        {{ $liveActivities->links() }}
    </div>
@endif
