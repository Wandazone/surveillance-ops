<x-layouts.app title="Prepare Shift Handover" :breadcrumbs="['Shift Handover' => route('handovers.index'), 'Prepare Handover' => null]">
    <x-page-header
        title="Prepare Shift Handover"
        description="Initiate two-party shift transfer. Ensure control room checklist and active open incidents are verified before submitting."
    />

    <form method="POST" action="{{ route('handovers.store') }}" class="space-y-6">
        @csrf

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Main Form Left Column --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Shift Context Card --}}
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-900 mb-4 pb-2 border-b border-slate-100">1. Shift Information</h3>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="shift_date" class="block text-xs font-medium text-slate-700 mb-1">Shift Date <span class="text-red-500">*</span></label>
                            <input
                                type="date"
                                id="shift_date"
                                name="shift_date"
                                value="{{ old('shift_date', now()->format('Y-m-d')) }}"
                                class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                required
                            />
                            @error('shift_date')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="from_shift_id" class="block text-xs font-medium text-slate-700 mb-1">From Shift (Outgoing) <span class="text-red-500">*</span></label>
                            <select
                                id="from_shift_id"
                                name="from_shift_id"
                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                required
                            >
                                <option value="">Select current shift</option>
                                @foreach ($shifts as $sh)
                                    <option value="{{ $sh->id }}" @selected(old('from_shift_id', $currentShift?->id) == $sh->id)>
                                        {{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('from_shift_id')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="to_shift_id" class="block text-xs font-medium text-slate-700 mb-1">To Shift (Incoming) <span class="text-red-500">*</span></label>
                            <select
                                id="to_shift_id"
                                name="to_shift_id"
                                class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                required
                            >
                                <option value="">Select target shift</option>
                                @foreach ($shifts as $sh)
                                    <option value="{{ $sh->id }}" @selected(old('to_shift_id', $followingShift?->id) == $sh->id)>
                                        {{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})
                                    </option>
                                @endforeach
                            </select>
                            @error('to_shift_id')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Officer & team identity, resolved from the officer master and roster --}}
                    <div class="mt-4 grid gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
                        <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Petugas Outgoing (Anda)</p>
                            @if ($myOfficer)
                                <input type="hidden" name="outgoing_officer_id" value="{{ $myOfficer->id }}">
                                <p class="mt-1 text-sm font-semibold text-slate-900">{{ $myOfficer->name }}</p>
                                <p class="text-xs text-slate-600">{{ $myOfficer->team?->name ?? 'Belum terhubung ke team' }}</p>
                                @if ($mySchedule)
                                    <p class="mt-1 text-[11px] text-slate-500">Roster: {{ $mySchedule->scheduled_take_time->format('d M Y H:i') }} – {{ $mySchedule->scheduled_end_time->format('H:i') }}</p>
                                @endif
                            @else
                                <p class="mt-1 text-xs text-amber-700" role="status">Akun Anda belum terhubung ke Master Petugas. Minta Supervisor menautkan akun di menu Shift Teams &amp; Petugas.</p>
                            @endif
                        </div>

                        <div>
                            <label for="incoming_officer_id" class="block text-xs font-medium text-slate-700 mb-1">Handover ke Petugas / Team</label>
                            <select id="incoming_officer_id" name="incoming_officer_id" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none">
                                <option value="">Ditentukan saat petugas penerima menerima handover</option>
                                @foreach ($officers->groupBy(fn ($officer) => $officer->team?->name ?? 'Tanpa Team') as $teamName => $teamOfficers)
                                    @php
                                        $firstInGroup = $teamOfficers->first();
                                        $isOwnTeamGroup = $myOfficer && $myOfficer->shift_team_id && $firstInGroup && (int) $firstInGroup->shift_team_id === (int) $myOfficer->shift_team_id;
                                    @endphp
                                    @continue($isOwnTeamGroup)
                                    <optgroup label="{{ $teamName }}">
                                        @foreach ($teamOfficers as $officer)
                                            @continue($myOfficer && ($officer->id === $myOfficer->id || ($myOfficer->shift_team_id && (int) $officer->shift_team_id === (int) $myOfficer->shift_team_id)))
                                            <option value="{{ $officer->id }}" @selected(old('incoming_officer_id', $nextSchedule?->shift_officer_id) == $officer->id)>
                                                {{ $officer->name }} — {{ $teamName }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @if ($nextSchedule)
                                <p class="mt-1 text-[11px] text-emerald-700">Sesuai roster: {{ $nextSchedule->team?->name }} · {{ $nextSchedule->officer?->name }} ({{ $nextSchedule->scheduled_take_time->format('d M Y H:i') }})</p>
                            @else
                                <p class="mt-1 text-[11px] text-slate-500">Belum ada jadwal berikutnya di Shift Roster.</p>
                            @endif
                            @error('incoming_officer_id')
                                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                {{-- Checklist Card --}}
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-900 mb-2">2. Control Room Operational Checklist</h3>
                    <p class="text-xs text-slate-500 mb-4 pb-2 border-b border-slate-100">Verify facility readiness and operational status before handing over duty.</p>

                    <div class="space-y-3">
                        @foreach ($checklistItems as $key => $label)
                            <label class="flex items-start gap-3 rounded-md border border-slate-200/80 p-3 hover:bg-slate-50/70 transition-colors cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="checklist[{{ $key }}]"
                                    value="1"
                                    @checked(old('checklist.'.$key))
                                    class="mt-0.5 size-4 rounded border-slate-300 text-primary focus:ring-primary"
                                />
                                <div class="text-xs">
                                    <span class="font-medium text-slate-800">{{ $label }}</span>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Physical inspection and operational check completed.</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @error('checklist')
                        <p class="mt-2 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Outgoing Notes --}}
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-sm font-semibold text-slate-900 mb-2">3. Outgoing Operator Briefing Notes</h3>
                    <p class="text-xs text-slate-500 mb-3 pb-2 border-b border-slate-100">Include VIP visits, ongoing system issues, pending vendor visits, or special instructions.</p>

                    <textarea
                        name="outgoing_notes"
                        rows="4"
                        placeholder="Write operational summary, pending escalations, or special instructions for the incoming operator..."
                        class="w-full rounded-md border border-slate-300 p-3 text-xs text-slate-900 focus:border-primary focus:outline-none"
                    >{{ old('outgoing_notes') }}</textarea>
                    @error('outgoing_notes')
                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Sidebar Right Column: Open Incidents Snapshot Preview --}}
            <div class="space-y-6">
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-900">Active Open Incidents</h3>
                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-700 border border-amber-200">
                            {{ $openIncidents->count() }} active
                        </span>
                    </div>

                    <p class="mt-2 text-xs text-slate-500">
                        Upon handover submission, the system will automatically freeze and snapshot all currently active open/investigating/escalated incidents into the handover ledger.
                    </p>

                    <div class="mt-4 space-y-2 max-h-[360px] overflow-y-auto pr-1">
                        @forelse ($openIncidents as $inc)
                            <div class="rounded-md border border-slate-200 p-2.5 text-xs bg-slate-50/50">
                                <div class="flex items-center justify-between font-mono">
                                    <span class="font-semibold text-primary">{{ $inc->incident_number }}</span>
                                    <span class="text-[10px] uppercase font-bold text-slate-600">{{ $inc->severity->value }}</span>
                                </div>
                                <p class="mt-1 font-medium text-slate-800 line-clamp-1">{{ $inc->title }}</p>
                                <div class="mt-1 flex items-center justify-between text-[11px] text-slate-500">
                                    <span>{{ $inc->location?->name ?? 'Control Room' }}</span>
                                    <span class="capitalize">{{ $inc->status->label() }}</span>
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-xs text-slate-400">
                                <svg class="mx-auto size-6 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                                <p class="mt-1 font-medium text-slate-500">Zero open incidents</p>
                                <p class="text-[10px]">Clean control room operational state.</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Unresolved Equipment Readiness Issues --}}
                @if (isset($activeReadinessIssues) && count($activeReadinessIssues) > 0)
                    <div class="rounded-lg border border-amber-200 bg-amber-50/20 p-5 shadow-xs">
                        <div class="flex items-center justify-between pb-3 border-b border-amber-200/60">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-amber-900">Unresolved Equipment Issues</h3>
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800">
                                {{ count($activeReadinessIssues) }} pending
                            </span>
                        </div>
                        <p class="mt-2 text-xs text-amber-800">
                            Pemeriksaan kesiapan perangkat sebelumnya mencatat masalah yang tiket teknisinya belum selesai:
                        </p>
                        <div class="mt-3 space-y-2">
                            @foreach ($activeReadinessIssues as $issue)
                                <div class="rounded-md border border-amber-200 bg-white p-2.5 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-slate-900">{{ $issue->item_key->label() }}</span>
                                        <span class="rounded px-1.5 py-0.2 text-[10px] font-bold {{ $issue->status->value === 'problem' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $issue->status->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-600 line-clamp-2">{{ $issue->issue_details }}</p>
                                    @if ($issue->workOrder)
                                        <div class="mt-1.5 pt-1.5 border-t border-slate-100 flex items-center justify-between text-[10px]">
                                            <span class="font-mono font-bold text-primary">{{ $issue->workOrder->wo_number }}</span>
                                            <span class="text-slate-500 uppercase">{{ $issue->workOrder->status->label() }}</span>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Submission Action --}}
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <button
                        type="submit"
                        class="w-full flex items-center justify-center gap-2 rounded-md bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save Handover Draft
                    </button>
                    <a
                        href="{{ route('handovers.index') }}"
                        class="mt-2 block w-full text-center rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
                    >
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</x-layouts.app>
