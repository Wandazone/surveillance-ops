<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>CCTV Operator Room Access Request · {{ config('app.name', 'SRV Operation') }}</title>
        @fonts
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-background text-text-primary antialiased font-body">
        <header class="border-b border-border bg-surface">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex size-9 items-center justify-center rounded-lg bg-accent-solid text-white shadow-xs">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-text-primary">SRV Operation — Public Access Portal</p>
                        <p class="text-[11px] text-text-secondary">CCTV Operator Room Access Request &amp; Visitor Clearance</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('public.access-request.track') }}" class="rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs font-semibold text-text-primary hover:bg-surface transition">
                        Track Request Status
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}" class="rounded-md bg-accent-solid px-3 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition">
                            Internal Dashboard
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6">
            <x-flash-messages />
            <x-validation-errors />

            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-text-primary">CCTV Operator Room Access Request</h1>
                <p class="mt-1 text-xs text-text-secondary">
                    No SRV-OPS account is required. Select Internal or External request below. Approved visitors will receive a unique Access Request ID and QR Code for room check-in.
                </p>
            </div>

            {{-- Form Type Tabs --}}
            <div class="mb-6 grid grid-cols-2 gap-3 rounded-lg border border-border bg-surface p-1.5 shadow-2xs">
                <a href="{{ route('public.access-request.create', ['type' => 'internal']) }}" @class([
                    'rounded-md px-4 py-2.5 text-center text-xs font-bold transition',
                    'bg-accent-solid text-white shadow-xs' => $activeTab === 'internal',
                    'text-text-secondary hover:bg-surface-muted hover:text-text-primary' => $activeTab !== 'internal',
                ])>
                    A. Internal Request (Employees &amp; Internal Staff)
                </a>
                <a href="{{ route('public.access-request.create', ['type' => 'external']) }}" @class([
                    'rounded-md px-4 py-2.5 text-center text-xs font-bold transition',
                    'bg-accent-solid text-white shadow-xs' => $activeTab === 'external',
                    'text-text-secondary hover:bg-surface-muted hover:text-text-primary' => $activeTab !== 'external',
                ])>
                    B. External Request (Contractors, Vendors &amp; Guests)
                </a>
            </div>

            @if ($activeTab === 'internal')
                {{-- A. INTERNAL REQUEST FORM --}}
                <form method="POST" action="{{ route('public.access-request.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-border bg-surface p-6 shadow-2xs">
                    @csrf
                    <input type="hidden" name="requester_type" value="internal">
                    <input type="text" name="website_url" class="hidden" tabindex="-1" autocomplete="off">

                    <div class="border-b border-border pb-2">
                        <h2 class="text-sm font-bold text-text-primary">A. Internal Access Request Form</h2>
                        <p class="text-[11px] text-text-secondary">For internal employees requesting temporary access to the CCTV Operator Room.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Requester Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="requester_name" value="{{ old('requester_name') }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Employee ID <span class="text-rose-500">*</span></label>
                            <input type="text" name="employee_id" value="{{ old('employee_id') }}" required placeholder="e.g. EMP-2048" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Department <span class="text-rose-500">*</span></label>
                            <input type="text" name="department" value="{{ old('department') }}" required placeholder="e.g. IT Infrastructure / HSE" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Position</label>
                            <input type="text" name="position" value="{{ old('position') }}" placeholder="e.g. Network Engineer" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Contact Number <span class="text-rose-500">*</span></label>
                            <input type="text" name="contact_number" value="{{ old('contact_number') }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Requested Visit Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="visit_date" value="{{ old('visit_date', now()->toDateString()) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Number of Visitors <span class="text-rose-500">*</span></label>
                            <input type="number" name="number_of_visitors" value="{{ old('number_of_visitors', 1) }}" min="1" max="50" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Planned Check-in Date &amp; Time <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="planned_check_in_at" value="{{ old('planned_check_in_at', now()->addHour()->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Planned Check-out Date &amp; Time <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="planned_check_out_at" value="{{ old('planned_check_out_at', now()->addHours(3)->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Internal Host / PIC <span class="text-rose-500">*</span></label>
                            <input type="text" name="internal_host_name" value="{{ old('internal_host_name') }}" required placeholder="Name of Surveillance Engineer or Shift Supervisor hosting the visit" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Purpose of Visit <span class="text-rose-500">*</span></label>
                            <textarea name="visit_purpose" rows="3" required placeholder="Explain the operational reason for entering the CCTV Operator Room..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('visit_purpose') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Additional Visitor Names (One per line or comma-separated)</label>
                            <textarea name="additional_visitor_names" rows="2" placeholder="Optional: List accompanying internal staff names..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('additional_visitor_names') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Supporting Documents (JPG, PNG, WEBP, PDF up to 5MB)</label>
                            <input type="file" name="supporting_documents_files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                        <button type="submit" class="rounded-md bg-accent-solid px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                            Submit Internal Access Request
                        </button>
                    </div>
                </form>
            @else
                {{-- B. EXTERNAL REQUEST FORM --}}
                <form method="POST" action="{{ route('public.access-request.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-lg border border-border bg-surface p-6 shadow-2xs">
                    @csrf
                    <input type="hidden" name="requester_type" value="external">
                    <input type="text" name="website_url" class="hidden" tabindex="-1" autocomplete="off">

                    <div class="border-b border-border pb-2">
                        <h2 class="text-sm font-bold text-text-primary">B. External Access Request Form</h2>
                        <p class="text-[11px] text-text-secondary">For external contractors, vendors, auditors, or official guests visiting the CCTV Operator Room.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Company / Organization <span class="text-rose-500">*</span></label>
                            <input type="text" name="company_organization" value="{{ old('company_organization') }}" required placeholder="e.g. PT Telkom / Vendor Maintenance" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Visitor Name <span class="text-rose-500">*</span></label>
                            <input type="text" name="visitor_name" value="{{ old('visitor_name') }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Position</label>
                            <input type="text" name="position" value="{{ old('position') }}" placeholder="e.g. Field Specialist" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Identity Number (If Required by Policy)</label>
                            <input type="text" name="identity_number" value="{{ old('identity_number') }}" placeholder="National ID / Company Badge No." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Contact Number <span class="text-rose-500">*</span></label>
                            <input type="text" name="contact_number" value="{{ old('contact_number') }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Email</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Visit Date <span class="text-rose-500">*</span></label>
                            <input type="date" name="visit_date" value="{{ old('visit_date', now()->toDateString()) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Number of Visitors <span class="text-rose-500">*</span></label>
                            <input type="number" name="number_of_visitors" value="{{ old('number_of_visitors', 1) }}" min="1" max="50" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Planned Check-in Date &amp; Time <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="planned_check_in_at" value="{{ old('planned_check_in_at', now()->addHour()->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Planned Check-out Date &amp; Time <span class="text-rose-500">*</span></label>
                            <input type="datetime-local" name="planned_check_out_at" value="{{ old('planned_check_out_at', now()->addHours(3)->format('Y-m-d\TH:i')) }}" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Internal Host / PIC <span class="text-rose-500">*</span></label>
                            <input type="text" name="internal_host_name" value="{{ old('internal_host_name') }}" required placeholder="Internal SRV-OPS Host or Supervisor responsible for escorting" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Visit Purpose <span class="text-rose-500">*</span></label>
                            <textarea name="visit_purpose" rows="3" required placeholder="Detail the work order, audit, or technical activity requiring room entry..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('visit_purpose') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Visitor List (Accompanying External Team Members)</label>
                            <textarea name="visitor_list" rows="2" placeholder="One visitor name per line..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('visitor_list') }}</textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-text-primary">Supporting Documents (Work Permit, Letter of Assignment, ID)</label>
                            <input type="file" name="supporting_documents_files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 border-t border-border pt-4">
                        <button type="submit" class="rounded-md bg-accent-solid px-5 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                            Submit External Access Request
                        </button>
                    </div>
                </form>
            @endif
        </main>
    </body>
</html>

