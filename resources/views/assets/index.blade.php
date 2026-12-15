<x-layouts.app title="Asset & Equipment Tracking" :breadcrumbs="['Assets' => null]">
    <x-page-header
        title="Asset & Equipment Tracking"
        description="Centralized surveillance hardware registry, location mapping, lifecycle state, and maintenance history."
    >
        @can('assets.manage')
            <x-slot:actions>
                <a href="{{ route('assets.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Register New Asset
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Filter bar --}}
    <form method="GET" action="{{ route('assets.index') }}" class="mb-5 rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
        <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-4">
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Search</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Tag, name, SN, IP..." class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Equipment Type</label>
                <select name="equipment_type" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Types</option>
                    @foreach (\App\Enums\EquipmentType::cases() as $type)
                        <option value="{{ $type->value }}" @selected(($filters['equipment_type'] ?? '') === $type->value)>{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Location</label>
                <select name="location_id" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Locations</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" @selected(($filters['location_id'] ?? '') == $loc->id)>{{ $loc->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-slate-600 uppercase">Status</label>
                <select name="status" class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs text-slate-800">
                    <option value="">All Statuses</option>
                    @foreach (\App\Enums\AssetStatus::cases() as $st)
                        <option value="{{ $st->value }}" @selected(($filters['status'] ?? '') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="mt-3 flex justify-end gap-2">
            <a href="{{ route('assets.index') }}" class="rounded border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
            <button type="submit" class="rounded bg-slate-800 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
        </div>
    </form>

    {{-- Asset Table --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 font-semibold text-slate-700">
                    <tr>
                        <th class="px-4 py-3">Asset Tag</th>
                        <th class="px-4 py-3">Name & Model</th>
                        <th class="px-4 py-3">Type</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Serial / IP</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($assets as $asset)
                        @php
                            $badgeStyles = [
                                'operational' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                'degraded' => 'bg-amber-50 text-amber-700 border-amber-200',
                                'under_maintenance' => 'bg-blue-50 text-blue-700 border-blue-200',
                                'damaged' => 'bg-red-50 text-red-700 border-red-200',
                                'disposed' => 'bg-slate-100 text-slate-600 border-slate-200',
                            ];
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-4 py-3 font-mono font-bold text-primary">
                                <a href="{{ route('assets.show', $asset) }}" class="hover:underline">{{ $asset->asset_tag }}</a>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $asset->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $asset->brand }} {{ $asset->model }}</div>
                            </td>
                            <td class="px-4 py-3 capitalize">{{ $asset->equipment_type?->label() ?? '-' }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $asset->location?->name ?? 'Unassigned' }}</td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div>{{ $asset->serial_number ?: '-' }}</div>
                                <div class="text-slate-400">{{ $asset->ip_address ?: '' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase {{ $badgeStyles[$asset->status->value] ?? 'bg-slate-50 text-slate-700' }}">
                                    {{ $asset->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                <a href="{{ route('assets.show', $asset) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                                @can('assets.manage')
                                    <a href="{{ route('assets.edit', $asset) }}" class="rounded border border-slate-200 px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-50">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">
                                No assets found matching the criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">
            {{ $assets->links() }}
        </div>
    </div>
</x-layouts.app>
