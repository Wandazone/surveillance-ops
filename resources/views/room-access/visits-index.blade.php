<x-layouts.app title="Room Visit Log" :breadcrumbs="['Footage & Room Access' => null, 'Room Visit Log' => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-text-primary">CCTV Operator Room Visit Log</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Individual &amp; group visitor check-in/check-out records, QR code clearances, walk-in authorizations, and overdue monitoring.
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('room-access.dashboard') }}" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition">
                    Operator Room Monitor &amp; Walk-in
                </a>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('room-access.visits.index') }}" class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                <div class="sm:col-span-2">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Visit Log ID, Visitor Name, Department/Company, Host..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Status</label>
                    <select name="status" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Statuses</option>
                        @foreach (\App\Enums\RoomVisitStatus::cases() as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Visitor Type</label>
                    <select name="visitor_type" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Types</option>
                        <option value="internal" @selected(request('visitor_type') === 'internal')>Internal</option>
                        <option value="external" @selected(request('visitor_type') === 'external')>External</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('room-access.visits.index') }}" class="rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-medium text-text-secondary hover:bg-surface-muted transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-left text-xs">
                    <thead class="bg-surface-muted text-[11px] font-semibold uppercase tracking-wider text-text-secondary">
                        <tr>
                            <th class="px-4 py-3">Visit Log ID</th>
                            <th class="px-4 py-3">Access Request</th>
                            <th class="px-4 py-3">Visitor</th>
                            <th class="px-4 py-3">Host / Room</th>
                            <th class="px-4 py-3">Actual Check-in</th>
                            <th class="px-4 py-3">Actual Check-out</th>
                            <th class="px-4 py-3">Operator on Duty</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($visitLogs as $vl)
                            <tr class="hover:bg-surface-muted/60 transition">
                                <td class="px-4 py-3 font-mono font-semibold text-accent-text">
                                    <a href="{{ route('room-access.visits.show', $vl) }}" class="hover:underline">{{ $vl->visit_log_number }}</a>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px]">
                                    @if ($vl->accessRequest)
                                        <a href="{{ route('room-access.requests.show', $vl->accessRequest) }}" class="text-accent-text hover:underline">{{ $vl->accessRequest->request_number }}</a>
                                    @else
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">WALK-IN</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-text-primary">{{ $vl->visitor_name }}</div>
                                    <div class="text-[11px] text-text-secondary">
                                        <span class="uppercase font-semibold">{{ $vl->visitor_type }}</span>
                                        · {{ $vl->department_or_company ?: '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-text-primary">{{ $vl->host_pic_name }}</div>
                                    <div class="text-[11px] text-text-secondary">{{ $vl->room_area }}</div>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-text-secondary">
                                    {{ $vl->actual_check_in_at?->format('Y-m-d H:i') ?: '-' }}
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-text-secondary">
                                    {{ $vl->actual_check_out_at?->format('Y-m-d H:i') ?: '-' }}
                                </td>
                                <td class="px-4 py-3 text-text-secondary">
                                    {{ $vl->operatorOnDuty?->name ?: '-' }}
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $vl->status->badgeClass() }}">
                                        {{ $vl->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('room-access.visits.show', $vl) }}" class="rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted">
                                        Details
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-xs text-text-secondary">
                                    No Room Visit Logs found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($visitLogs->hasPages())
                <div class="border-t border-border px-4 py-3">
                    {{ $visitLogs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>

