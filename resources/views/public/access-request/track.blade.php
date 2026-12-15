<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Track CCTV Room Access Request · {{ config('app.name', 'SRV Operation') }}</title>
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
                        <p class="text-sm font-bold text-text-primary">SRV Operation — Public Request Tracker</p>
                        <p class="text-[11px] text-text-secondary">Check CCTV Operator Room Access Request Status &amp; QR Pass</p>
                    </div>
                </div>
                <a href="{{ route('public.access-request.create') }}" class="rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-accent-solid-hover transition">
                    + New Access Request
                </a>
            </div>
        </header>

        <main class="mx-auto max-w-4xl px-4 py-8 sm:px-6 space-y-6">
            <x-flash-messages />

            {{-- Lookup Form --}}
            <form method="GET" action="{{ route('public.access-request.track') }}" class="rounded-lg border border-border bg-surface p-5 shadow-2xs">
                <h1 class="text-base font-bold text-text-primary">Track Access Request Status</h1>
                <p class="mt-0.5 text-xs text-text-secondary">Enter your Access Request ID and Secure Tracking Reference provided upon submission.</p>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="request_number" class="block text-xs font-semibold text-text-primary">Access Request ID</label>
                        <input type="text" id="request_number" name="request_number" value="{{ $requestNumber }}" required placeholder="e.g. RAR-20261102-0001" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 font-mono text-xs text-text-primary">
                    </div>
                    <div>
                        <label for="tracking_token" class="block text-xs font-semibold text-text-primary">Secure Tracking Reference</label>
                        <input type="text" id="tracking_token" name="tracking_token" value="{{ $trackingToken }}" required placeholder="16-char reference token" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 font-mono text-xs text-text-primary">
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full rounded-md bg-accent-solid px-4 py-2 text-xs font-semibold text-white hover:bg-accent-solid-hover transition cursor-pointer">
                            Check Status
                        </button>
                    </div>
                </div>
            </form>

            @if ($lookupError)
                <div class="rounded-lg border border-rose-300 bg-rose-50 p-4 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                    {{ $lookupError }}
                </div>
            @endif

            @if ($accessRequest)
                <div class="rounded-lg border border-border bg-surface p-6 shadow-2xs space-y-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between border-b border-border pb-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-lg font-bold text-accent-text">{{ $accessRequest->request_number }}</span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $accessRequest->status->badgeClass() }}">
                                    {{ $accessRequest->status->label() }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-text-secondary">
                                Secure Tracking Reference: <code class="rounded bg-surface-muted px-2 py-0.5 font-mono font-bold text-text-primary">{{ $accessRequest->tracking_token }}</code>
                            </p>
                        </div>

                        @if ($accessRequest->isApproved() && $accessRequest->qr_token)
                            <div class="rounded-lg border-2 border-emerald-500 bg-emerald-50/70 p-3 text-center dark:bg-emerald-950/30">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Approved Entry QR Code</p>
                                {{-- Deterministic SVG QR Matrix representation --}}
                                @php
                                    $hash = md5($accessRequest->qr_token);
                                @endphp
                                <svg class="mx-auto my-2 size-28 rounded bg-white p-2 shadow-2xs" viewBox="0 0 80 80" aria-label="Entry QR Code">
                                    <rect x="4" y="4" width="20" height="20" fill="none" stroke="#111827" stroke-width="4"/>
                                    <rect x="10" y="10" width="8" height="8" fill="#111827"/>
                                    <rect x="56" y="4" width="20" height="20" fill="none" stroke="#111827" stroke-width="4"/>
                                    <rect x="62" y="10" width="8" height="8" fill="#111827"/>
                                    <rect x="4" y="56" width="20" height="20" fill="none" stroke="#111827" stroke-width="4"/>
                                    <rect x="10" y="62" width="8" height="8" fill="#111827"/>
                                    @for ($r = 0; $r < 6; $r++)
                                        @for ($c = 0; $c < 5; $c++)
                                            @php
                                                $idx = ($r * 5 + $c) % 32;
                                                $bit = hexdec($hash[$idx]) % 2 === 0;
                                            @endphp
                                            @if ($bit)
                                                <rect x="{{ 28 + $c * 5 }}" y="{{ 26 + $r * 5 }}" width="4" height="4" fill="#111827"/>
                                            @endif
                                        @endfor
                                    @endfor
                                </svg>
                                <p class="font-mono text-xs font-bold text-emerald-900 dark:text-emerald-200">{{ $accessRequest->qr_token }}</p>
                                <p class="mt-0.5 text-[10px] text-emerald-700 dark:text-emerald-300">Present this QR code to the Operator on Duty upon arrival.</p>
                            </div>
                        @endif
                    </div>

                    {{-- Workflow Pipeline (Single-Level Operator Approval) --}}
                    @php
                        $isPendingApproval = in_array($accessRequest->status, [
                            \App\Enums\RoomAccessRequestStatus::SUBMITTED,
                            \App\Enums\RoomAccessRequestStatus::HOST_VERIFICATION,
                            \App\Enums\RoomAccessRequestStatus::SECURITY_REVIEW,
                            \App\Enums\RoomAccessRequestStatus::AUTHORIZED_APPROVAL,
                        ], true);
                        $isApprovedStage = $accessRequest->status === \App\Enums\RoomAccessRequestStatus::APPROVED;
                        $isScheduledStage = $accessRequest->status === \App\Enums\RoomAccessRequestStatus::SCHEDULED;
                        $isRejectedStage = $accessRequest->status === \App\Enums\RoomAccessRequestStatus::REJECTED;
                    @endphp
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <div @class([
                            'rounded-md border px-3 py-2.5 text-center text-xs font-semibold',
                            'border-accent bg-accent/10 text-accent-text' => $isPendingApproval,
                            'border-border bg-surface-muted text-text-secondary' => ! $isPendingApproval,
                        ])>
                            <span class="block text-[10px] font-mono opacity-75">Stage 1</span>
                            Submitted (Awaiting Operator Approval)
                        </div>

                        <div @class([
                            'rounded-md border px-3 py-2.5 text-center text-xs font-semibold',
                            'border-emerald-500 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' => $isApprovedStage,
                            'border-rose-500 bg-rose-500/10 text-rose-700 dark:text-rose-300' => $isRejectedStage,
                            'border-border bg-surface-muted text-text-secondary' => ! $isApprovedStage && ! $isRejectedStage,
                        ])>
                            <span class="block text-[10px] font-mono opacity-75">Stage 2</span>
                            {{ $isRejectedStage ? 'Rejected by Operator' : 'Approved by Operator' }}
                        </div>

                        <div @class([
                            'rounded-md border px-3 py-2.5 text-center text-xs font-semibold',
                            'border-accent bg-accent/10 text-accent-text' => $isScheduledStage,
                            'border-border bg-surface-muted text-text-secondary' => ! $isScheduledStage,
                        ])>
                            <span class="block text-[10px] font-mono opacity-75">Stage 3</span>
                            Scheduled
                        </div>
                    </div>

                    @if ($accessRequest->status === \App\Enums\RoomAccessRequestStatus::REJECTED)
                        <div class="rounded-md border border-rose-300 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                            <strong>Request Rejected:</strong> {{ $accessRequest->rejection_reason }}
                        </div>
                    @endif

                    <dl class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-text-secondary">Requester / Visitor Name</dt>
                            <dd class="mt-0.5 font-medium text-text-primary">{{ $accessRequest->requester_name }} ({{ strtoupper($accessRequest->requester_type) }})</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Department / Organization</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->department ?: ($accessRequest->company_organization ?: '-') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Visit Date &amp; Window</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">
                                {{ $accessRequest->planned_check_in_at?->format('Y-m-d H:i') }} → {{ $accessRequest->planned_check_out_at?->format('Y-m-d H:i') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Internal Host / PIC &amp; Visitors</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->internal_host_name }} ({{ $accessRequest->number_of_visitors }} visitor(s))</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-text-secondary">Purpose of Visit</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->visit_purpose }}</dd>
                        </div>
                    </dl>
                </div>
            @endif
        </main>
    </body>
</html>

