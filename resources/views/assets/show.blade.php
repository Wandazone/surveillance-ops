<x-layouts.app title="Asset: {{ $asset->asset_tag }}" :breadcrumbs="['Assets' => route('assets.index'), $asset->asset_tag => null]">
    <x-page-header
        title="{{ $asset->name }}"
        description="Asset Tag: {{ $asset->asset_tag }} • Type: {{ $asset->equipment_type?->label() }} • Location: {{ $asset->location?->name ?? 'Unassigned' }}"
    >
        <x-slot:actions>
            @can('assets.manage')
                <a href="{{ route('assets.edit', $asset) }}" class="rounded border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50">Edit Details</a>
            @endcan
            @can('technician-tickets.create')
                <a href="{{ route('technician-tickets.create', ['asset_id' => $asset->id]) }}" class="rounded bg-primary px-3 py-2 text-xs font-semibold text-white shadow-xs hover:bg-primary-dark">Report Ticket</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @php
        $badgeStyles = [
            'operational' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'degraded' => 'bg-amber-50 text-amber-700 border-amber-200',
            'under_maintenance' => 'bg-blue-50 text-blue-700 border-blue-200',
            'damaged' => 'bg-red-50 text-red-700 border-red-200',
            'disposed' => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    @endphp

    {{-- Asset Summary & Actions Grid --}}
    <div class="mb-6 grid gap-6 lg:grid-cols-3">
        {{-- Device Details --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs lg:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Hardware Specifications</h3>
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold uppercase {{ $badgeStyles[$asset->status->value] ?? 'bg-slate-50' }}">
                    {{ $asset->status->label() }}
                </span>
            </div>

            <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs sm:grid-cols-3">
                <div>
                    <dt class="text-slate-500">Asset Tag</dt>
                    <dd class="font-mono font-bold text-slate-900">{{ $asset->asset_tag }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Equipment Type</dt>
                    <dd class="font-semibold text-slate-900 capitalize">{{ $asset->equipment_type?->label() }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Brand / Model</dt>
                    <dd class="font-medium text-slate-900">{{ $asset->brand ?: '-' }} {{ $asset->model }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Serial Number</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ $asset->serial_number ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">IP Address</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ $asset->ip_address ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">MAC Address</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ $asset->mac_address ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Current Location</dt>
                    <dd class="font-semibold text-slate-900">{{ $asset->location?->name ?? 'Unassigned' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Installed Date</dt>
                    <dd class="text-slate-900">{{ $asset->installation_date?->format('Y-m-d') ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Warranty Expiry</dt>
                    <dd class="text-slate-900">{{ $asset->warranty_expiry?->format('Y-m-d') ?: '-' }}</dd>
                </div>
            </dl>

            @if ($asset->notes)
                <div class="mt-4 border-t border-slate-100 pt-3 text-xs">
                    <span class="font-semibold text-slate-700">Notes:</span>
                    <p class="mt-1 text-slate-600">{{ $asset->notes }}</p>
                </div>
            @endif
        </div>

        {{-- Asset Management Actions (Relocate & Status) --}}
        <div class="space-y-4">
            @can('assets.manage')
                {{-- Relocation Card --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Relocate Asset</h4>
                    <form method="POST" action="{{ route('assets.relocate', $asset) }}" class="mt-3">
                        @csrf
                        @method('PATCH')
                        <label class="block text-[11px] font-semibold text-slate-600">New Location</label>
                        <select name="location_id" required class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            @foreach (\App\Models\Location::orderBy('name')->get() as $loc)
                                <option value="{{ $loc->id }}" @selected($asset->location_id == $loc->id)>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Relocation reason / ticket ref" class="mt-2 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="mt-2.5 w-full rounded bg-slate-800 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Update Location</button>
                    </form>
                </div>

                {{-- Status Change Card --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Change Status</h4>
                    <form method="POST" action="{{ route('assets.update-status', $asset) }}" class="mt-3">
                        @csrf
                        @method('PATCH')
                        <label class="block text-[11px] font-semibold text-slate-600">Target Lifecycle State</label>
                        <select name="status" required class="mt-1 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                            @foreach (\App\Enums\AssetStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected($asset->status === $st)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="notes" placeholder="Reason for status change" class="mt-2 w-full rounded border border-slate-200 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="mt-2.5 w-full rounded bg-slate-800 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Change State</button>
                    </form>
                </div>
            @endcan
        </div>
    </div>

    {{-- Maintenance History Tabs --}}
    <div class="space-y-6">
        {{-- Work Orders (PM & CM) --}}
        <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Maintenance Work Orders (PM & CM)</h3>
                <span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $asset->workOrders->count() }} records</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-700">
                        <tr>
                            <th class="px-4 py-2.5">WO Number</th>
                            <th class="px-4 py-2.5">Type</th>
                            <th class="px-4 py-2.5">Title</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Priority</th>
                            <th class="px-4 py-2.5">Date</th>
                            <th class="px-4 py-2.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse ($asset->workOrders as $wo)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2 font-mono font-bold text-primary">{{ $wo->wo_number }}</td>
                                <td class="px-4 py-2 font-semibold">{{ $wo->type }}</td>
                                <td class="px-4 py-2">{{ $wo->title }}</td>
                                <td class="px-4 py-2">{{ $wo->status->label() }}</td>
                                <td class="px-4 py-2">{{ $wo->priority->label() }}</td>
                                <td class="px-4 py-2">{{ $wo->created_at->format('Y-m-d') }}</td>
                                <td class="px-4 py-2 text-right">
                                    <a href="{{ route('work-orders.show', $wo) }}" class="rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-200">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-4 text-center text-slate-400">No maintenance work orders recorded for this asset.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Replacement History --}}
        @if ($asset->replacementsAsOld->isNotEmpty() || $asset->replacementsAsNew->isNotEmpty())
            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">Equipment Replacement Lineage</h3>
                @foreach ($asset->replacementsAsOld as $rpl)
                    <div class="mb-3 rounded border border-red-200 bg-red-50/30 p-3 text-xs">
                        <span class="font-bold text-red-700">Replaced by #{{ $rpl->replacement_number }}</span>
                        <p class="text-slate-600 mt-1">Status: {{ $rpl->status->value }} • Disposition: {{ $rpl->old_device_disposition?->value ?? 'Awaiting' }}</p>
                        @if ($rpl->newAsset)
                            <p class="text-slate-800 mt-1">Replacement Asset: <a href="{{ route('assets.show', $rpl->newAsset) }}" class="font-mono font-bold text-primary hover:underline">{{ $rpl->newAsset->asset_tag }}</a></p>
                        @endif
                    </div>
                @endforeach
                @foreach ($asset->replacementsAsNew as $rpl)
                    <div class="mb-3 rounded border border-emerald-200 bg-emerald-50/30 p-3 text-xs">
                        <span class="font-bold text-emerald-700">Installed as Replacement via #{{ $rpl->replacement_number }}</span>
                        <p class="text-slate-800 mt-1">Replaced Defective Asset: <a href="{{ route('assets.show', $rpl->oldAsset) }}" class="font-mono font-bold text-primary hover:underline">{{ $rpl->oldAsset->asset_tag }}</a></p>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Asset Activity & Audit Trail --}}
        <div class="rounded-lg border border-slate-200 bg-white shadow-xs">
            <div class="border-b border-slate-200 px-5 py-3">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Asset Audit Trail & Mutation Log</h3>
            </div>
            <div class="p-5">
                <ul class="space-y-3 text-xs text-slate-600">
                    @forelse ($asset->logs as $log)
                        <li class="flex items-start gap-3 border-l-2 border-slate-200 pl-3">
                            <div>
                                <span class="font-semibold text-slate-900">{{ $log->event_type }}</span>
                                <span class="text-slate-400">by {{ $log->actor?->name ?? 'System' }} • {{ $log->created_at->format('Y-m-d H:i') }}</span>
                                <p class="text-slate-700 mt-0.5">{{ $log->notes }}</p>
                            </div>
                        </li>
                    @empty
                        <li class="text-slate-400">No activity logs recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</x-layouts.app>
