<x-layouts.app title="Create CM Ticket" :breadcrumbs="['Tech Tickets' => route('technician-tickets.index'), 'Report Ticket' => null]">
    <div class="mb-6">
        <x-page-header
            title="Create Corrective Maintenance Ticket"
            description="Submit surveillance defect, equipment outage, or abnormal finding from CCTV monitoring."
        />
    </div>

    <div class="max-w-4xl">
        <form method="POST" action="{{ route('technician-tickets.store') }}" enctype="multipart/form-data" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
            @csrf

            <div class="mb-6 flex items-center justify-between border-b border-slate-100 pb-4">
                <div class="flex items-center gap-2">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-orange-50 text-orange-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-800">Operational Defect Information</h2>
                        <p class="text-[11px] text-slate-500">Source: <span class="font-medium text-slate-700">Operator Finding / Complaint</span></p>
                    </div>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">
                    Target: CM Work Queue
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Issue Title <span class="text-red-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Camera CAM-04 Video Feed Lost / Black Screen" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                    @error('title') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Defect Category <span class="text-red-500">*</span></label>
                    <select name="category" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">Select Category</option>
                        @foreach ($categories as $catKey => $catLabel)
                            <option value="{{ $catLabel }}" @selected(old('category') === $catLabel)>{{ $catLabel }}</option>
                        @endforeach
                    </select>
                    @error('category') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Priority Level <span class="text-red-500">*</span></label>
                    <select name="priority" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        @foreach ($priorities as $p)
                            <option value="{{ $p->value }}" @selected(old('priority', 'medium') === $p->value)>{{ $p->label() }}</option>
                        @endforeach
                    </select>
                    @error('priority') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                @if (! empty($selectedAssetId))
                    <input type="hidden" name="asset_id" value="{{ $selectedAssetId }}">
                @endif

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Zone</label>
                    <select name="zone" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">Select Zone</option>
                        @foreach ($zones as $zoneOption)
                            <option value="{{ $zoneOption }}" @selected(old('zone') === $zoneOption)>
                                {{ $zoneOption }}
                            </option>
                        @endforeach
                    </select>
                    @error('zone') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700">Subzone</label>
                    <input type="text" name="subzone" value="{{ old('subzone') }}" placeholder="e.g. Gate 1, Block C, Main Lobby..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                    @error('subzone') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Operational Impact</label>
                    <select name="impact" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">
                        <option value="">Select Impact Level (Optional)</option>
                        <option value="low" @selected(old('impact') === 'low')>Low - Minor / Redundant Coverage</option>
                        <option value="medium" @selected(old('impact') === 'medium')>Medium - Partial Area Blindspot</option>
                        <option value="high" @selected(old('impact') === 'high')>High - Critical Perimeter / Gate Blindspot</option>
                        <option value="critical" @selected(old('impact') === 'critical')>Critical - Facility-wide System Downtime</option>
                    </select>
                    @error('impact') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <x-evidence-photo-uploader
                        name-prefix="evidence_before"
                        legacy-input-name="evidence_before_photo"
                        module="tickets"
                        stage="before"
                        label="Upload Evidence Photos (Before / Snapshot)"
                        help="Upload multiple snapshots or defect photos (JPG, PNG, WEBP, max 5 MB/image). Supports captions, Lightbox preview, and automatic Upload Queue."
                    />
                    @error('evidence_before_photo') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Problem Description <span class="text-red-500">*</span></label>
                    <textarea name="description" rows="4" required placeholder="Detail the symptom, error message, exact time observed, channel/camera name, and initial verification..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('description') }}</textarea>
                    @error('description') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Additional Operational Notes</label>
                    <textarea name="operational_notes" rows="2" placeholder="Temporary workaround applied, operator instructions, handover remarks..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs focus:border-primary focus:outline-hidden">{{ old('operational_notes') }}</textarea>
                    @error('operational_notes') <span class="text-[11px] text-red-500">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-slate-100 pt-4">
                <span class="text-xs text-slate-500">Tiket akan langsung masuk ke antrean kerja teknisi (CM Queue).</span>
                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <a href="{{ route('technician-tickets.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Batal (Cancel)</a>
                    <button type="submit" id="btn-submit-ticket" style="background-color: #ea580c; color: #ffffff;" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2 text-xs font-bold text-white shadow-sm hover:bg-orange-700 transition-all cursor-pointer">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
                        </svg>
                        <span>Submit Ticket (Kirim Tiket CM)</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-layouts.app>
