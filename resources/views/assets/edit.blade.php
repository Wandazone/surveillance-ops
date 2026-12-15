<x-layouts.app title="Edit Asset: {{ $asset->asset_tag }}" :breadcrumbs="['Assets' => route('assets.index'), $asset->asset_tag => route('assets.show', $asset), 'Edit' => null]">
    <x-page-header
        title="Edit Asset Details"
        description="Update hardware specifications for {{ $asset->asset_tag }} ({{ $asset->name }})."
    />

    <form method="POST" action="{{ route('assets.update', $asset) }}" class="max-w-4xl rounded-lg border border-slate-200 bg-white p-6 shadow-xs">
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Asset Tag</label>
                <input type="text" disabled value="{{ $asset->asset_tag }}" class="mt-1 w-full rounded border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-mono text-slate-500 cursor-not-allowed">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Device Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $asset->name) }}" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                @error('name') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Equipment Type <span class="text-red-500">*</span></label>
                <select name="equipment_type" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    @foreach ($equipmentTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('equipment_type', $asset->equipment_type?->value) === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Brand</label>
                <input type="text" name="brand" value="{{ old('brand', $asset->brand) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Model</label>
                <input type="text" name="model" value="{{ old('model', $asset->model) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Serial Number</label>
                <input type="text" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">IP Address</label>
                <input type="text" name="ip_address" value="{{ old('ip_address', $asset->ip_address) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address', $asset->mac_address) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Installation Date</label>
                <input type="date" name="installation_date" value="{{ old('installation_date', $asset->installation_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Warranty Expiry</label>
                <input type="date" name="warranty_expiry" value="{{ old('warranty_expiry', $asset->warranty_expiry?->format('Y-m-d')) }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Technical Notes</label>
                <textarea name="notes" rows="3" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">{{ old('notes', $asset->notes) }}</textarea>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('assets.show', $asset) }}" class="rounded border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="rounded bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Save Changes</button>
        </div>
    </form>
</x-layouts.app>
