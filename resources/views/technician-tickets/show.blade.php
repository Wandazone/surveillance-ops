<x-layouts.app title="Ticket: {{ $ticket->ticket_number }}" :breadcrumbs="['Tech Tickets' => route('technician-tickets.index'), $ticket->ticket_number => null]">
    {{-- Soft-Deleted Warning Banner --}}
    @if ($ticket->trashed())
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-xs text-red-900 shadow-xs">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-red-100 text-red-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </span>
                <div>
                    <span class="font-bold uppercase tracking-wider text-red-800">Ticket Soft-Deleted</span>
                    <p class="mt-0.5 text-red-700">Deleted by <span class="font-medium">{{ $ticket->deleter?->name ?? 'Surveillance Engineer' }}</span> on {{ $ticket->deleted_at->format('Y-m-d H:i') }}. Reason: <span class="italic">"{{ $ticket->delete_reason }}"</span></p>
                </div>
            </div>
            @can('technician-tickets.restore')
                <form method="POST" action="{{ route('technician-tickets.restore', $ticket->id) }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-red-700 transition-colors">
                        Restore Ticket
                    </button>
                </form>
            @endcan
        </div>
    @endif

    <div x-data="{ showDeleteModal: false }">
        <x-page-header
            title="Ticket #{{ $ticket->ticket_number }}: {{ $ticket->title }}"
            description="Category: {{ $ticket->category }} • Reported {{ $ticket->created_at->format('Y-m-d H:i') }} by {{ $ticket->reporter?->name ?? 'Operator' }}"
        >
            <x-slot:actions>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($ticket->work_order_id)
                        <a href="{{ route('work-orders.show', $ticket->work_order_id) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-purple-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-purple-700 transition-colors">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            CM Work Order #{{ $ticket->workOrder?->wo_number }}
                        </a>
                    @endif

                    @can('technician-tickets.manage')
                        <a href="{{ route('technician-tickets.edit', $ticket) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-amber-600 transition-colors">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Edit / Correct
                        </a>
                    @endcan

                    @if (! $ticket->trashed())
                        @can('technician-tickets.delete')
                            <button type="button" @click="showDeleteModal = true" class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white shadow-xs hover:bg-red-700 transition-colors">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>
                                Delete / Cancel
                            </button>
                        @endcan
                    @endif

                    <a href="#audit-history" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        View History
                    </a>

                    @if (auth()->user()?->hasRole('Operator CCTV') || $ticket->reporter_id === auth()->id())
                        <a href="{{ route('technician-tickets.index', ['queue' => 'my_reported']) }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                            Back to My Reported Tickets
                        </a>
                    @else
                        <a href="{{ route('technician-tickets.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-xs hover:bg-slate-50 transition-colors">
                            Back to Queue
                        </a>
                    @endif
                </div>
            </x-slot:actions>
        </x-page-header>

        {{-- Delete Confirmation Modal --}}
        <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" @keydown.escape.window="showDeleteModal = false">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl dark:bg-slate-900 dark:border dark:border-slate-800" @click.outside="showDeleteModal = false">
                <div class="flex items-center gap-3 text-red-600 mb-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full bg-red-100 dark:bg-red-950/50">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Delete / Cancel CM Ticket</h3>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-400 mb-4">
                    Deleting Ticket <strong>#{{ $ticket->ticket_number }}</strong> will soft-delete this record. Audit logs and history are permanently preserved, and any issued spare parts will be reversed back into inventory.
                </p>
                <form method="POST" action="{{ route('technician-tickets.destroy', $ticket) }}">
                    @csrf
                    @method('DELETE')
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Reason for Deletion / Cancellation <span class="text-red-500">*</span></label>
                        <textarea name="delete_reason" rows="3" required placeholder="State why this ticket is being deleted or cancelled..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs focus:border-red-500 focus:outline-hidden dark:bg-slate-800 dark:border-slate-700 dark:text-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="showDeleteModal = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300">
                            Cancel
                        </button>
                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-red-700 shadow-xs">
                            Confirm Deletion
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @php
        $statusStyles = [
            'open' => 'bg-amber-50 text-amber-700 border-amber-200 ring-amber-500/20',
            'in_progress' => 'bg-blue-50 text-blue-700 border-blue-200 ring-blue-500/20',
            'pending' => 'bg-orange-50 text-orange-700 border-orange-200 ring-orange-500/20',
            'resolved' => 'bg-purple-50 text-purple-700 border-purple-200 ring-purple-500/20',
            'closed' => 'bg-emerald-50 text-emerald-700 border-emerald-200 ring-emerald-500/20',
        ];
        $priorityStyles = [
            'low' => 'bg-slate-50 text-slate-600 border-slate-200',
            'medium' => 'bg-blue-50 text-blue-600 border-blue-200',
            'high' => 'bg-orange-50 text-orange-600 border-orange-200',
            'critical' => 'bg-red-50 text-red-600 border-red-200',
        ];
    @endphp

    {{-- Awaiting Surveillance Engineer Verification Callout --}}
    @if ($ticket->status->value === 'resolved')
        <div class="mb-6 rounded-xl border border-purple-200 bg-gradient-to-r from-purple-50 to-indigo-50 p-5 shadow-xs dark:border-purple-900/50 dark:bg-purple-950/20">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-purple-100 text-purple-600 dark:bg-purple-900/40 dark:text-purple-300">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-purple-800 dark:text-purple-300">Awaiting Surveillance Engineer Verification</span>
                            <span class="rounded-full bg-purple-200 px-2 py-0.5 text-[11px] font-semibold text-purple-900 dark:bg-purple-800 dark:text-purple-100">
                                Work Completed
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-purple-950 dark:text-purple-200 font-medium">
                            Pekerjaan teknis telah selesai dikerjakan oleh teknisi. Tiket menunggu pemeriksaan kembali, validasi bukti, dan verifikasi penutupan resmi oleh Surveillance Engineer / SPV.
                        </p>
                        <div class="mt-2 flex flex-wrap items-center gap-4 text-[11px] text-purple-700 dark:text-purple-300">
                            <span>Diselesaikan pada: <strong>{{ $ticket->resolved_at?->format('Y-m-d H:i') ?? $ticket->updated_at->format('Y-m-d H:i') }}</strong></span>
                            <span>Teknisi Pelaksana: <strong>{{ $ticket->assignee?->name ?? 'Teknisi' }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Pending Warning Callout --}}
    @if ($ticket->status->value === 'pending')
        <div class="mb-6 rounded-xl border border-orange-200 bg-gradient-to-r from-orange-50 to-amber-50 p-5 shadow-xs">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-orange-800">Work Blocked / Pending</span>
                            <span class="rounded-full bg-orange-200 px-2 py-0.5 text-[11px] font-semibold text-orange-900">
                                {{ $ticket->pending_reason?->label() ?? 'Pending Action' }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-orange-900 font-medium">
                            {{ $ticket->pending_description ?: 'Ticket placed in pending state awaiting resolution of external impediment.' }}
                        </p>
                        @if ($ticket->required_follow_up_action)
                            <div class="mt-2 text-xs text-orange-800">
                                <span class="font-semibold">Action Required:</span> {{ $ticket->required_follow_up_action }}
                            </div>
                        @endif
                        <div class="mt-2 flex flex-wrap items-center gap-4 text-[11px] text-orange-700">
                            <span>Blocked by: <strong>{{ $ticket->pendingUser?->name ?? 'Technician' }}</strong></span>
                            <span>Blocked since: <strong>{{ $ticket->pending_at?->format('Y-m-d H:i') ?? '-' }}</strong></span>
                            @if ($ticket->expected_follow_up_date)
                                <span>Expected Resume: <strong>{{ $ticket->expected_follow_up_date->format('Y-m-d') }}</strong></span>
                            @endif
                        </div>
                    </div>
                </div>

                @can('technician-tickets.execute')
                    <form method="POST" action="{{ route('technician-tickets.resume', $ticket) }}" class="shrink-0">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white shadow-xs hover:bg-accent-solid-hover transition-colors">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Resume Work
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    @endif

    {{-- Reopened Notice Callout --}}
    @if ($ticket->reopened_at)
        <div class="mb-6 rounded-xl border border-blue-200 bg-blue-50/70 p-4 shadow-xs">
            <div class="flex items-start gap-3">
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </span>
                <div class="text-xs text-blue-900">
                    <span class="font-bold uppercase tracking-wider text-blue-800">Ticket Reopened by Surveillance Engineer</span>
                    <p class="mt-0.5">Reopened on {{ $ticket->reopened_at->format('Y-m-d H:i') }} by <strong>{{ $ticket->reopener?->name ?? 'Surveillance Engineer' }}</strong>.</p>
                    <p class="mt-1 font-medium italic text-blue-950">"{{ $ticket->reopen_reason }}"</p>
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Left / Main Content Column --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Defect Overview Card --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-bold uppercase ring-1 {{ $statusStyles[$ticket->status->value] ?? 'bg-slate-50' }}">
                            <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
                            {{ $ticket->status->label() }}
                        </span>
                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-semibold uppercase {{ $priorityStyles[$ticket->priority->value] ?? 'bg-slate-50' }}">
                            {{ $ticket->priority->label() }} Priority
                        </span>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">
                            {{ $ticket->source_type?->label() ?? 'Operator Complaint' }}
                        </span>
                    </div>
                    <span class="text-xs text-slate-400">Created {{ $ticket->created_at->diffForHumans() }}</span>
                </div>

                {{-- Problem Description --}}
                <div class="mt-5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Problem Description</h4>
                    <div class="mt-2 rounded-lg border border-slate-100 bg-slate-50/70 p-4 text-xs text-slate-800 whitespace-pre-line leading-relaxed font-sans">
                        {{ $ticket->description }}
                    </div>
                </div>

                @if ($ticket->operational_impact)
                    <div class="mt-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Operational Impact</h4>
                        <p class="mt-1 text-xs text-slate-700 bg-amber-50/50 border border-amber-100/60 rounded-md p-2.5">{{ $ticket->operational_impact }}</p>
                    </div>
                @endif

                @if ($ticket->operational_notes)
                    <div class="mt-4">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Operator Handover / Operational Notes</h4>
                        <p class="mt-1 text-xs text-slate-700 bg-slate-50 border border-slate-100 rounded-md p-2.5">{{ $ticket->operational_notes }}</p>
                    </div>
                @endif

                {{-- Evidence Before and After Preview (Shared Lightbox Gallery) --}}
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500">Evidence & Verification ({{ count($ticket->normalizedEvidencePhotos()) }})</h4>
                        <div class="flex items-center gap-3 text-[11px]">
                            @if ($ticket->evidence_before_url || $ticket->evidence_url)
                                @php $beforeUrl = $ticket->evidence_before_url ?? $ticket->evidence_url; @endphp
                                <a href="{{ $beforeUrl }}" target="_blank" class="inline-flex items-center gap-1 text-primary underline font-mono">
                                    Lihat Foto Bukti (Before)
                                </a>
                            @endif
                            @if ($ticket->evidence_after_url)
                                <a href="{{ $ticket->evidence_after_url }}" target="_blank" class="inline-flex items-center gap-1 text-emerald-700 underline font-mono">
                                    Lihat Foto Hasil Perbaikan (After)
                                </a>
                            @endif
                        </div>
                    </div>
                    <x-evidence-photo-uploader
                        :existing="$ticket->normalizedEvidencePhotos()"
                        :readonly="true"
                    />
                </div>
            </div>

            {{-- Technical Examination & Work Record Card --}}
            <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">Technical Examination & Corrective Actions</h3>
                    @if ($ticket->status->value === 'in_progress')
                        <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">Active Work</span>
                    @elseif ($ticket->status->value === 'closed')
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Verified & Complete</span>
                    @endif
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 text-xs">
                    <div>
                        <span class="font-semibold text-slate-500">Technical Diagnosis:</span>
                        <p class="mt-1 rounded border border-slate-100 bg-slate-50 p-2.5 text-slate-800 whitespace-pre-line">{{ $ticket->diagnosis ?: 'Pending technical inspection.' }}</p>
                    </div>

                    <div>
                        <span class="font-semibold text-slate-500">Root Cause:</span>
                        <p class="mt-1 rounded border border-slate-100 bg-slate-50 p-2.5 text-slate-800 whitespace-pre-line">{{ $ticket->root_cause ?: 'Pending root cause determination.' }}</p>
                    </div>

                    <div class="sm:col-span-2">
                        <span class="font-semibold text-slate-500">Corrective Action Taken:</span>
                        <p class="mt-1 rounded border border-slate-100 bg-slate-50 p-2.5 text-slate-800 whitespace-pre-line">{{ $ticket->action_taken ?: ($ticket->resolution_notes ?: 'No corrective action recorded yet.') }}</p>
                    </div>

                    @if ($ticket->spare_parts_used && count($ticket->spare_parts_used) > 0)
                        <div class="sm:col-span-2">
                            <span class="font-semibold text-slate-500">Spare Parts / Materials Utilized:</span>
                            <div class="mt-1 flex flex-wrap gap-1.5">
                                @foreach ($ticket->spare_parts_used as $part)
                                    @php
                                        $isArr = is_array($part);
                                        $label = $isArr ? ($part['name'] ?? 'Item').' ('.($part['quantity'] ?? 1).' '.($part['unit'] ?? 'unit').')' : $part;
                                        $isFromInv = $isArr && ! empty($part['item_id']);
                                    @endphp
                                    <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[11px] font-medium border {{ $isFromInv ? 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800' : 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300' }}">
                                        @if ($isFromInv)
                                            <span class="text-[9px] font-bold uppercase tracking-wider text-blue-600">Gudang:</span>
                                        @endif
                                        {{ $label }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($ticket->recommendations)
                        <div class="sm:col-span-2">
                            <span class="font-semibold text-slate-500">Preventive Recommendations:</span>
                            <p class="mt-1 rounded border border-slate-100 bg-slate-50 p-2 text-slate-700 text-[11px]">{{ $ticket->recommendations }}</p>
                        </div>
                    @endif

                    @if ($ticket->closed_at)
                        <div class="sm:col-span-2 border-t border-slate-100 pt-3 flex items-center justify-between text-[11px] text-slate-500">
                            <span>Closed by: <strong class="text-slate-700">{{ $ticket->closer?->name ?? 'Technician' }}</strong></span>
                            <span>Closed at: <strong class="text-slate-700">{{ $ticket->closed_at->format('Y-m-d H:i') }}</strong></span>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Technician Action Controls (Start / Update / Pending / Close) --}}
            @can('technician-tickets.execute')
                @if ($ticket->status->value === 'open')
                    <div class="rounded-xl border border-blue-200 bg-blue-50/40 p-5 shadow-xs">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-blue-900">Take Ticket & Start Corrective Work</h4>
                                <p class="text-xs text-blue-700 mt-0.5">Assumes ownership and transitions ticket status to IN PROGRESS.</p>
                            </div>
                            <form method="POST" action="{{ route('technician-tickets.start', $ticket) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-blue-700 transition-colors">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                    Start Work
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                @if ($ticket->status->value === 'in_progress')
                    <div class="space-y-4">
                        {{-- Mark as Pending Form --}}
                        <div x-data="{ open: false }" class="rounded-xl border border-orange-200 bg-orange-50/30 p-5 shadow-xs">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-orange-900">Mark as Pending (Blocked)</h4>
                                    <p class="text-xs text-orange-700 mt-0.5">Pause work when waiting for spare parts, permits, vendor, or access.</p>
                                </div>
                                <button type="button" @click="open = !open" class="rounded-lg border border-orange-300 bg-white px-3 py-1.5 text-xs font-semibold text-orange-800 hover:bg-orange-50">
                                    <span x-text="open ? 'Cancel' : 'Set Pending'"></span>
                                </button>
                            </div>

                            <form x-show="open" x-cloak method="POST" action="{{ route('technician-tickets.pending', $ticket) }}" enctype="multipart/form-data" class="mt-4 border-t border-orange-200/60 pt-4" x-data="{ reason: '' }">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-2 text-xs">
                                    <div>
                                        <label class="block font-semibold text-slate-700">Pending Reason <span class="text-red-500">*</span></label>
                                        <select name="pending_reason" x-model="reason" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white">
                                            <option value="">Select Reason</option>
                                            @foreach ($pendingReasons as $pr)
                                                <option value="{{ $pr->value }}">{{ $pr->label() }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-slate-700">Expected Follow-up Date</label>
                                        <input type="date" name="expected_follow_up_date" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Pending Description <span x-show="reason === 'other'" class="text-red-500">*</span></label>
                                        <textarea name="pending_description" rows="2" placeholder="Explain details of impediment..." class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white" :required="reason === 'other'"></textarea>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Required Follow-up Action</label>
                                        <input type="text" name="required_follow_up_action" placeholder="e.g. Awaiting delivery of replacement switch model GS-108" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <x-evidence-photo-uploader
                                            name-prefix="pending_evidence"
                                            module="tickets"
                                            stage="pending"
                                            label="Pending / Follow-up Evidence Photos (Optional)"
                                        />
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <button type="submit" class="rounded-lg bg-amber-700 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800">
                                        Confirm Pending Status
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Update Technical Progress Form --}}
                        <div x-data="{ open: false }" class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Update Inspection & Technical Progress</h4>
                                    <p class="text-xs text-slate-500 mt-0.5">Save diagnosis, interim findings, and materials used without closing the ticket.</p>
                                </div>
                                <button type="button" @click="open = !open" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    <span x-text="open ? 'Close' : 'Update Details'"></span>
                                </button>
                            </div>

                            <form x-show="open" x-cloak method="POST" action="{{ route('technician-tickets.technical-details', $ticket) }}" enctype="multipart/form-data" class="mt-4 border-t border-slate-100 pt-4">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-2 text-xs">
                                    <div>
                                        <label class="block font-semibold text-slate-700">Technical Diagnosis</label>
                                        <textarea name="diagnosis" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" placeholder="Symptoms found during inspection...">{{ old('diagnosis', $ticket->diagnosis) }}</textarea>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-slate-700">Root Cause</label>
                                        <textarea name="root_cause" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" placeholder="Underlying source of defect...">{{ old('root_cause', $ticket->root_cause) }}</textarea>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Actions Taken so far</label>
                                        <textarea name="action_taken" rows="2" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs" placeholder="Steps taken...">{{ old('action_taken', $ticket->action_taken) }}</textarea>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Preventive Recommendation</label>
                                        <input type="text" name="recommendations" value="{{ old('recommendations', $ticket->recommendations) }}" placeholder="e.g. Schedule lens cleaning" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <x-evidence-photo-uploader
                                            name-prefix="evidence_after"
                                            legacy-input-name="evidence_after_photo"
                                            module="tickets"
                                            stage="inspection"
                                            :existing="$ticket->normalizedEvidencePhotos('after')"
                                            label="Upload Evidence Photos (Inspection / Repair / Replacement)"
                                        />
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-900">
                                        Save Progress
                                    </button>
                                </div>
                            </form>
                        </div>

                        {{-- Close Ticket Form --}}
                        <div x-data="{ open: false }" class="rounded-xl border border-emerald-200 bg-emerald-50/30 p-5 shadow-xs">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-emerald-900">Resolve & Close Ticket</h4>
                                    <p class="text-xs text-emerald-700 mt-0.5">Complete corrective maintenance with mandatory technical findings and sign-off.</p>
                                </div>
                                <button type="button" @click="open = !open" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                    <span x-text="open ? 'Cancel' : 'Complete Work'"></span>
                                </button>
                            </div>

                            <form x-show="open" x-cloak method="POST" action="{{ route('technician-tickets.close', $ticket) }}" enctype="multipart/form-data" class="mt-4 border-t border-emerald-200/60 pt-4">
                                @csrf
                                <div class="grid gap-3 sm:grid-cols-2 text-xs">
                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Final Diagnosis <span class="text-red-500">*</span></label>
                                        <textarea name="diagnosis" rows="2" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white" placeholder="Document verified technical defect...">{{ old('diagnosis', $ticket->diagnosis) }}</textarea>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Corrective Action Taken <span class="text-red-500">*</span></label>
                                        <textarea name="action_taken" rows="2" required class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white" placeholder="Specific repairs, adjustments, or replacements performed...">{{ old('action_taken', $ticket->action_taken) }}</textarea>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Root Cause (or N/A)</label>
                                        <input type="text" name="root_cause" value="{{ old('root_cause', $ticket->root_cause ?? 'N/A') }}" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <x-evidence-photo-uploader
                                            name-prefix="close_evidence"
                                            legacy-input-name="evidence_after_photo"
                                            module="tickets"
                                            stage="closure"
                                            :existing="$ticket->normalizedEvidencePhotos('after')"
                                            label="Upload Evidence Photos (After / Closure)"
                                        />
                                    </div>

                                    {{-- Hybrid Spare Parts Builder (Opsi B) --}}
                                    <div class="sm:col-span-2" x-data="{
                                        parts: [],
                                        catalog: {{ \Illuminate\Support\Js::from(($items ?? collect())->map(fn($it) => ['id' => $it->id, 'name' => $it->name, 'sku' => $it->sku, 'unit' => $it->unit?->code ?? 'unit'])) }},
                                        addPart(itemId = '', name = '', qty = 1, unit = 'unit') {
                                            this.parts.push({ item_id: itemId, name: name, quantity: qty, unit: unit, is_custom: !itemId });
                                        },
                                        removePart(index) {
                                            this.parts.splice(index, 1);
                                        },
                                        onSelectChange(index, event) {
                                            const val = event.target.value;
                                            if (val === 'CUSTOM') {
                                                this.parts[index].item_id = '';
                                                this.parts[index].name = '';
                                                this.parts[index].is_custom = true;
                                            } else if (val) {
                                                const selected = this.catalog.find(c => c.id == val);
                                                if (selected) {
                                                    this.parts[index].item_id = selected.id;
                                                    this.parts[index].name = selected.name;
                                                    this.parts[index].unit = selected.unit || 'unit';
                                                    this.parts[index].is_custom = false;
                                                }
                                            }
                                        }
                                    }">
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="block font-semibold text-slate-700 dark:text-slate-300">
                                                Daftar Spare Part &amp; Material yang Digunakan (Opsi B)
                                            </label>
                                            <button type="button" @click="addPart()" class="inline-flex items-center gap-1 rounded bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-200">
                                                + Tambah Item
                                            </button>
                                        </div>

                                        {{-- Dynamic Rows --}}
                                        <template x-for="(part, index) in parts" :key="index">
                                            <div class="mb-2 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/70 p-2 text-xs dark:border-slate-700 dark:bg-slate-800/60">
                                                <div class="w-48">
                                                    <select @change="onSelectChange(index, $event)" class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                        <option value="">-- Pilih dari Gudang / Manual --</option>
                                                        <option value="CUSTOM" :selected="part.is_custom">✏️ Manual / Consumable (RJ45, Kabel, dll)</option>
                                                        <optgroup label="Master Item Gudang">
                                                            <template x-for="catItem in catalog" :key="catItem.id">
                                                                <option :value="catItem.id" :selected="part.item_id == catItem.id" x-text="catItem.name + ' (' + catItem.sku + ')'"></option>
                                                            </template>
                                                        </optgroup>
                                                    </select>
                                                    <input type="hidden" :name="'spare_parts_items[' + index + '][item_id]'" :value="part.item_id">
                                                </div>

                                                <div class="flex-1 min-w-[140px]">
                                                    <input type="text" :name="'spare_parts_items[' + index + '][name]'" x-model="part.name" :placeholder="part.is_custom ? 'Nama Barang (cth: RJ45, Adaptor)' : 'Nama Item'" required class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                </div>

                                                <div class="w-20">
                                                    <input type="number" step="any" min="0.1" :name="'spare_parts_items[' + index + '][quantity]'" x-model="part.quantity" placeholder="Qty" required class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                </div>

                                                <div class="w-20">
                                                    <input type="text" :name="'spare_parts_items[' + index + '][unit]'" x-model="part.unit" placeholder="Satuan" class="w-full rounded border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-800 dark:border-slate-700 dark:bg-slate-800 dark:text-white">
                                                </div>

                                                <button type="button" @click="removePart(index)" class="p-1 text-red-500 hover:text-red-700">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </div>
                                        </template>

                                        <div x-show="parts.length === 0" class="rounded border border-dashed border-slate-200 p-2 text-center text-[11px] text-slate-400">
                                            Belum ada spare part yang dicatat. Klik "+ Tambah Item" jika ada pemakaian material/unit.
                                        </div>

                                        <div class="mt-2">
                                            <label class="block text-[11px] text-slate-400">Atau input cepat via teks (pisahkan koma):</label>
                                            <input type="text" name="spare_parts_text" placeholder="e.g. 1 Unit Kamera, 2 pcs RJ45, 5 meter kabel UTP" class="mt-0.5 w-full rounded border border-slate-200 px-2.5 py-1 text-xs bg-white text-slate-800">
                                        </div>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block font-semibold text-slate-700">Recommendations for Prevention</label>
                                        <input type="text" name="recommendations" value="{{ old('recommendations', $ticket->recommendations) }}" placeholder="e.g. Waterproof junction box inspection on next PM" class="mt-1 w-full rounded-lg border border-slate-200 px-3 py-2 text-xs bg-white">
                                    </div>
                                </div>
                                <div class="mt-4 flex justify-end">
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                                        @if (auth()->user()->hasRole('Technician') && ! auth()->user()->hasRole(['SRV Engineer', 'Surveillance Engineer', 'Supervisor', 'Admin']))
                                            Submit for Verification (Serahkan ke Engineer)
                                        @else
                                            Verify &amp; Close Ticket
                                        @endif
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            @endcan

            {{-- Surveillance Engineer Verification Card (when ticket is in RESOLVED status) --}}
            @if ($ticket->status->value === 'resolved')
                @if (auth()->user()->hasRole(['SRV Engineer', 'Surveillance Engineer', 'Supervisor', 'Admin']) || auth()->user()->can('technician-tickets.manage'))
                    <div class="rounded-xl border border-purple-200 bg-white p-5 shadow-xs dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                            <div>
                                <h4 class="text-xs font-bold uppercase tracking-wider text-purple-900 dark:text-purple-300">Pemeriksaan &amp; Verifikasi Surveillance Engineer</h4>
                                <p class="text-xs text-slate-500 mt-0.5">Tinjau hasil kerja teknisi, bukti foto after, serta pemakaian spare part sebelum menutup tiket resmi.</p>
                            </div>
                            <span class="rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-semibold text-purple-700 dark:bg-purple-950 dark:text-purple-300">
                                Awaiting Check
                            </span>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-3">
                            <form method="POST" action="{{ route('technician-tickets.verify', $ticket) }}" class="inline-block">
                                @csrf
                                <input type="hidden" name="verification_notes" value="Verified and approved by Surveillance Engineer">
                                <button type="submit" onclick="return confirm('Apakah Anda yakin hasil pekerjaan dan pemakaian spare part sudah sesuai untuk ditutup resmi?')" class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-xs hover:bg-emerald-700 transition-colors">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Verifikasi &amp; Selesaikan Tiket (Verify &amp; Close)
                                </button>
                            </form>

                            <div x-data="{ openRevision: false }" class="inline-block">
                                <button type="button" @click="openRevision = !openRevision" class="inline-flex items-center gap-1.5 rounded-lg border border-red-300 bg-white px-3.5 py-2 text-xs font-semibold text-red-700 shadow-xs hover:bg-red-50 transition-colors dark:bg-slate-800 dark:border-red-800 dark:text-red-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    Minta Revisi / Kembalikan ke Teknisi
                                </button>

                                <div x-show="openRevision" x-cloak class="mt-3 rounded-lg border border-red-200 bg-red-50/50 p-4 dark:border-red-900/50 dark:bg-red-950/20">
                                    <form method="POST" action="{{ route('technician-tickets.request-revision', $ticket) }}">
                                        @csrf
                                        <label class="block text-xs font-semibold text-red-900 dark:text-red-300 mb-1">Catatan / Alasan Revisi <span class="text-red-600">*</span></label>
                                        <textarea name="revision_reason" rows="2" required placeholder="Jelaskan apa yang masih perlu diperbaiki atau dilengkapi oleh teknisi..." class="w-full rounded-lg border border-red-300 bg-white px-3 py-2 text-xs text-slate-800 dark:bg-slate-800 dark:border-red-800 dark:text-white"></textarea>
                                        <div class="mt-2 flex justify-end gap-2">
                                            <button type="button" @click="openRevision = false" class="rounded px-2.5 py-1 text-xs text-slate-600 hover:bg-slate-100">Batal</button>
                                            <button type="submit" class="rounded bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Kirim Revisi</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            @endif

            {{-- Audit Trail Timeline --}}
            <div id="audit-history" class="rounded-xl border border-slate-200 bg-white p-6 shadow-xs scroll-mt-24 dark:bg-slate-900 dark:border-slate-800">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800 dark:text-white">Append-Only Audit Trail & History</h3>
                    </div>
                    <span class="text-[11px] text-slate-400">{{ $ticket->events->count() }} event(s) recorded</span>
                </div>

                <div class="mt-4 flow-root">
                    <ul class="-mb-6">
                        @foreach ($ticket->events as $idx => $evt)
                            <li>
                                <div class="relative pb-6">
                                    @if (! $loop->last)
                                        <span class="absolute left-4 top-4 -ml-px h-full w-0.5 bg-slate-200 dark:bg-slate-800" aria-hidden="true"></span>
                                    @endif
                                    <div class="relative flex items-start space-x-3">
                                        <div>
                                            <div class="relative px-1">
                                                <div class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 ring-4 ring-white text-[10px] font-bold text-slate-600 uppercase dark:bg-slate-800 dark:ring-slate-900 dark:text-slate-300">
                                                    {{ substr($evt->event_type, 0, 1) }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="min-w-0 flex-1 py-0.5">
                                            <div class="text-xs text-slate-500">
                                                <span class="font-semibold text-slate-900 dark:text-white">{{ $evt->actor?->name ?? 'System' }}</span>
                                                action: <strong class="text-slate-800 uppercase text-[10px] dark:text-slate-200">{{ str_replace('_', ' ', $evt->event_type) }}</strong>
                                                <span class="whitespace-nowrap text-slate-400 ml-1">{{ $evt->created_at->format('Y-m-d H:i:s') }}</span>
                                            </div>
                                            <p class="mt-1 text-xs text-slate-700 dark:text-slate-300">{{ $evt->notes }}</p>

                                            @if ($evt->metadata && is_array($evt->metadata))
                                                @if (! empty($evt->metadata['correction_reason']))
                                                    <div class="mt-2 rounded-lg bg-amber-50 p-2.5 border border-amber-200 text-xs dark:bg-amber-950/40 dark:border-amber-800">
                                                        <span class="font-semibold text-amber-800 dark:text-amber-300">Alasan Koreksi:</span>
                                                        <span class="text-amber-900 dark:text-amber-200 ml-1">{{ $evt->metadata['correction_reason'] }}</span>
                                                    </div>
                                                @endif

                                                @if (! empty($evt->metadata['diff']) && is_array($evt->metadata['diff']))
                                                    <div class="mt-2 overflow-x-auto rounded-lg border border-slate-200 dark:border-slate-800">
                                                        <table class="w-full text-[11px] text-left">
                                                            <thead class="bg-slate-50 text-slate-600 font-semibold border-b border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">
                                                                <tr>
                                                                    <th class="px-2.5 py-1">Field</th>
                                                                    <th class="px-2.5 py-1 text-red-700 dark:text-red-400">Before (Sebelum)</th>
                                                                    <th class="px-2.5 py-1 text-emerald-700 dark:text-emerald-400">After (Koreksi)</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                                                @foreach ($evt->metadata['diff'] as $field => $change)
                                                                    <tr>
                                                                        <td class="px-2.5 py-1 font-mono font-medium text-slate-700 dark:text-slate-300">{{ str_replace('_', ' ', $field) }}</td>
                                                                        <td class="px-2.5 py-1 text-slate-500 bg-red-50/50 line-through dark:bg-red-950/20 dark:text-slate-400">{{ is_array($change['before']) ? json_encode($change['before']) : ($change['before'] ?? '-') }}</td>
                                                                        <td class="px-2.5 py-1 text-slate-800 bg-emerald-50/50 font-medium dark:bg-emerald-950/20 dark:text-white">{{ is_array($change['after']) ? json_encode($change['after']) : ($change['after'] ?? '-') }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @endif

                                                @if (! empty($evt->metadata['evidence_photos']) && is_array($evt->metadata['evidence_photos']))
                                                    <x-evidence-photo-uploader
                                                        :existing="$evt->metadata['evidence_photos']"
                                                        :readonly="true"
                                                        :compact="true"
                                                    />
                                                @endif

                                                <div class="mt-1 flex flex-wrap gap-1 text-[10px] text-slate-500 font-mono">
                                                    @foreach ($evt->metadata as $k => $v)
                                                        @if (is_scalar($v) && $k !== 'correction_reason')
                                                            <span class="rounded bg-slate-50 px-1.5 py-0.5 border border-slate-100 dark:bg-slate-800 dark:border-slate-700">{{ $k }}: {{ $v }}</span>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        {{-- Right / Sidebar Column --}}
        <div class="space-y-5">
            {{-- Context Card --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs text-xs">
                <h4 class="font-bold uppercase tracking-wider text-slate-800 mb-3 border-b border-slate-100 pb-2">Operational Context</h4>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Ticket ID / Number</dt>
                        <dd class="font-mono font-bold text-slate-900 mt-0.5">{{ $ticket->ticket_number }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Source Mechanism</dt>
                        <dd class="font-medium text-slate-800 mt-0.5">
                            {{ $ticket->source_type?->label() ?? 'Operator Complaint' }}
                            @if ($ticket->readiness_check_id)
                                <div class="text-[11px] text-slate-500">Linked to Shift Checklist #{{ $ticket->readiness_check_id }}</div>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Assigned Technician</dt>
                        <dd class="mt-0.5">
                            @if ($ticket->assignee)
                                <span class="font-semibold text-slate-900">{{ $ticket->assignee->name }}</span>
                            @else
                                <span class="rounded bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-700 border border-amber-200">Unassigned (CM Queue)</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Zone / Subzone</dt>
                        <dd class="font-medium text-slate-900 mt-0.5">
                            @if ($ticket->zone || $ticket->subzone)
                                <span>{{ $ticket->zone ?? '-' }}</span>
                                @if ($ticket->subzone)
                                    <span class="text-slate-500">• {{ $ticket->subzone }}</span>
                                @endif
                            @else
                                <span class="text-slate-400">Unspecified</span>
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Surveillance Location</dt>
                        <dd class="font-medium text-slate-900 mt-0.5">{{ $ticket->location?->name ?? 'Unspecified' }}</dd>
                    </div>

                    <div>
                        <dt class="text-[11px] font-medium text-slate-400 uppercase">Target Equipment / Asset</dt>
                        <dd class="mt-0.5">
                            @if ($ticket->asset)
                                <a href="{{ route('assets.show', $ticket->asset) }}" class="font-mono font-bold text-primary hover:underline">
                                    [{{ $ticket->asset->asset_tag }}] {{ $ticket->asset->name }}
                                </a>
                            @else
                                <span class="text-slate-400">None linked</span>
                            @endif
                        </dd>
                    </div>

                    @if ($ticket->incident)
                        <div>
                            <dt class="text-[11px] font-medium text-slate-400 uppercase">Linked Incident Log</dt>
                            <dd class="mt-0.5">
                                <a href="{{ route('incidents.show', $ticket->incident) }}" class="font-mono font-bold text-primary hover:underline">
                                    {{ $ticket->incident->incident_number }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- Surveillance Engineer Full Authorization Box --}}
            @can('technician-tickets.manage')
                <div class="rounded-xl border border-indigo-200 bg-indigo-50/20 p-5 shadow-xs text-xs space-y-4">
                    <div class="border-b border-indigo-100 pb-2">
                        <span class="rounded bg-indigo-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-indigo-800">Surveillance Engineer</span>
                        <h4 class="font-bold text-slate-900 mt-1">Management Controls</h4>
                    </div>

                    {{-- Reassign Technician --}}
                    @can('technician-tickets.assign')
                        <form method="POST" action="{{ route('technician-tickets.assign', $ticket) }}">
                            @csrf
                            <label class="block text-[11px] font-semibold text-slate-700">Assign / Reassign Technician</label>
                            <div class="mt-1 flex gap-2">
                                <select name="assigned_to" required class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white">
                                    <option value="">Select Technician</option>
                                    @foreach ($technicians as $tech)
                                        <option value="{{ $tech->id }}" @selected($ticket->assigned_to === $tech->id)>{{ $tech->name }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="shrink-0 rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                    Assign
                                </button>
                            </div>
                        </form>
                    @endcan

                    {{-- Reopen Ticket (if Closed) --}}
                    @if ($ticket->status->value === 'closed')
                        @can('technician-tickets.reopen')
                            <div x-data="{ open: false }" class="border-t border-indigo-100 pt-3">
                                <button type="button" @click="open = !open" class="w-full rounded-lg border border-blue-300 bg-white py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-50">
                                    Reopen Closed Ticket
                                </button>
                                <form x-show="open" x-cloak method="POST" action="{{ route('technician-tickets.reopen', $ticket) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                                    @csrf
                                    <textarea name="reopen_reason" rows="2" required placeholder="Mandatory reason for reopening ticket..." class="w-full rounded-lg border border-slate-200 p-2 text-xs bg-white"></textarea>
                                    <x-evidence-photo-uploader
                                        name-prefix="reopen_evidence"
                                        module="tickets"
                                        stage="reopen"
                                        label="Reopen Evidence Photos (Optional)"
                                    />
                                    <button type="submit" class="w-full rounded-lg bg-blue-600 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                        Confirm Reopen
                                    </button>
                                </form>
                            </div>
                        @endcan
                    @endif

                    {{-- Soft Delete Ticket --}}
                    @if (! $ticket->trashed())
                        @can('technician-tickets.delete')
                            <div x-data="{ open: false }" class="border-t border-indigo-100 pt-3">
                                <button type="button" @click="open = !open" class="w-full rounded-lg border border-red-200 bg-red-50 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-100">
                                    Soft Delete Ticket
                                </button>
                                <form x-show="open" x-cloak method="POST" action="{{ route('technician-tickets.destroy', $ticket) }}" class="mt-2 space-y-2">
                                    @csrf
                                    @method('DELETE')
                                    <textarea name="delete_reason" rows="2" required placeholder="Mandatory reason for soft deletion..." class="w-full rounded-lg border border-red-200 p-2 text-xs bg-white"></textarea>
                                    <button type="submit" class="w-full rounded-lg bg-red-600 py-1.5 text-xs font-semibold text-white hover:bg-red-700">
                                        Confirm Delete
                                    </button>
                                </form>
                            </div>
                        @endcan
                    @endif
                </div>
            @endcan

            {{-- Escalate to CM Work Order Card --}}
            @if (! $ticket->work_order_id && ! in_array($ticket->status->value, ['closed']))
                @can('work-orders.create')
                    <div class="rounded-xl border border-purple-200 bg-purple-50/20 p-5 shadow-xs text-xs">
                        <h4 class="font-bold uppercase tracking-wider text-purple-900">Escalate to CM Work Order</h4>
                        <p class="text-[11px] text-slate-500 mt-0.5">Formalizes this ticket as a full Corrective Maintenance order in the CM board.</p>
                        <form method="POST" action="{{ route('technician-tickets.escalate', $ticket) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                            @csrf
                            <label class="block text-[11px] font-semibold text-slate-700">Work Order Priority</label>
                            <select name="priority" class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white">
                                <option value="high">High Priority</option>
                                <option value="urgent">Critical (Immediate Response)</option>
                                <option value="medium">Medium Priority</option>
                            </select>
                            <textarea name="notes" rows="2" placeholder="Escalation instructions..." class="w-full rounded-lg border border-slate-200 px-2 py-1.5 text-xs bg-white"></textarea>
                            <x-evidence-photo-uploader
                                name-prefix="escalate_evidence"
                                module="tickets"
                                stage="escalate"
                                label="Escalation Evidence Photos (Optional)"
                            />
                            <button type="submit" class="w-full rounded-lg bg-purple-700 py-2 text-xs font-semibold text-white hover:bg-purple-800 transition-colors">
                                Create CM Work Order
                            </button>
                        </form>
                    </div>
                @endcan
            @endif
        </div>
    </div>
</x-layouts.app>
