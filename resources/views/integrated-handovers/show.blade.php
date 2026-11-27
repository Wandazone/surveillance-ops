@php
    $canCorrect = auth()->user()?->can('shift-handovers.correct') ?? false;
    $canDelete = auth()->user()?->can('shift-handovers.delete') ?? false;
    $canAccept = auth()->user()?->can('shift-handovers.accept') ?? false;
    $myOfficer = $identity['officer'] ?? null;
    $myTeam = $identity['team'] ?? null;

    $isAwaitingAcceptance = in_array($handover->status, [\App\Enums\IntegratedHandoverStatus::DRAFT, \App\Enums\IntegratedHandoverStatus::READY_FOR_HANDOVER], true)
        && $handover->actual_take_time === null;

    $isFromMyTeam = ($myTeam && $handover->previous_team_id && (int) $myTeam->id === (int) $handover->previous_team_id)
        || ($myOfficer && $handover->previous_officer_id && (int) $myOfficer->id === (int) $handover->previous_officer_id);

    $isForMyTeam = $myTeam
        && $handover->current_team_id
        && (int) $myTeam->id === (int) $handover->current_team_id
        && ! $isFromMyTeam;
@endphp

<x-layouts.app title="Handover {{ $handover->handover_number }}" :breadcrumbs="['HandOver Shift' => route('integrated-handovers.index'), $handover->handover_number => null]">
    <x-page-header
        title="HandOver Shift {{ $handover->handover_number }}"
        description="Identitas petugas pembuat & penerima, team aktual, waktu take over, relasi issue, dan audit trail perubahan."
    >
        <x-slot:actions>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-semibold text-slate-700">{{ $handover->status->label() }}</span>
            <a href="{{ route('integrated-handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Kembali ke Log</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-5 lg:col-span-2">
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">Identitas Serah Terima &amp; Waktu Aktual</h2>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Team Pembuat / Yang Menyerahkan (Outgoing)</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $handover->previousTeam?->name ?? '—' }}</dd>
                        <dd class="text-[11px] text-slate-600">{{ $handover->previousOfficer?->name ?? $handover->creator?->name ?? '—' }}</dd>
                        @if ($handover->previousHandover)
                            <dd class="mt-1 text-[10px] text-slate-500">
                                Handover sebelumnya:
                                <a href="{{ route('integrated-handovers.show', $handover->previousHandover) }}" class="font-mono font-semibold text-primary hover:underline">{{ $handover->previousHandover->handover_number }}</a>
                            </dd>
                        @endif
                    </div>
                    <div class="rounded-md border border-emerald-200 bg-emerald-50/40 p-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-emerald-800">Team Tujuan / Penerima (Incoming)</dt>
                        <dd class="mt-0.5 text-sm font-semibold text-slate-900">{{ $handover->currentTeam?->name ?? '—' }}</dd>
                        <dd class="text-[11px] text-slate-600">
                            @if ($handover->currentOfficer)
                                {{ $handover->currentOfficer->name }} ({{ $handover->currentOfficer->employee_code ?: 'Tanpa kode pegawai' }})
                            @else
                                <span class="font-medium text-amber-700">Menunggu penerimaan oleh petugas {{ $handover->currentTeam?->name }}</span>
                            @endif
                        </dd>
                        @if ($handover->team_assignment_mismatch)
                            <dd class="mt-0.5 text-[10px] font-semibold text-orange-700">Berbeda dari team pada master petugas</dd>
                        @endif
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tanggal Shift</dt>
                        <dd class="mt-0.5 text-xs text-slate-800">{{ $handover->shift_date?->format('d M Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Waktu Aktual Take Over</dt>
                        <dd class="mt-0.5 text-xs font-semibold text-slate-900">{{ $handover->actual_take_time?->format('d M Y H:i:s') ?? 'Belum diterima (Menunggu Take Over)' }}</dd>
                        <dd class="text-[10px] text-slate-500">Roster (opsional): {{ $handover->scheduled_take_time?->format('d M Y H:i') ?? 'Tanpa roster' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dibuat Pada</dt>
                        <dd class="mt-0.5 text-xs text-slate-800">{{ $handover->created_at?->format('d M Y H:i:s') ?? '—' }}</dd>
                        <dd class="text-[10px] text-slate-500">Oleh: {{ $handover->previousOfficer?->name ?? $handover->creator?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Acknowledgement Penerima</dt>
                        <dd class="mt-0.5 text-xs text-slate-800">{{ $handover->acknowledgedBy?->name ?? 'Belum di-acknowledge' }}</dd>
                        <dd class="text-[10px] text-slate-500">{{ $handover->acknowledged_at?->format('d M Y H:i:s') ?? '—' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">Catatan HandOver</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kesiapan Operasional</p><p class="mt-1 text-[11px] leading-5 text-slate-700">{{ $handover->operational_notes ?: '—' }}</p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Outstanding Follow-up</p><p class="mt-1 text-[11px] leading-5 text-slate-700">{{ $handover->outstanding_notes ?: '—' }}</p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Catatan Penerima</p><p class="mt-1 text-[11px] leading-5 text-slate-700">{{ $handover->receiver_notes ?: '—' }}</p></div>
                    <div><p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Catatan Tambahan</p><p class="mt-1 text-[11px] leading-5 text-slate-700">{{ $handover->notes ?: '—' }}</p></div>
                </div>

                @if (! empty($handover->readiness_checklist))
                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Checklist Kesiapan</p>
                        <ul class="mt-2 grid gap-1.5 sm:grid-cols-2">
                            @foreach ($handover->readiness_checklist as $key => $row)
                                @php $item = \App\Enums\OperationalReadinessItem::tryFrom($key); @endphp
                                <li class="rounded bg-slate-50 px-2.5 py-1.5 text-[11px]">
                                    <span class="font-medium text-slate-800">{{ $item?->label() ?? $key }}</span>
                                    <span class="ml-1 rounded-full bg-white px-1.5 py-0.5 text-[9px] font-semibold uppercase text-slate-600">{{ $row['status'] ?? '—' }}</span>
                                    @if (! empty($row['notes']))<p class="text-[10px] text-slate-500">{{ $row['notes'] }}</p>@endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">Audit Trail ({{ $handover->corrections->count() }})</h2>
                @forelse ($handover->corrections as $correction)
                    <div class="mt-3 rounded-md border border-slate-200 bg-slate-50 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full bg-violet-100 px-2 py-0.5 text-[10px] font-semibold text-violet-800">{{ $correction->action->label() }}</span>
                            <span class="text-[10px] text-slate-500">{{ $correction->created_at?->format('d M Y H:i:s') }} · {{ $correction->actor?->name ?? 'sistem' }}</span>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-700">{{ $correction->reason }}</p>
                        @if (! empty($correction->changes))
                            <ul class="mt-1.5 space-y-0.5">
                                @foreach ($correction->changes as $field => $change)
                                    <li class="text-[10px] text-slate-500">
                                        <span class="font-semibold text-slate-700">{{ $field }}</span>:
                                        @if (is_array($change) && array_key_exists('from', $change))
                                            {{ is_scalar($change['from']) ? $change['from'] : json_encode($change['from']) }} &rarr; {{ is_scalar($change['to']) ? $change['to'] : json_encode($change['to']) }}
                                        @else
                                            {{ json_encode($change) }}
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @empty
                    <p class="mt-3 text-[11px] text-slate-400">Belum ada koreksi. Record asli tidak diubah.</p>
                @endforelse

                @if ($handover->trashed())
                    <p class="mt-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-[11px] text-red-800">Record dihapus oleh {{ $handover->deletedBy?->name ?? 'sistem' }} — {{ $handover->deletion_reason }}</p>
                @endif
            </section>
        </div>

        <aside class="h-fit space-y-4">
            {{-- Dual-Custody Acceptance / Segregation of Duties Panel --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-xs font-bold uppercase tracking-wider text-slate-900">Status &amp; Penerimaan Handover</h2>

                @if ($isAwaitingAcceptance)
                    <div class="mt-3 space-y-3">
                        <div class="rounded-md border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                            <p class="font-semibold">Menunggu Penerimaan oleh {{ $handover->currentTeam?->name }}</p>
                            <p class="mt-1 text-[11px] leading-5 text-amber-800">
                                Laporan handover dibuat oleh <strong>{{ $handover->previousTeam?->name ?? 'Team Pembuat' }}</strong> ({{ $handover->previousOfficer?->name ?? $handover->creator?->name ?? '—' }}) untuk diserahkan ke <strong>{{ $handover->currentTeam?->name }}</strong>.
                            </p>
                        </div>

                        @if ($isFromMyTeam)
                            <div class="rounded-md border border-red-200 bg-red-50 p-3 text-xs text-red-900" role="alert">
                                <p class="font-semibold">Pemisahan Tugas (Segregation of Duties):</p>
                                <p class="mt-1 text-[11px] leading-5 text-red-800">
                                    Akun Anda terdaftar pada <strong>{{ $myTeam?->name ?? 'Team Pembuat' }}</strong> yang membuat laporan handover ini. <strong>{{ $myTeam?->name ?? 'Team Pembuat' }}</strong> tidak dapat menerima handover sendiri.
                                </p>
                                <p class="mt-1.5 text-[10px] text-red-700">
                                    Hanya petugas dari <strong>{{ $handover->currentTeam?->name }}</strong> yang dapat menerima handover ini.
                                </p>
                            </div>
                        @elseif ($isForMyTeam && $canAccept)
                            @if ($handover->status === \App\Enums\IntegratedHandoverStatus::DRAFT)
                                <form method="POST" action="{{ route('integrated-handovers.ready', $handover) }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700">
                                        Tandai Siap Handover
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('integrated-handovers.take-over', $handover) }}" class="space-y-3 rounded-md border border-emerald-200 bg-emerald-50/40 p-3">
                                @csrf
                                <p class="text-[11px] font-semibold text-emerald-900">
                                    Penerima: {{ $myOfficer?->name }} · {{ $myTeam?->name }}
                                </p>
                                <div>
                                    <label for="receiver_notes" class="block text-xs font-medium text-slate-700">Catatan Penerima Shift</label>
                                    <textarea
                                        id="receiver_notes"
                                        name="receiver_notes"
                                        rows="3"
                                        placeholder="Konfirmasi kondisi control room, kamera, dan penerimaan tanggung jawab operasional..."
                                        class="mt-1 w-full rounded-md border border-slate-300 bg-white p-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                    >{{ old('receiver_notes') }}</textarea>
                                </div>
                                <button
                                    type="submit"
                                    class="w-full rounded-md bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700"
                                    onclick="return confirm('Terima HandOver Shift ini sebagai {{ $myTeam?->name }} ({{ $myOfficer?->name }})? Tanggung jawab operasional akan berpindah ke team Anda.')"
                                >
                                    Terima Handover &amp; Konfirmasi Take Over
                                </button>
                            </form>
                        @else
                            <div class="rounded-md border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
                                <p class="font-semibold text-slate-900">Hanya Untuk {{ $handover->currentTeam?->name }}</p>
                                <p class="mt-1 text-[11px] leading-5 text-slate-600">
                                    Handover ini ditujukan kepada <strong>{{ $handover->currentTeam?->name }}</strong>.
                                    @if ($myTeam)
                                        Akun Anda terdaftar pada <strong>{{ $myTeam->name }}</strong> sehingga tidak dapat menerima handover ini.
                                    @else
                                        Silakan login menggunakan akun petugas <strong>{{ $handover->currentTeam?->name }}</strong> untuk menerima handover ini.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>
                @else
                    <div class="mt-3 rounded-md border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900">
                        <p class="font-semibold">Handover Telah Diterima ({{ $handover->status->label() }})</p>
                        <p class="mt-1 text-[11px] text-emerald-800">
                            Diterima oleh <strong>{{ $handover->currentTeam?->name }}</strong> · <strong>{{ $handover->currentOfficer?->name ?? $handover->acknowledgedBy?->name }}</strong>
                            pada {{ $handover->actual_take_time?->format('d M Y H:i:s') }}.
                        </p>
                    </div>
                @endif
            </section>

            <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Record Operasional Diteruskan</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $handover->ownership_transfers_count }}</p>
                <p class="mt-1 text-[10px] text-slate-500">Incident, WO, dan Footage Request yang sama dipindahkan tanggung jawab monitoring-nya saat handover diterima, tanpa duplikasi.</p>
                <ul class="mt-3 max-h-56 space-y-1.5 overflow-y-auto">
                    @forelse ($handover->ownershipTransfers as $transfer)
                        <li class="rounded bg-slate-50 px-2.5 py-1.5 text-[11px]">
                            <span class="font-mono text-[10px] font-semibold text-primary">{{ $transfer->record_reference ?? '—' }}</span>
                            <p class="text-[10px] text-slate-500">{{ $transfer->previousOfficer?->name ?? 'Belum ditugaskan' }} → {{ $transfer->newOfficer?->name }}</p>
                        </li>
                    @empty
                        <li class="text-[11px] text-slate-400">Tidak ada record operasional yang diteruskan.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-600">Technical Assignment</p>
                <p class="mt-1 text-[11px] text-slate-600">Pergantian team operator tidak mengubah assignee teknisi, team teknis, status WO, maupun histori perbaikan.</p>
                <dl class="mt-2 space-y-1 text-[11px]">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Open incident</dt><dd class="font-semibold text-slate-800">{{ $outstanding['incidents']->count() }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">WO / ticket aktif</dt><dd class="font-semibold text-slate-800">{{ $outstanding['work_orders']->count() }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Pending footage request</dt><dd class="font-semibold text-slate-800">{{ ($outstanding['footage_requests'] ?? collect())->count() }}</dd></div>
                </dl>
            </section>

            @if ($canCorrect || $canDelete)
                <section class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tindakan Supervisor</p>
                    @if ($canDelete && ! $handover->trashed())
                        <form method="POST" action="{{ route('integrated-handovers.cancel', $handover) }}" class="mt-2">
                            @csrf
                            <label for="cancel_reason" class="block text-[11px] font-medium text-slate-700">Alasan pembatalan <span class="text-red-500">*</span></label>
                            <input id="cancel_reason" name="reason" required minlength="10" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Minimal 10 karakter" />
                            <button type="submit" class="mt-2 w-full rounded-md border border-red-300 bg-white px-3 py-1.5 text-[11px] font-semibold text-red-700" onclick="return confirm('Batalkan handover ini? Record dan audit trail tetap tersimpan.')">Batalkan Handover</button>
                        </form>
                    @endif
                    @if ($canDelete && ! $handover->trashed())
                        <form method="POST" action="{{ route('integrated-handovers.destroy', $handover) }}" class="mt-3 border-t border-slate-100 pt-3">
                            @csrf @method('DELETE')
                            <label for="delete_reason" class="block text-[11px] font-medium text-slate-700">Alasan penghapusan <span class="text-red-500">*</span></label>
                            <input id="delete_reason" name="reason" required minlength="10" class="mt-1 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Minimal 10 karakter" />
                            <button type="submit" class="mt-2 w-full rounded-md bg-red-600 px-3 py-1.5 text-[11px] font-semibold text-white" onclick="return confirm('Hapus record ini? Hanya berhasil jika tidak ada histori operasional.')">Hapus Record</button>
                        </form>
                    @endif
                    <p class="mt-2 text-[10px] text-slate-500">Koreksi tersedia pada halaman Log HandOver Shift.</p>
                </section>
            @endif
        </aside>
    </div>
</x-layouts.app>
