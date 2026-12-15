<x-layouts.app title="Create CCTV Footage Request" :breadcrumbs="['Footage Requests' => route('footage-requests.index'), 'New Footage Request' => null]">
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-text-primary">Create CCTV Footage Request</h1>
            <p class="mt-1 text-xs text-text-secondary">
                Submit a formal request for CCTV footage extraction and review. Footage release requires authorized approval and is fully audited.
            </p>
        </div>

        <form method="POST" action="{{ route('footage-requests.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-border bg-surface p-6 shadow-2xs">
            @csrf
            <x-validation-errors />

            {{-- Section 1: Requester Information --}}
            <div>
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">1. Requester Information</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="requester_type" class="block text-xs font-semibold text-text-primary">Requester Type <span class="text-rose-500">*</span></label>
                        <select id="requester_type" name="requester_type" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                            <option value="internal" @selected(old('requester_type', 'internal') === 'internal')>Internal (Employee / Security / Department)</option>
                            <option value="external" @selected(old('requester_type') === 'external')>External (Tenant / Contractor / Authority / Partner)</option>
                        </select>
                    </div>

                    <div>
                        <label for="requester_name" class="block text-xs font-semibold text-text-primary">Requester Name <span class="text-rose-500">*</span></label>
                        <input type="text" id="requester_name" name="requester_name" value="{{ old('requester_name', auth()->user()?->name) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="employee_id" class="block text-xs font-semibold text-text-primary">Employee ID (Internal)</label>
                        <input type="text" id="employee_id" name="employee_id" value="{{ old('employee_id') }}" placeholder="e.g. EMP-1042" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="company_organization" class="block text-xs font-semibold text-text-primary">Company / Organization (External)</label>
                        <input type="text" id="company_organization" name="company_organization" value="{{ old('company_organization') }}" placeholder="e.g. PT Mitra Security / Authority" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="department" class="block text-xs font-semibold text-text-primary">Department</label>
                        <input type="text" id="department" name="department" value="{{ old('department') }}" placeholder="e.g. Security Operations / HSE / Facilities" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="contact_number" class="block text-xs font-semibold text-text-primary">Contact Number <span class="text-rose-500">*</span></label>
                        <input type="text" id="contact_number" name="contact_number" value="{{ old('contact_number') }}" required placeholder="e.g. +62 812-xxxx-xxxx / Ext 104" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="email" class="block text-xs font-semibold text-text-primary">Email Address</label>
                        <input type="email" id="email" name="email" value="{{ old('email', auth()->user()?->email) }}" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>
                </div>
            </div>

            {{-- Section 2: Incident & Footage Specification --}}
            <div>
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">2. Incident &amp; Footage Time Range</h2>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="incident_at" class="block text-xs font-semibold text-text-primary">Incident Date &amp; Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" id="incident_at" name="incident_at" value="{{ old('incident_at', now()->subHours(2)->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="incident_location" class="block text-xs font-semibold text-text-primary">Incident Location / Zone <span class="text-rose-500">*</span></label>
                        <input type="text" id="incident_location" name="incident_location" list="location-suggestions" value="{{ old('incident_location') }}" required placeholder="e.g. BIP Traffic - Gate 2 / Premises Area" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        <datalist id="location-suggestions">
                            <option value="BIP Traffic"></option>
                            <option value="Premises Area"></option>
                            <option value="Common Facilities"></option>
                            <option value="Resident Area"></option>
                            <option value="Dormitory Area"></option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->name }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div>
                        <label for="camera_location" class="block text-xs font-semibold text-text-primary">Camera Location (If Known)</label>
                        <input type="text" id="camera_location" name="camera_location" value="{{ old('camera_location') }}" placeholder="e.g. North Perimeter Pole 04" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="camera_id" class="block text-xs font-semibold text-text-primary">Camera ID / Channel (If Known)</label>
                        <input type="text" id="camera_id" name="camera_id" value="{{ old('camera_id') }}" placeholder="e.g. CAM-BIP-014" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="footage_start_at" class="block text-xs font-semibold text-text-primary">Footage Start Date &amp; Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" id="footage_start_at" name="footage_start_at" value="{{ old('footage_start_at', now()->subHours(3)->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="footage_end_at" class="block text-xs font-semibold text-text-primary">Footage End Date &amp; Time <span class="text-rose-500">*</span></label>
                        <input type="datetime-local" id="footage_end_at" name="footage_end_at" value="{{ old('footage_end_at', now()->subHour()->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>
                </div>
            </div>

            {{-- Section 3: Purpose, Description & Supporting Documents --}}
            <div>
                <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">3. Request Justification &amp; Supporting Documents</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="purpose" class="block text-xs font-semibold text-text-primary">Purpose of Request <span class="text-rose-500">*</span></label>
                        <input type="text" id="purpose" name="purpose" value="{{ old('purpose') }}" required placeholder="e.g. Security Incident Investigation / Vehicle Collision Verification" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                    </div>

                    <div>
                        <label for="description" class="block text-xs font-semibold text-text-primary">Detailed Description <span class="text-rose-500">*</span></label>
                        <textarea id="description" name="description" rows="4" required placeholder="Describe the incident context, subjects/vehicles of interest, and exact sequence to extract..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('description') }}</textarea>
                    </div>

                    @can('footage-requests.process')
                        <div>
                            <label for="assigned_engineer_id" class="block text-xs font-semibold text-text-primary">Assign Surveillance Engineer (Optional)</label>
                            <select id="assigned_engineer_id" name="assigned_engineer_id" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                <option value="">-- Assign Later --</option>
                                @foreach ($engineers as $eng)
                                    <option value="{{ $eng->id }}" @selected((int) old('assigned_engineer_id') === $eng->id)>{{ $eng->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endcan

                    <div>
                        <x-evidence-photo-uploader
                            prefix="evidence"
                            module="footage"
                            stage="submission"
                            label="Evidence / Supporting Documents (Multiple Images with Preview)"
                        />
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                <a href="{{ route('footage-requests.index') }}" class="rounded-md border border-border bg-surface px-4 py-2 text-xs font-semibold text-text-secondary hover:bg-surface-muted transition">
                    Cancel
                </a>
                <button type="submit" class="rounded-md bg-accent-solid px-5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                    Submit Footage Request
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>

