<x-layouts.app title="Record Incident" :breadcrumbs="['Incident Log' => route('incidents.index'), 'New Incident' => null]">
    <x-page-header
        title="Record Incident"
        description="Log an operational anomaly or technical failure observed from the control room."
    />

    <div
        class="mx-auto max-w-3xl"
        x-data="{
            incidentType: @js(old('incident_type', '')),
            severity: @js(old('severity', 'medium')),
            severityAutoHint: '',
            typeMeta: @js($typeMetaMap),
            get isTechnical() {
                return Boolean(this.typeMeta[this.incidentType]?.suggest_work_order);
            },
            onIncidentTypeChange() {
                const meta = this.typeMeta[this.incidentType];
                if (meta && meta.default_severity) {
                    this.severity = meta.default_severity;
                    this.severityAutoHint = 'Default severity otomatis disetel ke ' + meta.default_severity.toUpperCase() + ' (dapat diubah manual).';
                } else {
                    this.severityAutoHint = '';
                }
            }
        }"
    >
        <form method="POST" action="{{ route('incidents.store') }}" enctype="multipart/form-data" class="space-y-6 border-y border-border bg-surface p-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="incident-shift" class="mb-1 block text-xs font-semibold text-text-primary">Shift</label>
                    <select id="incident-shift" name="shift_id" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(old('shift_id', $currentShift?->id) == $shift->id)>
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="incident-occurred-at" class="mb-1 block text-xs font-semibold text-text-primary">Occurred At</label>
                    <input id="incident-occurred-at" type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs tabular-nums text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="incident-type" class="mb-1 block text-xs font-semibold text-text-primary">Incident Type <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select
                        id="incident-type"
                        name="incident_type"
                        x-model="incidentType"
                        @change="onIncidentTypeChange()"
                        required
                        class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                    >
                        <option value="">Pilih Jenis Insiden...</option>
                        @foreach ($groupedTypes as $group)
                            <optgroup label="{{ $group['label'] }}">
                                @foreach ($group['options'] as $option)
                                    <option value="{{ $option['value'] }}" @selected(old('incident_type') === $option['value'])>
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="incident-severity" class="mb-1 block text-xs font-semibold text-text-primary">Severity <span class="text-red-600 dark:text-red-400">*</span></label>
                    <select
                        id="incident-severity"
                        name="severity"
                        x-model="severity"
                        @change="severityAutoHint = ''"
                        required
                        class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                    >
                        @foreach ($severities as $sev)
                            <option value="{{ $sev->value }}" @selected(old('severity', 'medium') === $sev->value)>{{ $sev->label() }}</option>
                        @endforeach
                    </select>
                    <p x-show="severityAutoHint" x-cloak x-text="severityAutoHint" class="mt-1 text-[11px] font-medium text-accent-text" aria-live="polite"></p>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="incident-location" class="mb-1 block text-xs font-semibold text-text-primary">Location / Site</label>
                    <select id="incident-location" name="location_id" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                        <option value="">Select Location (Optional)...</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="incident-equipment-ref" class="mb-1 block text-xs font-semibold text-text-primary">Equipment / Device Reference</label>
                    <input
                        id="incident-equipment-ref"
                        type="text"
                        name="equipment_reference"
                        value="{{ old('equipment_reference') }}"
                        placeholder="e.g. CAM-GATE-01, NVR-02, SW-CORE-B"
                        :class="isTechnical ? 'border-accent/60' : 'border-border'"
                        class="w-full rounded-md border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                    />
                    <p
                        x-show="isTechnical"
                        x-cloak
                        class="mt-1.5 border-l-2 border-accent-solid bg-accent/5 px-2.5 py-1.5 text-[11px] leading-4 text-text-primary dark:bg-blue-950/30"
                    >
                        <strong class="font-semibold text-accent-text">Gangguan teknis CCTV:</strong> cantumkan kode perangkat (misal <span class="font-mono">CAM-GATE-01</span>, <span class="font-mono">NVR-02</span>) agar eskalasi ke teknisi lebih cepat.
                    </p>
                </div>
            </div>

            <div>
                <label for="incident-title" class="mb-1 block text-xs font-semibold text-text-primary">Incident Title / Summary <span class="text-red-600 dark:text-red-400">*</span></label>
                <input id="incident-title" type="text" name="title" value="{{ old('title') }}" required placeholder="Ringkasan singkat kejadian atau gangguan" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
            </div>

            <div>
                <label for="incident-description" class="mb-1 block text-xs font-semibold text-text-primary">Detailed Description &amp; Symptoms <span class="text-red-600 dark:text-red-400">*</span></label>
                <textarea id="incident-description" name="description" rows="4" required placeholder="Jelaskan kronologi awal, lokasi spesifik, atau gejala gangguan yang diamati dari ruang kontrol..." class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs leading-5 text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">{{ old('description') }}</textarea>
            </div>

            {{-- Evidence Photo Upload (Shared Component) --}}
            <div>
                <x-evidence-photo-uploader
                    name-prefix="evidence"
                    module="incidents"
                    stage="create"
                    label="Evidence Photos (Snapshots)"
                    help="Upload multiple CCTV snapshots or field evidence photos (JPG, PNG, WEBP, max 5 MB/image). Supports captions, Lightbox preview, and automatic Upload Queue."
                />
            </div>

            {{-- CCTV Footage Reference Section --}}
            <div class="space-y-4 border-t border-border pt-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-bold tracking-wider text-text-primary uppercase">CCTV Footage Reference</h3>
                        <p class="mt-0.5 text-[11px] text-text-secondary">Record surveillance playback, recording availability, or export repository reference</p>
                    </div>
                    <span class="rounded border border-border bg-surface-muted px-2 py-0.5 text-[11px] font-semibold text-text-secondary">
                        Optional
                    </span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="footage-availability" class="mb-1 block text-xs font-semibold text-text-primary">Footage Availability</label>
                        <select id="footage-availability" name="footage_availability" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none">
                            @foreach (\App\Enums\FootageAvailability::cases() as $fa)
                                <option value="{{ $fa->value }}" @selected(old('footage_availability', 'unavailable') === $fa->value)>
                                    {{ $fa->label() }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-text-secondary">Available, Pending Export, or Unavailable</p>
                    </div>

                    <div>
                        <label for="footage-storage" class="mb-1 block text-xs font-semibold text-text-primary">Footage Storage Location</label>
                        <input id="footage-storage" type="text" name="footage_storage_location" value="{{ old('footage_storage_location') }}" placeholder="e.g. NVR-01 Local HDD, NAS-STORAGE-02" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        <p class="mt-1 text-[11px] text-text-secondary">Specific storage system or repository hosting the footage</p>
                    </div>

                    <div>
                        <label for="footage-reference" class="mb-1 block text-xs font-semibold text-text-primary">Footage Reference / File Location</label>
                        <input id="footage-reference" type="text" name="footage_reference" value="{{ old('footage_reference') }}" placeholder="e.g. CAM-04_20261028_1000.mp4" class="w-full rounded-md border border-border bg-surface px-3 py-2 font-mono text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        <p class="mt-1 text-[11px] text-text-secondary">Filename, export reference ID, or folder path</p>
                    </div>

                    <div>
                        <label for="footage-time-range" class="mb-1 block text-xs font-semibold text-text-primary">Footage Time Range</label>
                        <input id="footage-time-range" type="text" name="footage_time_range" value="{{ old('footage_time_range') }}" placeholder="e.g. 2026-10-28 03:45 - 04:30 (45 mins)" class="w-full rounded-md border border-border bg-surface px-3 py-2 text-xs tabular-nums text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none" />
                        <p class="mt-1 text-[11px] text-text-secondary">Relevant recording start and end timestamps</p>
                    </div>
                </div>

                <div class="border-l-2 border-amber-600 bg-amber-50/70 px-3 py-2 text-[11px] text-amber-950 dark:border-amber-400 dark:bg-amber-950/30 dark:text-amber-200">
                    Footage fields are optional. Operators can report an incident even when footage is not yet exported or unavailable.
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                <a href="{{ route('incidents.index') }}" class="rounded-md border border-border bg-surface px-4 py-2 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary">
                    Cancel
                </a>
                <button type="submit" class="cursor-pointer rounded-md bg-accent-solid px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none">
                    Save Incident
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
