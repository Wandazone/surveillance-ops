<x-layouts.app :title="'Footage Request ' . $footageRequest->request_number" :breadcrumbs="['Footage Requests' => route('footage-requests.index'), $footageRequest->request_number => null]">
    @php
        $stages = [
            \App\Enums\FootageRequestStatus::SUBMITTED,
            \App\Enums\FootageRequestStatus::VERIFICATION,
            \App\Enums\FootageRequestStatus::APPROVAL,
            \App\Enums\FootageRequestStatus::PROCESSING,
            \App\Enums\FootageRequestStatus::READY_FOR_REVIEW,
            \App\Enums\FootageRequestStatus::DELIVERED,
            \App\Enums\FootageRequestStatus::COMPLETED,
        ];
        $currentStatus = $footageRequest->status;
        $supportingDocs = is_array($footageRequest->supporting_documents) ? $footageRequest->supporting_documents : [];
    @endphp

    <div class="space-y-6">
        {{-- Header --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-lg font-bold text-accent-text">{{ $footageRequest->request_number }}</span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $currentStatus->badgeClass() }}">
                        {{ $currentStatus->label() }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase {{ $footageRequest->approval_status === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300' : ($footageRequest->approval_status === 'rejected' ? 'bg-rose-100 text-rose-800 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/60 dark:text-amber-300') }}">
                        Approval: {{ $footageRequest->approval_status }}
                    </span>
                    @if ($footageRequest->isOverdue())
                        <span class="inline-flex items-center rounded bg-rose-100 px-2 py-0.5 text-xs font-bold text-rose-700 dark:bg-rose-950 dark:text-rose-300">
                            SLA OVERDUE ({{ $footageRequest->pendingAgingHours() }}h)
                        </span>
                    @endif
                </div>
                <h1 class="mt-1 text-xl font-bold text-text-primary">{{ $footageRequest->purpose }}</h1>
                <p class="mt-0.5 text-xs text-text-secondary">
                    Requested by <strong>{{ $footageRequest->requester_name }}</strong> ({{ strtoupper($footageRequest->requester_type) }})
                    on {{ $footageRequest->created_at?->format('Y-m-d H:i') }}
                    · Pending Aging: <strong>{{ $footageRequest->pendingAgingHours() }} hours</strong>
                </p>
            </div>

            {{-- Controlled Release / Download Action --}}
            <div class="flex flex-wrap items-center gap-2">
                @if ($footageRequest->canReleaseFootage() && (auth()->user()->can('footage-requests.download') || auth()->user()->can('footage-requests.deliver')))
                    <a href="{{ route('footage-requests.download', $footageRequest) }}" class="inline-flex items-center gap-1.5 rounded-md bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition">
                        Download Release Manifest &amp; Log Access
                    </a>
                @else
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300" title="Footage cannot be released without authorized approval">
                        🔒 Footage Release Locked Until Approved &amp; Processed
                    </span>
                @endif
            </div>
        </div>

        {{-- Workflow Stepper --}}
        <div class="rounded-lg border border-border bg-surface p-4 shadow-2xs">
            <p class="text-[11px] font-bold uppercase tracking-wider text-text-secondary mb-3">Controlled Workflow Pipeline</p>
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-7">
                @foreach ($stages as $idx => $stage)
                    @php
                        $isActive = $currentStatus === $stage;
                    @endphp
                    <div @class([
                        'rounded-md border px-2.5 py-2 text-center text-xs font-semibold transition',
                        'border-accent bg-accent/10 text-accent-text ring-1 ring-accent/30' => $isActive,
                        'border-border bg-surface-muted text-text-secondary' => ! $isActive,
                    ])>
                        <span class="block text-[10px] font-mono opacity-75">Step {{ $idx + 1 }}</span>
                        <span>{{ $stage->label() }}</span>
                    </div>
                @endforeach
            </div>
            @if ($currentStatus === \App\Enums\FootageRequestStatus::REJECTED)
                <div class="mt-3 rounded-md border border-rose-300 bg-rose-50 p-3 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/40 dark:text-rose-200">
                    <strong>Request Rejected:</strong> {{ $footageRequest->rejection_reason }}
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Left 2 Columns: Details & Evidence --}}
            <div class="space-y-6 lg:col-span-2">
                {{-- Request & Footage Details --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Request &amp; Camera Specification</h2>
                    <dl class="grid grid-cols-1 gap-4 text-xs sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-text-secondary">Requester Type &amp; Name</dt>
                            <dd class="mt-0.5 font-medium text-text-primary">{{ strtoupper($footageRequest->requester_type) }} — {{ $footageRequest->requester_name }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Employee ID / Organization</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->employee_id ?: ($footageRequest->company_organization ?: '-') }} ({{ $footageRequest->department ?: '-' }})</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Contact &amp; Email</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->contact_number }} · {{ $footageRequest->email ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Incident Date &amp; Location</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->incident_at?->format('Y-m-d H:i') }} @ {{ $footageRequest->incident_location }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Camera ID &amp; Location</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->camera_id ?: 'N/A' }} ({{ $footageRequest->camera_location ?: 'N/A' }})</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Requested Footage Window</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">{{ $footageRequest->footage_start_at?->format('Y-m-d H:i') }} → {{ $footageRequest->footage_end_at?->format('Y-m-d H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Footage Storage Location</dt>
                            <dd class="mt-0.5 font-mono text-text-primary">{{ $footageRequest->footage_storage_location ?: 'Not yet recorded' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Delivery Method &amp; Completion</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->delivery_method ?: '-' }} · {{ $footageRequest->completed_at?->format('Y-m-d H:i') ?: 'In Progress' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">Assigned Surveillance Engineer</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->assignedEngineer?->name ?: 'Unassigned' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-text-secondary">SLA Due</dt>
                            <dd class="mt-0.5 text-text-primary">{{ $footageRequest->sla_due_at?->format('Y-m-d H:i') ?: '-' }}</dd>
                        </div>
                    </dl>

                    <div class="border-t border-border pt-3">
                        <p class="text-xs font-semibold text-text-secondary">Detailed Description</p>
                        <p class="mt-1 whitespace-pre-line text-xs text-text-primary">{{ $footageRequest->description }}</p>
                    </div>

                    @if ($footageRequest->processing_notes)
                        <div class="border-t border-border pt-3">
                            <p class="text-xs font-semibold text-text-secondary">Processing Notes</p>
                            <p class="mt-1 whitespace-pre-line text-xs text-text-primary">{{ $footageRequest->processing_notes }}</p>
                        </div>
                    @endif
                </div>

                {{-- Supporting Documents / Evidence Gallery --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Supporting Documents &amp; Evidence ({{ count($supportingDocs) }})</h2>
                    @if (count($supportingDocs) > 0)
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($supportingDocs as $doc)
                                <div class="rounded-md border border-border bg-surface-muted p-2 text-xs">
                                    <a href="{{ $doc['url'] ?? '#' }}" target="_blank" rel="noopener" class="block overflow-hidden rounded bg-slate-900/10">
                                        <img src="{{ $doc['url'] ?? '' }}" alt="{{ $doc['caption'] ?? 'Evidence' }}" class="h-28 w-full object-cover">
                                    </a>
                                    <p class="mt-1.5 truncate font-medium text-text-primary">{{ $doc['caption'] ?: ($doc['filename'] ?? 'Evidence Photo') }}</p>
                                    <p class="text-[10px] text-text-secondary">{{ $doc['stage'] ?? 'submission' }} · {{ $doc['uploaded_by_name'] ?? '' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-text-secondary">No supporting documents uploaded yet.</p>
                    @endif
                </div>

                {{-- Audit Trail & Approval History --}}
                <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                    <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Audit Trail &amp; Approval History</h2>
                    <div class="space-y-3">
                        @forelse ($footageRequest->events as $ev)
                            <div class="flex items-start justify-between gap-4 rounded-md border border-border bg-surface-muted/60 px-3.5 py-2.5 text-xs">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold uppercase text-accent-text">{{ $ev->event_type }}</span>
                                        @if ($ev->from_status || $ev->to_status)
                                            <span class="text-[11px] text-text-secondary">({{ $ev->from_status ?: 'start' }} → {{ $ev->to_status }})</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-text-primary">{{ $ev->notes }}</p>
                                    <p class="mt-0.5 text-[11px] text-text-secondary">
                                        Actor: <strong>{{ $ev->actor?->name ?: 'System' }}</strong>
                                        @if ($ev->ip_address)
                                            · IP: <span class="font-mono">{{ $ev->ip_address }}</span>
                                        @endif
                                    </p>
                                </div>
                                <span class="shrink-0 font-mono text-[11px] text-text-secondary">{{ $ev->created_at?->format('Y-m-d H:i:s') }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-text-secondary">No audit events recorded.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right Column: Workflow Transition Actions & Engineer Assignment --}}
            <div class="space-y-6">
                @if (! in_array($currentStatus, [\App\Enums\FootageRequestStatus::COMPLETED, \App\Enums\FootageRequestStatus::REJECTED], true))
                    <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-4">
                        <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Workflow Actions</h2>

                        <form method="POST" action="{{ route('footage-requests.transition', $footageRequest) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="target_status" class="block text-xs font-semibold text-text-primary">Next Workflow Stage</label>
                                <select id="target_status" name="target_status" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                    @if ($currentStatus === \App\Enums\FootageRequestStatus::SUBMITTED)
                                        <option value="processing">Approve &amp; Start Processing (Operator Approval)</option>
                                        <option value="verification">Move to Verification</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\FootageRequestStatus::VERIFICATION)
                                        <option value="processing">Approve &amp; Start Processing (Operator Approval)</option>
                                        <option value="approval">Submit for Approval</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\FootageRequestStatus::APPROVAL)
                                        <option value="processing">Approve &amp; Start Processing (Operator Approval)</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\FootageRequestStatus::PROCESSING)
                                        <option value="ready_for_review">Mark Ready for Review</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\FootageRequestStatus::READY_FOR_REVIEW)
                                        <option value="delivered">Release &amp; Mark Delivered</option>
                                        <option value="processing">Return to Processing</option>
                                        <option value="rejected">Reject Request</option>
                                    @elseif ($currentStatus === \App\Enums\FootageRequestStatus::DELIVERED)
                                        <option value="completed">Mark Completed</option>
                                    @endif
                                </select>
                            </div>

                            @if (in_array($currentStatus, [\App\Enums\FootageRequestStatus::APPROVAL, \App\Enums\FootageRequestStatus::PROCESSING, \App\Enums\FootageRequestStatus::READY_FOR_REVIEW], true))
                                <div>
                                    <label for="footage_storage_location" class="block text-xs font-semibold text-text-primary">Footage Storage Location / Vault Path</label>
                                    <input type="text" id="footage_storage_location" name="footage_storage_location" value="{{ old('footage_storage_location', $footageRequest->footage_storage_location) }}" placeholder="e.g. NAS-SRV-02/vault/2026/FR-001.mp4" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                </div>
                            @endif

                            @if ($currentStatus === \App\Enums\FootageRequestStatus::READY_FOR_REVIEW)
                                <div>
                                    <label for="delivery_method" class="block text-xs font-semibold text-text-primary">Delivery Method</label>
                                    <select id="delivery_method" name="delivery_method" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                        <option value="Encrypted Vault Link">Encrypted Vault Link</option>
                                        <option value="Controlled Viewing in CCTV Room">Controlled Viewing in CCTV Room</option>
                                        <option value="Signed Flash Media Handover">Signed Flash Media Handover</option>
                                        <option value="Internal Security Portal">Internal Security Portal</option>
                                    </select>
                                </div>
                            @endif

                            <div>
                                <label for="processing_notes" class="block text-xs font-semibold text-text-primary">Processing / Approval Notes</label>
                                <textarea id="processing_notes" name="processing_notes" rows="2" class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">{{ old('processing_notes', $footageRequest->processing_notes) }}</textarea>
                            </div>

                            <div>
                                <label for="notes" class="block text-xs font-semibold text-text-primary">Audit Log Comment / Rejection Reason</label>
                                <textarea id="notes" name="notes" rows="2" placeholder="Required if rejecting..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary"></textarea>
                            </div>

                            <x-evidence-photo-uploader
                                prefix="evidence"
                                module="footage"
                                stage="workflow_update"
                                :existing="$supportingDocs"
                                label="Add / Preserve Supporting Evidence"
                            />

                            <button type="submit" class="w-full rounded-md bg-accent-solid px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition cursor-pointer">
                                Execute Transition
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Assign Surveillance Engineer --}}
                @if (auth()->user()->can('footage-requests.process') || auth()->user()->can('footage-requests.approve'))
                    <div class="rounded-lg border border-border bg-surface p-5 shadow-2xs space-y-3">
                        <h2 class="text-sm font-bold text-text-primary border-b border-border pb-2">Assign Surveillance Engineer</h2>
                        <form method="POST" action="{{ route('footage-requests.assign', $footageRequest) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label for="assign_eng_select" class="block text-xs font-semibold text-text-primary">Surveillance Engineer</label>
                                <select id="assign_eng_select" name="assigned_engineer_id" required class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs text-text-primary">
                                    @foreach ($engineers as $eng)
                                        <option value="{{ $eng->id }}" @selected($footageRequest->assigned_engineer_id === $eng->id)>{{ $eng->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="assign_notes" class="block text-xs font-semibold text-text-primary">Assignment Notes</label>
                                <input type="text" id="assign_notes" name="notes" placeholder="Optional instruction..." class="mt-1 w-full rounded-md border border-border bg-surface-muted px-3 py-1.5 text-xs text-text-primary">
                            </div>
                            <button type="submit" class="w-full rounded-md border border-border bg-surface-muted px-3 py-2 text-xs font-semibold text-text-primary hover:bg-surface transition cursor-pointer">
                                Update Engineer Assignment
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>

