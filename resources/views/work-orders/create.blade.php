<x-layouts.app title="Create Work Order" :breadcrumbs="['Work Orders' => route('work-orders.index'), 'Create' => null]">
    <x-page-header
        title="Create Maintenance Work Order"
        description="Dispatch Preventive Maintenance or Corrective Maintenance technical job."
    />

    <form method="POST" action="{{ route('work-orders.store') }}" class="max-w-4xl rounded-lg border border-slate-200 bg-white p-6 shadow-xs">
        @csrf

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-slate-700">Maintenance Type <span class="text-red-500">*</span></label>
                <select name="type" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="CM" @selected(old('type') === 'CM')>Corrective Maintenance (CM)</option>
                    <option value="PM" @selected(old('type') === 'PM')>Preventive Maintenance (PM)</option>
                </select>
                @error('type') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Priority <span class="text-red-500">*</span></label>
                <select name="priority" required class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    @foreach ($priorities as $p)
                        <option value="{{ $p->value }}" @selected(old('priority') === $p->value)>{{ $p->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Work Order Title <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Clean & Focus PTZ Dome Camera at Gate 1" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                @error('title') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Target Asset</label>
                <select name="asset_id" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select Asset (Optional)</option>
                    @foreach ($assets as $asset)
                        <option value="{{ $asset->id }}" @selected(old('asset_id') == $asset->id)>
                            [{{ $asset->asset_tag }}] {{ $asset->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Select Location</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Assign To Engineer</label>
                <select name="assigned_to" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
                    <option value="">Unassigned</option>
                    @foreach ($engineers as $eng)
                        <option value="{{ $eng->id }}" @selected(old('assigned_to') == $eng->id)>{{ $eng->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700">Due Date</label>
                <input type="date" name="due_date" value="{{ old('due_date') }}" class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-slate-700">Work Scope & Instructions <span class="text-red-500">*</span></label>
                <textarea name="description" rows="4" required placeholder="Describe task requirements, required safety gear, expected outputs..." class="mt-1 w-full rounded border border-slate-200 px-3 py-2 text-xs">{{ old('description') }}</textarea>
                @error('description') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('work-orders.index') }}" class="rounded border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="rounded bg-primary px-4 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Create Work Order</button>
        </div>
    </form>
</x-layouts.app>
