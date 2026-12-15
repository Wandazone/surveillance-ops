<x-layouts.app title="Shift Teams" :breadcrumbs="['Shift Teams' => null]">
    <x-page-header title="Shift Teams & Petugas" description="Kelola master team operasional dan petugas tanpa hard-code pada form shift." />

    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <section class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ($teams as $team)
                    <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-primary">{{ $team->code }}</p>
                                <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $team->name }}</h2>
                            </div>
                            <span class="rounded-full px-2 py-1 text-[10px] font-semibold {{ $team->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $team->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <div class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                            @forelse ($team->officers as $officer)
                                <div class="flex items-center justify-between gap-3 rounded-md bg-slate-50 px-3 py-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-slate-800">{{ $officer->name }}</p>
                                        <p class="text-[10px] text-slate-500">{{ $officer->employee_code ?: 'No employee code' }}</p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] {{ $officer->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-500' }}">
                                        {{ $officer->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-3 text-xs text-slate-400">Belum ada petugas pada team ini.</p>
                            @endforelse
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-xs">
                <div class="border-b border-slate-200 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Daftar Petugas</h2></div>
                <div class="divide-y divide-slate-100">
                    @forelse ($officers as $officer)
                        <div class="flex items-center justify-between gap-4 px-5 py-3">
                            <div><p class="text-xs font-semibold text-slate-800">{{ $officer->name }}</p><p class="text-[11px] text-slate-500">{{ $officer->team->name }} · {{ $officer->employee_code ?: 'No code' }}</p></div>
                            @can('shifts.manage')
                                <form method="POST" action="{{ route('shift-teams.officers.toggle', $officer) }}">@csrf @method('PATCH')<button class="text-[11px] font-semibold text-primary hover:underline" type="submit">{{ $officer->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            @endcan
                        </div>
                    @empty
                        <p class="px-5 py-8 text-center text-xs text-slate-400">Belum ada petugas.</p>
                    @endforelse
                </div>
            </div>
        </section>

        @can('shifts.manage')
            <aside class="h-fit rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="text-sm font-semibold text-slate-900">Tambah Petugas</h2>
                <p class="mt-1 text-xs leading-5 text-slate-500">Petugas disimpan sebagai master dan dipilih berdasarkan ID pada roster mendatang.</p>
                <form method="POST" action="{{ route('shift-teams.officers.store') }}" class="mt-5 space-y-4">
                    @csrf
                    <div><label for="name" class="block text-xs font-medium text-slate-700">Nama Petugas</label><input id="name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" /></div>
                    <div><label for="employee_code" class="block text-xs font-medium text-slate-700">Kode Pegawai</label><input id="employee_code" name="employee_code" value="{{ old('employee_code') }}" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" /></div>
                    <div><label for="shift_team_id" class="block text-xs font-medium text-slate-700">Team</label><select id="shift_team_id" name="shift_team_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs">@foreach ($teams as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach</select></div>
                    <button class="w-full rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white hover:bg-primary-dark" type="submit">Simpan Petugas</button>
                </form>
            </aside>
        @endcan
    </div>
</x-layouts.app>
