<x-layouts.app title="New Shift Readiness Check" :breadcrumbs="['Readiness Checks' => route('readiness-checks.index'), 'New Inspection' => null]">
    <x-page-header
        title="Operator Device & System Readiness Inspection"
        description="Lakukan pemeriksaan kesiapan perangkat CCTV pada awal shift. Masalah yang dilaporkan akan otomatis dibuatkan tiket atau ditautkan ke tiket teknisi yang belum selesai."
    />

    <form method="POST" action="{{ route('readiness-checks.store') }}" class="space-y-6" id="readiness-form">
        @csrf

        {{-- Shift & Inspection Context --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-semibold text-slate-900 mb-4 pb-2 border-b border-slate-100 flex items-center justify-between">
                <span>1. Shift & Operator Information</span>
                <span class="text-xs font-normal text-slate-500">Operator: <strong class="text-slate-700">{{ auth()->user()->name }}</strong></span>
            </h3>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="shift_id" class="block text-xs font-medium text-slate-700 mb-1">Shift <span class="text-red-500">*</span></label>
                    <select
                        id="shift_id"
                        name="shift_id"
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                        required
                    >
                        <option value="">Select current shift</option>
                        @foreach ($shifts as $sh)
                            <option value="{{ $sh->id }}" @selected(old('shift_id', $currentShift?->id) == $sh->id)>
                                {{ $sh->name }} ({{ substr($sh->start_time, 0, 5) }} - {{ substr($sh->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                    @error('shift_id')
                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="shift_date" class="block text-xs font-medium text-slate-700 mb-1">Shift Date <span class="text-red-500">*</span></label>
                    <input
                        type="date"
                        id="shift_date"
                        name="shift_date"
                        value="{{ old('shift_date', now()->format('Y-m-d')) }}"
                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                        required
                    />
                    @error('shift_date')
                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="location_id" class="block text-xs font-medium text-slate-700 mb-1">Monitoring Room / Location</label>
                    <select
                        id="location_id"
                        name="location_id"
                        class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                    >
                        <option value="">All / Main Control Room</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>
                                {{ $loc->name }} ({{ $loc->code }})
                            </option>
                        @endforeach
                    </select>
                    @error('location_id')
                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- 4 Component Checklist Sections --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <div class="mb-4 pb-2 border-b border-slate-100">
                <h3 class="text-sm font-semibold text-slate-900">2. Device & System Inspection Checklist</h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Periksa setiap komponen di bawah. Jika status <span class="font-medium text-red-600">Problem</span> atau <span class="font-medium text-amber-600">Unable to Check</span>, wajib mengisi detail masalah dan tindak lanjut. Tiket teknisi akan otomatis dibuat atau ditautkan.
                </p>
            </div>

            @php
                $itemMeta = [
                    'room_temperature' => [
                        'icon' => '<path d="M14 4v10.54a4 4 0 1 1-4 0V4a2 2 0 0 1 4 0Z"/>',
                        'desc' => 'Periksa pendingin ruangan server/CCTV (AC), suhu ambient, dan ventilasi.',
                    ],
                    'radio_devices' => [
                        'icon' => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
                        'desc' => 'Periksa ketersediaan baterai, kejernihan frekuensi suara, dan repeater/handy-talkie.',
                    ],
                    'monitors' => [
                        'icon' => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
                        'desc' => 'Periksa display video wall, resolusi monitor operator, dan port koneksi HDMI/DP.',
                    ],
                    'camera_views' => [
                        'icon' => '<path d="M23 7l-7 5 7 5V7z"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/>',
                        'desc' => 'Periksa live stream camera matrix, feed blackout/flicker, status PTZ dan recording.',
                    ],
                ];
            @endphp

            <div class="space-y-6">
                @foreach ($items as $item)
                    @php
                        $key = $item->value;
                        $oldStatus = old("items.{$key}.status", 'normal');
                        $showIssueForm = in_array($oldStatus, ['problem', 'unable_to_check'], true);
                    @endphp

                    <div class="rounded-lg border border-slate-200/90 bg-slate-50/30 p-4 transition-all" id="item-card-{{ $key }}">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-slate-200/60">
                            <div class="flex items-start gap-3">
                                <span class="rounded-full bg-white p-2 text-slate-700 shadow-xs mt-0.5">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        {!! $itemMeta[$key]['icon'] ?? '' !!}
                                    </svg>
                                </span>
                                <div>
                                    <h4 class="text-xs font-bold text-slate-900">{{ $item->label() }}</h4>
                                    <p class="text-[11px] text-slate-500">{{ $itemMeta[$key]['desc'] ?? $item->description() }}</p>
                                </div>
                            </div>

                            {{-- Status Radio Options --}}
                            <div class="flex items-center gap-2">
                                <label class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs font-medium cursor-pointer transition-colors bg-white border-slate-200 hover:bg-slate-50 has-[:checked]:bg-emerald-50 has-[:checked]:border-emerald-300 has-[:checked]:text-emerald-800">
                                    <input
                                        type="radio"
                                        name="items[{{ $key }}][status]"
                                        value="normal"
                                        @checked($oldStatus === 'normal')
                                        class="size-3.5 text-emerald-600 focus:ring-emerald-500"
                                        onchange="toggleIssueSection('{{ $key }}', this.value)"
                                    />
                                    <span>Normal</span>
                                </label>

                                <label class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs font-medium cursor-pointer transition-colors bg-white border-slate-200 hover:bg-slate-50 has-[:checked]:bg-red-50 has-[:checked]:border-red-300 has-[:checked]:text-red-800">
                                    <input
                                        type="radio"
                                        name="items[{{ $key }}][status]"
                                        value="problem"
                                        @checked($oldStatus === 'problem')
                                        class="size-3.5 text-red-600 focus:ring-red-500"
                                        onchange="toggleIssueSection('{{ $key }}', this.value)"
                                    />
                                    <span>Problem</span>
                                </label>

                                <label class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1.5 text-xs font-medium cursor-pointer transition-colors bg-white border-slate-200 hover:bg-slate-50 has-[:checked]:bg-amber-50 has-[:checked]:border-amber-300 has-[:checked]:text-amber-800">
                                    <input
                                        type="radio"
                                        name="items[{{ $key }}][status]"
                                        value="unable_to_check"
                                        @checked($oldStatus === 'unable_to_check')
                                        class="size-3.5 text-amber-600 focus:ring-amber-500"
                                        onchange="toggleIssueSection('{{ $key }}', this.value)"
                                    />
                                    <span>Unable to Check</span>
                                </label>
                            </div>
                        </div>

                        @error("items.{$key}.status")
                            <p class="mt-2 text-[11px] text-red-600">{{ $message }}</p>
                        @enderror

                        {{-- Issue Details & Action Taken (Conditional) --}}
                        <div
                            id="issue-section-{{ $key }}"
                            class="mt-4 pt-3 border-t border-dashed border-slate-200 {{ $showIssueForm ? '' : 'hidden' }}"
                        >
                            <div class="rounded-md bg-amber-50/50 border border-amber-200/70 p-3 mb-3 text-xs text-amber-800 flex items-start gap-2">
                                <svg class="size-4 shrink-0 mt-0.5 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                <div>
                                    <p class="font-semibold">Perhatian: Masalah akan diteruskan ke tiket teknisi.</p>
                                    <p class="text-[11px] text-amber-700 mt-0.5">Jelaskan kondisi perangkat dan tindakan awal yang sudah dilakukan. Tiket Work Order CM akan dibuat atau ditautkan ke tiket terbuka yang sudah ada.</p>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="issue_details_{{ $key }}" class="block text-xs font-medium text-slate-700 mb-1">
                                        Detail Masalah <span class="text-red-500">*</span>
                                    </label>
                                    <textarea
                                        id="issue_details_{{ $key }}"
                                        name="items[{{ $key }}][issue_details]"
                                        rows="2"
                                        placeholder="Contoh: Suhu server mencapai 28°C, AC 1 unit mati."
                                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                    >{{ old("items.{$key}.issue_details") }}</textarea>
                                    @error("items.{$key}.issue_details")
                                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label for="action_taken_{{ $key }}" class="block text-xs font-medium text-slate-700 mb-1">
                                        Tindak Lanjut / Tindakan Awal <span class="text-red-500">*</span>
                                    </label>
                                    <textarea
                                        id="action_taken_{{ $key }}"
                                        name="items[{{ $key }}][action_taken]"
                                        rows="2"
                                        placeholder="Contoh: Menghubungi teknisi duty via radio dan memindahkan load view."
                                        class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
                                    >{{ old("items.{$key}.action_taken") }}</textarea>
                                    @error("items.{$key}.action_taken")
                                        <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- General Notes Card --}}
        <div class="rounded-lg border border-slate-200 bg-white p-5 shadow-xs">
            <h3 class="text-sm font-semibold text-slate-900 mb-2">3. Catatan Pemeriksaan Umum (Opsional)</h3>
            <textarea
                name="notes"
                rows="2"
                placeholder="Catatan tambahan mengenai kondisi ruang monitor atau kesiapan operasional..."
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-primary focus:outline-none"
            >{{ old('notes') }}</textarea>
            @error('notes')
                <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center justify-end gap-3 pt-2">
            <a href="{{ route('readiness-checks.index') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                Batal
            </a>
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-md bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Simpan & Proses Tiket Teknisi
            </button>
        </div>
    </form>

    <script>
        function toggleIssueSection(itemKey, status) {
            const section = document.getElementById('issue-section-' + itemKey);
            const detailsInput = document.getElementById('issue_details_' + itemKey);
            const actionInput = document.getElementById('action_taken_' + itemKey);

            if (status === 'problem' || status === 'unable_to_check') {
                section.classList.remove('hidden');
                if (detailsInput && !detailsInput.value) detailsInput.focus();
            } else {
                section.classList.add('hidden');
            }
        }
    </script>
</x-layouts.app>
