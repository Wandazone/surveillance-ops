<x-layouts.app title="CCTV Room Access Requests" :breadcrumbs="['Footage & Room Access' => null, 'Access Requests' => null]">
    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-text-primary">CCTV Room Access Requests</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Review and approve internal &amp; external requests for CCTV Operator Room entry (Submitted → Operator Approval → Scheduled).
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('room-access.dashboard') }}" class="rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary hover:bg-surface-muted transition">
                    Room Access Monitor
                </a>
                <a href="{{ route('public.access-request.create') }}" target="_blank" class="rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition">
                    + New Access Request
                </a>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('room-access.requests.index') }}" class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Request ID, Visitor, Host..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Status</label>
                    <select name="status" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Statuses</option>
                        @foreach (\App\Enums\RoomAccessRequestStatus::cases() as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Requester Type</label>
                    <select name="requester_type" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Types</option>
                        <option value="internal" @selected(request('requester_type') === 'internal')>Internal</option>
                        <option value="external" @selected(request('requester_type') === 'external')>External</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('room-access.requests.index') }}" class="rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-medium text-text-secondary hover:bg-surface-muted transition">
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
                            <th class="px-4 py-3">Request ID</th>
                            <th class="px-4 py-3">Requester / Visitor</th>
                            <th class="px-4 py-3">Host / PIC</th>
                            <th class="px-4 py-3">Visit Window</th>
                            <th class="px-4 py-3">Visitors</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">QR Token</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($accessRequests as $req)
                            <tr class="hover:bg-surface-muted/60 transition">
                                <td class="px-4 py-3 font-mono font-semibold text-accent-text">
                                    <a href="{{ route('room-access.requests.show', $req) }}" class="hover:underline">{{ $req->request_number }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-text-primary">{{ $req->requester_name }}</div>
                                    <div class="text-[11px] text-text-secondary">
                                        <span class="uppercase font-semibold">{{ $req->requester_type }}</span>
                                        · {{ $req->department ?: $req->company_organization ?: '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-text-primary">{{ $req->internal_host_name }}</td>
                                <td class="px-4 py-3 text-[11px] text-text-secondary">
                                    <div>{{ $req->planned_check_in_at?->format('Y-m-d H:i') }}</div>
                                    <div>to {{ $req->planned_check_out_at?->format('Y-m-d H:i') }}</div>
                                </td>
                                <td class="px-4 py-3 font-semibold text-text-primary">{{ $req->number_of_visitors }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $req->status->badgeClass() }}">
                                        {{ $req->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-text-secondary">
                                    {{ $req->qr_token ?: 'Pending Approval' }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('room-access.requests.show', $req) }}" class="rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-xs text-text-secondary">
                                    No CCTV Room Access Requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($accessRequests->hasPages())
                <div class="border-t border-border px-4 py-3">
                    {{ $accessRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>

