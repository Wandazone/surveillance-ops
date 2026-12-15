<x-layouts.app :title="'Visit Log ' . $visitLog->visit_log_number" :breadcrumbs="['Room Visit Log' => route('room-access.visits.index'), $visitLog->visit_log_number => null]">
    @php
        $currentStatus = $visitLog->status;
        $evidencePhotos = is_array($visitLog->evidence_photos) ? $visitLog->evidence_photos : [];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-lg font-bold text-accent-text">{{ $visitLog->visit_log_number }}</span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $currentStatus->badgeClass() }}">
                        {{ $currentStatus->label() }}
                    </span>
                    @if ($visitLog->is_walk_in)
                        <span class="inline-flex items-center rounded bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                            WALK-IN ({{ strtoupper($visitLog->walk_in_auth_status ?? 'pending') }})
                        </span>
                    @endif
                </div>
                <h1 class="mt-1 text-xl font-bold text-text-primary">{{ $visitLog->visitor_name }} ({{ strtoupper($visitLog->visitor_type) }})</h1>
                <p class="mt-0.5 text-xs text-text-secondary">
                    {{ $visitLog->department_or_company ?: '-' }} · Room/Area: <strong>{{ $visitLog->room_area }}</strong> · Host/PIC: <strong>{{ $visitLog->host_pic_name }}</strong>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Visit Log Record</h2>
                    <dl class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-text-secondary">Visit Log ID</dt>
                            <dd class="mt-0.5 font-mono font-bold text-text-primary">{{ $visitLog->visit_log_number }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Linked Access Request ID</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">
                                @if ($visitLog->accessRequest)
                                    <a href="{{ route('room-access.requests.show', $visitLog->accessRequest) }}" class="text-accent-text hover:underline">{{ $visitLog->accessRequest->request_number }}</a>
                                @else
                                    Walk-in (No prior Access Request)
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Identity Reference</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $visitLog->identity_reference ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Visit Date</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $visitLog->visit_date?->format('Y-m-d') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Actual Check-in Time</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">{{ $visitLog->actual_check_in_at?->format('Y-m-d H:i:s') ?: 'Not checked in' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Actual Check-out Time</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">{{ $visitLog->actual_check_out_at?->format('Y-m-d H:i:s') ?: 'Not checked out' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Operator on Duty</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $visitLog->operatorOnDuty?->name ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Visit Duration</dt>
                            <dd class="mt-0.5 font-semibold text-text-primary">{{ $visitLog->durationMinutes() !== null ? $visitLog->durationMinutes() . ' minutes' : '-' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-text-secondary">Visit Purpose</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $visitLog->visit_purpose }}</dd>
                        </div>
                        @if ($visitLog->is_walk_in)
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-text-secondary">Walk-in Justification</dt>
                                <dd class="mt-0.5 text-text-primary">{{ $visitLog->walk_in_justification }}</dd>
                            </div>
                        @endif
                        @if ($visitLog->remarks)
                            <div class="sm:col-span-2">
                                <dt class="font-semibold text-text-secondary">Remarks</dt>
                                <dd class="mt-0.5 whitespace-pre-line text-text-primary">{{ $visitLog->remarks }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                {{-- Evidence Photos --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Evidence Photos ({{ count($evidencePhotos) }})</h2>
                    @if (count($evidencePhotos) > 0)
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($evidencePhotos as $photo)
                                <div class="rounded border border-border bg-surface-muted p-2 text-xs">
                                    <img src="{{ $photo['url'] ?? '' }}" alt="Visit Evidence" class="h-28 w-full rounded object-cover">
                                    <p class="mt-1 truncate font-medium text-text-primary">{{ $photo['caption'] ?: ($photo['filename'] ?? 'Photo') }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-text-secondary">No evidence photos attached.</p>
                    @endif
                </div>

                {{-- Audit Trail --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Room Visit Audit Log</h2>
                    <div class="space-y-2">
                        @foreach ($visitLog->events as $ev)
                            <div class="flex items-start justify-between gap-4 rounded border border-border bg-surface-muted/50 px-3 py-2 text-xs">
                                <div>
                                    <span class="font-mono font-bold uppercase text-accent-text">{{ $ev->event_type }}</span>
                                    <p class="mt-0.5 text-text-primary">{{ $ev->notes }}</p>
                                    <p class="text-[11px] text-text-secondary">Actor: {{ $ev->actor?->name ?: 'System' }}</p>
                                </div>
                                <span class="font-mono text-[11px] text-text-secondary">{{ $ev->created_at?->format('Y-m-d H:i:s') }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Right Column: Operator Check-in / Check-out Actions --}}
            <div class="space-y-6">
                @if ($visitLog->is_walk_in && $visitLog->walk_in_auth_status === 'pending_authorization' && (auth()->user()->can('room-access.authorize-walkin') || auth()->user()->can('room-access.approve')))
                    <div class="rounded-lg border border-amber-300 bg-surface p-5 shadow-2xs space-y-3">
                        <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Walk-in Authorization</h2>
                        <form method="POST" action="{{ route('room-access.visits.authorize-walk-in', $visitLog) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-text-primary">Decision</label>
                                <select name="decision" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                    <option value="approve">Approve Walk-in &amp; Check-in</option>
                                    <option value="reject">Reject Walk-in</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-text-primary">Authorization Notes</label>
                                <textarea name="notes" rows="2" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                            </div>
                            <button type="submit" class="w-full rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 cursor-pointer">
                                Submit Authorization
                            </button>
                        </form>
                    </div>
                @endif

                @can('room-access.manage-visits')
                    @if ($currentStatus === \App\Enums\RoomVisitStatus::SCHEDULED && (! $visitLog->is_walk_in || $visitLog->walk_in_auth_status === 'approved'))
                        <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                            <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Check-in Visitor</h2>
                            <form method="POST" action="{{ route('room-access.visits.check-in', $visitLog) }}" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary">Check-in Remarks</label>
                                    <textarea name="remarks" rows="2" placeholder="Badge number, escort details..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                                </div>
                                <x-evidence-photo-uploader
                                    prefix="evidence"
                                    module="room_access"
                                    stage="check_in"
                                    :existing="$evidencePhotos"
                                    label="Optional Check-in Evidence Photos"
                                />
                                <button type="submit" class="w-full rounded-md bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition cursor-pointer">
                                    Check-in Visitor Now
                                </button>
                            </form>
                        </div>
                    @endif

                    @if (in_array($currentStatus, [\App\Enums\RoomVisitStatus::CHECKED_IN, \App\Enums\RoomVisitStatus::OVERDUE], true))
                        <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                            <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Check-out Visitor</h2>
                            <form method="POST" action="{{ route('room-access.visits.check-out', $visitLog) }}" enctype="multipart/form-data" class="space-y-4">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-text-primary">Check-out Remarks</label>
                                    <textarea name="remarks" rows="2" placeholder="Badge returned, equipment verified..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                                </div>
                                <x-evidence-photo-uploader
                                    prefix="evidence"
                                    module="room_access"
                                    stage="check_out"
                                    :existing="$evidencePhotos"
                                    label="Optional Check-out Evidence Photos"
                                />
                                <button type="submit" class="w-full rounded-md bg-slate-800 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-slate-900 dark:bg-slate-200 dark:text-slate-900 transition cursor-pointer">
                                    Check-out Visitor Now
                                </button>
                            </form>
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</x-layouts.app>

