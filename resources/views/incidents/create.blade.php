<x-layouts.app title="Record Incident" :breadcrumbs="['Incident Log' => route('incidents.index'), 'New Incident' => null]">
    <x-page-header
        title="Record Incident"
        description="Log an operational anomaly or technical failure observed from the control room."
    />

    <div class="mx-auto max-w-3xl">
        <form method="POST" action="{{ route('incidents.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-slate-200 bg-white p-6 shadow-xs dark:border-slate-800 dark:bg-slate-900">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift</label>
                    <select name="shift_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(old('shift_id', $currentShift?->id) == $shift->id)>
                                {{ $shift->name }} ({{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Occurred At</label>
                    <input type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden" />
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Incident Type <span class="text-red-500">*</span></label>
                    <select name="incident_type" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                        <option value="">Select Incident Type...</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('incident_type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Severity <span class="text-red-500">*</span></label>
                    <select name="severity" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                        @foreach ($severities as $sev)
                            <option value="{{ $sev->value }}" @selected(old('severity', 'medium') === $sev->value)>{{ $sev->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Location / Site</label>
                    <select name="location_id" class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden">
                        <option value="">Select Location (Optional)...</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->name }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Equipment / Device Reference</label>
                    <input type="text" name="equipment_reference" value="{{ old('equipment_reference') }}" placeholder="e.g. CAM-GATE-01, NVR-02, SW-CORE-B" class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden" />
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Incident Title / Summary <span class="text-red-500">*</span></label>
                <input type="text" name="title" value="{{ old('title') }}" required placeholder="Brief summary of failure or symptom" class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Detailed Description & Symptoms <span class="text-red-500">*</span></label>
                <textarea name="description" rows="4" required placeholder="Describe visual loss, error codes, failed ping/RTSP response, initial troubleshooting tried..." class="w-full rounded-md border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden">{{ old('description') }}</textarea>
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
            <div class="rounded-lg border border-slate-200 bg-slate-50/60 p-4 space-y-4 dark:border-slate-800 dark:bg-slate-900/50">
                <div class="flex items-center justify-between border-b border-slate-200/80 pb-2.5 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-md bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-400">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="17" x2="22" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/></svg>
                        </span>
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-slate-200">CCTV Footage Reference</h3>
                            <p class="text-[11px] text-slate-500">Record surveillance playback, recording availability, or export repository reference</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-slate-200/70 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                        Optional
                    </span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Availability</label>
                        <select name="footage_availability" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            @foreach (\App\Enums\FootageAvailability::cases() as $fa)
                                <option value="{{ $fa->value }}" @selected(old('footage_availability', 'unavailable') === $fa->value)>
                                    {{ $fa->label() }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-slate-400 mt-1">Available, Pending Export, or Unavailable</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Storage Location</label>
                        <input type="text" name="footage_storage_location" value="{{ old('footage_storage_location') }}" placeholder="e.g. NVR-01 Local HDD, NAS-STORAGE-02, Central Cloud Repository" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        <p class="text-[10px] text-slate-400 mt-1">Specific storage system or repository hosting the footage</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Reference / File Location</label>
                        <input type="text" name="footage_reference" value="{{ old('footage_reference') }}" placeholder="e.g. CAM-04_20261028_1000.mp4, EXP-2026-0042, /cctv/export/incident_02/" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs font-mono text-slate-800 focus:border-primary focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        <p class="text-[10px] text-slate-400 mt-1">Filename, export reference ID, or folder path</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Footage Time Range</label>
                        <input type="text" name="footage_time_range" value="{{ old('footage_time_range') }}" placeholder="e.g. 2026-10-28 03:45 - 04:30 (45 mins)" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-primary focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200" />
                        <p class="text-[10px] text-slate-400 mt-1">Relevant recording start and end timestamps</p>
                    </div>
                </div>

                <div class="rounded-md bg-amber-50/60 border border-amber-200/60 p-2 text-[11px] text-amber-800 flex items-start gap-2 dark:bg-amber-950/20 dark:border-amber-900/40 dark:text-amber-300">
                    <svg class="size-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span>Footage fields are optional. Operators can report an incident even when footage is not yet exported or unavailable.</span>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                <a href="{{ route('incidents.index') }}" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700">
                    Cancel
                </a>
                <button type="submit" class="rounded-md bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-dark transition-colors">
                    Save Incident
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>
