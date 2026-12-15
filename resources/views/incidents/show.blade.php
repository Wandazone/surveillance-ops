<x-layouts.app :title="'Incident '.$incident->incident_number" :breadcrumbs="['Incident Log' => route('incidents.index'), $incident->incident_number => null]">
    <div x-data="{
        activeTab: 'all',
        showAddModal: false,
        editStakeholder: null,
        historyStakeholder: null,
        showFootageModal: false,
        stakeholders: {{ Js::from($incident->stakeholders->load('updates.actor')) }},
    }">
        <x-page-header
            :title="$incident->incident_number.': '.$incident->title"
            :description="'Reported by '.($incident->reporter?->name ?? 'System').' on '.$incident->occurred_at->format('d M Y H:i').' ('.($incident->shift?->name ?? 'General Shift').')'"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('incidents.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                        Back to Incident Records
                    </a>
                    <a href="{{ route('incidents.summary') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                        Incident Summary
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Main Column (Span 2) --}}
            <div class="lg:col-span-2 space-y-6">

                {{-- 1. Surveillance Incident Information --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-400">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            </span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Surveillance Incident Information</h3>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            {{ $incident->shift?->name ?? 'Shift Record' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-2 gap-4 text-xs">
                        <div>
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Incident Category / Type</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $incident->incident_type->label() }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Severity Level</dt>
                            <dd class="mt-1">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $incident->severity->value === 'critical' ? 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800' : ($incident->severity->value === 'high' ? 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800' : 'bg-slate-50 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700') }}">
                                    {{ $incident->severity->label() }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Incident Location / Site</dt>
                            <dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $incident->location?->name ?? 'Unspecified Location' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Equipment Reference</dt>
                            <dd class="mt-1 font-mono font-semibold text-slate-900 dark:text-slate-200">{{ $incident->equipment_reference ?? 'None' }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Incident Title</dt>
                            <dd class="mt-1 font-semibold text-slate-900 text-sm dark:text-white">{{ $incident->title }}</dd>
                        </div>
                        <div class="col-span-2">
                            <dt class="font-semibold text-slate-500 dark:text-slate-400">Detailed Observation & Description</dt>
                            <dd class="mt-1 whitespace-pre-wrap rounded-lg bg-slate-50 border border-slate-100 p-3.5 text-slate-800 font-sans text-xs leading-relaxed dark:bg-slate-800/60 dark:border-slate-800 dark:text-slate-200">{{ $incident->description }}</dd>
                        </div>

                        {{-- CCTV Footage Reference Subsection --}}
                        <div class="col-span-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between mb-2">
                                <dt class="font-bold text-[11px] uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                    <svg class="size-3.5 text-orange-600 dark:text-orange-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="17" x2="22" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/></svg>
                                    CCTV Footage Reference
                                </dt>
                                @can('incidents.update')
                                    <button type="button" @click="showFootageModal = true" class="text-[11px] font-semibold text-primary hover:underline">
                                        Edit Footage Info
                                    </button>
                                @endcan
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 rounded-lg bg-slate-50/75 border border-slate-200/80 p-3 dark:bg-slate-800/40 dark:border-slate-800">
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Footage Availability</span>
                                    <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $incident->footage_availability?->badgeClass() ?? 'bg-slate-100 text-slate-600' }}">
                                        {{ $incident->footage_availability?->label() ?? 'Unavailable' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Storage Location</span>
                                    <span class="mt-1 font-medium text-slate-800 dark:text-slate-200 block truncate" title="{{ $incident->footage_storage_location ?? '-' }}">
                                        {{ $incident->footage_storage_location ?? 'Not specified' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">File Reference / ID</span>
                                    <span class="mt-1 font-mono font-medium text-slate-800 dark:text-slate-200 block truncate" title="{{ $incident->footage_reference ?? '-' }}">
                                        {{ $incident->footage_reference ?? 'Not specified' }}
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Time Range</span>
                                    <span class="mt-1 text-slate-800 dark:text-slate-200 block truncate" title="{{ $incident->footage_time_range ?? '-' }}">
                                        {{ $incident->footage_time_range ?? 'Not specified' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if ($incident->resolution_notes)
                            <div class="col-span-2 pt-2">
                                <dt class="font-semibold text-emerald-800 dark:text-emerald-400">Overall Resolution Notes</dt>
                                <dd class="mt-1 whitespace-pre-wrap rounded-lg bg-emerald-50/60 border border-emerald-200 p-3.5 text-emerald-900 text-xs dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-200">{{ $incident->resolution_notes }}</dd>
                            </div>
                        @endif

                        {{-- Evidence Photos Gallery --}}
                        <div class="col-span-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                            <div class="flex items-center justify-between mb-2">
                                <dt class="font-bold text-[11px] uppercase tracking-wider text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                    <svg class="size-3.5 text-orange-600 dark:text-orange-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                                    Evidence Photos & Snapshots ({{ count($incident->normalizedEvidencePhotos()) }})
                                </dt>
                                @can('incidents.update')
                                    <button type="button" @click="showFootageModal = true" class="text-[11px] font-semibold text-primary hover:underline">
                                        Manage Evidence Photos
                                    </button>
                                @endcan
                            </div>
                            <x-evidence-photo-uploader
                                :existing="$incident->normalizedEvidencePhotos()"
                                :readonly="true"
                            />
                        </div>
                    </dl>
                </div>

                {{-- 2. NEW SECTION: Incident Escalation & Stakeholder Resolution --}}
                <div class="rounded-xl border border-slate-200 bg-white shadow-xs overflow-hidden dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-100 p-5 dark:border-slate-800">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400">
                                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    </span>
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Incident Escalation & Stakeholder Resolution</h3>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">Multi-department operational dispatch, communication tracking, and resolution timeline.</p>
                            </div>

                            @can('incidents.update')
                                <button type="button" @click="showAddModal = true" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-slate-800 transition-colors dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                                    Add Stakeholder
                                </button>
                            @endcan
                        </div>

                        {{-- Stakeholder Filter Tabs --}}
                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <button type="button" @click="activeTab = 'all'"
                                :class="activeTab === 'all' ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition-colors">
                                All Stakeholders ({{ $incident->stakeholders->count() }})
                            </button>
                            <button type="button" @click="activeTab = 'pending'"
                                :class="activeTab === 'pending' ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition-colors">
                                Pending Contact ({{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::NOT_CONTACTED, \App\Enums\StakeholderStatus::CONTACTED])->count() }})
                            </button>
                            <button type="button" @click="activeTab = 'active'"
                                :class="activeTab === 'active' ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition-colors">
                                In Triage / Active ({{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::ACKNOWLEDGED, \App\Enums\StakeholderStatus::IN_PROGRESS, \App\Enums\StakeholderStatus::MONITORING])->count() }})
                            </button>
                            <button type="button" @click="activeTab = 'resolved'"
                                :class="activeTab === 'resolved' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800'"
                                class="rounded-md px-2.5 py-1 text-xs font-semibold transition-colors">
                                Resolved / Closed ({{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::RESOLVED, \App\Enums\StakeholderStatus::NOT_REQUIRED])->count() }})
                            </button>
                        </div>
                    </div>

                    {{-- Responsive Stakeholder Table --}}
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-slate-100 bg-slate-50/75 text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:border-slate-800 dark:bg-slate-800/50 dark:text-slate-400">
                                <tr>
                                    <th class="px-5 py-3">Department / Stakeholder</th>
                                    <th class="px-4 py-3">Status</th>
                                    <th class="px-4 py-3">PIC & Contact</th>
                                    <th class="px-4 py-3">Action / Update Summary</th>
                                    <th class="px-4 py-3">Timeline</th>
                                    <th class="px-4 py-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-slate-800 dark:text-slate-300">
                                @forelse ($incident->stakeholders as $stk)
                                    @php
                                        $cat = $stk->status->category();
                                    @endphp
                                    <tr x-show="activeTab === 'all' || activeTab === '{{ $cat }}'"
                                        class="hover:bg-slate-50/50 transition-colors dark:hover:bg-slate-800/40">
                                        {{-- Department --}}
                                        <td class="px-5 py-3.5 align-top">
                                            <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                                {{ $stk->department }}
                                            </div>
                                            <p class="text-[11px] text-slate-400 mt-0.5">{{ $stk->department_description ?? 'Enterprise Stakeholder' }}</p>
                                            @if ($stk->attachment_url)
                                                <a href="{{ $stk->attachment_url }}" target="_blank" class="inline-flex items-center gap-1 text-[10px] text-primary hover:underline mt-1 font-mono">
                                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                                    Attachment / Ref
                                                </a>
                                            @endif
                                        </td>

                                        {{-- Status --}}
                                        <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                            <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $stk->status->badgeClass() }}">
                                                {{ $stk->status->label() }}
                                            </span>
                                            @if ($stk->updater)
                                                <p class="text-[10px] text-slate-400 mt-1">by {{ $stk->updater->name }}</p>
                                            @endif
                                        </td>

                                        {{-- PIC --}}
                                        <td class="px-4 py-3.5 align-top">
                                            @if ($stk->pic_name)
                                                <div class="font-medium text-slate-800 dark:text-slate-200">{{ $stk->pic_name }}</div>
                                                <p class="text-[11px] text-slate-500 font-mono">{{ $stk->pic_contact ?? '-' }}</p>
                                            @else
                                                <span class="text-slate-400 italic">Not Assigned</span>
                                            @endif
                                        </td>

                                        {{-- Action / Resolution --}}
                                        <td class="px-4 py-3.5 align-top max-w-xs">
                                            @if ($stk->action_summary)
                                                <p class="text-slate-800 dark:text-slate-200 font-medium">{{ $stk->action_summary }}</p>
                                            @endif
                                            @if ($stk->resolution_notes)
                                                <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1">
                                                    <strong>Resolution:</strong> {{ $stk->resolution_notes }}
                                                </p>
                                            @endif
                                            @if (! empty($stk->evidence_photos) && is_array($stk->evidence_photos))
                                                <x-evidence-photo-uploader
                                                    :existing="$stk->evidence_photos"
                                                    :readonly="true"
                                                    :compact="true"
                                                />
                                            @endif
                                            @if (! $stk->action_summary && ! $stk->resolution_notes && empty($stk->evidence_photos))
                                                <span class="text-slate-400 italic text-[11px]">No action recorded</span>
                                            @endif
                                        </td>

                                        {{-- Timeline --}}
                                        <td class="px-4 py-3.5 align-top whitespace-nowrap text-[11px] text-slate-500">
                                            @if ($stk->escalated_at)
                                                <div>Escalated: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $stk->escalated_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if ($stk->acknowledged_at)
                                                <div>Ack: <span class="font-medium text-slate-700 dark:text-slate-300">{{ $stk->acknowledged_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if ($stk->resolved_at)
                                                <div class="text-emerald-600 dark:text-emerald-400">Resolved: <span class="font-medium">{{ $stk->resolved_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if (! $stk->escalated_at && ! $stk->acknowledged_at && ! $stk->resolved_at)
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>

                                        {{-- Action Buttons --}}
                                        <td class="px-4 py-3.5 align-top text-right whitespace-nowrap space-x-1">
                                            @can('incidents.update')
                                                <button type="button" @click="editStakeholder = {{ Js::from($stk) }}"
                                                    class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50 shadow-2xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700">
                                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                    Update
                                                </button>
                                            @endcan
                                            @if ($stk->updates->count() > 0)
                                                <button type="button" @click="historyStakeholder = {{ Js::from($stk) }}"
                                                    class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100 shadow-2xs dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 14 14"/></svg>
                                                    History ({{ $stk->updates->count() }})
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-6 text-center text-slate-400">
                                            No stakeholder escalations recorded.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- 3. Incident Activity & Audit History --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <div class="border-b border-slate-100 pb-3 mb-4 flex items-center justify-between dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-md bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">Incident Activity & Audit History</h3>
                        </div>
                        <span class="text-[11px] text-slate-400 font-semibold">{{ $incident->events->count() }} event(s) recorded</span>
                    </div>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200 dark:before:bg-slate-800">
                        @forelse ($incident->events as $event)
                            <div class="relative">
                                <span class="absolute -left-6 top-1 size-2.5 rounded-full border-2 border-white bg-slate-600 dark:border-slate-900 dark:bg-slate-400"></span>
                                <div class="flex items-center justify-between text-[11px]">
                                    <span class="font-bold text-slate-800 uppercase tracking-wide dark:text-slate-200">{{ str_replace('_', ' ', $event->event_type) }}</span>
                                    <span class="text-slate-400 font-mono">{{ $event->created_at->format('d M Y H:i:s') }}</span>
                                </div>
                                <p class="text-xs text-slate-700 mt-1 dark:text-slate-300">{{ $event->notes }}</p>
                                <p class="text-[10px] text-slate-400 mt-0.5">Actor: <span class="font-medium text-slate-600 dark:text-slate-300">{{ $event->actor?->name ?? 'System' }}</span></p>
                                @if (! empty($event->metadata['evidence_photos']) && is_array($event->metadata['evidence_photos']))
                                    <x-evidence-photo-uploader
                                        :existing="$event->metadata['evidence_photos']"
                                        :readonly="true"
                                        :compact="true"
                                    />
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">No activity recorded yet.</p>
                        @endforelse
                    </div>
                </div>

            </div>

            {{-- Sidebar Column (Span 1) --}}
            <div class="space-y-6">

                {{-- Status & Workflow Management Card --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 dark:text-slate-400">Overall Incident Status</h4>
                    <div class="flex items-center gap-2 mb-4">
                        <span class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider {{ $incident->status->value === 'open' ? 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800' : ($incident->status->value === 'investigating' ? 'bg-blue-50 text-blue-800 border border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800' : ($incident->status->value === 'monitoring' ? 'bg-purple-50 text-purple-800 border border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800' : ($incident->status->value === 'resolved' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800' : 'bg-slate-100 text-slate-700 border border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700'))) }}">
                            {{ $incident->status->label() }}
                        </span>
                    </div>

                    {{-- Pending Stakeholders Warning --}}
                    @if ($incident->hasPendingStakeholders() && $incident->status->value !== 'closed')
                        <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 p-2.5 text-[11px] text-amber-800 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-300 flex items-start gap-2">
                            <svg class="size-4 shrink-0 text-amber-600 dark:text-amber-400 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                            <span>Outstanding stakeholder follow-ups exist. Resolving individual stakeholders does not automatically close this incident.</span>
                        </div>
                    @endif

                    {{-- Supervisor Verification Status --}}
                    <div class="mb-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1 dark:text-slate-400">Supervisor Verification</div>
                        @if ($incident->supervisor_verified_at)
                            <div class="rounded-lg bg-emerald-50/70 border border-emerald-200 p-2.5 text-xs text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300 flex items-center gap-2">
                                <svg class="size-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <div>
                                    <div class="font-bold">Verified by {{ $incident->supervisorVerifier?->name ?? 'Supervisor' }}</div>
                                    <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-mono">{{ $incident->supervisor_verified_at->format('d M Y H:i') }}</div>
                                </div>
                            </div>
                        @else
                            <div x-data="{ showVerifyEvidence: false }" class="space-y-2 text-xs text-slate-500 bg-slate-50 p-2.5 rounded-lg border border-slate-100 dark:bg-slate-800/50 dark:border-slate-800">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="font-medium text-slate-700 dark:text-slate-300">Unverified</span>
                                        <span class="block text-[10px] text-slate-400">Pending review (non-blocking)</span>
                                    </div>
                                    @if (auth()->user()->hasRole(['Supervisor', 'SRV Engineer', 'Admin', 'Administrator']))
                                        <button type="button" @click="showVerifyEvidence = !showVerifyEvidence" class="text-[10px] font-semibold text-primary hover:underline mr-2">
                                            + Photo
                                        </button>
                                    @endif
                                </div>
                                @if (auth()->user()->hasRole(['Supervisor', 'SRV Engineer', 'Admin', 'Administrator']))
                                    <form method="POST" action="{{ route('incidents.verify', $incident) }}" enctype="multipart/form-data" class="space-y-2">
                                        @csrf
                                        <div x-show="showVerifyEvidence" x-cloak class="pt-1">
                                            <x-evidence-photo-uploader
                                                name-prefix="verify_evidence"
                                                module="incidents"
                                                stage="verify"
                                                label="Verification Evidence Photos"
                                            />
                                        </div>
                                        <button type="submit" class="w-full rounded-md bg-emerald-700 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-800 transition-colors">
                                            Verify Follow-ups
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Status Change Form --}}
                    @can('incidents.update')
                        @php $allowed = $incident->status->manualTransitions(); @endphp
                        @if (count($allowed) > 0)
                            <form method="POST" action="{{ route('incidents.update-status', $incident) }}" enctype="multipart/form-data" class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                @csrf
                                @method('PATCH')
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Update Incident Lifecycle</label>
                                <select name="status" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    @foreach ($allowed as $target)
                                        <option value="{{ $target->value }}">Mark as {{ $target->label() }}</option>
                                    @endforeach
                                </select>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-500 mb-1 dark:text-slate-400">Resolution / Update Notes</label>
                                    <textarea name="notes" rows="3" placeholder="Record overall operational resolution, root cause, or follow-up summary (required for Closed)..." class="w-full rounded-lg border border-slate-200 px-3 py-2 text-xs text-slate-800 bg-white focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ old('notes') }}</textarea>
                                </div>
                                <x-evidence-photo-uploader
                                    name-prefix="status_evidence"
                                    module="incidents"
                                    stage="status_update"
                                    label="Evidence Photos (Status Update / Closure)"
                                />
                                <button type="submit" class="w-full rounded-lg bg-slate-900 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition-colors dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                                    Update Overall Status
                                </button>
                            </form>
                        @endif
                    @endcan
                </div>

                {{-- Linked CM Ticket / Maintenance Dispatch --}}
                @if ($incident->technicianTicket)
                    <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-5 shadow-xs text-xs space-y-3 dark:border-blue-900/50 dark:bg-blue-950/20">
                        <div class="flex items-center justify-between border-b border-blue-100 pb-2 dark:border-blue-900/40">
                            <span class="font-bold uppercase tracking-wider text-blue-900 text-[10px] dark:text-blue-300">Linked CM Ticket</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                                {{ $incident->technicianTicket->status->label() }}
                            </span>
                        </div>
                        <div>
                            <a href="{{ route('technician-tickets.show', $incident->technicianTicket) }}" class="font-mono font-bold text-primary hover:underline text-sm block">
                                {{ $incident->technicianTicket->ticket_number }}
                            </a>
                            <p class="text-slate-800 mt-1 font-medium dark:text-slate-200">{{ $incident->technicianTicket->title }}</p>
                        </div>
                        <div class="text-[11px] text-slate-600 dark:text-slate-400 pt-1">
                            Assigned: <strong>{{ $incident->technicianTicket->assignee?->name ?? 'CM Queue (Unassigned)' }}</strong>
                        </div>
                    </div>
                @elseif ($incident->workOrder)
                    <div class="rounded-xl border border-purple-200 bg-purple-50/40 p-5 shadow-xs text-xs space-y-3 dark:border-purple-900/50 dark:bg-purple-950/20">
                        <div class="flex items-center justify-between border-b border-purple-100 pb-2 dark:border-purple-900/40">
                            <span class="font-bold uppercase tracking-wider text-purple-900 text-[10px] dark:text-purple-300">Linked Work Order</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200">
                                {{ $incident->workOrder->status->label() }}
                            </span>
                        </div>
                        <div class="font-mono font-semibold text-purple-900 dark:text-purple-300">{{ $incident->workOrder->wo_number }}</div>
                        <p class="text-[11px] text-slate-600 dark:text-slate-400">Assigned: <strong>{{ $incident->workOrder->assignee?->name ?? 'Unassigned' }}</strong></p>
                    </div>
                @else
                    {{-- No CM Ticket Yet --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs text-xs space-y-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="border-b border-slate-100 pb-2 dark:border-slate-800">
                            <h4 class="font-bold uppercase tracking-wider text-slate-800 text-[11px] dark:text-slate-200">Corrective Maintenance (CM)</h4>
                            <p class="text-[11px] text-slate-500 mt-0.5">Does this incident involve equipment malfunction requiring technician inspection?</p>
                        </div>

                        @can('technician-tickets.create')
                            <a href="{{ route('technician-tickets.create', ['incident_id' => $incident->id, 'location_id' => $incident->location_id, 'title' => 'CM: '.$incident->title]) }}"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-accent-solid px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition-colors">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4v16m8-8H4"/></svg>
                                Report CM Ticket
                            </a>
                        @endcan

                        @can('incidents.escalate-to-cm')
                            <div x-data="{ openEscalateWo: false }" class="pt-2 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" @click="openEscalateWo = !openEscalateWo" class="w-full rounded-lg border border-purple-200 bg-purple-50/40 px-3 py-1.5 text-xs font-semibold text-purple-800 hover:bg-purple-100/60 dark:border-purple-900/50 dark:bg-purple-950/30 dark:text-purple-300">
                                    Escalate Directly to CM Work Order
                                </button>
                                <form x-show="openEscalateWo" x-cloak method="POST" action="{{ route('incidents.escalate', $incident) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                                    @csrf
                                    <select name="priority" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        <option value="high">High Priority</option>
                                        <option value="urgent">Urgent Priority</option>
                                        <option value="medium">Medium Priority</option>
                                    </select>
                                    <textarea name="notes" rows="2" placeholder="Escalation instructions for CM Work Order..." class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                    <x-evidence-photo-uploader
                                        name-prefix="escalate_evidence"
                                        module="incidents"
                                        stage="escalate"
                                        label="Escalation Evidence Photos"
                                    />
                                    <button type="submit" class="w-full rounded-lg bg-purple-700 py-1.5 text-xs font-semibold text-white hover:bg-purple-800">
                                        Confirm CM Work Order Escalation
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endif
            </div>
        </div>

        {{-- MODAL 1: Edit / Update Stakeholder Modal --}}
        <div x-show="editStakeholder !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div @click.away="editStakeholder = null" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="'Update Stakeholder: ' + (editStakeholder?.department || '')"></h3>
                        <p class="text-[11px] text-slate-400" x-text="editStakeholder?.department_description || 'Stakeholder follow-up'"></p>
                    </div>
                    <button type="button" @click="editStakeholder = null" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <form :action="'/incidents/{{ $incident->id }}/stakeholders/' + editStakeholder?.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Stakeholder Status <span class="text-red-500">*</span></label>
                            <select name="status" x-model="editStakeholder.status" required class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                @foreach (\App\Enums\StakeholderStatus::cases() as $stkStatus)
                                    <option value="{{ $stkStatus->value }}">{{ $stkStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PIC Name</label>
                            <input type="text" name="pic_name" x-model="editStakeholder.pic_name" placeholder="Contact person name" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PIC Contact (Phone / Radio)</label>
                            <input type="text" name="pic_contact" x-model="editStakeholder.pic_contact" placeholder="e.g. 0812-xxxx or Ch-04" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Current Action / Update</label>
                        <textarea name="action_summary" rows="3" x-model="editStakeholder.action_summary" placeholder="Describe actions taken, coordination result, or on-site findings..." class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Resolution Notes (if Resolved)</label>
                        <textarea name="resolution_notes" rows="2" x-model="editStakeholder.resolution_notes" placeholder="Final resolution remarks, confirmation from department..." class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Attachment or Reference URL</label>
                        <input type="url" name="attachment_url" x-model="editStakeholder.attachment_url" placeholder="https://..." class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-mono text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="stakeholder_evidence"
                        module="incidents"
                        stage="stakeholder"
                        label="Follow-up Evidence Photos"
                    />

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="editStakeholder = null" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-md bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition-colors">
                            Save Stakeholder Update
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL 2: Add Custom Stakeholder Modal --}}
        <div x-show="showAddModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div @click.away="showAddModal = false" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Add External or Department Stakeholder</h3>
                        <p class="text-[11px] text-slate-400">Escalate this incident to additional departments, contractors, or external authorities.</p>
                    </div>
                    <button type="button" @click="showAddModal = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <form action="{{ route('incidents.stakeholders.store', $incident) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Department / Organization Name <span class="text-red-500">*</span></label>
                        <input type="text" name="department" required placeholder="e.g. Fire Department, CCTV Vendor, Local Security Unit" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Description / Responsibility Scope</label>
                        <input type="text" name="department_description" placeholder="e.g. Emergency response, vendor hardware SLA support" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Initial Status</label>
                            <select name="status" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                @foreach (\App\Enums\StakeholderStatus::cases() as $stkStatus)
                                    <option value="{{ $stkStatus->value }}">{{ $stkStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PIC Name</label>
                            <input type="text" name="pic_name" placeholder="Contact person" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">PIC Contact Information</label>
                        <input type="text" name="pic_contact" placeholder="Phone number, email, or radio channel" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Initial Action or Escalation Notes</label>
                        <textarea name="action_summary" rows="2" placeholder="Reason for escalation or instructions for stakeholder..." class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="add_stakeholder_evidence"
                        module="incidents"
                        stage="stakeholder"
                        label="Escalation Evidence Photos"
                    />

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="showAddModal = false" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-md bg-slate-900 px-4 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 transition-colors dark:bg-slate-100 dark:text-slate-900">
                            Add Stakeholder
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL 3: Stakeholder History Audit Modal --}}
        <div x-show="historyStakeholder !== null" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div @click.away="historyStakeholder = null" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white" x-text="'Audit Trail: ' + (historyStakeholder?.department || '')"></h3>
                        <p class="text-[11px] text-slate-400">Full chronology of updates and coordination history.</p>
                    </div>
                    <button type="button" @click="historyStakeholder = null" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <div class="max-h-96 overflow-y-auto space-y-4 pr-1">
                    <template x-for="upd in (historyStakeholder?.updates || [])" :key="upd.id">
                        <div class="rounded-lg border border-slate-100 bg-slate-50/80 p-3 text-xs dark:border-slate-800 dark:bg-slate-800/60">
                            <div class="flex items-center justify-between text-[11px] mb-1">
                                <span class="font-bold text-slate-800 dark:text-slate-200 uppercase" x-text="(upd.from_status ? upd.from_status + ' &rarr; ' : '') + (upd.to_status || 'Update')"></span>
                                <span class="text-slate-400 font-mono" x-text="upd.created_at ? new Date(upd.created_at).toLocaleString() : ''"></span>
                            </div>
                            <p class="text-slate-700 dark:text-slate-300 mt-1" x-text="upd.action_taken || upd.notes || 'Status updated.'"></p>
                            <template x-if="upd.evidence_photos && upd.evidence_photos.length > 0">
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="(photo, pIdx) in upd.evidence_photos" :key="photo.id || pIdx">
                                        <a :href="photo.url" target="_blank" class="group relative h-14 w-16 overflow-hidden rounded-md border border-slate-200 bg-white dark:border-slate-700">
                                            <img :src="photo.url" :alt="photo.caption || 'Evidence'" class="h-full w-full object-cover">
                                        </a>
                                    </template>
                                </div>
                            </template>
                            <div class="mt-2 text-[10px] text-slate-400 flex items-center justify-between">
                                <span x-text="'By: ' + (upd.actor?.name || 'System')"></span>
                                <span x-show="upd.pic_name" x-text="'PIC: ' + upd.pic_name + (upd.pic_contact ? ' (' + upd.pic_contact + ')' : '')"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-end pt-4 border-t border-slate-100 dark:border-slate-800 mt-4">
                    <button type="button" @click="historyStakeholder = null" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        Close
                    </button>
                </div>
            </div>
        </div>

        {{-- MODAL 4: Edit CCTV Footage Reference Modal --}}
        <div x-show="showFootageModal" x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs">
            <div @click.away="showFootageModal = false" class="w-full max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Edit CCTV Footage Reference</h3>
                        <p class="text-[11px] text-slate-400">Update playback availability, repository location, or export reference ID.</p>
                    </div>
                    <button type="button" @click="showFootageModal = false" class="text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>

                <form action="{{ route('incidents.footage.update', $incident) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Availability</label>
                        <select name="footage_availability" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            @foreach (\App\Enums\FootageAvailability::cases() as $fa)
                                <option value="{{ $fa->value }}" @selected($incident->footage_availability?->value === $fa->value)>
                                    {{ $fa->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Storage Location</label>
                        <input type="text" name="footage_storage_location" value="{{ $incident->footage_storage_location }}" placeholder="e.g. NVR-01 Local HDD, NAS-STORAGE-02" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Reference / File Location</label>
                        <input type="text" name="footage_reference" value="{{ $incident->footage_reference }}" placeholder="e.g. CAM-04_20261028_1000.mp4, EXP-2026-0042" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-mono text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Time Range</label>
                        <input type="text" name="footage_time_range" value="{{ $incident->footage_time_range }}" placeholder="e.g. 2026-10-28 03:45 - 04:30" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="footage_evidence"
                        module="incidents"
                        stage="footage"
                        :existing="$incident->normalizedEvidencePhotos()"
                        label="Incident Evidence Photos (Add, Replace, Remove, or Caption)"
                    />

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" @click="showFootageModal = false" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-md bg-primary px-4 py-1.5 text-xs font-semibold text-white hover:bg-primary-dark transition-colors">
                            Update Footage Info
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
