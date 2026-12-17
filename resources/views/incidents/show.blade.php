<x-layouts.app :title="'Incident '.$incident->incident_number" :breadcrumbs="['Incident Log' => route('incidents.index'), $incident->incident_number => null]">
    <div
        x-data="{
            activeTab: 'all',
            showAddModal: false,
            editStakeholder: null,
            historyStakeholder: null,
            showFootageModal: false,
            showEmailModal: false,
            copiedEmail: false,
            emailSummary: @js($emailSummary),
            stakeholders: {{ Js::from($incident->stakeholders->load('updates.actor')) }},
            async copyEmailSummary() {
                const fullText = 'Subject: ' + this.emailSummary.subject + '\n\n' + this.emailSummary.plain_text;
                try {
                    await navigator.clipboard.writeText(fullText);
                    this.copiedEmail = true;
                    setTimeout(() => { this.copiedEmail = false; }, 3000);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = fullText;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    this.copiedEmail = true;
                    setTimeout(() => { this.copiedEmail = false; }, 3000);
                }
            }
        }"
        @keydown.escape.window="showAddModal = false; editStakeholder = null; historyStakeholder = null; showFootageModal = false; showEmailModal = false"
    >
        <x-page-header
            :title="$incident->incident_number.': '.$incident->title"
            :description="'Reported by '.($incident->reporter?->name ?? 'System').' on '.$incident->occurred_at->format('d M Y H:i').' ('.($incident->shift?->name ?? 'General Shift').')'"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="showEmailModal = true"
                        class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover"
                    >
                        Forward ke Email
                    </button>
                    <button
                        type="button"
                        @click="copyEmailSummary()"
                        class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface-muted"
                        x-text="copiedEmail ? 'Tersalin ke Clipboard' : 'Copy Ringkasan Email'"
                    >
                        Copy Ringkasan Email
                    </button>
                    @can('exportChronologyPdf', $incident)
                        <a
                            href="{{ route('incidents.chronologies.export-pdf', $incident) }}"
                            class="rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent-text transition-colors hover:border-accent/50 hover:bg-surface-muted"
                        >
                            Export Full PDF
                        </a>
                    @endcan
                    <a href="{{ route('incidents.index') }}" class="rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary">
                        Back to Records
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        <div class="grid gap-8 lg:grid-cols-[1fr_300px]">
            {{-- Main Column --}}
            <div class="min-w-0 space-y-8">

                {{-- 1. Surveillance Incident Information (Flat Hairline Ledger) --}}
                <section aria-label="Surveillance Incident Information" class="border-y border-border bg-surface">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-muted/40 px-5 py-3">
                        <h2 class="text-xs font-bold tracking-wider text-text-primary uppercase">Surveillance Incident Information</h2>
                        <span class="font-mono text-[11px] font-semibold text-text-secondary">
                            {{ $incident->shift?->name ?? 'Shift Record' }}
                        </span>
                    </div>

                    <dl class="grid grid-cols-2 divide-y divide-border text-xs sm:grid-cols-4 sm:divide-y-0">
                        <div class="border-r border-b border-border px-5 py-3.5">
                            <dt class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Category / Type</dt>
                            <dd class="mt-1 font-semibold text-text-primary">{{ $incident->incident_type->label() }}</dd>
                        </div>
                        <div class="border-b border-border px-5 py-3.5 sm:border-r">
                            <dt class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Severity</dt>
                            <dd class="mt-1">
                                <span class="inline-flex rounded border px-2 py-0.5 text-[11px] font-bold uppercase {{ $incident->severity->value === 'critical' ? 'border-red-300 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-950/50 dark:text-red-200' : ($incident->severity->value === 'high' ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200' : 'border-border bg-surface-muted text-text-primary') }}">
                                    {{ $incident->severity->label() }}
                                </span>
                            </dd>
                        </div>
                        <div class="border-r border-b border-border px-5 py-3.5">
                            <dt class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Location / Site</dt>
                            <dd class="mt-1 font-semibold text-text-primary">{{ $incident->location?->name ?? 'Unspecified Location' }}</dd>
                        </div>
                        <div class="border-b border-border px-5 py-3.5">
                            <dt class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Equipment Ref</dt>
                            <dd class="mt-1 font-mono font-semibold text-text-primary">{{ $incident->equipment_reference ?? 'None' }}</dd>
                        </div>
                    </dl>

                    <div class="space-y-4 px-5 py-4 text-xs">
                        <div>
                            <p class="text-[11px] font-semibold tracking-wider text-text-secondary uppercase">Detailed Observation &amp; Description</p>
                            <p class="mt-1.5 whitespace-pre-wrap leading-6 text-text-primary">{{ $incident->description }}</p>
                        </div>

                        @if ($incident->resolution_notes)
                            <div class="border-l-2 border-emerald-600 bg-emerald-50/60 px-4 py-3 text-emerald-950 dark:border-emerald-400 dark:bg-emerald-950/30 dark:text-emerald-200">
                                <p class="text-[11px] font-bold tracking-wider text-emerald-800 uppercase dark:text-emerald-300">Overall Resolution Notes</p>
                                <p class="mt-1 whitespace-pre-wrap leading-5">{{ $incident->resolution_notes }}</p>
                            </div>
                        @endif

                        {{-- CCTV Footage Reference Strip --}}
                        <div class="border-t border-border pt-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5">
                                <p class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">CCTV Footage Reference</p>
                                @can('incidents.update')
                                    <button type="button" @click="showFootageModal = true" class="cursor-pointer text-xs font-semibold text-accent-text hover:underline">
                                        Edit Footage Info
                                    </button>
                                @endcan
                            </div>
                            <div class="grid grid-cols-2 divide-y divide-border border-y border-border bg-surface-muted/35 sm:grid-cols-4 sm:divide-x sm:divide-y-0">
                                <div class="px-3.5 py-2.5">
                                    <span class="block text-[11px] font-semibold text-text-secondary">Availability</span>
                                    <span class="mt-1 inline-flex rounded px-1.5 py-0.5 text-[11px] font-semibold {{ $incident->footage_availability?->badgeClass() ?? 'bg-surface-muted text-text-secondary' }}">
                                        {{ $incident->footage_availability?->label() ?? 'Unavailable' }}
                                    </span>
                                </div>
                                <div class="px-3.5 py-2.5">
                                    <span class="block text-[11px] font-semibold text-text-secondary">Storage Location</span>
                                    <span class="mt-1 block truncate font-medium text-text-primary" title="{{ $incident->footage_storage_location ?? '-' }}">
                                        {{ $incident->footage_storage_location ?? 'Not specified' }}
                                    </span>
                                </div>
                                <div class="px-3.5 py-2.5">
                                    <span class="block text-[11px] font-semibold text-text-secondary">File Reference</span>
                                    <span class="mt-1 block truncate font-mono font-medium text-text-primary" title="{{ $incident->footage_reference ?? '-' }}">
                                        {{ $incident->footage_reference ?? 'Not specified' }}
                                    </span>
                                </div>
                                <div class="px-3.5 py-2.5">
                                    <span class="block text-[11px] font-semibold text-text-secondary">Time Range</span>
                                    <span class="mt-1 block truncate tabular-nums text-text-primary" title="{{ $incident->footage_time_range ?? '-' }}">
                                        {{ $incident->footage_time_range ?? 'Not specified' }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        @if (count($incident->normalizedEvidencePhotos()) > 0)
                            <div class="border-t border-border pt-4">
                                <div class="flex items-center justify-between pb-2">
                                    <p class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">
                                        Additional Evidence Photos ({{ count($incident->normalizedEvidencePhotos()) }})
                                    </p>
                                    @can('incidents.update')
                                        <button type="button" @click="showFootageModal = true" class="cursor-pointer text-xs font-semibold text-accent-text hover:underline">
                                            Manage Photos
                                        </button>
                                    @endcan
                                </div>
                                <x-evidence-photo-uploader
                                    :existing="$incident->normalizedEvidencePhotos()"
                                    :readonly="true"
                                />
                            </div>
                        @endif
                    </div>
                </section>

                {{-- 2. Evidence Library & Chronology Timeline --}}
                @include('incidents.partials.evidence-chronology-workspace', ['incident' => $incident])

                {{-- 3. Incident Escalation & Stakeholder Resolution --}}
                <section aria-label="Incident Escalation and Stakeholder Resolution" class="border-y border-border bg-surface">
                    <div class="border-b border-border px-5 pt-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <h2 class="text-sm font-bold tracking-tight text-text-primary">Incident Escalation &amp; Stakeholder Resolution</h2>
                                <p class="mt-0.5 text-xs text-text-secondary">Multi-department operational dispatch, communication tracking, and resolution timeline.</p>
                            </div>
                            @can('incidents.update')
                                <button type="button" @click="showAddModal = true" class="shrink-0 cursor-pointer rounded-md bg-accent-solid px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                                    + Add Stakeholder
                                </button>
                            @endcan
                        </div>

                        {{-- Stakeholder Underline Tabs --}}
                        <div class="mt-4 flex flex-wrap items-center gap-5" role="group" aria-label="Filter stakeholders by status">
                            <button type="button" @click="activeTab = 'all'"
                                :class="activeTab === 'all' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                                class="-mb-px cursor-pointer border-b-2 pb-2.5 text-xs font-semibold transition-colors">
                                All (<span class="font-mono tabular-nums">{{ $incident->stakeholders->count() }}</span>)
                            </button>
                            <button type="button" @click="activeTab = 'pending'"
                                :class="activeTab === 'pending' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                                class="-mb-px cursor-pointer border-b-2 pb-2.5 text-xs font-semibold transition-colors">
                                Pending Contact (<span class="font-mono tabular-nums">{{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::NOT_CONTACTED, \App\Enums\StakeholderStatus::CONTACTED])->count() }}</span>)
                            </button>
                            <button type="button" @click="activeTab = 'active'"
                                :class="activeTab === 'active' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                                class="-mb-px cursor-pointer border-b-2 pb-2.5 text-xs font-semibold transition-colors">
                                In Triage / Active (<span class="font-mono tabular-nums">{{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::ACKNOWLEDGED, \App\Enums\StakeholderStatus::IN_PROGRESS, \App\Enums\StakeholderStatus::MONITORING])->count() }}</span>)
                            </button>
                            <button type="button" @click="activeTab = 'resolved'"
                                :class="activeTab === 'resolved' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                                class="-mb-px cursor-pointer border-b-2 pb-2.5 text-xs font-semibold transition-colors">
                                Resolved / Closed (<span class="font-mono tabular-nums">{{ $incident->stakeholders->whereIn('status', [\App\Enums\StakeholderStatus::RESOLVED, \App\Enums\StakeholderStatus::NOT_REQUIRED])->count() }}</span>)
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="border-b border-border bg-surface-muted/40 text-[11px] font-semibold tracking-wider text-text-secondary uppercase">
                                <tr>
                                    <th scope="col" class="py-2.5 pr-3 pl-5">Department</th>
                                    <th scope="col" class="px-3 py-2.5">Status</th>
                                    <th scope="col" class="px-3 py-2.5">PIC &amp; Contact</th>
                                    <th scope="col" class="px-3 py-2.5">Action / Summary</th>
                                    <th scope="col" class="px-3 py-2.5">Timeline</th>
                                    <th scope="col" class="py-2.5 pr-5 pl-3 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border text-text-primary">
                                @forelse ($incident->stakeholders as $stk)
                                    @php $cat = $stk->status->category(); @endphp
                                    <tr x-show="activeTab === 'all' || activeTab === '{{ $cat }}'" class="transition-colors hover:bg-surface-muted/50">
                                        <td class="py-3 pr-3 pl-5 align-top">
                                            <div class="font-semibold text-text-primary">{{ $stk->department }}</div>
                                            <p class="mt-0.5 text-[11px] text-text-secondary">{{ $stk->department_description ?? 'Enterprise Stakeholder' }}</p>
                                            @if ($stk->attachment_url)
                                                <a href="{{ $stk->attachment_url }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block font-mono text-[11px] text-accent-text hover:underline">
                                                    Attachment Ref
                                                </a>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top whitespace-nowrap">
                                            <span class="inline-flex rounded px-2 py-0.5 text-[11px] font-semibold uppercase {{ $stk->status->badgeClass() }}">
                                                {{ $stk->status->label() }}
                                            </span>
                                            @if ($stk->updater)
                                                <p class="mt-1 text-[11px] text-text-secondary">by {{ $stk->updater->name }}</p>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top">
                                            @if ($stk->pic_name)
                                                <div class="font-medium text-text-primary">{{ $stk->pic_name }}</div>
                                                <p class="font-mono text-[11px] text-text-secondary">{{ $stk->pic_contact ?? '-' }}</p>
                                            @else
                                                <span class="text-[11px] text-text-secondary">Not Assigned</span>
                                            @endif
                                        </td>
                                        <td class="max-w-xs px-3 py-3 align-top">
                                            @if ($stk->action_summary)
                                                <p class="font-medium text-text-primary">{{ $stk->action_summary }}</p>
                                            @endif
                                            @if ($stk->resolution_notes)
                                                <p class="mt-1 text-[11px] text-emerald-700 dark:text-emerald-400">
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
                                                <span class="text-[11px] text-text-secondary">No action recorded</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 align-top text-[11px] whitespace-nowrap tabular-nums text-text-secondary">
                                            @if ($stk->escalated_at)
                                                <div>Escalated: <span class="font-medium text-text-primary">{{ $stk->escalated_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if ($stk->acknowledged_at)
                                                <div>Ack: <span class="font-medium text-text-primary">{{ $stk->acknowledged_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if ($stk->resolved_at)
                                                <div class="text-emerald-700 dark:text-emerald-400">Resolved: <span class="font-medium">{{ $stk->resolved_at->format('d M H:i') }}</span></div>
                                            @endif
                                            @if (! $stk->escalated_at && ! $stk->acknowledged_at && ! $stk->resolved_at)
                                                <span>-</span>
                                            @endif
                                        </td>
                                        <td class="py-3 pr-5 pl-3 align-top text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-3">
                                                @can('incidents.update')
                                                    <button type="button" @click="editStakeholder = {{ Js::from($stk) }}" class="cursor-pointer text-xs font-semibold text-accent-text hover:underline">
                                                        Update
                                                    </button>
                                                @endcan
                                                @if ($stk->updates->count() > 0)
                                                    <button type="button" @click="historyStakeholder = {{ Js::from($stk) }}" class="cursor-pointer text-xs font-semibold text-text-secondary hover:text-text-primary hover:underline">
                                                        History ({{ $stk->updates->count() }})
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-8 text-center text-xs text-text-secondary">
                                            No stakeholder escalations recorded.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                {{-- 4. Incident Activity & Audit History --}}
                <section aria-label="Incident Activity and Audit History" class="border-y border-border bg-surface">
                    <div class="flex items-center justify-between border-b border-border bg-surface-muted/40 px-5 py-3">
                        <h2 class="text-xs font-bold tracking-wider text-text-primary uppercase">Incident Activity &amp; Audit History</h2>
                        <span class="font-mono text-[11px] font-semibold tabular-nums text-text-secondary">{{ $incident->events->count() }} event(s)</span>
                    </div>

                    <div class="divide-y divide-border">
                        @forelse ($incident->events as $event)
                            <div class="grid gap-1.5 px-5 py-3 text-xs sm:grid-cols-[135px_1fr]">
                                <div class="font-mono text-[11px] tabular-nums text-text-secondary">
                                    {{ $event->created_at->format('d M Y H:i:s') }}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                                        <span class="text-[11px] font-bold tracking-wide text-text-primary uppercase">{{ str_replace('_', ' ', $event->event_type) }}</span>
                                        <span class="text-[11px] text-text-secondary">{{ $event->actor?->name ?? 'System' }}</span>
                                    </div>
                                    <p class="mt-0.5 leading-5 text-text-primary">{{ $event->notes }}</p>
                                    @if (! empty($event->metadata['evidence_photos']) && is_array($event->metadata['evidence_photos']))
                                        <div class="mt-2">
                                            <x-evidence-photo-uploader
                                                :existing="$event->metadata['evidence_photos']"
                                                :readonly="true"
                                                :compact="true"
                                            />
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="px-5 py-6 text-xs text-text-secondary">No activity recorded yet.</p>
                        @endforelse
                    </div>
                </section>
            </div>

            {{-- Right Control Rail (Sticky Flat Hairline) --}}
            @php
                $totalChronologyCount = $incident->chronologies->count();
                $pdfChronologyCount = $incident->chronologies->where('include_in_pdf', true)->count();
                $totalStakeholderCount = $incident->stakeholders->count();
                $activeStakeholderCount = $incident->stakeholders
                    ->filter(fn ($s): bool => $s->status !== \App\Enums\StakeholderStatus::NOT_CONTACTED)
                    ->count();
            @endphp
            <aside aria-label="Incident Control Rail" class="lg:sticky lg:top-20 lg:self-start">
                <div class="divide-y divide-border border-y border-border bg-surface">
                    {{-- Header --}}
                    <div class="flex items-center justify-between gap-2 bg-surface-muted/40 px-4 py-3">
                        <h2 class="text-xs font-bold tracking-wider text-text-primary uppercase">Incident Control</h2>
                        <span class="font-mono text-[11px] font-semibold tabular-nums text-text-secondary">{{ $incident->incident_number }}</span>
                    </div>

                    {{-- Status & Readiness Strip --}}
                    <div class="space-y-3.5 p-4 text-xs">
                        <div>
                            <span class="inline-flex rounded border px-2.5 py-1 text-xs font-bold uppercase {{ $incident->status->value === 'open' ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200' : ($incident->status->value === 'investigating' ? 'border-blue-300 bg-blue-50 text-blue-900 dark:border-blue-800 dark:bg-blue-950/40 dark:text-blue-200' : ($incident->status->value === 'monitoring' ? 'border-purple-300 bg-purple-50 text-purple-900 dark:border-purple-800 dark:bg-purple-950/40 dark:text-purple-200' : ($incident->status->value === 'resolved' ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200' : 'border-border bg-surface-muted text-text-primary'))) }}">
                                {{ $incident->status->label() }}
                            </span>
                        </div>

                        <dl class="grid grid-cols-2 divide-x divide-border border-y border-border bg-surface-muted/30">
                            <div class="px-3 py-2">
                                <dt class="text-[11px] font-medium text-text-secondary">Kronologi PDF</dt>
                                <dd class="mt-0.5 font-mono text-xs font-bold tabular-nums text-text-primary">
                                    {{ $pdfChronologyCount }} / {{ $totalChronologyCount }}
                                </dd>
                            </div>
                            <div class="px-3 py-2">
                                <dt class="text-[11px] font-medium text-text-secondary">Stakeholder Aktif</dt>
                                <dd class="mt-0.5 font-mono text-xs font-bold tabular-nums text-text-primary">
                                    {{ $activeStakeholderCount }} / {{ $totalStakeholderCount }}
                                </dd>
                            </div>
                        </dl>

                        @if ($incident->hasPendingStakeholders() && $incident->status->value !== 'closed')
                            <div class="border-l-2 border-amber-600 bg-amber-50/70 px-3 py-2 text-[11px] leading-4 text-amber-950 dark:border-amber-400 dark:bg-amber-950/30 dark:text-amber-200">
                                Outstanding stakeholder follow-ups exist. Resolving individual stakeholders does not automatically close this incident.
                            </div>
                        @endif
                    </div>

                    {{-- Supervisor Verification --}}
                    <div class="space-y-2.5 p-4 text-xs">
                        <p class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">Supervisor Verification</p>
                        @if ($incident->supervisor_verified_at)
                            <div class="border-l-2 border-emerald-600 bg-emerald-50/70 px-3 py-2 text-emerald-900 dark:border-emerald-400 dark:bg-emerald-950/30 dark:text-emerald-200">
                                <div class="font-semibold">Verified by {{ $incident->supervisorVerifier?->name ?? 'Supervisor' }}</div>
                                <div class="mt-0.5 font-mono text-[11px] tabular-nums">{{ $incident->supervisor_verified_at->format('d M Y H:i') }}</div>
                            </div>
                        @else
                            <div class="space-y-2.5">
                                <div class="flex items-start gap-2">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-amber-500" aria-hidden="true"></span>
                                    <div>
                                        <span class="font-semibold text-text-primary">Unverified</span>
                                        <span class="block text-[11px] text-text-secondary">Pending review (non-blocking)</span>
                                    </div>
                                </div>
                                @if (auth()->user()->hasRole(['Supervisor', 'SRV Engineer', 'Admin', 'Administrator']))
                                    <form method="POST" action="{{ route('incidents.verify', $incident) }}">
                                        @csrf
                                        <button type="submit" class="w-full cursor-pointer rounded-md border border-emerald-600/40 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-900 transition-colors hover:bg-emerald-100 focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none dark:border-emerald-500/40 dark:bg-emerald-950/40 dark:text-emerald-200 dark:hover:bg-emerald-950/70">
                                            Verify Follow-ups
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Status Transition Form --}}
                    @can('incidents.update')
                        @php $allowed = $incident->status->manualTransitions(); @endphp
                        @if (count($allowed) > 0)
                            <form method="POST" action="{{ route('incidents.update-status', $incident) }}" class="space-y-3 p-4 text-xs">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <label for="incident-status-select" class="block text-[11px] font-bold tracking-wider text-text-secondary uppercase">Update Incident Lifecycle</label>
                                    <select id="incident-status-select" name="status" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                                        @foreach ($allowed as $target)
                                            <option value="{{ $target->value }}">Mark as {{ $target->label() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="incident-status-notes" class="block text-[11px] font-semibold text-text-secondary">Resolution / Update Notes</label>
                                    <textarea id="incident-status-notes" name="notes" rows="3" placeholder="Ringkasan tindak lanjut atau resolusi (wajib untuk Closed)…" class="mt-1 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">{{ old('notes') }}</textarea>
                                </div>
                                <button type="submit" class="w-full cursor-pointer rounded-md bg-accent-solid py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none">
                                    Update Overall Status
                                </button>
                            </form>
                        @endif
                    @endcan

                    {{-- Conditional Read-Only Linked CM Ticket / Work Order (only when already linked) --}}
                    @if ($incident->technicianTicket)
                        <div class="space-y-1.5 p-4 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">Linked CM Ticket</span>
                                <span class="text-[11px] font-semibold text-accent-text">{{ $incident->technicianTicket->status->label() }}</span>
                            </div>
                            <a href="{{ route('technician-tickets.show', $incident->technicianTicket) }}" class="block font-mono text-sm font-bold text-accent-text hover:underline">
                                {{ $incident->technicianTicket->ticket_number }}
                            </a>
                            <p class="font-medium text-text-primary">{{ $incident->technicianTicket->title }}</p>
                            <p class="text-[11px] text-text-secondary">
                                Assigned: <strong class="text-text-primary">{{ $incident->technicianTicket->assignee?->name ?? 'CM Queue (Unassigned)' }}</strong>
                            </p>
                        </div>
                    @elseif ($incident->workOrder)
                        <div class="space-y-1.5 p-4 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">Linked Work Order</span>
                                <span class="text-[11px] font-semibold text-purple-700 dark:text-purple-400">{{ $incident->workOrder->status->label() }}</span>
                            </div>
                            <div class="font-mono text-sm font-bold text-purple-700 dark:text-purple-400">{{ $incident->workOrder->wo_number }}</div>
                            <p class="text-[11px] text-text-secondary">
                                Assigned: <strong class="text-text-primary">{{ $incident->workOrder->assignee?->name ?? 'Unassigned' }}</strong>
                            </p>
                        </div>
                    @endif
                </div>
            </aside>
        </div>

        {{-- MODAL: Forward Incident Report via Email --}}
        <div
            x-show="showEmailModal"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Forward Incident Report via Email"
            @click.self="showEmailModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-xl flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary">Forward Laporan Insiden ke Email</h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary">Kirim ringkasan lengkap + lampiran Full PDF langsung, atau salin untuk Outlook/Gmail.</p>
                    </div>
                    <button type="button" @click="showEmailModal = false" aria-label="Close email modal" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                        Close
                    </button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 text-xs">
                    {{-- Quick Local Forward Actions --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 border-y border-border bg-surface-muted/40 px-3.5 py-2.5">
                        <span class="font-medium text-text-secondary">Forward manual tanpa SMTP:</span>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="copyEmailSummary()" class="cursor-pointer rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted" x-text="copiedEmail ? 'Tersalin!' : 'Copy Subject & Body'"></button>
                            <a :href="emailSummary.mailto_url" class="rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-accent-text hover:bg-surface-muted">
                                Buka di Email Client
                            </a>
                            <a href="{{ route('incidents.chronologies.export-pdf', $incident) }}" class="rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-accent-text hover:bg-surface-muted">
                                Unduh Full PDF
                            </a>
                        </div>
                    </div>

                    {{-- Direct SMTP Send Form --}}
                    <form method="POST" action="{{ route('incidents.chronologies.send-email', $incident) }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="email-to-input" class="block font-semibold text-text-primary">Kepada (To) <span class="text-red-700 dark:text-red-400">*</span></label>
                            <input
                                id="email-to-input"
                                type="text"
                                name="to"
                                required
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="manager@company.com, security.head@company.com…"
                                class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            >
                            <p class="mt-1 text-[11px] text-text-secondary">Pisahkan beberapa alamat email dengan koma atau titik koma.</p>
                        </div>

                        <div>
                            <label for="email-cc-input" class="block font-semibold text-text-primary">CC (Opsional)</label>
                            <input
                                id="email-cc-input"
                                type="text"
                                name="cc"
                                autocomplete="off"
                                spellcheck="false"
                                placeholder="controlroom@company.com…"
                                class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            >
                        </div>

                        <div>
                            <label for="email-intro-notes" class="block font-semibold text-text-primary">Catatan Pengantar (Opsional)</label>
                            <textarea
                                id="email-intro-notes"
                                name="intro_notes"
                                rows="3"
                                placeholder="Yth. Manajemen, berikut laporan lengkap dan kronologi visual insiden…"
                                class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            ></textarea>
                        </div>

                        <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-text-primary">
                            <input type="hidden" name="attach_pdf" value="0">
                            <input type="checkbox" name="attach_pdf" value="1" checked class="rounded border-border text-accent focus:ring-accent">
                            <span>Lampirkan Full Incident &amp; Chronology Report (PDF)</span>
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t border-border pt-4">
                            <button type="button" @click="showEmailModal = false" class="cursor-pointer rounded-md border border-border bg-surface px-3.5 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                                Cancel
                            </button>
                            <button type="submit" class="cursor-pointer rounded-md bg-accent-solid px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                                Kirim Email Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL 1: Edit / Update Stakeholder Modal --}}
        <div
            x-show="editStakeholder !== null"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Update Stakeholder"
            @click.self="editStakeholder = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary" x-text="'Update Stakeholder: ' + (editStakeholder?.department || '')"></h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary" x-text="editStakeholder?.department_description || 'Stakeholder follow-up'"></p>
                    </div>
                    <button type="button" @click="editStakeholder = null" aria-label="Close update stakeholder modal" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                        Close
                    </button>
                </div>

                <form :action="'/incidents/{{ $incident->id }}/stakeholders/' + editStakeholder?.id" method="POST" enctype="multipart/form-data" class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 text-xs">
                    @csrf
                    @method('PATCH')

                    <div class="grid grid-cols-2 gap-3">
                        <div class="col-span-2">
                            <label for="edit-stk-status" class="block font-semibold text-text-primary">Stakeholder Status <span class="text-red-700 dark:text-red-400">*</span></label>
                            <select id="edit-stk-status" name="status" x-model="editStakeholder.status" required class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                                @foreach (\App\Enums\StakeholderStatus::cases() as $stkStatus)
                                    <option value="{{ $stkStatus->value }}">{{ $stkStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-stk-pic" class="block font-semibold text-text-primary">PIC Name</label>
                            <input id="edit-stk-pic" type="text" name="pic_name" x-model="editStakeholder.pic_name" placeholder="Contact person name" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        </div>

                        <div>
                            <label for="edit-stk-contact" class="block font-semibold text-text-primary">PIC Contact</label>
                            <input id="edit-stk-contact" type="text" name="pic_contact" x-model="editStakeholder.pic_contact" placeholder="0812-xxxx or Ch-04" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        </div>
                    </div>

                    <div>
                        <label for="edit-stk-action" class="block font-semibold text-text-primary">Current Action / Update</label>
                        <textarea id="edit-stk-action" name="action_summary" rows="3" x-model="editStakeholder.action_summary" placeholder="Describe actions taken, coordination result, or on-site findings…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="edit-stk-resolution" class="block font-semibold text-text-primary">Resolution Notes (if Resolved)</label>
                        <textarea id="edit-stk-resolution" name="resolution_notes" rows="2" x-model="editStakeholder.resolution_notes" placeholder="Final resolution remarks, confirmation from department…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"></textarea>
                    </div>

                    <div>
                        <label for="edit-stk-url" class="block font-semibold text-text-primary">Attachment or Reference URL</label>
                        <input id="edit-stk-url" type="url" name="attachment_url" x-model="editStakeholder.attachment_url" placeholder="https://…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="stakeholder_evidence"
                        module="incidents"
                        stage="stakeholder"
                        label="Follow-up Evidence Photos"
                    />

                    <div class="flex items-center justify-end gap-2 border-t border-border pt-3">
                        <button type="button" @click="editStakeholder = null" class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                            Cancel
                        </button>
                        <button type="submit" class="cursor-pointer rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                            Save Stakeholder Update
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL 2: Add Custom Stakeholder Modal --}}
        <div
            x-show="showAddModal"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Add Stakeholder"
            @click.self="showAddModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary">Add External or Department Stakeholder</h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary">Escalate this incident to additional departments, contractors, or external authorities.</p>
                    </div>
                    <button type="button" @click="showAddModal = false" aria-label="Close add stakeholder modal" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                        Close
                    </button>
                </div>

                <form action="{{ route('incidents.stakeholders.store', $incident) }}" method="POST" enctype="multipart/form-data" class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 text-xs">
                    @csrf
                    <div>
                        <label for="add-stk-dept" class="block font-semibold text-text-primary">Department / Organization Name <span class="text-red-700 dark:text-red-400">*</span></label>
                        <input id="add-stk-dept" type="text" name="department" required placeholder="e.g. Fire Department, CCTV Vendor, Local Security Unit…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <div>
                        <label for="add-stk-desc" class="block font-semibold text-text-primary">Description / Responsibility Scope</label>
                        <input id="add-stk-desc" type="text" name="department_description" placeholder="e.g. Emergency response, vendor hardware SLA support…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="add-stk-status" class="block font-semibold text-text-primary">Initial Status</label>
                            <select id="add-stk-status" name="status" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                                @foreach (\App\Enums\StakeholderStatus::cases() as $stkStatus)
                                    <option value="{{ $stkStatus->value }}">{{ $stkStatus->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="add-stk-pic" class="block font-semibold text-text-primary">PIC Name</label>
                            <input id="add-stk-pic" type="text" name="pic_name" placeholder="Contact person" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        </div>
                    </div>

                    <div>
                        <label for="add-stk-contact" class="block font-semibold text-text-primary">PIC Contact Information</label>
                        <input id="add-stk-contact" type="text" name="pic_contact" placeholder="Phone number, email, or radio channel…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <div>
                        <label for="add-stk-summary" class="block font-semibold text-text-primary">Initial Action or Escalation Notes</label>
                        <textarea id="add-stk-summary" name="action_summary" rows="2" placeholder="Reason for escalation or instructions for stakeholder…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"></textarea>
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="add_stakeholder_evidence"
                        module="incidents"
                        stage="stakeholder"
                        label="Escalation Evidence Photos"
                    />

                    <div class="flex items-center justify-end gap-2 border-t border-border pt-3">
                        <button type="button" @click="showAddModal = false" class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                            Cancel
                        </button>
                        <button type="submit" class="cursor-pointer rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                            Add Stakeholder
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL 3: Stakeholder History Audit Modal --}}
        <div
            x-show="historyStakeholder !== null"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Stakeholder Audit History"
            @click.self="historyStakeholder = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[85vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary" x-text="'Audit Trail: ' + (historyStakeholder?.department || '')"></h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary">Full chronology of updates and coordination history.</p>
                    </div>
                    <button type="button" @click="historyStakeholder = null" aria-label="Close audit trail modal" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                        Close
                    </button>
                </div>

                <div class="flex-1 divide-y divide-border overflow-y-auto overscroll-contain">
                    <template x-for="upd in (historyStakeholder?.updates || [])" :key="upd.id">
                        <div class="px-5 py-3.5 text-xs">
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-bold text-text-primary uppercase" x-text="(upd.from_status ? upd.from_status + ' -> ' : '') + (upd.to_status || 'Update')"></span>
                                <span class="font-mono tabular-nums text-text-secondary" x-text="upd.created_at ? new Date(upd.created_at).toLocaleString() : ''"></span>
                            </div>
                            <p class="mt-1.5 text-text-primary" x-text="upd.action_taken || upd.notes || 'Status updated.'"></p>
                            <template x-if="upd.evidence_photos && upd.evidence_photos.length > 0">
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <template x-for="(photo, pIdx) in upd.evidence_photos" :key="photo.id || pIdx">
                                        <a :href="photo.url" target="_blank" rel="noopener noreferrer" class="h-14 w-16 overflow-hidden rounded border border-border bg-surface">
                                            <img :src="photo.url" :alt="photo.caption || 'Evidence'" width="64" height="56" class="h-full w-full object-cover">
                                        </a>
                                    </template>
                                </div>
                            </template>
                            <div class="mt-2 flex items-center justify-between text-[11px] text-text-secondary">
                                <span x-text="'By: ' + (upd.actor?.name || 'System')"></span>
                                <span x-show="upd.pic_name" x-text="'PIC: ' + upd.pic_name + (upd.pic_contact ? ' (' + upd.pic_contact + ')' : '')"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-end border-t border-border px-5 py-3">
                    <button type="button" @click="historyStakeholder = null" class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-primary hover:bg-surface-muted">
                        Close
                    </button>
                </div>
            </div>
        </div>

        {{-- MODAL 4: Edit CCTV Footage Reference Modal --}}
        <div
            x-show="showFootageModal"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-label="Edit CCTV Footage Reference"
            @click.self="showFootageModal = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        >
            <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <div>
                        <h3 class="text-sm font-bold text-text-primary">Edit CCTV Footage Reference</h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary">Update playback availability, repository location, or export reference ID.</p>
                    </div>
                    <button type="button" @click="showFootageModal = false" aria-label="Close footage reference modal" class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                        Close
                    </button>
                </div>

                <form action="{{ route('incidents.footage.update', $incident) }}" method="POST" enctype="multipart/form-data" class="flex-1 space-y-4 overflow-y-auto overscroll-contain p-5 text-xs">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label for="footage-availability-select" class="block font-semibold text-text-primary">Footage Availability</label>
                        <select id="footage-availability-select" name="footage_availability" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                            @foreach (\App\Enums\FootageAvailability::cases() as $fa)
                                <option value="{{ $fa->value }}" @selected($incident->footage_availability === $fa)>
                                    {{ $fa->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="footage-storage-input" class="block font-semibold text-text-primary">Footage Storage Location</label>
                        <input id="footage-storage-input" type="text" name="footage_storage_location" value="{{ $incident->footage_storage_location }}" placeholder="e.g. NVR-01 Local HDD, NAS-STORAGE-02…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <div>
                        <label for="footage-reference-input" class="block font-semibold text-text-primary">Footage Reference / File Location</label>
                        <input id="footage-reference-input" type="text" name="footage_reference" value="{{ $incident->footage_reference }}" placeholder="e.g. CAM-04_20261028_1000.mp4, EXP-2026-0042…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <div>
                        <label for="footage-time-range-input" class="block font-semibold text-text-primary">Footage Time Range</label>
                        <input id="footage-time-range-input" type="text" name="footage_time_range" value="{{ $incident->footage_time_range }}" placeholder="e.g. 2026-10-28 03:45 - 04:30…" class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                    </div>

                    <x-evidence-photo-uploader
                        name-prefix="footage_evidence"
                        module="incidents"
                        stage="footage"
                        :existing="$incident->normalizedEvidencePhotos()"
                        label="Additional Evidence Photos (Add, Replace, Remove, or Caption)"
                    />

                    <div class="flex items-center justify-end gap-2 border-t border-border pt-3">
                        <button type="button" @click="showFootageModal = false" class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary">
                            Cancel
                        </button>
                        <button type="submit" class="cursor-pointer rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover">
                            Update Footage Info
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
