<x-layouts.app title="Shift Roster" :breadcrumbs="['Shift Roster' => null]">
    <x-page-header title="Shift Roster (Administrasi &amp; Laporan)" description="Roster terencana hanya menjadi referensi laporan. Operator tidak perlu membuat roster untuk melakukan HandOver Shift.">
        <x-slot:actions>
            @can('shift-handovers.create')
                <a href="{{ route('integrated-handovers.create') }}" class="rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white hover:bg-primary-dark">Buka Form HandOver</a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-5 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
        <p class="text-[11px] leading-5 text-slate-600">Jadwal pada halaman ini bersifat opsional untuk operasional. Take over shift dicatat dari form HandOver Shift berdasarkan team dan petugas aktual, sehingga kondisi lapangan yang tidak mengikuti jadwal tetap tercatat dengan benar.</p>
    </div>


    <div class="grid gap-6 lg:grid-cols-[1fr_360px]">
        <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
            <form method="GET" class="grid gap-3 border-b border-slate-200 bg-slate-50/50 p-4 sm:grid-cols-4">
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="rounded-md border border-slate-300 px-2.5 py-2 text-xs" aria-label="Filter tanggal" />
                <select name="team_id" class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs" aria-label="Filter team"><option value="">Semua Team</option>@foreach ($teams as $team)<option value="{{ $team->id }}" @selected(($filters['team_id'] ?? '') == $team->id)>{{ $team->name }}</option>@endforeach</select>
                <select name="status" class="rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs" aria-label="Filter status"><option value="">Semua Status</option>@foreach (['scheduled', 'active', 'completed'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select>
                <button class="rounded-md bg-slate-900 px-3 py-2 text-xs font-semibold text-white" type="submit">Filter</button>
            </form>
            <div class="overflow-x-auto"><table class="w-full min-w-[760px] text-left text-xs"><thead class="border-b border-slate-200 bg-slate-50 text-[10px] font-semibold uppercase tracking-wider text-slate-500"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Team / Petugas</th><th class="px-4 py-3">Scheduled</th><th class="px-4 py-3">Actual Take</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Updated By</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead><tbody class="divide-y divide-slate-100">@forelse ($schedules as $schedule)<tr><td class="px-4 py-3 font-medium text-slate-800">{{ $schedule->shift_date->format('d M Y') }}</td><td class="px-4 py-3"><p class="font-semibold text-slate-800">{{ $schedule->team->name }}</p><p class="text-[11px] text-slate-500">{{ $schedule->officer->name }}</p></td><td class="px-4 py-3 text-slate-600">{{ $schedule->scheduled_take_time->format('d M Y H:i') }}<br><span class="text-[11px]">hingga {{ $schedule->scheduled_end_time->format('d M Y H:i') }}</span></td><td class="px-4 py-3 text-slate-600">{{ $schedule->actual_take_time?->format('d M Y H:i:s') ?: '—' }}</td><td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-700">{{ ucfirst($schedule->status) }}</span></td><td class="px-4 py-3 text-slate-500">{{ $schedule->updater?->name ?: $schedule->creator?->name }}</td><td class="px-4 py-3 text-right">@can('shift-handovers.create')<a href="{{ route('integrated-handovers.create', ['schedule' => $schedule->id]) }}" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">HandOver</a>@endcan</td></tr>@empty<tr><td colspan="7" class="px-4 py-12 text-center text-xs text-slate-400">Belum ada roster untuk filter ini.</td></tr>@endforelse</tbody></table></div>
            @if ($schedules->hasPages())<div class="border-t border-slate-200 px-4 py-3">{{ $schedules->links() }}</div>@endif
        </section>

        @can('shifts.manage')<aside class="h-fit rounded-lg border border-slate-200 bg-white p-5 shadow-xs"><h2 class="text-sm font-semibold text-slate-900">Tambah Roster</h2><p class="mt-1 text-xs leading-5 text-slate-500">Waktu wajib disimpan sebagai tanggal dan jam lengkap.</p><form method="POST" action="{{ route('shift-schedules.store') }}" class="mt-5 space-y-4">@csrf
            <div><label for="shift_date" class="block text-xs font-medium text-slate-700">Tanggal Shift</label><input id="shift_date" name="shift_date" type="date" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" /></div>
            <div><label for="shift_team_id" class="block text-xs font-medium text-slate-700">Team</label><select id="shift_team_id" name="shift_team_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs">@foreach ($teams as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach</select></div>
            <div><label for="shift_officer_id" class="block text-xs font-medium text-slate-700">Petugas</label><select id="shift_officer_id" name="shift_officer_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs">@foreach (\App\Models\ShiftOfficer::active()->with('team')->orderBy('name')->get() as $officer)<option value="{{ $officer->id }}">{{ $officer->name }} — {{ $officer->team->name }}</option>@endforeach</select></div>
            <div><label for="scheduled_take_time" class="block text-xs font-medium text-slate-700">Scheduled Take Time</label><input id="scheduled_take_time" name="scheduled_take_time" type="datetime-local" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" /></div>
            <div><label for="scheduled_end_time" class="block text-xs font-medium text-slate-700">Scheduled End Time</label><input id="scheduled_end_time" name="scheduled_end_time" type="datetime-local" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" /></div>
            <button class="w-full rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white hover:bg-primary-dark" type="submit">Simpan Roster</button>
        </form></aside>@endcan
    </div>
</x-layouts.app>
