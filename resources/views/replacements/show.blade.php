<x-layouts.app title="Replacement: {{ $replacement->replacement_number }}" :breadcrumbs="['Replacements' => route('replacements.index'), $replacement->replacement_number => null]">
    <x-page-header
        title="Replacement #{{ $replacement->replacement_number }}"
        description="Defective Unit: {{ $replacement->oldAsset?->asset_tag }} • Requested Item: {{ $replacement->requestedItem?->name }} • Requested by {{ $replacement->requester?->name }}"
    >
        <x-slot:actions>
            @if ($replacement->workOrder)
                <a href="{{ route('work-orders.show', $replacement->workOrder) }}" class="rounded border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50">
                    View Work Order #{{ $replacement->workOrder->wo_number }}
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @php
        $badgeStyles = [
            'pending_approval' => 'bg-amber-50 text-amber-700 border-amber-200',
            'approved' => 'bg-blue-50 text-blue-700 border-blue-200',
            'rejected' => 'bg-red-50 text-red-700 border-red-200',
            'stock_issued' => 'bg-purple-50 text-purple-700 border-purple-200',
            'installed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'cancelled' => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    @endphp

    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        {{-- Overview Card --}}
        <div class="space-y-6 lg:col-span-2">
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Replacement Details</h3>
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase {{ $badgeStyles[$replacement->status->value] ?? 'bg-slate-50' }}">
                        {{ $replacement->status->label() }}
                    </span>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 text-xs sm:grid-cols-3">
                    <div>
                        <dt class="text-slate-500">Old Defective Asset</dt>
                        <dd class="font-mono font-bold text-slate-900">
                            @if ($replacement->oldAsset)
                                <a href="{{ route('assets.show', $replacement->oldAsset) }}" class="text-primary hover:underline">{{ $replacement->oldAsset->asset_tag }}</a>
                            @else
                                <span class="text-slate-400">-</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Replacement Asset</dt>
                        <dd class="font-mono font-bold text-slate-900">
                            @if ($replacement->newAsset)
                                <a href="{{ route('assets.show', $replacement->newAsset) }}" class="text-emerald-600 hover:underline">{{ $replacement->newAsset->asset_tag }}</a>
                            @else
                                <span class="text-slate-400">Not assigned yet</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Warehouse Item Requested</dt>
                        <dd class="font-semibold text-slate-900">{{ $replacement->requestedItem?->name }} (Qty: {{ $replacement->quantity }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Requested By</dt>
                        <dd class="text-slate-900">{{ $replacement->requester?->name }} ({{ $replacement->created_at->format('Y-m-d H:i') }})</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Reviewed By</dt>
                        <dd class="text-slate-900">{{ $replacement->reviewer?->name ?? 'Pending Review' }}</dd>
                    </div>
                    <div>
                        <dt class="text-slate-500">Quarantine Warehouse</dt>
                        <dd class="font-medium text-slate-900">{{ $replacement->oldDeviceWarehouse?->name ?? 'Pending Receipt' }}</dd>
                    </div>
                </dl>

                <div class="mt-4 space-y-3 border-t border-slate-100 pt-3 text-xs">
                    <div>
                        <span class="font-semibold text-slate-700">Reason:</span>
                        <p class="mt-0.5 text-slate-800">{{ $replacement->reason }}</p>
                    </div>
                    <div>
                        <span class="font-semibold text-slate-700">Diagnosis:</span>
                        <p class="mt-0.5 text-slate-800 bg-slate-50 p-2.5 rounded border border-slate-100">{{ $replacement->diagnosis }}</p>
                    </div>
                    <div>
                        <span class="font-semibold text-slate-700">Physical Condition & Operational Impact:</span>
                        <p class="mt-0.5 text-slate-800">{{ $replacement->device_condition }} • {{ $replacement->operational_impact }}</p>
                    </div>
                </div>

                @if ($replacement->review_notes)
                    <div class="mt-4 border-t border-slate-100 pt-3 text-xs">
                        <span class="font-semibold text-slate-700">Supervisor Review Notes:</span>
                        <p class="mt-0.5 text-slate-800">{{ $replacement->review_notes }}</p>
                    </div>
                @endif
            </div>

            {{-- Old Device Quarantine & Inspection Section --}}
            @if ($replacement->old_device_warehouse_id)
                <div class="rounded-lg border border-amber-200 bg-amber-50/20 p-5 shadow-xs text-xs">
                    <div class="flex items-center justify-between border-b border-amber-200/60 pb-3">
                        <h3 class="font-bold uppercase tracking-wider text-amber-900">Quarantine & Defective Unit Inspection</h3>
                        <span class="rounded bg-amber-100 px-2 py-0.5 font-bold uppercase text-amber-800 text-[10px]">
                            {{ $replacement->old_device_disposition?->label() ?? 'Awaiting Inspection' }}
                        </span>
                    </div>
                    <p class="mt-3 text-slate-700">
                        The defective old unit was quarantined in <strong>{{ $replacement->oldDeviceWarehouse?->name }}</strong>. Old asset tag <strong>{{ $replacement->oldAsset?->asset_tag }}</strong> status was marked <em>Damaged</em> without destroying audit history.
                    </p>

                    @can('damages.inspect')
                        @if (! in_array($replacement->old_device_disposition?->value, ['returned_to_stock', 'disposed']))
                            <form method="POST" action="{{ route('replacements.inspect', $replacement) }}" class="mt-4 rounded border border-amber-200 bg-white p-3.5 shadow-xs">
                                @csrf
                                <h4 class="font-semibold text-slate-800 text-xs mb-2">Assign Inspection Decision (Repair / Return / Disposal)</h4>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <div>
                                        <label class="block text-[11px] text-slate-600">Decision</label>
                                        <select name="disposition" required class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs">
                                            @foreach ($dispositions as $disp)
                                                <option value="{{ $disp->value }}" @selected($replacement->old_device_disposition === $disp)>{{ $disp->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] text-slate-600">Inspection Notes</label>
                                        <input type="text" name="notes" placeholder="Repair bench details or scrap reason..." class="mt-1 w-full rounded border border-slate-200 px-2 py-1.5 text-xs">
                                    </div>
                                </div>
                                <div class="mt-3 flex justify-end">
                                    <button type="submit" class="rounded bg-amber-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800">
                                        Record Inspection Outcome
                                    </button>
                                </div>
                            </form>
                        @endif
                    @endcan
                </div>
            @endif
        </div>

        {{-- Actions Sidebar --}}
        <div class="space-y-4">
            {{-- Supervisor Approval Card --}}
            @if ($replacement->status->value === 'pending_approval')
                @can('replacement.approve')
                    <div class="rounded-lg border border-blue-200 bg-blue-50/30 p-4 shadow-xs">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900">Supervisor Decision</h4>
                        <p class="text-[11px] text-slate-500 mt-1">Review replacement justification before stock deduction is authorized.</p>

                        <div class="mt-3 space-y-2">
                            <form method="POST" action="{{ route('replacements.approve', $replacement) }}">
                                @csrf
                                <input type="text" name="notes" placeholder="Approval notes (optional)..." class="mb-2 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs bg-white">
                                <button type="submit" class="w-full rounded bg-emerald-600 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">Approve Replacement</button>
                            </form>

                            <form method="POST" action="{{ route('replacements.reject', $replacement) }}">
                                @csrf
                                <input type="text" name="reason" required placeholder="Rejection reason..." class="mb-2 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs bg-white">
                                <button type="submit" class="w-full rounded bg-red-600 py-1.5 text-xs font-semibold text-white hover:bg-red-700">Reject Request</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif

            {{-- Execute Stock Issue & Physical Installation Card --}}
            @if ($replacement->status->value === 'approved')
                @can('work-orders.execute')
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/30 p-4 shadow-xs">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-900">Issue Stock & Install Replacement</h4>
                        <p class="text-[11px] text-slate-500 mt-1">
                            This action deducts stock from Main Warehouse, receives old device into Quarantine warehouse, and updates asset tracking.
                        </p>

                        <form method="POST" action="{{ route('replacements.install', $replacement) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700">New Replacement Asset (Optional)</label>
                                <select name="new_asset_id" class="mt-1 w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs">
                                    <option value="">Select Spare Asset</option>
                                    @foreach ($availableAssets as $av)
                                        <option value="{{ $av->id }}">[{{ $av->asset_tag }}] {{ $av->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-700">Installation Notes</label>
                                <input type="text" name="notes" placeholder="Bench tested, swap completed..." class="mt-1 w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs">
                            </div>
                            <button type="submit" class="w-full rounded bg-primary py-2 text-xs font-semibold text-white hover:bg-primary-dark">
                                Deduct Stock & Complete Swap
                            </button>
                        </form>
                    </div>
                @endcan
            @endif
        </div>
    </div>
</x-layouts.app>
