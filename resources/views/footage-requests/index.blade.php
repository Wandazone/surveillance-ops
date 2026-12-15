<x-layouts.app title="CCTV Footage Requests" :breadcrumbs="['Footage & Room Access' => null, 'Footage Requests' => null]">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-text-primary">CCTV Footage Requests</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    Controlled workflow for internal &amp; external footage extraction, verification, approval, delivery, and audit tracking.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('room-access.reports')
                    <a href="{{ route('reports.footage-room-access') }}" class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary shadow-2xs hover:bg-surface-muted transition">
                        Reports &amp; Audit
                    </a>
                @endcan
                @can('footage-requests.create')
                    <a href="{{ route('footage-requests.create') }}" class="inline-flex items-center gap-1.5 rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition">
                        + New Footage Request
                    </a>
                @endcan
            </div>
        </div>

        {{-- KPI Summary Strip --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-5">
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Total Requests</p>
                <p class="mt-1.5 text-2xl font-bold text-text-primary">{{ $summary['total'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Pending Verification / Approval</p>
                <p class="mt-1.5 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $summary['pending_approval'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Processing / Review</p>
                <p class="mt-1.5 text-2xl font-bold text-indigo-600 dark:text-indigo-400">{{ $summary['processing'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Delivered / Completed</p>
                <p class="mt-1.5 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $summary['completed'] }}</p>
            </div>
            <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-rose-600 dark:text-rose-400">SLA Overdue</p>
                <p class="mt-1.5 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $summary['overdue'] }}</p>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('footage-requests.index') }}" class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                <div class="sm:col-span-2">
                    <label for="search" class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Search</label>
                    <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Request ID, Requester, Location, Camera ID..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                </div>
                <div>
                    <label for="status" class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Workflow Status</label>
                    <select id="status" name="status" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Statuses</option>
                        @foreach (\App\Enums\FootageRequestStatus::cases() as $st)
                            <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="requester_type" class="block text-[11px] font-semibold uppercase tracking-wider text-text-secondary">Requester Type</label>
                    <select id="requester_type" name="requester_type" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                        <option value="">All Types</option>
                        <option value="internal" @selected(request('requester_type') === 'internal')>Internal</option>
                        <option value="external" @selected(request('requester_type') === 'external')>External</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="rounded-md bg-accent-solid px-4 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('footage-requests.index') }}" class="rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-medium text-text-secondary hover:bg-surface-muted transition">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        {{-- Table --}}
        <div class="overflow-hidden rounded-lg border border-border bg-surface shadow-2xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-border text-left text-xs">
                    <thead class="bg-surface-muted text-[11px] font-semibold uppercase tracking-wider text-text-secondary">
                        <tr>
                            <th class="px-4 py-3">Request ID</th>
                            <th class="px-4 py-3">Requester</th>
                            <th class="px-4 py-3">Location / Camera</th>
                            <th class="px-4 py-3">Footage Window</th>
                            <th class="px-4 py-3">Approval</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Assigned Engineer</th>
                            <th class="px-4 py-3">SLA / Aging</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @forelse ($footageRequests as $req)
                            <tr class="hover:bg-surface-muted/60 transition">
                                <td class="px-4 py-3 font-mono font-semibold text-accent-text">
                                    <a href="{{ route('footage-requests.show', $req) }}" class="hover:underline">{{ $req->request_number }}</a>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-text-primary">{{ $req->requester_name }}</div>
                                    <div class="text-[11px] text-text-secondary">
                                        <span class="uppercase font-semibold">{{ $req->requester_type }}</span>
                                        · {{ $req->department ?: $req->company_organization ?: '-' }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-text-primary">{{ $req->incident_location }}</div>
                                    <div class="text-[11px] text-text-secondary">
                                        Cam: {{ $req->camera_id ?: ($req->camera_location ?: 'Not specified') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[11px] text-text-secondary">
                                    <div>{{ $req->footage_start_at?->format('Y-m-d H:i') }}</div>
                                    <div>to {{ $req->footage_end_at?->format('Y-m-d H:i') }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase {{ $req->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : ($req->approval_status === 'rejected' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300') }}">
                                        {{ $req->approval_status }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $req->status->badgeClass() }}">
                                        {{ $req->status->label() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-text-secondary">
                                    {{ $req->assignedEngineer?->name ?: 'Unassigned' }}
                                </td>
                                <td class="px-4 py-3">
                                    @if ($req->isOverdue())
                                        <span class="inline-flex items-center rounded bg-rose-100 px-2 py-0.5 text-[10px] font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                                            OVERDUE ({{ $req->pendingAgingHours() }}h)
                                        </span>
                                    @else
                                        <span class="text-[11px] text-text-secondary">{{ $req->pendingAgingHours() }}h elapsed</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('footage-requests.show', $req) }}" class="inline-flex items-center rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-primary hover:bg-surface-muted transition">
                                        Manage
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-xs text-text-secondary">
                                    No CCTV Footage Requests found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($footageRequests->hasPages())
                <div class="border-t border-border px-4 py-3">
                    {{ $footageRequests->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>

