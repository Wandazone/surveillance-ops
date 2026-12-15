@php
    /** @var array{officer: \App\Models\ShiftOfficer|null, team: \App\Models\ShiftTeam|null, issue: string|null} $identity */
    $officer = $identity['officer'];
    $homeTeam = $identity['team'];
    $duty = $activeDuty;
    $incidents = $outstanding['incidents'];
    $workOrders = $outstanding['work_orders'];
    $footageRequests = $outstanding['footage_requests'] ?? collect();
    $pendingForMyTeam = $pendingForMyTeam ?? collect();
    $pendingFromMyTeam = $pendingFromMyTeam ?? collect();
@endphp

<x-layouts.app title="HandOver Shift" :breadcrumbs="['HandOver Shift' => route('integrated-handovers.index'), 'Form HandOver' => null]">
    <x-page-header
        title="HandOver Shift"
        description="Buat laporan penyerahan shift ke team tujuan. Sesuai aturan Pemisahan Tugas (Segregation of Duties), team yang membuat laporan handover tidak dapat menerima handover sendiri."
    >
        <x-slot:actions>
            <a href="{{ route('integrated-handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Log Handover</a>
        </x-slot:actions>
    </x-page-header>

    @if ($identity['issue'])
        <div class="mb-5 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3" role="alert">
            <p class="text-sm font-semibold text-amber-900">Identitas petugas belum lengkap</p>
            <p class="mt-1 text-xs leading-5 text-amber-800">{{ $identity['issue'] }}</p>
            <p class="mt-2 text-[11px] text-amber-700">HandOver Shift dinonaktifkan untuk akun ini sampai data petugas diperbaiki. Sistem tidak menggunakan identitas petugas lain sebagai pengganti.</p>
        </div>
    @endif

    @if ($pendingForMyTeam->isNotEmpty())
        <div class="mb-5 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3" role="status">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Handover Menunggu Penerimaan {{ $homeTeam?->name }}</p>
            <div class="mt-2 space-y-2">
                @foreach ($pendingForMyTeam as $pendingHo)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-emerald-200 bg-white px-3 py-2">
                        <div>
                            <p class="text-xs font-semibold text-slate-900">
                                <span class="font-mono text-primary">{{ $pendingHo->handover_number }}</span>
                                · Dari {{ $pendingHo->previousTeam?->name ?? '—' }} ({{ $pendingHo->previousOfficer?->name ?? '—' }})
                                &rarr; Ke {{ $pendingHo->currentTeam?->name }}
                            </p>
                            <p class="text-[11px] text-slate-600">{{ $pendingHo->operational_notes ?: 'Laporan handover siap diterima oleh team Anda.' }}</p>
                        </div>
                        <a href="{{ route('integrated-handovers.show', $pendingHo) }}" class="rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                            Buka &amp; Terima Handover &rarr;
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if ($pendingFromMyTeam->isNotEmpty())
        <div class="mb-5 rounded-lg border border-blue-200 bg-blue-50 px-4 py-3" role="status">
            <p class="text-xs font-bold uppercase tracking-wider text-blue-800">Laporan Handover {{ $homeTeam?->name }} Menunggu Penerimaan Team Tujuan</p>
            <div class="mt-2 space-y-2">
                @foreach ($pendingFromMyTeam as $pendingOut)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-blue-200 bg-white px-3 py-2">
                        <div>
                            <p class="text-xs font-semibold text-slate-900">
                                <span class="font-mono text-primary">{{ $pendingOut->handover_number }}</span>
                                · Dibuat oleh {{ $pendingOut->previousTeam?->name }} ({{ $pendingOut->previousOfficer?->name }})
                                &rarr; Menunggu diterima oleh <span class="font-bold text-blue-800">{{ $pendingOut->currentTeam?->name }}</span>
                            </p>
                            <p class="text-[11px] text-slate-600">Sesuai aturan Segregation of Duties, {{ $homeTeam?->name }} tidak dapat menerima laporan handover yang dibuatnya sendiri.</p>
                        </div>
                        <a href="{{ route('integrated-handovers.show', $pendingOut) }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Lihat Detail
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <form method="POST" action="{{ route('integrated-handovers.store') }}" class="space-y-5">
            @csrf

            {{-- 1. Identity & team --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">1. Identitas Pembuat Laporan &amp; Team Tujuan Handover</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-md border border-slate-200 bg-slate-50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Team Pembuat Handover (Outgoing)</p>
                        @if ($officer)
                            <p class="mt-1 text-sm font-semibold text-slate-900">{{ $officer->name }}</p>
                            <p class="text-[11px] font-semibold text-orange-700">{{ $officer->employee_code ?: 'Tanpa kode pegawai' }} · {{ $homeTeam?->name ?? 'Tanpa team' }}</p>
                            <p class="mt-1 text-[10px] text-slate-500">{{ auth()->user()->email }}</p>
                        @else
                            <p class="mt-1 text-xs text-amber-700">Belum tertaut ke Master Petugas.</p>
                        @endif
                        <p class="mt-2 text-[10px] text-slate-500">Identitas petugas &amp; team pembuat otomatis mengikuti akun yang sedang login.</p>
                    </div>

                    <div>
                        <label for="team_id" class="block text-xs font-medium text-slate-700">Handover ke Team Tujuan (Incoming) <span class="text-red-500">*</span></label>
                        <select id="team_id" name="team_id" required class="mt-1 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs" @disabled(! $canTakeOver)>
                            <option value="">Pilih Team Penerima (Selain {{ $homeTeam?->name ?? 'Team Anda' }})</option>
                            @foreach ($teams as $team)
                                @php
                                    $isOwnTeam = $homeTeam && (int) $team->id === (int) $homeTeam->id;
                                @endphp
                                <option value="{{ $team->id }}" @selected(old('team_id') == $team->id && ! $isOwnTeam) @disabled($isOwnTeam)>
                                    {{ $team->name }}{{ $isOwnTeam ? ' — (Team Anda: tidak dapat menerima handover sendiri)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('team_id')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                        <p class="mt-1 text-[10px] text-slate-500">Pilih team tujuan yang akan menerima serah terima shift. Team pembuat laporan tidak dapat memilih timnya sendiri.</p>
                    </div>
                </div>

                <div class="mt-4">
                    <label for="actual_take_time" class="block text-xs font-medium text-slate-700">Waktu Laporan Handover</label>
                    <input type="datetime-local" id="actual_take_time" name="actual_take_time"
                           value="{{ old('actual_take_time', now()->format('Y-m-d\TH:i')) }}"
                           class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs sm:max-w-xs" @disabled(! $canTakeOver) />
                    @error('actual_take_time')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-[10px] text-slate-500">Waktu aktual penerimaan shift (Take Over) akan tercatat saat team tujuan menerima handover ini.</p>
                </div>

                @if ($schedule)
                    <input type="hidden" name="current_schedule_id" value="{{ $schedule->id }}">
                    <div class="mt-4 rounded-md border border-emerald-200 bg-emerald-50/50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-800">Konteks Roster (opsional)</p>
                        <p class="mt-1 text-[11px] text-emerald-900">{{ $schedule->team?->name }} · {{ $schedule->officer?->name }} · {{ $schedule->scheduled_take_time?->format('d M Y H:i') }}</p>
                        <p class="mt-1 text-[10px] text-emerald-700">Roster hanya menjadi referensi laporan.</p>
                    </div>
                @endif
            </section>

            {{-- 2. Readiness --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">2. Catatan Kesiapan Operasional</h2>
                <p class="mt-2 text-[11px] text-slate-500">Checklist ini bagian dari form HandOver Shift. Tidak ada form readiness terpisah.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($readinessItems as $item)
                        <div class="rounded-md border border-slate-200 p-3">
                            <label for="readiness_{{ $item->value }}" class="text-[11px] font-semibold text-slate-800">{{ $item->label() }}</label>
                            <p class="mt-0.5 text-[10px] text-slate-500">{{ $item->description() }}</p>
                            <select id="readiness_{{ $item->value }}" name="readiness[{{ $item->value }}][status]" class="mt-2 w-full rounded border border-slate-300 px-2 py-1.5 text-xs" @disabled(! $canTakeOver)>
                                @foreach (['ready' => 'Ready', 'attention' => 'Attention', 'not_checked' => 'Not Checked'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old("readiness.{$item->value}.status", 'ready') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <input name="readiness[{{ $item->value }}][notes]" value="{{ old("readiness.{$item->value}.notes") }}" class="mt-2 w-full rounded border border-slate-300 px-2 py-1.5 text-[11px]" placeholder="Catatan opsional" @disabled(! $canTakeOver) />
                        </div>
                    @endforeach
                </div>

                <div class="mt-4">
                    <label for="operational_notes" class="block text-xs font-medium text-slate-700">Catatan Kesiapan Operasional</label>
                    <textarea id="operational_notes" name="operational_notes" rows="2" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" placeholder="Kondisi workstation, VMS, jaringan, dan komunikasi saat serah terima" @disabled(! $canTakeOver)>{{ old('operational_notes') }}</textarea>
                </div>
            </section>

            {{-- 3. Outstanding --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">3. Informasi dari Shift Sebelumnya</h2>

                @if ($duty)
                    <div class="mt-3 rounded-md border border-blue-200 bg-blue-50/50 p-3">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-800">Handover sebelumnya yang terhubung</p>
                        <p class="mt-1 text-xs font-semibold text-slate-900">{{ $duty->handover_number }}</p>
                        <p class="text-[11px] text-slate-700">{{ $duty->currentTeam?->name }} · {{ $duty->currentOfficer?->name }} · take over {{ $duty->actual_take_time?->format('d M Y H:i:s') }}</p>
                        @if ($duty->operational_notes)<p class="mt-1 text-[11px] text-slate-600">{{ $duty->operational_notes }}</p>@endif
                        <a href="{{ route('integrated-handovers.show', $duty) }}" class="mt-1 inline-block text-[11px] font-semibold text-primary hover:underline">Lihat detail handover</a>
                    </div>
                @else
                    <p class="mt-3 rounded-md border border-dashed border-slate-300 px-3 py-4 text-center text-[11px] text-slate-400">Belum ada handover aktif. Laporan ini akan diserahkan ke team penerima.</p>
                @endif

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-amber-700">Outstanding Incident ({{ $incidents->count() }})</p>
                        <ul class="mt-2 space-y-1.5">
                            @forelse ($incidents as $incident)
                                <li class="rounded bg-slate-50 px-2.5 py-1.5">
                                    <span class="font-mono text-[10px] font-semibold text-primary">{{ $incident->incident_number }}</span>
                                    <span class="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-semibold text-amber-800">{{ $incident->status->label() }}</span>
                                    <p class="truncate text-[11px] text-slate-700">{{ $incident->title }}</p>
                                </li>
                            @empty
                                <li class="text-[11px] text-slate-400">Tidak ada incident open.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-700">WO / Ticket Monitoring ({{ $workOrders->count() }})</p>
                        <ul class="mt-2 space-y-1.5">
                            @forelse ($workOrders as $workOrder)
                                <li class="rounded bg-slate-50 px-2.5 py-1.5">
                                    <span class="font-mono text-[10px] font-semibold text-primary">{{ $workOrder->wo_number }}</span>
                                    <span class="ml-1 rounded-full bg-blue-100 px-1.5 py-0.5 text-[9px] font-semibold text-blue-800">{{ $workOrder->status->label() }}</span>
                                    <p class="truncate text-[11px] text-slate-700">{{ $workOrder->title }}</p>
                                    <p class="text-[9px] text-slate-500">Engineer: {{ $workOrder->assignee?->name ?: 'Belum di-assign' }} (tidak berubah)</p>
                                </li>
                            @empty
                                <li class="text-[11px] text-slate-400">Tidak ada WO aktif.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-purple-700">Pending Footage Request ({{ $footageRequests->count() }})</p>
                        <ul class="mt-2 space-y-1.5">
                            @forelse ($footageRequests as $footageReq)
                                <li class="rounded bg-slate-50 px-2.5 py-1.5">
                                    <span class="font-mono text-[10px] font-semibold text-primary">{{ $footageReq->request_number }}</span>
                                    <span class="ml-1 rounded-full bg-purple-100 px-1.5 py-0.5 text-[9px] font-semibold text-purple-800">{{ $footageReq->status->label() }}</span>
                                    <p class="truncate text-[11px] text-slate-700">{{ $footageReq->purpose }}</p>
                                    <p class="text-[9px] text-slate-500">Pemohon: {{ $footageReq->requester_name }} ({{ $footageReq->department ?? 'External' }})</p>
                                </li>
                            @empty
                                <li class="text-[11px] text-slate-400">Tidak ada request footage pending.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="mt-4">
                    <label for="outstanding_notes" class="block text-xs font-medium text-slate-700">Outstanding Incident &amp; Follow-up</label>
                    <textarea id="outstanding_notes" name="outstanding_notes" rows="2" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" placeholder="Hal yang masih berjalan dan perlu dilanjutkan shift berikutnya" @disabled(! $canTakeOver)>{{ old('outstanding_notes') }}</textarea>
                </div>
            </section>

            {{-- 4. Submission & Segregation of Duties Notice --}}
            <section class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <h2 class="border-b border-slate-100 pb-3 text-sm font-semibold text-slate-900">4. Catatan Tambahan &amp; Pengiriman Laporan Handover</h2>

                <div class="mt-4">
                    <label for="notes" class="block text-xs font-medium text-slate-700">Catatan Tambahan Handover</label>
                    <textarea id="notes" name="notes" rows="2" class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-xs" placeholder="Instruksi khusus atau catatan serah terima untuk team penerima..." @disabled(! $canTakeOver)>{{ old('notes') }}</textarea>
                </div>

                <div class="mt-4 rounded-md border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                    <p class="font-semibold">Aturan Pemisahan Tugas (Segregation of Duties):</p>
                    <p class="mt-1 text-[11px] leading-5 text-amber-800">
                        Laporan handover yang dibuat oleh <strong>{{ $homeTeam?->name ?? 'Team Anda' }}</strong> hanya dapat diterima (Take Over) oleh petugas dari <strong>Team Tujuan</strong> yang dipilih. <strong>{{ $homeTeam?->name ?? 'Team Pembuat' }}</strong> tidak dapat menerima handover sendiri.
                    </p>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4">
                    <button type="submit" class="rounded-md bg-primary px-4 py-2.5 text-xs font-semibold text-white hover:bg-primary-dark disabled:cursor-not-allowed disabled:bg-slate-300"
                            onclick="return confirm('Kirim laporan HandOver Shift ini ke team tujuan? Team tujuan harus melakukan konfirmasi penerimaan (Take Over).')"
                            @disabled(! $canTakeOver)>
                        Buat &amp; Kirim Laporan Handover
                    </button>
                    <a href="{{ route('integrated-handovers.index') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                    <p class="text-[10px] text-slate-500">Assignment teknisi, status WO, dan histori perbaikan tidak berubah oleh handover ini.</p>
                </div>
            </section>
        </form>

        <aside class="h-fit space-y-4">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-xs">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tanggung Jawab Operasional Saat Ini</p>
                @if ($duty)
                    <p class="mt-2 text-sm font-semibold text-slate-900">{{ $duty->currentTeam?->name }}</p>
                    <p class="text-[11px] text-slate-600">{{ $duty->currentOfficer?->name }}</p>
                    <p class="mt-1 text-[10px] text-slate-500">Sejak {{ $duty->actual_take_time?->format('d M Y H:i:s') }}</p>
                @else
                    <p class="mt-2 text-xs text-slate-400">Belum ada team yang memegang tanggung jawab operasional.</p>
                @endif
            </div>

            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-600">Alur HandOver Antar-Team</p>
                <ol class="mt-2 list-decimal space-y-1 pl-4 text-[11px] text-slate-600">
                    <li>Team yang menyerahkan (mis. Team A) membuat laporan handover ke team tujuan (mis. Team B).</li>
                    <li>Team pembuat laporan <strong>tidak dapat</strong> menerima handover sendiri.</li>
                    <li>Petugas dari team tujuan (mis. Team B) login dan membuka detail handover.</li>
                    <li>Team tujuan mengisi catatan penerima &amp; melakukan <strong>Konfirmasi Terima Handover (Take Over)</strong>.</li>
                    <li>Tanggung jawab monitoring operasional berpindah ke team penerima.</li>
                </ol>
            </div>
        </aside>
    </div>
</x-layouts.app>
