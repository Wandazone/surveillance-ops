<x-layouts.app title="Readiness Check #{{ $check->check_number }}" :breadcrumbs="['Readiness Checks' => route('readiness-checks.index'), $check->check_number => null]">
    <x-page-header
        title="Shift Readiness Check #{{ $check->check_number }}"
        description="Hasil pemeriksaan kesiapan perangkat CCTV shift {{ $check->shift?->name }} pada tanggal {{ $check->shift_date?->format('d M Y') }}."
    >
        <x-slot:actions>
            <a href="{{ route('readiness-checks.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                &larr; Kembali ke Daftar
            </a>
            @can('readiness-checks.create')
                <a href="{{ route('readiness-checks.create') }}" class="rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    + New Check
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if (session('status'))
        <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Metadata Summary Grid --}}
    <div class="mb-6 grid gap-4 rounded-lg border border-slate-200 bg-white p-5 shadow-xs sm:grid-cols-4">
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Operator</p>
            <p class="mt-1 text-xs font-semibold text-slate-800">{{ $check->operator?->name }}</p>
            <p class="text-[10px] text-slate-500 font-mono">{{ $check->operator?->email }}</p>
        </div>
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Shift & Tanggal</p>
            <p class="mt-1 text-xs font-semibold text-slate-800">{{ $check->shift?->name }}</p>
            <p class="text-[10px] text-slate-500">{{ $check->shift_date?->format('l, d M Y') }}</p>
        </div>
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Lokasi / Ruang</p>
            <p class="mt-1 text-xs font-semibold text-slate-800">{{ $check->location?->name ?? 'Main Control Room' }}</p>
            <p class="text-[10px] text-slate-500">{{ $check->location?->code ?? 'HQ-CCTV' }}</p>
        </div>
        <div>
            <p class="text-[11px] font-medium uppercase tracking-wider text-slate-400">Waktu Diperiksa</p>
            <p class="mt-1 text-xs font-semibold text-slate-800">{{ $check->checked_at?->format('H:i:s T') }}</p>
            <p class="text-[10px] text-slate-500">{{ $check->checked_at?->diffForHumans() }}</p>
        </div>
    </div>

    {{-- 4 Component Status Detailed Cards --}}
    @php
        $itemIcons = [
            'room_temperature' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
            'radio_devices' => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
            'monitors' => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
            'camera_views' => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
        ];

        $statusClasses = [
            'normal' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'problem' => 'bg-red-50 border-red-200 text-red-800 font-semibold',
            'unable_to_check' => 'bg-amber-50 border-amber-200 text-amber-800 font-semibold',
        ];
    @endphp

    <div class="space-y-4">
        @foreach ($check->items as $item)
            @php
                $isIssue = in_array($item->status->value, ['problem', 'unable_to_check'], true);
                $wo = $item->workOrder;
                $canVerify = $isIssue && $item->verification_status->value === 'pending' && $wo && in_array($wo->status->value, ['completed', 'closed'], true);
            @endphp

            <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <span class="rounded-full bg-slate-100 p-2.5 text-slate-700">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                {!! $itemIcons[$item->item_key->value] ?? '' !!}
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">{{ $item->item_key->label() }}</h3>
                            <p class="text-[11px] text-slate-500">{{ $item->item_key->description() }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="rounded-md border px-2.5 py-1 text-xs {{ $statusClasses[$item->status->value] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $item->status->label() }}
                        </span>

                        @if ($isIssue)
                            @if ($item->verification_status->value === 'verified')
                                <span class="rounded-md bg-emerald-100 border border-emerald-300 px-2.5 py-1 text-xs font-semibold text-emerald-800 flex items-center gap-1">
                                    <svg class="size-3.5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                    Verified Ready
                                </span>
                            @else
                                <span class="rounded-md bg-amber-100 border border-amber-300 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                    Pending Verification
                                </span>
                            @endif
                        @endif
                    </div>
                </div>

                @if ($isIssue)
                    <div class="mt-4 grid gap-4 lg:grid-cols-2">
                        {{-- Issue Details & Action Taken --}}
                        <div class="rounded-md bg-slate-50 border border-slate-200 p-4 space-y-3">
                            <div>
                                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Detail Masalah</h4>
                                <p class="mt-1 text-xs text-slate-800 font-medium whitespace-pre-line">{{ $item->issue_details }}</p>
                            </div>
                            <div>
                                <h4 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tindak Lanjut yang Dilakukan</h4>
                                <p class="mt-1 text-xs text-slate-800 whitespace-pre-line">{{ $item->action_taken }}</p>
                            </div>
                        </div>

                        {{-- Technician Work Order & Verification Card --}}
                        <div class="rounded-md border border-slate-200 p-4 space-y-3 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Tiket Teknisi (Work Order)</span>
                                    @if ($wo)
                                        <span class="rounded bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-700 uppercase">
                                            {{ $wo->status->label() }}
                                        </span>
                                    @endif
                                </div>

                                @if ($wo)
                                    <div class="mt-2 space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-500">WO Number:</span>
                                            @can('work-orders.view')
                                                <a href="{{ route('work-orders.show', $wo) }}" class="font-mono font-bold text-primary hover:underline" title="View Work Order">
                                                    {{ $wo->wo_number }}
                                                </a>
                                            @else
                                                <span class="font-mono font-bold text-primary">{{ $wo->wo_number }}</span>
                                            @endcan
                                        </div>
                                        @if ($wo->ticket)
                                            <div class="flex items-center justify-between">
                                                <span class="text-slate-500">CM Ticket:</span>
                                                <a href="{{ route('technician-tickets.show', $wo->ticket) }}" class="font-mono font-bold text-primary hover:underline" title="View CM Ticket">
                                                    {{ $wo->ticket->ticket_number }}
                                                </a>
                                            </div>
                                        @endif
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-500">Judul:</span>
                                            <span class="text-slate-800 truncate max-w-[200px]" title="{{ $wo->title }}">{{ $wo->title }}</span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-500">Teknisi Assigned:</span>
                                            <span class="text-slate-800 font-medium">{{ $wo->assignee?->name ?? 'Belum ditugaskan' }}</span>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <span class="text-slate-500">Prioritas:</span>
                                            <span class="font-semibold text-slate-700 uppercase text-[10px]">{{ $wo->priority->label() }}</span>
                                        </div>
                                    </div>

                                    @can('work-orders.execute')
                                        @if (in_array($wo->status->value, ['submitted', 'assigned', 'in_progress']))
                                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between">
                                                <span class="text-[11px] text-slate-500">Status: <strong class="uppercase text-slate-700">{{ $wo->status->label() }}</strong></span>
                                                <a href="{{ route('work-orders.show', $wo) }}" class="inline-flex items-center gap-1 rounded bg-primary px-2.5 py-1 text-xs font-semibold text-white hover:bg-primary-dark transition-colors">
                                                    Follow Up / Kerjakan &rarr;
                                                </a>
                                            </div>
                                        @endif
                                    @endcan
                                @else
                                    <p class="mt-2 text-xs text-slate-500 italic">Tidak ada tiket Work Order yang ditautkan.</p>
                                @endif
                            </div>

                            {{-- Verification Action Section --}}
                            <div class="mt-3 pt-3 border-t border-slate-100">
                                @if ($item->verification_status->value === 'verified')
                                    <div class="rounded-md bg-emerald-50/70 p-2.5 text-xs text-emerald-800 border border-emerald-200">
                                        <p class="font-semibold">Diverifikasi Siap oleh {{ $item->verifier?->name ?? 'Operator' }}</p>
                                        <p class="text-[11px] text-emerald-700 mt-0.5">Pada {{ $item->verified_at?->format('d M Y H:i:s') }}</p>
                                        @if ($item->verification_notes)
                                            <p class="text-[11px] text-emerald-900 mt-1 italic">"{{ $item->verification_notes }}"</p>
                                        @endif
                                    </div>
                                @elseif ($canVerify)
                                    @can('readiness-checks.verify')
                                        <form method="POST" action="{{ route('readiness-checks.verify', $item) }}" class="space-y-2">
                                            @csrf
                                            <div class="rounded-md bg-emerald-50 p-2 text-[11px] text-emerald-800 border border-emerald-200">
                                                Teknisi telah menyelesaikan perbaikan tiket #{{ $wo?->wo_number }}. Silakan periksa kembali perangkat dan lakukan verifikasi.
                                            </div>
                                            <input
                                                type="text"
                                                name="verification_notes"
                                                placeholder="Catatan verifikasi (cth: kamera kembali online, streaming lancar)..."
                                                class="w-full rounded border border-slate-300 px-2.5 py-1.5 text-xs focus:border-primary focus:outline-none"
                                            />
                                            <button
                                                type="submit"
                                                class="w-full inline-flex items-center justify-center gap-1.5 rounded-md bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition-colors"
                                            >
                                                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                                                Verifikasi Perangkat Siap
                                            </button>
                                        </form>
                                    @else
                                        <p class="text-xs text-slate-500 italic">Pekerjaan teknisi selesai. Menunggu verifikasi oleh Operator CCTV.</p>
                                    @endcan
                                @else
                                    <div class="rounded-md bg-amber-50/60 p-2 text-[11px] text-amber-800 border border-amber-200/70 flex items-center gap-1.5">
                                        <svg class="size-3.5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                        <span>Menunggu teknisi menyelesaikan pekerjaan perbaikan sebelum verifikasi kesiapan.</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Inspection Notes if present --}}
    @if ($check->notes)
        <div class="mt-6 rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Catatan Pemeriksaan Umum</h4>
            <p class="text-xs text-slate-800 whitespace-pre-line">{{ $check->notes }}</p>
        </div>
    @endif
</x-layouts.app>
