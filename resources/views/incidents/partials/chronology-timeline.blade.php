{{-- Chronology Action Toolbar --}}
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-muted/35 px-5 py-3">
    <p class="text-xs text-text-secondary">
        Urutan kronologis berdasarkan waktu kejadian. Hanya entri bertanda <strong class="font-semibold text-text-primary">Masuk PDF</strong> yang dicetak pada laporan manajemen.
    </p>
    <div class="flex shrink-0 flex-wrap items-center gap-2">
        @if ($canManage)
            <button
                type="button"
                @click="openAddNonCameraChronology()"
                class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
            >
                + Tambah Catatan Non-Kamera
            </button>
        @endif
    </div>
</div>

{{-- Vertical Hairline Chronology Timeline --}}
<div class="divide-y divide-border">
    @forelse ($incident->chronologies as $entry)
        @php
            $ev = $entry->evidence;
            $evActive = $ev && ! $ev->trashed();
            $entryPayload = [
                'id' => $entry->id,
                'evidence_id' => $entry->evidence_id,
                'evidence_label' => $ev ? ($ev->original_filename.' ('.$ev->media_type->label().')') : '',
                'event_time_input' => $entry->event_time->format('Y-m-d\TH:i'),
                'camera_or_location' => $entry->camera_or_location,
                'action_tag' => $entry->action_tag,
                'description' => $entry->description,
                'include_in_pdf' => $entry->include_in_pdf,
                'update_url' => route('incidents.chronologies.update', [$incident, $entry]),
            ];
        @endphp
        <article class="grid gap-4 px-5 py-4 transition-colors hover:bg-surface-muted/40 sm:grid-cols-[140px_1fr]">
            {{-- Left Column: Event Time & Sequence --}}
            <div class="sm:border-r sm:border-border sm:pr-4">
                <p class="font-mono text-xs font-bold tabular-nums text-text-primary">
                    {{ $entry->event_time->format('d M Y') }}
                </p>
                <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-accent-text">
                    {{ $entry->event_time->format('H:i') }}
                </p>
                @if ($entry->action_tag)
                    <span class="mt-2 inline-block rounded border border-border bg-surface-muted px-1.5 py-0.5 text-[11px] font-semibold text-text-primary">
                        {{ $entry->action_tag }}
                    </span>
                @endif
            </div>

            {{-- Right Column: Details, Visual Evidence Thumbnail & Controls --}}
            <div class="min-w-0 space-y-2.5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-text-primary">
                            {{ $entry->camera_or_location ?: 'Catatan Operasional / Non-Kamera' }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-text-secondary">
                            Dicatat oleh {{ $entry->creator?->name ?? 'System' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-3 text-xs">
                        @if ($canManage)
                            <form method="POST" action="{{ route('incidents.chronologies.update', [$incident, $entry]) }}" class="inline">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="include_in_pdf" value="{{ $entry->include_in_pdf ? '0' : '1' }}">
                                <button
                                    type="submit"
                                    class="cursor-pointer rounded border px-2 py-0.5 text-[11px] font-semibold transition-colors {{ $entry->include_in_pdf ? 'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300' : 'border-border bg-surface-muted text-text-secondary hover:text-text-primary' }}"
                                >
                                    {{ $entry->include_in_pdf ? 'Masuk PDF' : 'Dikecualikan dari PDF' }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click='openEditChronology(@json($entryPayload))'
                                class="cursor-pointer font-semibold text-accent-text hover:underline"
                            >
                                Edit
                            </button>

                            <form method="POST" action="{{ route('incidents.chronologies.destroy', [$incident, $entry]) }}" class="inline" @submit="if (!confirm('Hapus entri kronologi ini?')) $event.preventDefault()">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="cursor-pointer font-semibold text-red-700 hover:underline dark:text-red-400">
                                    Hapus
                                </button>
                            </form>
                        @else
                            <span class="text-[11px] font-semibold {{ $entry->include_in_pdf ? 'text-emerald-700 dark:text-emerald-400' : 'text-text-secondary' }}">
                                {{ $entry->include_in_pdf ? 'Masuk PDF' : 'Non-PDF' }}
                            </span>
                        @endif
                    </div>
                </div>

                <p class="whitespace-pre-wrap text-xs leading-5 text-text-primary">{{ $entry->description }}</p>

                @if ($ev)
                    <div class="flex flex-wrap items-center gap-3 border-t border-border/70 pt-2.5">
                        @if ($evActive && $ev->isImage())
                            <img
                                src="{{ route('incidents.evidences.stream', [$incident, $ev]) }}"
                                alt="{{ $ev->original_filename }}"
                                width="112"
                                height="64"
                                loading="lazy"
                                class="h-16 w-28 shrink-0 rounded border border-border object-cover"
                            >
                        @elseif ($evActive && $ev->isVideo() && $ev->snapshot_path)
                            <img
                                src="{{ route('incidents.evidences.snapshot.show', [$incident, $ev]) }}?v={{ $ev->updated_at?->timestamp }}"
                                alt="Snapshot {{ $ev->original_filename }}"
                                width="112"
                                height="64"
                                loading="lazy"
                                class="h-16 w-28 shrink-0 rounded border border-border object-cover"
                            >
                        @endif

                        <div class="min-w-0 text-[11px]">
                            <p class="font-mono font-semibold text-text-primary">
                                Ref File: {{ $ev->original_filename }}
                            </p>
                            <p class="mt-0.5 text-text-secondary">
                                {{ $ev->media_type->label() }}
                                @if ($ev->isVideo())
                                    · {{ $ev->snapshot_path ? 'Snapshot frame siap untuk PDF' : 'Belum ada snapshot frame untuk PDF' }}
                                @endif
                                @if (! $evActive)
                                    · (Arsip file telah dihapus dari library)
                                @endif
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </article>
    @empty
        <div class="px-5 py-10 text-center">
            <p class="text-xs font-semibold text-text-primary">Belum ada entri kronologi kejadian</p>
            <p class="mt-1 text-xs text-text-secondary">
                Tambahkan kronologi dari file bukti di tab Evidence Library atau klik "+ Tambah Catatan Non-Kamera".
            </p>
        </div>
    @endforelse
</div>
