<x-layouts.app title="Register New Asset" :breadcrumbs="['Assets' => route('assets.index'), 'Register' => null]">
    <x-page-header
        title="Register Surveillance Equipment"
        description="Add a new hardware device, camera, network switch, or server into asset tracking."
    />

    <form method="POST" action="{{ route('assets.store') }}" class="max-w-4xl rounded-lg border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Asset Tag <span class="text-red-500">*</span></label>
                <input type="text" name="asset_tag" value="{{ old('asset_tag') }}" required placeholder="e.g. CAM-PTZ-001" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono uppercase focus:border-primary focus:outline-hidden">
                @error('asset_tag') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Device Name <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. PTZ Dome Camera Main Gate" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                @error('name') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Equipment Type <span class="text-red-500">*</span></label>
                <select name="equipment_type" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select Type</option>
                    @foreach ($equipmentTypes as $type)
                        <option value="{{ $type->value }}" @selected(old('equipment_type') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
                @error('equipment_type') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Installation Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Unassigned</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
                @error('location_id') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Brand</label>
                <input type="text" name="brand" value="{{ old('brand') }}" placeholder="e.g. Hikvision, Cisco" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Model</label>
                <input type="text" name="model" value="{{ old('model') }}" placeholder="e.g. DS-2DF8236IX-AEL" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Serial Number</label>
                <input type="text" name="serial_number" value="{{ old('serial_number') }}" placeholder="Unique device serial" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">IP Address</label>
                <input type="text" name="ip_address" value="{{ old('ip_address') }}" placeholder="192.168.1.10" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">MAC Address</label>
                <input type="text" name="mac_address" value="{{ old('mac_address') }}" placeholder="00:1B:44:11:3A:B7" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Installation Date</label>
                <input type="date" name="installation_date" value="{{ old('installation_date') }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Warranty Expiry</label>
                <input type="date" name="warranty_expiry" value="{{ old('warranty_expiry') }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Technical Notes</label>
                <textarea name="notes" rows="3" placeholder="Power source, mount type, switch port, etc." class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('assets.index') }}" class="rounded border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="rounded bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Register Asset</button>
        </div>
    </form>
</x-layouts.app>
