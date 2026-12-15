@php
    $canSeeAll = auth()->user()?->can('shift-handovers.view-all') ?? false;
    $canAccept = auth()->user()?->can('shift-handovers.accept') ?? false;
    $myOfficer = $identity['officer'] ?? null;
    $myTeam = $identity['team'] ?? null;
@endphp

<x-layouts.app title="HandOver Shift Log" :breadcrumbs="['HandOver Shift' => null]">
    <x-page-header
        title="Log HandOver Shift"
        description="Histori handover berdasarkan tanggal, team pembuat, dan team penerima. Team yang membuat laporan handover tidak dapat menerima handover sendiri."
    >
        <x-slot:actions>
            @can('shift-handovers.create')
                <a href="{{ route('integrated-handovers.create') }}" class="inline-flex items-center gap-2 rounded-md bg-primary px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    HandOver Shift
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($activeDuty)
        <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-700">Tanggung jawab operasional aktif</p>
            <p class="mt-1 text-sm font-semibold text-emerald-900">{{ $activeDuty->currentTeam?->name }} · {{ $activeDuty->currentOfficer?->name }}</p>
            <p class="mt-0.5 text-[11px] text-emerald-800">{{ $activeDuty->handover_number }} · take over {{ $activeDuty->actual_take_time?->format('d M Y H:i:s') }}</p>
        </div>
    @endif

    <div class="mb-5 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-amber-700">Open Incident</p>
            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-amber-900 kpi-value">{{ $outstanding['incidents']->count() }}</p>
            <p class="mt-1 text-xs text-amber-800">Record yang sama diteruskan, tidak dibuat ulang.</p>
        </div>
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-700">Open WO / Ticket</p>
            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-blue-900 kpi-value">{{ $outstanding['work_orders']->count() }}</p>
            <p class="mt-1 text-xs text-blue-800">Assignment teknisi tidak berubah oleh handover.</p>
        </div>
        <div class="rounded-lg border border-purple-200 bg-purple-50 p-4">
            <p class="text-[10px] font-semibold uppercase tracking-wider text-purple-700">Pending Footage Request</p>
            <p class="mt-1 font-body text-[28px] font-bold leading-tight tabular-nums text-purple-900 kpi-value">{{ ($outstanding['footage_requests'] ?? collect())->count() }}</p>
            <p class="mt-1 text-xs text-purple-800">Permintaan footage aktif dialihkan ke shift aktif.</p>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('integrated-handovers.index') }}" class="mb-5 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="from" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dari Tanggal</label>
            <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-1 w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
        </div>
        <div>
            <label for="to" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sampai Tanggal</label>
            <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="mt-1 w-full rounded-md border border-slate-300 px-2.5 py-1.5 text-xs" />
        </div>
        <div>
            <label for="team_id" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Team</label>
            <select id="team_id" name="team_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Semua Team</option>
                @foreach ($teams as $team)
                    <option value="{{ $team->id }}" @selected(($filters['team_id'] ?? '') == $team->id)>{{ $team->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="officer_id" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Petugas</label>
            <select id="officer_id" name="officer_id" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Semua Petugas</option>
                @foreach ($officers as $officer)
                    <option value="{{ $officer->id }}" @selected(($filters['officer_id'] ?? '') == $officer->id)>{{ $officer->name }} — {{ $officer->team?->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
            <select id="status" name="status" class="mt-1 w-full rounded-md border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                <option value="">Semua Status</option>
                @foreach (\App\Enums\IntegratedHandoverStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-2 text-[11px] text-slate-700">
                <input type="checkbox" name="unacknowledged" value="1" @checked(($filters['unacknowledged'] ?? '') === '1') class="size-4 rounded border-slate-300" />
                Belum di-acknowledge
            </label>
        </div>
        @if ($canSeeAll)
            <div class="flex items-end">
                <label class="flex items-center gap-2 text-[11px] text-slate-700">
                    <input type="checkbox" name="anomaly" value="1" @checked(($filters['anomaly'] ?? '') === '1') class="size-4 rounded border-slate-300" />
                    Hanya anomali
                </label>
            </div>
        @endif
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 rounded-md bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">Filter</button>
            <a href="{{ route('integrated-handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <div class="space-y-3">
        @forelse ($handovers as $handover)
            @php
                $isActive = $handover->active_team_id !== null;
                $canCorrect = auth()->user()?->can('shift-handovers.correct') ?? false;
                $canDelete = auth()->user()?->can('shift-handovers.delete') ?? false;
                $isAwaiting = in_array($handover->status, [\App\Enums\IntegratedHandoverStatus::DRAFT, \App\Enums\IntegratedHandoverStatus::READY_FOR_HANDOVER], true)
                    && $handover->actual_take_time === null;
                $isFromMyTeam = ($myTeam && $handover->previous_team_id && (int) $myTeam->id === (int) $handover->previous_team_id)
                    || ($myOfficer && $handover->previous_officer_id && (int) $myOfficer->id === (int) $handover->previous_officer_id);
                $isForMyTeam = $myTeam && $handover->current_team_id && (int) $myTeam->id === (int) $handover->current_team_id && ! $isFromMyTeam;
            @endphp
            <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('integrated-handovers.show', $handover) }}" class="font-mono text-xs font-semibold text-primary hover:underline">{{ $handover->handover_number }}</a>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">{{ $handover->status->label() }}</span>
                            @if ($isActive)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold text-emerald-800">Duty aktif</span>
                            @endif
                            @if ($handover->acknowledged_at === null)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-semibold text-amber-800">Menunggu Penerimaan {{ $handover->currentTeam?->name }}</span>
                            @endif
                            @if ($handover->team_assignment_mismatch)
                                <span class="rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-semibold text-orange-800" title="Team handover berbeda dari team pada master petugas">Team berbeda dari master</span>
                            @endif
                            @if ($handover->corrections_count > 0)
                                <span class="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-800">{{ $handover->corrections_count }} koreksi</span>
                            @endif
                        </div>
                        <p class="mt-1 text-sm font-semibold text-slate-900">
                            {{ $handover->shift_date?->format('d M Y') }}
                            · Dari: <span class="text-slate-800">{{ $handover->previousTeam?->name ?? '—' }} ({{ $handover->previousOfficer?->name ?? $handover->creator?->name ?? '—' }})</span>
                            &rarr; Ke: <span class="text-emerald-800">{{ $handover->currentTeam?->name ?? 'Team tidak tercatat' }} ({{ $handover->currentOfficer?->name ?? 'Menunggu diterima' }})</span>
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-500">
                            Actual take over: {{ $handover->actual_take_time?->format('d M Y H:i:s') ?? 'Belum take over' }}
                            @if ($handover->scheduled_take_time)
                                · Roster: {{ $handover->scheduled_take_time->format('d M Y H:i') }}
                            @endif
                            · {{ $handover->ownership_transfers_count }} record operasional diteruskan
                        </p>
                        @if ($isAwaiting && $isFromMyTeam)
                            <p class="mt-1 inline-block rounded bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700">
                                Pemisahan Tugas: {{ $myTeam?->name }} (pembuat laporan) tidak dapat menerima handover ini — menunggu diterima oleh {{ $handover->currentTeam?->name }}.
                            </p>
                        @endif
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        @if ($isAwaiting && $isForMyTeam && $canAccept)
                            <form method="POST" action="{{ route('integrated-handovers.take-over', $handover) }}">
                                @csrf
                                <button type="submit" class="rounded-md bg-emerald-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700" onclick="return confirm('Terima HandOver Shift {{ $handover->handover_number }} sebagai {{ $myTeam?->name }} ({{ $myOfficer?->name }})?')">
                                    Terima Handover
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('integrated-handovers.show', $handover) }}" class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Detail</a>
                    </div>
                </div>

                @if ($handover->operational_notes || $handover->outstanding_notes)
                    <div class="mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-2">
                        @if ($handover->operational_notes)
                            <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kesiapan Operasional</p><p class="mt-0.5 text-[11px] text-slate-700">{{ $handover->operational_notes }}</p></div>
                        @endif
                        @if ($handover->outstanding_notes)
                            <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Outstanding Follow-up</p><p class="mt-0.5 text-[11px] text-slate-700">{{ $handover->outstanding_notes }}</p></div>
                        @endif
                    </div>
                @endif
                @if ($canCorrect || $canDelete)
                    <details class="mt-3 border-t border-slate-100 pt-3">
                        <summary class="cursor-pointer text-[11px] font-semibold text-slate-600 hover:text-slate-900">Koreksi / Pembatalan (Supervisor)</summary>
                        <div class="mt-3 grid gap-4 lg:grid-cols-2">
                            @if ($canCorrect)
                                <form method="POST" action="{{ route('integrated-handovers.correct', $handover) }}" class="rounded-md border border-slate-200 bg-slate-50 p-3">
                                    @csrf @method('PATCH')
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-600">Koreksi Data</p>
                                    <label for="actual_take_time_{{ $handover->id }}" class="mt-2 block text-[11px] font-medium text-slate-700">Waktu aktual take over</label>
                                    <input type="datetime-local" id="actual_take_time_{{ $handover->id }}" name="actual_take_time" value="{{ $handover->actual_take_time?->format('Y-m-d\TH:i') }}" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" />
                                    <label for="operational_notes_{{ $handover->id }}" class="mt-2 block text-[11px] font-medium text-slate-700">Catatan kesiapan</label>
                                    <textarea id="operational_notes_{{ $handover->id }}" name="operational_notes" rows="2" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]">{{ $handover->operational_notes }}</textarea>
                                    <label for="receiver_notes_{{ $handover->id }}" class="mt-2 block text-[11px] font-medium text-slate-700">Catatan penerima</label>
                                    <textarea id="receiver_notes_{{ $handover->id }}" name="receiver_notes" rows="2" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]">{{ $handover->receiver_notes }}</textarea>
                                    <label for="reason_{{ $handover->id }}" class="mt-2 block text-[11px] font-medium text-slate-700">Alasan koreksi <span class="text-red-500">*</span></label>
                                    <input id="reason_{{ $handover->id }}" name="reason" required minlength="10" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Minimal 10 karakter, tercatat pada audit trail" />
                                    <button type="submit" class="mt-2 rounded-md bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white">Simpan Koreksi</button>
                                </form>
                            @endif
                            @if ($canDelete)
                                <div class="rounded-md border border-red-200 bg-red-50/40 p-3">
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-red-700">Pembatalan / Penghapusan</p>
                                    <p class="mt-1 text-[10px] leading-4 text-red-800">Record yang sudah memindahkan tanggung jawab operasional tidak dapat dihapus. Gunakan pembatalan agar histori tetap utuh.</p>
                                    <form method="POST" action="{{ route('integrated-handovers.cancel', $handover) }}" class="mt-2">
                                        @csrf
                                        <label for="cancel_reason_{{ $handover->id }}" class="block text-[11px] font-medium text-slate-700">Alasan pembatalan <span class="text-red-500">*</span></label>
                                        <input id="cancel_reason_{{ $handover->id }}" name="reason" required minlength="10" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Minimal 10 karakter" />
                                        <button type="submit" class="mt-2 rounded-md border border-red-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-red-700" onclick="return confirm('Batalkan handover ini? Record dan audit trail tetap tersimpan.')">Batalkan Handover</button>
                                    </form>
                                    <form method="POST" action="{{ route('integrated-handovers.destroy', $handover) }}" class="mt-3 border-t border-red-200 pt-2">
                                        @csrf @method('DELETE')
                                        <label for="delete_reason_{{ $handover->id }}" class="block text-[11px] font-medium text-slate-700">Alasan penghapusan <span class="text-red-500">*</span></label>
                                        <input id="delete_reason_{{ $handover->id }}" name="reason" required minlength="10" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Minimal 10 karakter" />
                                        <button type="submit" class="mt-2 rounded-md bg-red-600 px-3 py-1.5 text-[11px] font-semibold text-white" onclick="return confirm('Hapus record ini? Penghapusan hanya berhasil jika tidak ada histori operasional.')">Hapus Record</button>
                                    </form>
                                </div>
                            @endif

                        </div>
                    </details>
                @endif
            </article>
        @empty
            <div class="rounded-lg border border-dashed border-slate-300 bg-white px-5 py-12 text-center">
                <p class="text-xs font-medium text-slate-500">Belum ada handover pada filter ini.</p>
                @can('shift-handovers.create')
                    <a href="{{ route('integrated-handovers.create') }}" class="mt-2 inline-block text-xs font-semibold text-primary hover:underline">Buat HandOver Shift</a>
                @endcan
            </div>
        @endforelse

        @if ($handovers->hasPages())
            <div>{{ $handovers->links() }}</div>
        @endif
    </div>
</x-layouts.app>
