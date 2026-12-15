<x-layouts.app title="Edit WO: {{ $workOrder->wo_number }}" :breadcrumbs="[
    'Work Orders' => route('work-orders.index'),
    $workOrder->wo_number => route('work-orders.show', $workOrder),
    'Correct Record' => null,
]">
    <div class="mb-6">
        <x-page-header
            title="Correct Work Order #{{ $workOrder->wo_number }}"
            description="Supervisor/Administrator data correction for work order parameters, technician assignments, repair logs, and spare parts."
        >
            <x-slot:actions>
                <a href="{{ route('work-orders.show', $workOrder) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50">
                    Cancel & Return
                </a>
            </x-slot:actions>
        </x-page-header>
    </div>

    <form method="POST" action="{{ route('work-orders.update', $workOrder) }}" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- Mandatory Correction Governance Notice --}}
        <div class="rounded-xl border border-amber-300 bg-amber-50/70 p-5 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-500 text-white font-bold">
                    !
                </div>
                <div class="flex-1">
                    <h3 class="text-sm font-bold text-amber-900">Work Order Correction Governance</h3>
                    <p class="text-xs text-amber-800/90 mt-0.5">
                        Changes to Work Order parameters, technician repair procedures, or spare parts are strictly audited. Old values are preserved in the audit log.
                    </p>
                    <div class="mt-3">
                        <label class="block text-xs font-bold text-amber-900">
                            Reason for Correction <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            name="correction_reason"
                            value="{{ old('correction_reason') }}"
                            required
                            placeholder="e.g. Corrected scheduled date, updated procedure steps after supervisor review, or adjusted spare parts"
                            class="mt-1 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-hidden"
                        >
                        @error('correction_reason')
                            <span class="text-[11px] text-red-600 font-semibold mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 1: Work Order Scope & Parameters --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">1. Work Order Information</h3>
                    <p class="text-[11px] text-slate-500">Created by {{ $workOrder->creator?->name ?? 'System' }} on {{ $workOrder->created_at->format('Y-m-d H:i') }}</p>
                </div>
                <span class="rounded px-2 py-0.5 text-xs font-bold uppercase {{ $workOrder->type === 'PM' ? 'bg-sky-100 text-sky-800' : 'bg-orange-100 text-orange-800' }}">
                    Type: {{ $workOrder->type }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Work Order Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $workOrder->title) }}" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                    @error('title') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Lifecycle Status <span class="text-red-500">*</span></label>
                    <select name="status" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        @foreach ($statuses as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $workOrder->status->value) === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Priority Level <span class="text-red-500">*</span></label>
                    <select name="priority" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected(old('priority', $workOrder->priority->value) === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Assigned SRV Engineer / Technician</label>
                    <select name="assigned_to" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">-- Unassigned --</option>
                        @foreach ($engineers as $eng)
                            <option value="{{ $eng->id }}" @selected((string) old('assigned_to', $workOrder->assigned_to) === (string) $eng->id)>{{ $eng->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Location Area</label>
                    <select name="location_id" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">-- No Specific Location --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected((string) old('location_id', $workOrder->location_id) === (string) $loc->id)>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Target Asset</label>
                    <select name="asset_id" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">-- No Specific Asset --</option>
                        @foreach ($assets as $asset)
                            <option value="{{ $asset->id }}" @selected((string) old('asset_id', $workOrder->asset_id) === (string) $asset->id)>{{ $asset->asset_tag }} - {{ $asset->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Scheduled Date</label>
                    <input type="date" name="scheduled_date" value="{{ old('scheduled_date', $workOrder->scheduled_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Due Date</label>
                    <input type="date" name="due_date" value="{{ old('due_date', $workOrder->due_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Description & Work Scope <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="3" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('description', $workOrder->description) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Section 2: Technical Repair Log & Diagnosis --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">2. Technical Diagnosis & Repair Log</h3>
                <p class="text-[11px] text-slate-500">Correct inspection findings, procedures executed, and testing results.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Diagnosis Findings</label>
                    <textarea name="diagnosis" rows="2" placeholder="Root cause diagnosis findings..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('diagnosis', $workOrder->diagnosis) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Probable Root Cause</label>
                    <textarea name="root_cause" rows="2" placeholder="Root cause explanation..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('root_cause', $workOrder->root_cause) }}</textarea>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Actions Taken / Repair Procedure</label>
                    <textarea name="action_taken" rows="2" placeholder="Procedural repair steps taken..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('action_taken', $workOrder->action_taken) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Testing Results</label>
                    <input type="text" name="test_results" value="{{ old('test_results', $workOrder->test_results) }}" placeholder="e.g. Ping latency 1ms, video 1080p stable" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Final Condition</label>
                    <input type="text" name="final_condition" value="{{ old('final_condition', $workOrder->final_condition) }}" placeholder="e.g. Fully Operational, Normal" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                </div>
            </div>
        </div>

        {{-- Section 3: Spare Parts & Inventory Synchronization --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            <div class="border-b border-slate-100 pb-3 mb-4">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">3. Spare Parts / Materials Used</h3>
                <p class="text-[11px] text-slate-500">Record materials and spare parts utilized with inventory ledger synchronization.</p>
            </div>

            <div class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Spare Parts Summary Text</label>
                    <input type="text" name="parts_used" value="{{ old('parts_used', $workOrder->parts_used) }}" placeholder="e.g. 1x 12V 2A Power Adapter, 20m Cat6 Cable" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                </div>

                @if ($items->count() > 0)
                    <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4">
                        <h4 class="text-xs font-bold text-slate-800 mb-2">Synchronize Inventory Item (Optional)</h4>
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Item from Catalog</label>
                                <select name="spare_parts_items[0][item_id]" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs bg-white">
                                    <option value="">-- Select Catalog Item --</option>
                                    @foreach ($items as $item)
                                        <option value="{{ $item->id }}">{{ $item->code }} - {{ $item->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Quantity</label>
                                <input type="number" step="1" min="0" name="spare_parts_items[0][quantity]" value="0" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600">Warehouse</label>
                                <select name="spare_parts_items[0][warehouse_id]" class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs bg-white">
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
            <a href="{{ route('work-orders.show', $workOrder) }}" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                Cancel
            </a>
            <button type="submit" class="rounded-lg bg-primary px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-primary-dark transition-colors">
                Save Corrections & Record Audit Trail
            </button>
        </div>
    </form>
</x-layouts.app>

