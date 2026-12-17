<x-layouts.app title="Handover {{ $handover->handover_number }}" :breadcrumbs="['Shift Handover' => route('handovers.index'), $handover->handover_number => null]">
    <x-page-header
        title="Shift Handover: {{ $handover->handover_number }}"
        description="Formal dual-custody shift transfer record and frozen operational incident snapshot."
    >
        <x-slot:actions>
            <div class="flex items-center gap-2">
                @php
                    $statusStyles = [
                        'draft' => 'bg-slate-100 text-slate-800 border-slate-300',
                        'submitted' => 'bg-amber-50 text-amber-800 border-amber-300',
                        'accepted' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
                        'rejected' => 'bg-red-50 text-red-800 border-red-300',
                    ];
                @endphp
                <span class="rounded-full border px-3 py-1 text-xs font-semibold uppercase tracking-wider {{ $statusStyles[$handover->status->value] ?? 'bg-slate-100' }}">
                    {{ $handover->status->label() }}
                </span>
                <a href="{{ route('handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    Back to List
                </a>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Main Details Left Column --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Shift & Custody Card --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-4 pb-2 border-b border-slate-100">Handover Metadata</h3>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <p class="text-[11px] font-medium text-slate-400">Shift Date</p>
                        <p class="text-xs font-semibold text-slate-800 mt-0.5">{{ $handover->shift_date->format('l, d F Y') }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-400">From Shift (Outgoing)</p>
                        <p class="text-xs font-semibold text-slate-800 mt-0.5">{{ $handover->fromShift?->name }} ({{ substr($handover->fromShift?->start_time, 0, 5) }} - {{ substr($handover->fromShift?->end_time, 0, 5) }})</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-400">To Shift (Incoming)</p>
                        <p class="text-xs font-semibold text-slate-800 mt-0.5">{{ $handover->toShift?->name }} ({{ substr($handover->toShift?->start_time, 0, 5) }} - {{ substr($handover->toShift?->end_time, 0, 5) }})</p>
                    </div>
                </div>

                <div class="mt-4 pt-4 border-t border-slate-100 grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="text-[11px] font-medium text-slate-400">Outgoing Operator</p>
                        <p class="text-xs font-semibold text-slate-900 mt-0.5">{{ $handover->outgoingOfficer?->name ?? $handover->outgoingOperator?->name }}</p>
                        <p class="text-[11px] text-slate-600">Team: {{ $handover->outgoingTeam?->name ?? '—' }}</p>
                        <p class="text-[11px] text-slate-500">
                            Submitted: {{ $handover->submitted_at ? $handover->submitted_at->format('d M Y H:i:s') : 'Draft - Not yet submitted' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-400">Incoming Operator</p>
                        <p class="text-xs font-semibold text-slate-900 mt-0.5">{{ $handover->incomingOfficer?->name ?? $handover->incomingOperator?->name ?? 'Pending Acceptance' }}</p>
                        <p class="text-[11px] text-slate-600">Team: {{ $handover->incomingTeam?->name ?? '—' }}</p>
                        <p class="text-[11px] text-slate-500">
                            Accepted: {{ $handover->accepted_at ? $handover->accepted_at->format('d M Y H:i:s') : 'Awaiting counter-signature' }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Operational Checklist Verification --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3 pb-2 border-b border-slate-100">Operational Checklist Status</h3>

                <div class="grid gap-2 sm:grid-cols-2">
                    @php
                        $checklistDef = \App\Models\ShiftHandover::CHECKLIST_ITEMS;
                        $savedChecklist = $handover->checklist ?? [];
                    @endphp
                    @foreach ($checklistDef as $key => $title)
                        @php $isDone = !empty($savedChecklist[$key]); @endphp
                        <div class="flex items-center gap-2.5 rounded-md border p-2.5 text-xs {{ $isDone ? 'border-emerald-200 bg-emerald-50/40 text-emerald-900' : 'border-slate-200 bg-slate-50 text-slate-500' }}">
                            @if ($isDone)
                                <svg class="size-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                <span class="font-medium">{{ $title }}</span>
                            @else
                                <svg class="size-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                <span>{{ $title }} (Not verified)</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Freezed Carried Incidents Snapshot --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Carried Incidents Snapshot</h3>
                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                        {{ $handover->carriedIncidents->count() }} records frozen
                    </span>
                </div>

                <div class="mt-4 overflow-hidden rounded-md border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-3 py-2">Incident #</th>
                                <th class="px-3 py-2">Snapshot Status</th>
                                <th class="px-3 py-2">Snapshot Severity</th>
                                <th class="px-3 py-2">Title</th>
                                <th class="px-3 py-2 text-right">Current Live Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse ($handover->carriedIncidents as $snap)
                                <tr class="hover:bg-slate-50/50">
                                    <td class="px-3 py-2.5 font-mono font-semibold text-slate-900">
                                        @if ($snap->incident)
                                            <a href="{{ route('incidents.show', $snap->incident) }}" class="text-primary hover:underline" target="_blank">
                                                {{ $snap->incident->incident_number }}
                                            </a>
                                        @else
                                            #{{ $snap->incident_id }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 capitalize">{{ $snap->status_at_handover }}</td>
                                    <td class="px-3 py-2.5 uppercase font-medium">{{ $snap->severity_at_handover }}</td>
                                    <td class="px-3 py-2.5">{{ $snap->incident?->title ?? '-' }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold">
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] uppercase">
                                            {{ $snap->incident?->status->label() ?? 'Unknown' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-6 text-center text-xs text-slate-400">
                                        No open incidents were carried over during this shift handover.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Unresolved Equipment Readiness Issues & Technician Tickets --}}
            @if (isset($activeReadinessIssues) && count($activeReadinessIssues) > 0)
                <div class="rounded-lg border border-amber-200 bg-amber-50/20 p-5 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                        <div class="flex items-center gap-2">
                            <svg class="size-4 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900">Unresolved Equipment Readiness Issues & Technician Tickets</h3>
                        </div>
                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                            {{ count($activeReadinessIssues) }} pending
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-amber-800">
                        Perangkat berikut belum diverifikasi normal dan tiket teknisi masih dalam penanganan. Operator penerima shift harus memantau status ini.
                    </p>

                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-[11px] font-semibold uppercase tracking-wider text-slate-600 border-b border-amber-200/40">
                                <tr>
                                    <th class="py-2 px-3">Check #</th>
                                    <th class="py-2 px-3">Component</th>
                                    <th class="py-2 px-3">Status</th>
                                    <th class="py-2 px-3">Issue Details</th>
                                    <th class="py-2 px-3">Technician Ticket</th>
                                    <th class="py-2 px-3">WO Status</th>
                                    <th class="py-2 px-3 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-100 text-slate-800">
                                @foreach ($activeReadinessIssues as $issue)
                                    <tr class="hover:bg-amber-50/50">
                                        <td class="py-2.5 px-3 font-mono font-semibold text-slate-900">
                                            <a href="{{ route('readiness-checks.show', $issue->check) }}" class="text-primary hover:underline">
                                                {{ $issue->check?->check_number }}
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-3 font-medium">{{ $issue->item_key->label() }}</td>
                                        <td class="py-2.5 px-3">
                                            <span class="rounded px-1.5 py-0.5 text-[10px] font-semibold {{ $issue->status->value === 'problem' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                                {{ $issue->status->label() }}
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 max-w-xs truncate" title="{{ $issue->issue_details }}">{{ $issue->issue_details }}</td>
                                        <td class="py-2.5 px-3 font-mono font-bold text-primary">
                                            @if ($issue->workOrder)
                                                @can('work-orders.view')
                                                    <a href="{{ route('work-orders.show', $issue->workOrder) }}" class="hover:underline" title="View Work Order">
                                                        {{ $issue->workOrder->wo_number }}
                                                    </a>
                                                @else
                                                    {{ $issue->workOrder->wo_number }}
                                                @endcan
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3">
                                            @if ($issue->workOrder)
                                                <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-700 uppercase">
                                                    {{ $issue->workOrder->status->label() }}
                                                </span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-3 text-right">
                                            <a href="{{ route('readiness-checks.show', $issue->check) }}" class="font-medium text-primary hover:underline">
                                                Detail &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Notes / Remarks --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Outgoing Operator Notes</h4>
                    <div class="rounded-md bg-slate-50 p-3 text-xs text-slate-800 whitespace-pre-line border border-slate-100">
                        {{ $handover->outgoing_notes ?: 'No notes provided by outgoing operator.' }}
                    </div>
                </div>

                @if ($handover->incoming_notes)
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Incoming Operator Acceptance Notes</h4>
                        <div class="rounded-md bg-emerald-50/50 p-3 text-xs text-emerald-900 whitespace-pre-line border border-emerald-100">
                            {{ $handover->incoming_notes }}
                        </div>
                    </div>
                @endif

                @if ($handover->rejection_reason)
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-red-600 mb-1">Rejection Remarks</h4>
                        <div class="rounded-md bg-red-50 p-3 text-xs text-red-900 whitespace-pre-line border border-red-200">
                            {{ $handover->rejection_reason }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Action & Segregation of Duties Panel Right Column --}}
        <div class="space-y-6">
            {{-- Workflow Status Card --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900 pb-3 border-b border-slate-100">Dual-Custody Protocol</h3>

                @if ($handover->status === \App\Enums\ShiftHandoverStatus::DRAFT)
                    <div class="mt-4 space-y-4">
                        <div class="rounded-md bg-amber-50 p-3 text-xs text-amber-800 border border-amber-200">
                            <p class="font-semibold">Draft Status</p>
                            <p class="mt-1">Review checklist and notes. Once submitted, currently open incidents will be frozen into this handover record.</p>
                        </div>

                        @can('shift-handovers.submit')
                            <form method="POST" action="{{ route('handovers.submit', $handover) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors"
                                    onclick="return confirm('Confirm submit shift handover? All open incidents will be snapshotted.')"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                    Submit Handover
                                </button>
                            </form>
                        @endcan
                    </div>
                @elseif ($handover->status === \App\Enums\ShiftHandoverStatus::SUBMITTED)
                    @php
                        $myShiftOfficer = \App\Models\ShiftOfficer::where('user_id', auth()->id())->where('is_active', true)->first();
                        $resolvedOutgoingTeamId = $handover->outgoing_team_id
                            ?? \App\Models\ShiftOfficer::where('user_id', $handover->outgoing_operator_id)->value('shift_team_id');
                        $isSameOutgoingTeam = $myShiftOfficer && $resolvedOutgoingTeamId && (int) $myShiftOfficer->shift_team_id === (int) $resolvedOutgoingTeamId;
                        $isWrongTargetTeam = $myShiftOfficer && $handover->incoming_team_id && (int) $myShiftOfficer->shift_team_id !== (int) $handover->incoming_team_id;
                    @endphp
                    <div class="mt-4 space-y-4">
                        <div class="rounded-md bg-blue-50 p-3 text-xs text-blue-800 border border-blue-200">
                            <p class="font-semibold">Awaiting Incoming Acceptance</p>
                            <p class="mt-1">Handover has been submitted by outgoing operator. Counter-signature by incoming operator is required.</p>
                        </div>

                        @if (auth()->id() === $handover->outgoing_operator_id || $isSameOutgoingTeam)
                            <div class="rounded-md bg-slate-100 p-3 text-xs text-slate-600 border border-slate-200">
                                <span class="font-semibold text-slate-800">Segregation of Duties Enforced:</span>
                                <p class="mt-1">Tim yang membuat laporan handover ({{ $handover->outgoingTeam?->name ?? 'Outgoing Team' }}) tidak dapat menerima handover sendiri. Petugas dari tim penerima harus login untuk menerima handover ini.</p>
                            </div>
                        @elseif ($isWrongTargetTeam)
                            <div class="rounded-md bg-amber-50 p-3 text-xs text-amber-800 border border-amber-200">
                                <span class="font-semibold text-amber-900">Target Team Restricted:</span>
                                <p class="mt-1">Handover ini ditujukan kepada {{ $handover->incomingTeam?->name }}. Akun Anda berada pada {{ $myShiftOfficer?->team?->name }} sehingga tidak dapat menerima handover ini.</p>
                            </div>
                        @else
                            @can('shift-handovers.accept')
                                {{-- Accept Form --}}
                                <form method="POST" action="{{ route('handovers.accept', $handover) }}" class="space-y-3 pt-2 border-t border-slate-100">
                                    @csrf
                                    <div>
                                        <label for="notes" class="block text-xs font-medium text-slate-700 mb-1">Incoming Verification Remarks</label>
                                        <textarea
                                            id="notes"
                                            name="notes"
                                            rows="3"
                                            placeholder="Confirm control room status, camera feeds, and shift transfer..."
                                            class="w-full rounded-md border border-slate-300 p-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                        ></textarea>
                                    </div>
                                    <button
                                        type="submit"
                                        class="w-full flex items-center justify-center gap-2 rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 transition-colors"
                                        onclick="return confirm('Accept this shift handover and take over operational responsibility?')"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                        Accept & Verify Handover
                                    </button>
                                </form>

                                {{-- Reject Form --}}
                                <form method="POST" action="{{ route('handovers.reject', $handover) }}" class="space-y-3 pt-3 border-t border-slate-100">
                                    @csrf
                                    <div>
                                        <label for="reason" class="block text-xs font-medium text-red-700 mb-1">Rejection Reason (Required)</label>
                                        <textarea
                                            id="reason"
                                            name="reason"
                                            rows="2"
                                            placeholder="Explain discrepancies or why handover cannot be accepted..."
                                            class="w-full rounded-md border border-red-300 p-2 text-xs text-slate-900 focus:border-red-500 focus:outline-none"
                                            required
                                        ></textarea>
                                    </div>
                                    <button
                                        type="submit"
                                        class="w-full flex items-center justify-center gap-2 rounded-md bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-red-700 transition-colors"
                                        onclick="return confirm('Reject this shift handover? Outgoing operator will be notified.')"
                                    >
                                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                        Reject Handover
                                    </button>
                                </form>
                            @endcan
                        @endif
                    </div>
                @elseif ($handover->status === \App\Enums\ShiftHandoverStatus::ACCEPTED)
                    <div class="mt-4 rounded-md bg-emerald-50 p-3 text-xs text-emerald-800 border border-emerald-200">
                        <div class="flex items-center gap-2 font-semibold">
                            <svg class="size-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            Handover Verified & Closed
                        </div>
                        <p class="mt-1">Dual-custody verification is complete. Operational responsibility successfully transitioned to incoming shift.</p>
                    </div>
                @elseif ($handover->status === \App\Enums\ShiftHandoverStatus::REJECTED)
                    <div class="mt-4 rounded-md bg-red-50 p-3 text-xs text-red-800 border border-red-200">
                        <div class="flex items-center gap-2 font-semibold">
                            <svg class="size-4 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            Handover Rejected
                        </div>
                        <p class="mt-1">Discrepancies must be resolved before handover can proceed.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
