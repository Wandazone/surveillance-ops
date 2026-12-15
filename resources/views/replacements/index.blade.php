<x-layouts.app title="Equipment Replacements" :breadcrumbs="['Replacements' => null]">
    <x-page-header
        title="Equipment Replacements & Quarantine"
        description="Hardware swap lifecycle, supervisor approval, warehouse stock ledger deductions, and defective unit quarantine."
    >
        @can('replacement.request')
            <x-slot:actions>
                <a href="{{ route('replacements.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    New Replacement Request
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('replacements.index') }}" class="mb-5 rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-3">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Status</label>
                <select name="status" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Statuses</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Work Order ID</label>
                <input type="text" name="work_order_id" value="{{ $filters['work_order_id'] ?? '' }}" placeholder="Filter by Work Order ID" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
                <a href="{{ route('replacements.index') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </div>
    </form>

    {{-- Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-700">
                    <tr>
                        <th class="px-4 py-3">RPL Number</th>
                        <th class="px-4 py-3">Work Order</th>
                        <th class="px-4 py-3">Defective Asset</th>
                        <th class="px-4 py-3">Requested Spare Item</th>
                        <th class="px-4 py-3">Qty</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Old Device Disposition</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($replacements as $rpl)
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
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-primary">
                                <a href="{{ route('replacements.show', $rpl) }}" class="hover:underline">{{ $rpl->replacement_number }}</a>
                            </td>
                            <td class="px-4 py-3 font-mono">
                                @if ($rpl->workOrder)
                                    <a href="{{ route('work-orders.show', $rpl->workOrder) }}" class="text-slate-800 hover:text-primary font-bold">{{ $rpl->workOrder->wo_number }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono">
                                @if ($rpl->oldAsset)
                                    <a href="{{ route('assets.show', $rpl->oldAsset) }}" class="font-bold text-slate-800 hover:text-primary">{{ $rpl->oldAsset->asset_tag }}</a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $rpl->requestedItem?->name }}</td>
                            <td class="px-4 py-3 font-bold">{{ $rpl->quantity }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $badgeStyles[$rpl->status->value] ?? 'bg-slate-50' }}">
                                    {{ $rpl->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="text-slate-600">{{ $rpl->old_device_disposition?->label() ?? 'Pending Receipt' }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('replacements.show', $rpl) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400">
                                No equipment replacements recorded.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">
            {{ $replacements->links() }}
        </div>
    </div>
</x-layouts.app>
