<x-layouts.app title="Request Equipment Replacement" :breadcrumbs="['Replacements' => route('replacements.index'), 'New Request' => null]">
    <x-page-header
        title="Request Equipment Replacement"
        description="Initiate formal replacement workflow for unrepairable hardware under a Corrective Maintenance order."
    />

    <form method="POST" action="{{ route('replacements.store') }}" class="max-w-4xl rounded-lg border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">CM Work Order <span class="text-red-500">*</span></label>
                <select name="work_order_id" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select CM Work Order</option>
                    @foreach ($workOrders as $wo)
                        <option value="{{ $wo->id }}" @selected(old('work_order_id', $selectedWorkOrderId) == $wo->id)>
                            [{{ $wo->wo_number }}] {{ $wo->title }} ({{ $wo->location?->name }})
                        </option>
                    @endforeach
                </select>
                @error('work_order_id') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Defective Old Asset <span class="text-red-500">*</span></label>
                <select name="old_asset_id" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select Defective Asset</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('old_asset_id', $selectedAssetId) == $asset->id)>
                            [{{ $asset->asset_tag }}] {{ $asset->name }} ({{ $asset->equipment_type?->label() }})
                        </option>
                    @endforeach
                </select>
                @error('old_asset_id') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Requested Warehouse Spare Item <span class="text-red-500">*</span></label>
                <select name="requested_item_id" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select Item from Inventory</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected(old('requested_item_id') == $item->id)>
                            {{ $item->name }} (SKU: {{ $item->sku ?? '-' }})
                        </option>
                    @endforeach
                </select>
                @error('requested_item_id') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Quantity <span class="text-red-500">*</span></label>
                <input type="number" name="quantity" value="{{ old('quantity', 1) }}" min="1" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Reason for Replacement <span class="text-red-500">*</span></label>
                <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Irreparable lightning surge damage on motherboard" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                @error('reason') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Technical Diagnosis Findings <span class="text-red-500">*</span></label>
                <textarea name="diagnosis" rows="3" required placeholder="Bench testing measurements, impedance, power draw..." class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">{{ old('diagnosis') }}</textarea>
                @error('diagnosis') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Physical Device Condition <span class="text-red-500">*</span></label>
                <input type="text" name="device_condition" value="{{ old('device_condition') }}" required placeholder="e.g. Burnt smell, cracked housing, no POST" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Operational Impact <span class="text-red-500">*</span></label>
                <input type="text" name="operational_impact" value="{{ old('operational_impact') }}" required placeholder="e.g. Critical perimeter zone blind spot" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('replacements.index') }}" class="rounded border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="rounded bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Submit Replacement Request</button>
        </div>
    </form>
</x-layouts.app>
