<x-layouts.app title="WO: {{ $workOrder->wo_number }}" :breadcrumbs="['Work Orders' => route('work-orders.index'), $workOrder->wo_number => null]">
    <div x-data="{ showDeleteModal: false }">
        <x-page-header
            title="Work Order #{{ $workOrder->wo_number }}: {{ $workOrder->title }}"
            description="Type: {{ $workOrder->type }} • Priority: {{ $workOrder->priority->label() }} • Created {{ $workOrder->created_at->format('Y-m-d H:i') }}"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    @can('work-orders.manage')
                        <a href="{{ route('work-orders.edit', $workOrder) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-amber-600 transition-colors">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit / Correct
                        </a>
                    @endcan

                    @if (! $workOrder->trashed())
                        @can('work-orders.delete')
                            <button type="button" @click="showDeleteModal = true" class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-red-700 transition-colors">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                Delete / Cancel
                            </button>
                        @endcan
                    @endif

                    <a href="#audit-history" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        View History
                    </a>

                    @can('replacement.request')
                        @if ($workOrder->type === 'CM' && $workOrder->asset_id && ! in_array($workOrder->status->value, ['completed', 'closed']))
                            <a href="{{ route('replacements.create', ['work_order_id' => $workOrder->id, 'asset_id' => $workOrder->asset_id]) }}" class="rounded bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-rose-700">
                                Request Replacement
                            </a>
                        @endif
                    @endcan

                    <a href="{{ route('work-orders.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50">
                        Back to Work Orders
                    </a>
                </div>
            </x-slot:actions>
        </x-page-header>

        {{-- Delete Confirmation Modal --}}
        <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" @keydown.escape.window="showDeleteModal = false">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl" @click.outside="showDeleteModal = false">
                <div class="flex items-center gap-3 text-red-600 mb-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Delete / Cancel Work Order</h3>
                </div>
                <p class="text-xs text-slate-600 mb-4">
                    Deleting Work Order <strong>#{{ $workOrder->wo_number }}</strong> will soft-delete this record. Audit logs are preserved and any inventory stock movements will be reversed.
                </p>
                <form method="POST" action="{{ route('work-orders.destroy', $workOrder) }}">
                    @csrf
                    @method('DELETE')
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Deletion / Cancellation <span class="text-red-500">*</span></label>
                        <textarea name="delete_reason" rows="3" required placeholder="State why this work order is being deleted or cancelled..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-red-500 focus:outline-hidden"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showDeleteModal = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-red-700 shadow-xs">
                            Confirm Deletion
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php
        $badgeStyles = [
            'draft' => 'bg-slate-100 text-slate-600',
            'submitted' => 'bg-amber-50 text-amber-700 border-amber-200',
            'assigned' => 'bg-blue-50 text-blue-700 border-blue-200',
            'in_progress' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
            'pending_approval' => 'bg-purple-50 text-purple-700 border-purple-200',
            'completed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'closed' => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    @endphp

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        {{-- Main Execution & Checklists Area --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- WO Scope & Overview --}}
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="rounded px-2 py-0.5 text-xs font-bold uppercase {{ $workOrder->type === 'PM' ? 'bg-sky-100 text-sky-800' : 'bg-orange-100 text-orange-800' }}">
                            {{ $workOrder->type }}
                        </span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Job Scope</h3>
                    </div>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase {{ $badgeStyles[$workOrder->status->value] ?? 'bg-slate-50' }}">
                        {{ $workOrder->status->label() }}
                    </span>
                </div>

                <div class="mt-4">
                    <p class="text-xs text-slate-800 whitespace-pre-line bg-slate-50 rounded p-3 border border-slate-100">{{ $workOrder->description }}</p>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-xs sm:grid-cols-3 border-t border-slate-100 pt-3">
                    <div>
                        <dt class="text-slate-500">Assigned Engineer</dt>
                        <dd class="font-semibold text-slate-900">{{ $workOrder->assignee?->name ?? 'Unassigned' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Scheduled Due Date</dt>
                        <dd class="font-medium text-slate-900">{{ $workOrder->due_date?->format('Y-m-d') ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Work Started At</dt>
                        <dd class="font-medium text-slate-900">{{ $workOrder->started_at?->format('Y-m-d H:i') ?: 'Not started' }}</dd>
                    </div>
                </dl>
            </div>

            {{-- PM Checklist Inspection Form (for PM Work Orders) --}}
            @if ($workOrder->type === 'PM' && $workOrder->checklists->isNotEmpty())
                <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-5 py-3 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">PM Inspection Checklist Tasks</h3>
                        <span class="text-xs text-slate-500">{{ $workOrder->checklists->count() }} Tasks</span>
                    </div>

                    <form method="POST" action="{{ route('work-orders.checklists', $workOrder) }}" class="p-5">
                        @csrf
                        <div class="space-y-4">
                            @foreach ($workOrder->checklists as $index => $item)
                                <div class="rounded border border-slate-200 p-3.5 bg-slate-50/50">
                                    <input type="hidden" name="checklists[{{ $index }}][id]" value="{{ $item->id }}">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-xs text-slate-900">{{ $loop->iteration }}. {{ $item->task_description }}</span>
                                            @if ($item->is_mandatory)
                                                <span class="rounded bg-red-100 text-red-800 px-1.5 py-0.2 text-[10px] font-bold uppercase">Mandatory</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <label class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                                <input type="radio" name="checklists[{{ $index }}][is_passed]" value="1" @checked($item->is_passed === true) class="text-emerald-600"> Pass
                                            </label>
                                            <label class="inline-flex items-center gap-1 text-xs font-semibold text-red-700">
                                                <input type="radio" name="checklists[{{ $index }}][is_passed]" value="0" @checked($item->is_passed === false) class="text-red-600"> Fail (Defect)
                                            </label>
                                        </div>
                                    </div>

                                    <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
                                        @if ($item->requires_measurement)
                                            <div>
                                                <label class="block text-[11px] text-slate-600">Measurement ({{ $item->measurement_unit }})</label>
                                                <input type="text" name="checklists[{{ $index }}][measurement_value]" value="{{ $item->measurement_value }}" placeholder="e.g. 12.4" class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs font-mono">
                                            </div>
                                        @endif
                                        <div class="{{ ! $item->requires_measurement ? 'sm:col-span-2' : '' }}">
                                            <label class="block text-[11px] text-slate-600">Technician Observations / Notes</label>
                                            <input type="text" name="checklists[{{ $index }}][technician_notes]" value="{{ $item->technician_notes }}" placeholder="Notes on wear, dirt, readings..." class="mt-0.5 w-full rounded border border-slate-200 bg-white px-2 py-1 text-xs">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                                <input type="checkbox" name="create_cm_on_defect" value="1" checked class="rounded text-primary">
                                Auto-dispatch Corrective Maintenance (CM) Work Order if defects are found
                            </label>
                            @can('work-orders.execute')
                                <button type="submit" class="rounded bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-700">Save Checklist Results</button>
                            @endcan
                        </div>
                    </form>
                </div>
            @endif

            {{-- CM Technical Diagnosis & Repair Details --}}
            @if ($workOrder->type === 'CM')
                <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
                    <div class="border-b border-slate-200 px-5 py-3">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Technical Diagnosis & Repair Actions</h3>
                    </div>

                    <form method="POST" action="{{ route('work-orders.technical-details', $workOrder) }}" class="p-5 space-y-4">
                        @csrf
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Diagnosis</label>
                                <textarea name="diagnosis" rows="2" placeholder="Root cause diagnosis findings..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">{{ old('diagnosis', $workOrder->diagnosis) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Probable Root Cause</label>
                                <textarea name="root_cause" rows="2" placeholder="Surge, water ingress, overheating, firmware..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">{{ old('root_cause', $workOrder->root_cause) }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700">Actions Taken / Repair Procedure</label>
                                <textarea name="action_taken" rows="3" placeholder="Replaced RJ45 connector, power cycle, refocused lens..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">{{ old('action_taken', $workOrder->action_taken) }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Testing Results</label>
                                <input type="text" name="test_results" value="{{ old('test_results', $workOrder->test_results) }}" placeholder="e.g. Video feed 1080p verified, PTZ responsive" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700">Final Equipment Condition</label>
                                <input type="text" name="final_condition" value="{{ old('final_condition', $workOrder->final_condition) }}" placeholder="e.g. Normal Operational, Degraded" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700">Spare Parts / Materials Used</label>
                                <input type="text" name="parts_used" value="{{ old('parts_used', $workOrder->parts_used) }}" placeholder="e.g. 1x 12V 2A Power Adapter, 20m UTP Cat6" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            </div>
                        </div>

                        <div class="flex items-center justify-between border-t border-slate-100 pt-3">
                            <label class="inline-flex items-center gap-2 text-xs text-amber-800">
                                <input type="checkbox" name="waiting_parts" value="1" @checked($workOrder->waiting_parts_at) class="rounded text-amber-600">
                                Mark as Waiting for Spare Parts
                            </label>
                            @can('work-orders.execute')
                                <div class="flex items-center gap-2">
                                    <button type="submit" name="mark_completed" value="0" class="rounded bg-slate-800 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Simpan Progress</button>
                                    @if (in_array($workOrder->status->value, ['in_progress', 'assigned']))
                                        <button type="submit" name="mark_completed" value="1" class="inline-flex items-center gap-1.5 rounded bg-emerald-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700 shadow-xs">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            Selesaikan & Tutup Pekerjaan (Completed)
                                        </button>
                                    @endif
                                </div>
                            @endcan
                        </div>
                    </form>
                </div>
            @endif

            {{-- Equipment Replacement Requests --}}
            @if ($workOrder->replacements->isNotEmpty())
                <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">Linked Equipment Replacement Requests</h3>
                    <div class="space-y-3">
                        @foreach ($workOrder->replacements as $rpl)
                            <div class="flex items-center justify-between rounded border border-slate-200 p-3 text-xs">
                                <div>
                                    <span class="font-mono font-bold text-primary">#{{ $rpl->replacement_number }}</span>
                                    <span class="ml-2 font-medium text-slate-700">{{ $rpl->requestedItem?->name }} (Qty: {{ $rpl->quantity }})</span>
                                    <div class="text-[11px] text-slate-500 mt-0.5">Reason: {{ $rpl->reason }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-slate-700">{{ $rpl->status->value }}</span>
                                    <a href="{{ route('replacements.show', $rpl) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Work Order Events Timeline --}}
            <div id="audit-history" class="rounded-lg border border-slate-200 bg-white shadow-xs scroll-mt-24">
                <div class="border-b border-slate-200 px-5 py-3 flex items-center justify-between">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Lifecycle Events & Audit Trail</h3>
                    <span class="text-[11px] text-slate-400">{{ $workOrder->events->count() }} event(s) recorded</span>
                </div>
                <div class="p-5">
                    <ul class="space-y-4 text-xs text-slate-600">
                        @foreach ($workOrder->events as $evt)
                            <li class="border-l-2 border-slate-200 pl-3">
                                <div>
                                    <span class="font-semibold text-slate-900 uppercase text-[11px]">{{ str_replace('_', ' ', $evt->event_type) }}</span>
                                    <span class="text-slate-400">by {{ $evt->actor?->name ?? 'System' }} • {{ $evt->created_at->format('Y-m-d H:i:s') }}</span>
                                    <p class="text-slate-700 mt-0.5">{{ $evt->notes }}</p>

                                    @if ($evt->metadata && is_array($evt->metadata))
                                        @if (! empty($evt->metadata['correction_reason']))
                                            <div class="mt-2 rounded-lg bg-amber-50 p-2.5 border border-amber-200 text-xs">
                                                <span class="font-semibold text-amber-800">Alasan Koreksi:</span>
                                                <span class="text-amber-900 ml-1">{{ $evt->metadata['correction_reason'] }}</span>
                                            </div>
                                        @endif

                                        @if (! empty($evt->metadata['diff']) && is_array($evt->metadata['diff']))
                                            <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200">
                                                <table class="w-full text-[11px] text-left">
                                                    <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200">
                                                        <tr>
                                                            <th class="px-2.5 py-1">Field</th>
                                                            <th class="px-2.5 py-1 text-red-700">Before (Sebelum)</th>
                                                            <th class="px-2.5 py-1 text-emerald-700">After (Koreksi)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @foreach ($evt->metadata['diff'] as $field => $change)
                                                            <tr>
                                                                <td class="px-2.5 py-1 font-mono font-medium text-slate-700">{{ str_replace('_', ' ', $field) }}</td>
                                                                <td class="px-2.5 py-1 text-slate-500 bg-red-50/50 line-through">{{ is_array($change['before']) ? json_encode($change['before']) : ($change['before'] ?? '-') }}</td>
                                                                <td class="px-2.5 py-1 text-slate-800 bg-emerald-50/50 font-medium">{{ is_array($change['after']) ? json_encode($change['after']) : ($change['after'] ?? '-') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- Sidebar Context & Status Transitions --}}
        <div class="space-y-4">
            {{-- Target Asset & Location Card --}}
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs text-xs">
                <h4 class="font-bold uppercase tracking-wider text-slate-800 mb-3">Device & Context</h4>
                <dl class="space-y-2">
                    <div>
                        <dt class="text-slate-500">Target Asset</dt>
                        <dd>
                            @if ($workOrder->asset)
                                <a href="{{ route('assets.show', $workOrder->asset) }}" class="font-mono font-bold text-primary hover:underline">
                                    {{ $workOrder->asset->asset_tag }}
                                </a>
                                <div class="text-[11px] text-slate-500">{{ $workOrder->asset->name }} ({{ $workOrder->asset->equipment_type?->label() }})</div>
                            @else
                                <span class="text-slate-400">No specific asset</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Location</dt>
                        <dd class="font-medium text-slate-900">{{ $workOrder->location?->name ?? 'Unassigned' }}</dd>
                    </div>
                    @if ($workOrder->ticket)
                        <div>
                            <dt class="text-slate-500">Linked Technician Ticket</dt>
                            <dd>
                                <a href="{{ route('technician-tickets.show', $workOrder->ticket) }}" class="font-mono font-bold text-primary hover:underline">
                                    {{ $workOrder->ticket->ticket_number }}
                                </a>
                            </dd>
                        </div>
                    @endif
                    @if ($workOrder->incident)
                        <div>
                            <dt class="text-slate-500">Linked Operational Incident</dt>
                            <dd>
                                <a href="{{ route('incidents.show', $workOrder->incident) }}" class="font-mono font-bold text-primary hover:underline">
                                    {{ $workOrder->incident->incident_number }}
                                </a>
                            </dd>
                        </div>
                    @endif
                    @if ($workOrder->sourceWorkOrder)
                        <div>
                            <dt class="text-slate-500">Source Work Order</dt>
                            <dd>
                                <a href="{{ route('work-orders.show', $workOrder->sourceWorkOrder) }}" class="font-mono font-bold text-primary hover:underline">
                                    {{ $workOrder->sourceWorkOrder->wo_number }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Direct Take Job / Start Work Action Card for Technician --}}
            @can('work-orders.execute')
                @if (in_array($workOrder->status->value, ['submitted', 'assigned']))
                    <div class="rounded-lg border border-blue-200 bg-blue-50/50 p-4 shadow-xs">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900">Take Job & Start Work</h4>
                                <p class="text-[11px] text-blue-700 mt-0.5">Claims this work order and transitions status to IN PROGRESS.</p>
                            </div>
                            <form method="POST" action="{{ route('work-orders.transition', $workOrder) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="in_progress">
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    Start Work
                                </button>
                            </form>
                        </div>
                    </div>
                @endif
            @endcan

            {{-- Transition Status Card --}}
            @can('work-orders.execute')
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Update Lifecycle Status</h4>
                    <form method="POST" action="{{ route('work-orders.transition', $workOrder) }}" class="mt-3 space-y-2">
                        @csrf
                        @method('PATCH')
                        <label class="block text-[11px] font-semibold text-slate-600">Target State</label>
                        <select name="status" class="w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            @foreach ($statuses as $st)
                                @if ($workOrder->status->canTransitionTo($st) && auth()->user()->can($st->requiredPermission()))
                                    <option value="{{ $st->value }}" @selected($st === \App\Enums\WorkOrderStatus::COMPLETED)>Transition to: {{ $st->label() }}</option>
                                @endif
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Catatan pekerjaan / hasil perbaikan..." class="w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="w-full rounded bg-primary py-1.5 text-xs font-semibold text-white hover:bg-primary-dark">Apply Status Transition</button>
                    </form>
                </div>
            @endcan

            {{-- Reassign Engineer Card --}}
            @can('work-orders.assign')
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Assign Engineer</h4>
                    <form method="POST" action="{{ route('work-orders.assign', $workOrder) }}" class="mt-3 space-y-2">
                        @csrf
                        @method('PATCH')
                        <select name="assigned_to" required class="w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            <option value="">Select SRV Engineer</option>
                            @foreach ($engineers as $eng)
                                <option value="{{ $eng->id }}" @selected($workOrder->assigned_to == $eng->id)>{{ $eng->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full rounded bg-slate-800 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Reassign Job</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>
</x-layouts.app>
