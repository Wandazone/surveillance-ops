<x-layouts.app :title="'Access Request ' . $accessRequest->request_number" :breadcrumbs="['Access Requests' => route('room-access.requests.index'), $accessRequest->request_number => null]">
    @php
        $currentStatus = $accessRequest->status;
        $supportingDocs = is_array($accessRequest->supporting_documents) ? $accessRequest->supporting_documents : [];
        $visitorList = is_array($accessRequest->visitor_list) ? $accessRequest->visitor_list : [];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <span class="font-mono text-lg font-bold text-accent-text">{{ $accessRequest->request_number }}</span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $currentStatus->badgeClass() }}">
                        {{ $currentStatus->label() }}
                    </span>
                </div>
                <h1 class="mt-1 text-xl font-bold text-text-primary">{{ $accessRequest->requester_name }} ({{ strtoupper($accessRequest->requester_type) }})</h1>
                <p class="mt-0.5 text-xs text-text-secondary">
                    Public Tracking Reference: <code class="rounded bg-surface-muted px-2 py-0.5 font-mono font-bold text-text-primary">{{ $accessRequest->tracking_token }}</code>
                    · <a href="{{ route('public.access-request.track', ['request_number' => $accessRequest->request_number, 'tracking_token' => $accessRequest->tracking_token]) }}" target="_blank" class="text-accent-text hover:underline">Open Public Status Page ↗</a>
                </p>
            </div>

            @if ($accessRequest->qr_token)
                <div class="rounded-lg border-2 border-emerald-500 bg-emerald-50/70 px-4 py-2.5 text-right dark:bg-emerald-950/30">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">Approved QR Token</p>
                    <p class="font-mono text-sm font-bold text-emerald-900 dark:text-emerald-200">{{ $accessRequest->qr_token }}</p>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                {{-- Request Details --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Visitor &amp; Access Specification</h2>
                    <dl class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-text-secondary">Requester Type</dt>
                            <dd class="mt-0.5 font-bold uppercase text-text-primary">{{ $accessRequest->requester_type }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Employee ID / Identity No.</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->employee_id ?: ($accessRequest->identity_number ?: '-') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Department / Company</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->department ?: ($accessRequest->company_organization ?: '-') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Position &amp; Contact</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->position ?: '-' }} · {{ $accessRequest->contact_number }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Email Pemohon</dt>
                            <dd class="mt-0.5 text-text-primary">
                                @if ($accessRequest->email)
                                    <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $accessRequest->email }}</span>
                                @else
                                    <span class="text-amber-600 dark:text-amber-400 font-medium">Belum diisi (dapat dimasukkan pada form di sebelah kanan)</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Internal Host / PIC</dt>
                            <dd class="mt-0.5 font-medium text-text-primary">{{ $accessRequest->internal_host_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Waktu Kunjungan ke Ruangan CCTV</dt>
                            <dd class="mt-0.5 font-mono font-bold text-accent-text">
                                {{ $accessRequest->planned_check_in_at?->format('d M Y, H:i') }} → {{ $accessRequest->planned_check_out_at?->format('d M Y, H:i') }} WIB
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-text-secondary">Purpose of Visit</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $accessRequest->visit_purpose }}</dd>
                        </div>
                    </dl>

                    @if (count($visitorList) > 0)
                        <div class="border-t border-border pt-3">
                            <p class="text-xs font-semibold text-text-secondary">Accompanying Visitors ({{ count($visitorList) }})</p>
                            <ul class="mt-1 list-disc pl-5 text-xs text-text-primary">
                                @foreach ($visitorList as $v)
                                    <li>{{ is_array($v) ? ($v['name'] ?? '') : $v }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Connected Room Visit Logs --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Connected Room Visit Logs ({{ $accessRequest->visitLogs->count() }})</h2>
                    @if ($accessRequest->visitLogs->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($accessRequest->visitLogs as $vl)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                                    <div>
                                        <a href="{{ route('room-access.visits.show', $vl) }}" class="font-mono font-bold text-accent-text hover:underline">{{ $vl->visit_log_number }}</a>
                                        <span class="ml-1 font-semibold text-text-primary">{{ $vl->visitor_name }}</span>
                                        <span class="ml-2 inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $vl->status->badgeClass() }}">{{ $vl->status->label() }}</span>
                                    </div>
                                    <a href="{{ route('room-access.visits.show', $vl) }}" class="text-xs font-semibold text-accent-text hover:underline">Manage Visit →</a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-text-secondary">Scheduled Room Visit Logs will be generated automatically once this request is Approved.</p>
                    @endif
                </div>

                {{-- Audit Events --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Approval &amp; Review History</h2>
                    <div class="space-y-2">
                        @foreach ($accessRequest->events as $ev)
                            <div class="flex items-start justify-between gap-4 rounded border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                                <div>
                                    <span class="font-mono font-bold uppercase text-accent-text">{{ $ev->event_type }}</span>
                                    <p class="mt-0.5 text-text-primary">{{ $ev->notes }}</p>
                                    <p class="text-[11px] text-text-secondary">By: {{ $ev->actor_name ?: ($ev->actor?->name ?: 'System') }}</p>
                                </div>
                                <span class="font-mono text-[11px] text-text-secondary">{{ $ev->created_at?->format('Y-m-d H:i:s') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column: Workflow Transition Controls (Single-Level Operator Approval) --}}
            <div class="space-y-6">
                @if (! in_array($currentStatus, [\App\Enums\RoomAccessRequestStatus::REJECTED, \App\Enums\RoomAccessRequestStatus::SCHEDULED], true))
                    <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                        <div class="border-b border-border pb-2">
                            <h2 class="text-sm font-bold text-text-primary">Operator Approval Decision</h2>
                            <p class="text-[11px] text-text-secondary">Persetujuan 1-level oleh Operator dengan konfirmasi waktu kunjungan ke ruangan CCTV.</p>
                        </div>
                        <form method="POST" action="{{ route('room-access.requests.transition', $accessRequest) }}" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-text-primary">Decision / Next Stage</label>
                                <select name="target_status" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                    @if (in_array($currentStatus, [
                                        \App\Enums\RoomAccessRequestStatus::SUBMITTED,
                                        \App\Enums\RoomAccessRequestStatus::HOST_VERIFICATION,
                                        \App\Enums\RoomAccessRequestStatus::SECURITY_REVIEW,
                                        \App\Enums\RoomAccessRequestStatus::AUTHORIZED_APPROVAL,
                                    ], true))
                                        <option value="approved">Approve &amp; Generate QR Code (Operator Approval)</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\RoomAccessRequestStatus::APPROVED)
                                        <option value="scheduled">Mark Scheduled for Room Visit</option>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-primary">Email Pemohon (Penerima Notifikasi &amp; Tiket QR)</label>
                                <input type="email" name="email" value="{{ old('email', $accessRequest->email) }}" placeholder="e.g. pemohon@perusahaan.com" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                <p class="mt-1 text-[11px] text-text-secondary">Notifikasi status dan jadwal kunjungan akan otomatis dikirimkan ke email ini.</p>
                            </div>

                            <div class="rounded-md border border-border bg-surface-muted/60 p-3 space-y-3">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-text-primary">Waktu Kunjungan ke Ruangan CCTV</p>
                                <div>
                                    <label class="block text-[11px] font-semibold text-text-secondary">Waktu Masuk (Check-in)</label>
                                    <input type="datetime-local" name="planned_check_in_at" value="{{ old('planned_check_in_at', $accessRequest->planned_check_in_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-md border border-border bg-surface px-2.5 py-1.5 text-xs text-text-primary font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-text-secondary">Waktu Selesai (Check-out)</label>
                                    <input type="datetime-local" name="planned_check_out_at" value="{{ old('planned_check_out_at', $accessRequest->planned_check_out_at?->format('Y-m-d\TH:i')) }}" class="mt-1 w-full rounded-md border border-border bg-surface px-2.5 py-1.5 text-xs text-text-primary font-mono">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-text-primary">Operator Notes / Rejection Reason</label>
                                <textarea name="notes" rows="2" placeholder="Catatan persetujuan atau alasan penolakan..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                            </div>

                            <button type="submit" class="w-full rounded-md bg-accent-solid px-4 py-2.5 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                                Submit Operator Decision &amp; Kirim Notifikasi
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Dedicated Email Dispatch Card --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <div class="border-b border-border pb-2">
                        <h2 class="text-sm font-bold text-text-primary">Kirim Notifikasi Email ke Pemohon</h2>
                        <p class="text-[11px] text-text-secondary">Kirim atau kirim ulang rincian jadwal kunjungan ke ruangan CCTV dan QR Pass langsung ke kotak masuk email pemohon.</p>
                    </div>
                    <form method="POST" action="{{ route('room-access.requests.send-email', $accessRequest) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Email Pemohon</label>
                            <input type="email" name="email" value="{{ old('email', $accessRequest->email) }}" required placeholder="email@domain.com" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-text-primary">Catatan Tambahan (Opsional)</label>
                            <textarea name="custom_notes" rows="2" placeholder="Tambahan pesan atau instruksi untuk pemohon..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                        </div>
                        <button type="submit" class="w-full rounded-md border border-accent bg-accent/10 px-4 py-2 text-xs font-semibold text-accent-text hover:bg-accent-solid hover:text-white transition cursor-pointer">
                            ✉️ Kirim Notifikasi &amp; Jadwal Kunjungan ke Email
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>

