<x-layouts.app title="Edit Ticket #{{ $technicianTicket->ticket_number }} — SRV Operation" :breadcrumbs="[
    'CM Ticketing' => route('technician-tickets.index'),
    'Ticket #' . $technicianTicket->ticket_number => route('technician-tickets.show', $technicianTicket),
    'Correct Record' => null,
]">
    <div class="mb-6">
        <x-page-header
            title="Correct CM Ticket #{{ $technicianTicket->ticket_number }}"
            description="Supervisor/Administrator data correction for operator inputs, technician repair logs, diagnosis, and spare parts."
        >
            <x-slot:actions>
                <a href="{{ route('technician-tickets.show', $technicianTicket) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-300">
                    Cancel & Return
                </a>
            </x-slot:actions>
        </x-page-header>
    </div>

    <form method="POST" action="{{ route('technician-tickets.update', $technicianTicket) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Mandatory Correction Governance Notice --}}
        <div class="rounded-xl border border-amber-300 bg-amber-50/70 p-5 shadow-xs dark:bg-amber-950/30 dark:border-amber-900/60">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-500 text-white font-bold">
                    !
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-amber-900 dark:text-amber-200">Data Correction Governance & Audit Log</h3>
                    <p class="text-xs text-amber-800/90 dark:text-amber-300/80 mt-0.5">
                        Every correction is permanently audited. Previous values will be recorded along with your user identity, timestamp, and correction reason.
                    </p>
                    <div class="mt-3">
                        <label class="block text-xs font-bold text-amber-900 dark:text-amber-200">
                            Reason for Correction <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="correction_reason"
                            value="{{ old('correction_reason') }}"
                            required
                            placeholder="e.g. Corrected mistyped camera model, updated root cause after supervisor review, or adjusted spare parts quantity"
                            class="mt-1 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-hidden dark:bg-slate-900 dark:border-amber-800 dark:text-white"
                        >
                        @error('correction_reason')
                            <span class="text-[11px] text-red-600 font-semibold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 1: Defect Information (Operator Inputs) --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:bg-slate-900 dark:border-slate-800">
            <div class="border-b border-slate-100 pb-3 mb-4 dark:border-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">1. Defect Information (Operator Inputs)</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Original report submitted by {{ $technicianTicket->reporter?->name ?? 'Operator' }}</p>
                </div>
                <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    Source: {{ $technicianTicket->source_type->label() }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Issue Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $technicianTicket->title) }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                    @error('title') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Defect Category <span class="text-red-500">*</span></label>
                    <select name="category" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        @foreach ($categories as $catKey => $catLabel)
                            <option value="{{ $catKey }}" @selected(old('category', $technicianTicket->category) === $catKey)>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Priority Level <span class="text-red-500">*</span></label>
                    <select name="priority" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected(old('priority', $technicianTicket->priority->value) === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Zone</label>
                    <select name="zone" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        <option value="">-- Select Zone --</option>
                        @foreach ($zones as $zoneOption)
                            <option value="{{ $zoneOption }}" @selected(old('zone', $technicianTicket->zone) === $zoneOption)>{{ $zoneOption }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Subzone</label>
                    <input type="text" name="subzone" value="{{ old('subzone', $technicianTicket->subzone) }}" placeholder="e.g. Gate 1, Block C..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Operational Impact</label>
                    <select name="impact" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        <option value="low" @selected(old('impact', $technicianTicket->impact) === 'low')>Low Impact</option>
                        <option value="medium" @selected(old('impact', $technicianTicket->impact) === 'medium')>Medium Impact</option>
                        <option value="high" @selected(old('impact', $technicianTicket->impact) === 'high')>High Impact</option>
                        <option value="critical" @selected(old('impact', $technicianTicket->impact) === 'critical')>Critical Outage</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <input type="hidden" name="evidence_before_url" value="{{ old('evidence_before_url', $technicianTicket->evidence_before_url) }}">
                    <x-evidence-photo-uploader
                        name-prefix="evidence_before"
                        legacy-input-name="evidence_before_photo"
                        module="tickets"
                        stage="before"
                        :existing="$technicianTicket->normalizedEvidencePhotos('before')"
                        label="Evidence Photos (Before / Initial Defect)"
                        help="Add, replace, remove, or caption initial defect photos (JPG, PNG, WEBP, max 5 MB/image)."
                    />
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Problem Description <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="3" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('description', $technicianTicket->description) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Operational Notes</label>
                    <textarea name="operational_notes" rows="2" placeholder="Temporary workarounds, handover notes..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('operational_notes', $technicianTicket->operational_notes) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Section 2: Technician Repair Log, Diagnosis & Status --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:bg-slate-900 dark:border-slate-800">
            <div class="border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">2. Technical Repair Log & Workflow Status</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Diagnosis, root cause, procedural actions, and technician assignment.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Ticket Status <span class="text-red-500">*</span></label>
                    <select name="status" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $technicianTicket->status->value) === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Assigned Technician</label>
                    <select name="assigned_to" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                        <option value="">-- Unassigned --</option>
                        @foreach ($technicians as $tech)
                            <option value="{{ $tech->id }}" @selected((string) old('assigned_to', $technicianTicket->assigned_to) === (string) $tech->id)>{{ $tech->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Technical Diagnosis Findings</label>
                    <textarea name="diagnosis" rows="2" placeholder="e.g. Power supply voltage drop, loose connector..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('diagnosis', $technicianTicket->diagnosis) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Probable Root Cause</label>
                    <textarea name="root_cause" rows="2" placeholder="e.g. Water ingress into RJ45 connector, power surge..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('root_cause', $technicianTicket->root_cause) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Actions Taken / Repair Procedure</label>
                    <textarea name="action_taken" rows="2" placeholder="e.g. Re-crimped RJ45 plug, replaced 12V 2A adapter, verified live video stream..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">{{ old('action_taken', $technicianTicket->action_taken) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Recommendations for Prevention</label>
                    <input type="text" name="recommendations" value="{{ old('recommendations', $technicianTicket->recommendations) }}" placeholder="e.g. Inspect waterproofing box during monthly PM..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                </div>

                <div class="sm:col-span-2">
                    <input type="hidden" name="evidence_after_url" value="{{ old('evidence_after_url', $technicianTicket->evidence_after_url) }}">
                    <x-evidence-photo-uploader
                        name-prefix="evidence_after"
                        legacy-input-name="evidence_after_photo"
                        module="tickets"
                        stage="after"
                        :existing="$technicianTicket->normalizedEvidencePhotos('after')"
                        label="Evidence Photos (After / Inspection / Repair / Closure)"
                        help="Add, replace, remove, or caption post-repair and inspection evidence photos (JPG, PNG, WEBP, max 5 MB/image)."
                    />
                </div>
            </div>
        </div>

        {{-- Section 3: Spare Parts & Inventory Synchronization --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs dark:bg-slate-900 dark:border-slate-800" x-data="{
            partsText: @js(is_array($technicianTicket->spare_parts_used) ? implode(', ', $technicianTicket->spare_parts_used) : ($technicianTicket->spare_parts_used ?? ''))
        }">
            <div class="border-b border-slate-100 pb-3 mb-4 dark:border-slate-800">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">3. Spare Parts & Inventory Synchronization</h3>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">Record parts utilized. Corrections here will synchronize inventory ledgers and stock balances.</p>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Spare Parts Used Summary (Comma separated)</label>
                    <input
                        type="text"
                        name="spare_parts_used"
                        x-model="partsText"
                        placeholder="e.g. 1x RJ45 Connector, 1x 12V 2A Power Adapter"
                        class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white"
                    >
                </div>

                @if ($items->count() > 0)
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4 dark:bg-slate-800/40 dark:border-slate-700">
                        <h4 class="text-xs font-bold text-slate-800 dark:text-white mb-2">Synchronize Inventory Item (Optional)</h4>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Item from Catalog</label>
                                <select name="spare_parts_items[0][item_id]" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                                    <option value="">-- Select Catalog Item --</option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}">{{ $item->code }} - {{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Quantity</label>
                                <input type="number" step="1" min="0" name="spare_parts_items[0][quantity]" value="0" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400">Warehouse</label>
                                <select name="spare_parts_items[0][warehouse_id]" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs dark:bg-slate-800 dark:border-slate-700 dark:text-white">
                                    @foreach ($warehouses as $wh)
                                        <option value="{{ $wh->id }}">{{ $wh->name }} ({{ $wh->type }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('technician-tickets.show', $technicianTicket) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-300">
                Cancel
            </a>
            <button type="submit" class="rounded-lg bg-primary px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-primary-dark transition-colors">
                Save Corrections & Record Audit Trail
            </button>
        </div>
    </form>
</x-layouts.app>

