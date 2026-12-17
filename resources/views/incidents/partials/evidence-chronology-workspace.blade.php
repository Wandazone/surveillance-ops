@php
    $canManage = auth()->user()?->can('manageEvidence', $incident) ?? false;
    $isLocked = $incident->isLockedForEvidenceMutation();
    $initialPanel = request()->query('panel') === 'chronology' ? 'chronology' : 'evidence';

    $serializedEvidences = $incident->evidences->map(fn ($ev) => [
        'id' => $ev->id,
        'original_filename' => $ev->original_filename,
        'stored_filename' => $ev->stored_filename,
        'storage_path' => $ev->storage_path,
        'media_type' => $ev->media_type->value,
        'media_label' => $ev->media_type->label(),
        'mime_type' => $ev->mime_type,
        'file_size' => $ev->file_size,
        'human_size' => $ev->humanFileSize(),
        'file_hash' => $ev->file_hash,
        'short_hash' => $ev->file_hash ? substr($ev->file_hash, 0, 12) : null,
        'has_snapshot' => ! empty($ev->snapshot_path),
        'captured_at' => $ev->captured_at?->format('Y-m-d\TH:i'),
        'uploaded_by_name' => $ev->uploader?->name ?? 'System',
        'created_at_label' => $ev->created_at?->format('d M Y H:i'),
        'in_chronology_count' => $ev->chronologies->count(),
        'stream_url' => route('incidents.evidences.stream', [$incident, $ev]),
        'download_url' => route('incidents.evidences.stream', [$incident, $ev, 'download' => 1]),
        'snapshot_url' => $ev->snapshot_path
            ? route('incidents.evidences.snapshot.show', [$incident, $ev]).'?v='.$ev->updated_at?->timestamp
            : null,
        'snapshot_store_url' => route('incidents.evidences.snapshot.store', [$incident, $ev]),
        'delete_url' => route('incidents.evidences.destroy', [$incident, $ev]),
    ])->values();

    $defaultEventTime = $incident->occurred_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i');
@endphp

<section
    id="evidence-chronology-workspace"
    aria-label="Evidence Library and Chronology Timeline"
    class="border-y border-border bg-surface"
    x-data="{
        activePanel: @js($initialPanel),
        canManage: @js($canManage),
        evidences: @js($serializedEvidences),
        globalError: null,
        statusNotice: null,

        // Local / NAS Folder Browser & Directory Config state (Zero Upload)
        activeRootPath: @js($nasRootLabel ?? config('filesystems.disks.incident_nas.root')),
        directoryEditorOpen: false,
        directoryInput: @js($nasRootLabel ?? config('filesystems.disks.incident_nas.root')),
        directorySaving: false,
        directoryError: null,
        browserOpen: false,
        browserLoading: false,
        browserError: null,
        browserSearch: '',
        currentDir: '',
        breadcrumbs: [{ label: 'Root', path: '' }],
        folders: [],
        folderFiles: [],
        selectedPaths: [],
        isLinking: false,

        // Preview & Video Snapshot state
        previewItem: null,
        videoPlaybackError: null,
        isCapturingSnapshot: false,
        snapshotFeedback: null,

        // Chronology Modal state
        showChronologyModal: false,
        chronologyMode: 'create',
        chronologyFormAction: @js(route('incidents.chronologies.store', $incident)),
        chronologyForm: {
            id: null,
            evidence_id: '',
            evidence_label: '',
            event_time: @js($defaultEventTime),
            camera_or_location: @js($incident->location?->name ?? ''),
            action_tag: '',
            description: '',
            include_in_pdf: true,
        },
        csrfToken: document.querySelector('meta[name=csrf-token]')?.content || @js(csrf_token()),
        browseEndpoint: @js(route('incidents.evidences.browse', $incident)),
        directoryEndpoint: @js(route('incidents.evidences.directory.update', $incident)),
        linkEndpoint: @js(route('incidents.evidences.link', $incident)),

        switchPanel(panel) {
            this.activePanel = panel;
            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('panel', panel);
                window.history.replaceState({}, '', url.toString());
            }
        },

        get filteredFolderFiles() {
            const q = this.browserSearch.trim().toLowerCase();
            if (!q) return this.folderFiles;
            return this.folderFiles.filter((f) => f.name.toLowerCase().includes(q));
        },

        async openFolderBrowser() {
            if (!this.canManage) return;
            this.browserOpen = true;
            await this.loadDirectory(this.currentDir);
        },

        toggleDirectoryEditor() {
            this.directoryError = null;
            this.directoryInput = this.activeRootPath;
            this.directoryEditorOpen = !this.directoryEditorOpen;
        },

        async saveRootDirectory(resetToDefault = false) {
            if (!this.canManage || this.directorySaving) return;
            this.directorySaving = true;
            this.directoryError = null;
            this.statusNotice = null;

            try {
                const res = await fetch(this.directoryEndpoint, {
                    method: 'PATCH',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        root_path: resetToDefault ? '' : this.directoryInput,
                    }),
                });

                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(payload.message || 'Gagal mengubah direktori (HTTP ' + res.status + ').');
                }

                const data = payload.data || {};
                if (data.root_path) {
                    this.activeRootPath = data.root_path;
                    this.directoryInput = data.root_path;
                }
                if (data.listing) {
                    this.currentDir = data.listing.current_dir || '';
                    this.breadcrumbs = data.listing.breadcrumbs || [{ label: 'Root', path: '' }];
                    this.folders = data.listing.folders || [];
                    this.folderFiles = data.listing.files || [];
                    this.selectedPaths = [];
                    this.browserError = null;
                }
                this.directoryEditorOpen = false;
                this.browserOpen = true;
                this.statusNotice = payload.message || 'Direktori lokal/NAS berhasil diperbarui.';
            } catch (err) {
                this.directoryError = err.message || 'Gagal menyimpan direktori lokal/NAS.';
            } finally {
                this.directorySaving = false;
            }
        },

        async loadDirectory(dir = '') {
            this.browserLoading = true;
            this.browserError = null;
            this.selectedPaths = [];

            try {
                const params = new URLSearchParams();
                if (dir) params.set('dir', dir);
                const url = this.browseEndpoint + (params.toString() ? '?' + params.toString() : '');
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(payload.message || 'Gagal membaca folder lokal/NAS (HTTP ' + res.status + ').');
                }
                const data = payload.data || {};
                this.currentDir = data.current_dir || '';
                this.breadcrumbs = data.breadcrumbs || [{ label: 'Root', path: '' }];
                this.folders = data.folders || [];
                this.folderFiles = data.files || [];
            } catch (err) {
                this.browserError = err.message || 'Folder lokal/NAS tidak dapat diakses.';
            } finally {
                this.browserLoading = false;
            }
        },

        toggleFileSelection(relativePath) {
            if (this.selectedPaths.includes(relativePath)) {
                this.selectedPaths = this.selectedPaths.filter((p) => p !== relativePath);
            } else {
                this.selectedPaths = [...this.selectedPaths, relativePath];
            }
        },

        selectAllUnlinked() {
            this.selectedPaths = this.filteredFolderFiles
                .filter((f) => !f.already_linked)
                .map((f) => f.relative_path);
        },

        async linkSelectedFiles() {
            if (!this.canManage || this.selectedPaths.length === 0 || this.isLinking) return;
            this.isLinking = true;
            this.browserError = null;
            this.globalError = null;

            try {
                const res = await fetch(this.linkEndpoint, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ paths: this.selectedPaths }),
                });

                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(payload.message || 'Gagal menautkan file (HTTP ' + res.status + ').');
                }

                if (Array.isArray(payload.data) && payload.data.length > 0) {
                    this.evidences = [...payload.data, ...this.evidences];
                }
                this.statusNotice = payload.message || 'File lokal berhasil ditautkan.';
                this.selectedPaths = [];
                await this.loadDirectory(this.currentDir);
            } catch (err) {
                this.browserError = err.message || 'Gagal menautkan file lokal.';
            } finally {
                this.isLinking = false;
            }
        },

        openPreview(item) {
            this.snapshotFeedback = null;
            this.videoPlaybackError = null;
            this.previewItem = item;
        },

        closePreview() {
            if (this.$refs.previewVideo) {
                this.$refs.previewVideo.pause();
            }
            this.previewItem = null;
            this.videoPlaybackError = null;
            this.snapshotFeedback = null;
        },

        handleVideoError() {
            this.videoPlaybackError = 'Browser tidak mendukung codec video ini (misal .AVI atau MP4 H.265/HEVC dari NVR). Gunakan MP4 (H.264) untuk pemutaran dan snapshot di browser, atau unduh file aslinya untuk diputar di VLC.';
        },

        async captureVideoSnapshot() {
            if (!this.canManage || !this.previewItem || !this.$refs.previewVideo || this.isCapturingSnapshot) return;
            const video = this.$refs.previewVideo;

            if (!video.videoWidth || !video.videoHeight) {
                this.snapshotFeedback = { type: 'error', text: 'Frame video belum siap. Play atau geser posisi video terlebih dahulu.' };
                return;
            }

            this.isCapturingSnapshot = true;
            this.snapshotFeedback = null;

            try {
                const canvas = document.createElement('canvas');
                const scale = Math.min(1, 1280 / video.videoWidth);
                canvas.width = Math.round(video.videoWidth * scale);
                canvas.height = Math.round(video.videoHeight * scale);
                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const dataUrl = canvas.toDataURL('image/jpeg', 0.82);

                const res = await fetch(this.previewItem.snapshot_store_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({ snapshot: dataUrl }),
                });

                const payload = await res.json().catch(() => ({}));
                if (!res.ok) {
                    throw new Error(payload.message || 'Gagal menyimpan snapshot (HTTP ' + res.status + ').');
                }

                if (payload.data) {
                    const idx = this.evidences.findIndex((e) => e.id === payload.data.id);
                    if (idx !== -1) {
                        this.evidences[idx] = payload.data;
                    }
                    this.previewItem = payload.data;
                }
                this.snapshotFeedback = { type: 'success', text: 'Snapshot tersimpan dan siap dicetak pada laporan PDF kronologi.' };
            } catch (err) {
                this.snapshotFeedback = { type: 'error', text: err.message || 'Gagal menyimpan snapshot frame.' };
            } finally {
                this.isCapturingSnapshot = false;
            }
        },

        openAddChronologyForEvidence(item) {
            this.chronologyMode = 'create';
            this.chronologyFormAction = @js(route('incidents.chronologies.store', $incident));
            this.chronologyForm = {
                id: null,
                evidence_id: String(item.id),
                evidence_label: item.original_filename + ' (' + item.media_label + ')',
                event_time: item.captured_at || @js($defaultEventTime),
                camera_or_location: @js($incident->location?->name ?? ''),
                action_tag: '',
                description: '',
                include_in_pdf: true,
            };
            this.showChronologyModal = true;
        },

        openAddNonCameraChronology() {
            this.chronologyMode = 'create';
            this.chronologyFormAction = @js(route('incidents.chronologies.store', $incident));
            this.chronologyForm = {
                id: null,
                evidence_id: '',
                evidence_label: '',
                event_time: @js($defaultEventTime),
                camera_or_location: @js($incident->location?->name ?? ''),
                action_tag: 'Field Coordination',
                description: '',
                include_in_pdf: true,
            };
            this.showChronologyModal = true;
        },

        openEditChronology(entry) {
            this.chronologyMode = 'edit';
            this.chronologyFormAction = entry.update_url;
            this.chronologyForm = {
                id: entry.id,
                evidence_id: entry.evidence_id ? String(entry.evidence_id) : '',
                evidence_label: entry.evidence_label || '',
                event_time: entry.event_time_input,
                camera_or_location: entry.camera_or_location || '',
                action_tag: entry.action_tag || '',
                description: entry.description || '',
                include_in_pdf: Boolean(entry.include_in_pdf),
            };
            this.showChronologyModal = true;
        }
    }"
    @keydown.escape.window="closePreview(); showChronologyModal = false"
>
    {{-- Section Header & Flat Underline Tabs --}}
    <div class="border-b border-border px-5 pt-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h3 class="text-sm font-bold tracking-tight text-text-primary">Evidence Library &amp; Chronology Timeline</h3>
                <p class="mt-0.5 text-xs leading-5 text-text-secondary">
                    Akses langsung folder lokal/NAS (<span class="font-mono" x-text="activeRootPath">{{ $nasRootLabel ?? config('filesystems.disks.incident_nas.root') }}</span>) tanpa proses upload, pemutaran video stream, snapshot frame, dan ekspor PDF kronologi.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($isLocked)
                    <span class="inline-flex items-center gap-1.5 border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-200">
                        {{ $canManage ? 'Verified / Closed (Supervisor Override Active)' : 'Locked (Verified / Closed)' }}
                    </span>
                @endif
                @can('exportChronologyPdf', $incident)
                    <a
                        href="{{ route('incidents.chronologies.export-pdf', $incident) }}"
                        class="inline-flex items-center gap-1.5 rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-accent-text transition-colors hover:border-accent/50 hover:bg-surface-muted"
                    >
                        Export PDF Kronologi
                    </a>
                @endcan
            </div>
        </div>

        {{-- Flat Underline Panel Switcher --}}
        <div class="mt-4 flex flex-wrap items-center gap-6" role="tablist" aria-label="Incident Evidence and Chronology Panels">
            <button
                type="button"
                role="tab"
                :aria-selected="activePanel === 'evidence'"
                @click="switchPanel('evidence')"
                :class="activePanel === 'evidence' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                class="-mb-px inline-flex cursor-pointer items-center gap-2 border-b-2 pb-2.5 text-xs font-semibold transition-colors"
            >
                <span>Evidence Library</span>
                <span class="font-mono text-[11px] font-bold tabular-nums" x-text="evidences.length">{{ $incident->evidences->count() }}</span>
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="activePanel === 'chronology'"
                @click="switchPanel('chronology')"
                :class="activePanel === 'chronology' ? 'border-accent-solid text-accent-text' : 'border-transparent text-text-secondary hover:text-text-primary'"
                class="-mb-px inline-flex cursor-pointer items-center gap-2 border-b-2 pb-2.5 text-xs font-semibold transition-colors"
            >
                <span>Chronology Timeline</span>
                <span class="font-mono text-[11px] font-bold tabular-nums">{{ $incident->chronologies->count() }}</span>
            </button>
        </div>
    </div>

    {{-- Live Status Feedback --}}
    <div aria-live="polite">
        <div x-cloak x-show="statusNotice" class="flex items-center justify-between gap-3 border-b border-emerald-200 bg-emerald-50/80 px-5 py-2.5 text-xs text-emerald-900 dark:border-emerald-900/60 dark:bg-emerald-950/40 dark:text-emerald-200">
            <span x-text="statusNotice"></span>
            <button type="button" @click="statusNotice = null" class="cursor-pointer text-[11px] font-semibold underline">Tutup</button>
        </div>
        <div x-cloak x-show="globalError" role="alert" class="flex items-center justify-between gap-3 border-b border-red-200 bg-red-50 px-5 py-2.5 text-xs text-red-900 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200">
            <span x-text="globalError"></span>
            <button type="button" @click="globalError = null" class="cursor-pointer text-[11px] font-semibold underline">Tutup</button>
        </div>
    </div>

    {{-- Tab 1: Evidence Library --}}
    <div x-show="activePanel === 'evidence'" role="tabpanel">
        @include('incidents.partials.evidence-library', ['incident' => $incident, 'canManage' => $canManage])
    </div>

    {{-- Tab 2: Chronology Timeline --}}
    <div x-cloak x-show="activePanel === 'chronology'" role="tabpanel">
        @include('incidents.partials.chronology-timeline', ['incident' => $incident, 'canManage' => $canManage])
    </div>

    {{-- Modal: Preview Foto / Video Player + HTML5 Canvas Snapshot Capture --}}
    <div
        x-cloak
        x-show="previewItem"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-label="Evidence Media Preview"
        @click.self="closePreview()"
    >
        <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
            <div class="flex items-start justify-between gap-4 border-b border-border px-5 py-3.5">
                <div class="min-w-0">
                    <h4 class="truncate font-mono text-sm font-bold text-text-primary" x-text="previewItem?.original_filename"></h4>
                    <p class="mt-0.5 text-xs tabular-nums text-text-secondary">
                        <span x-text="previewItem?.media_label"></span>
                        · <span x-text="previewItem?.human_size"></span>
                        · Path: <span class="font-mono" x-text="previewItem?.storage_path"></span>
                    </p>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a
                        :href="previewItem?.download_url"
                        class="rounded-md border border-border px-2.5 py-1 text-xs font-semibold text-accent-text transition-colors hover:bg-surface-muted"
                    >
                        Download
                    </a>
                    <button
                        type="button"
                        @click="closePreview()"
                        aria-label="Close media preview"
                        class="cursor-pointer rounded-md border border-border px-2.5 py-1 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary"
                    >
                        Close
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto overscroll-contain bg-slate-950 p-4">
                <template x-if="previewItem && previewItem.media_type === 'image'">
                    <div class="flex justify-center">
                        <img
                            :src="previewItem.stream_url"
                            :alt="previewItem.original_filename"
                            class="max-h-[62vh] w-auto rounded object-contain"
                        >
                    </div>
                </template>
                <template x-if="previewItem && previewItem.media_type === 'video'">
                    <div class="space-y-3">
                        <video
                            x-ref="previewVideo"
                            :src="previewItem.stream_url"
                            controls
                            preload="metadata"
                            crossorigin="use-credentials"
                            x-on:error="handleVideoError()"
                            x-on:loadedmetadata="videoPlaybackError = null"
                            class="mx-auto max-h-[58vh] w-full rounded bg-black"
                        ></video>
                        <template x-if="videoPlaybackError">
                            <div role="alert" class="rounded border border-amber-500/50 bg-amber-950/60 px-3.5 py-2.5 text-xs text-amber-200">
                                <p x-text="videoPlaybackError"></p>
                            </div>
                        </template>
                        <template x-if="previewItem.has_snapshot && previewItem.snapshot_url">
                            <div class="flex items-center justify-between gap-3 rounded border border-slate-800 bg-slate-900 px-3 py-2 text-xs text-slate-200">
                                <div class="flex items-center gap-3">
                                    <img :src="previewItem.snapshot_url" alt="Saved PDF snapshot" width="96" height="54" class="h-12 w-20 rounded border border-slate-700 object-cover">
                                    <span>Snapshot aktif untuk laporan PDF kronologi sudah tersimpan.</span>
                                </div>
                                <span class="font-mono text-[11px] text-emerald-400">PDF Ready</span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border bg-surface px-5 py-3">
                <div aria-live="polite" class="min-w-0 text-xs">
                    <template x-if="snapshotFeedback">
                        <span
                            :class="snapshotFeedback.type === 'success' ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400'"
                            class="font-medium"
                            x-text="snapshotFeedback.text"
                        ></span>
                    </template>
                    <template x-if="!snapshotFeedback && previewItem?.media_type === 'video'">
                        <span class="text-text-secondary">Pause video di frame yang tepat, lalu klik Ambil Snapshot untuk PDF.</span>
                    </template>
                </div>
                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <template x-if="canManage && previewItem && previewItem.media_type === 'video'">
                        <button
                            type="button"
                            @click="captureVideoSnapshot()"
                            :disabled="isCapturingSnapshot || Boolean(videoPlaybackError)"
                            class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span x-text="isCapturingSnapshot ? 'Menyimpan Snapshot…' : 'Ambil Snapshot untuk PDF'"></span>
                        </button>
                    </template>
                    <template x-if="canManage && previewItem">
                        <button
                            type="button"
                            @click="const selected = previewItem; closePreview(); openAddChronologyForEvidence(selected);"
                            class="cursor-pointer rounded-md border border-border bg-surface px-3.5 py-1.5 text-xs font-semibold text-text-primary transition-colors hover:bg-surface-muted"
                        >
                            + Masuk Kronologi
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Add / Edit Chronology Entry --}}
    @if ($canManage)
        <div
            x-cloak
            x-show="showChronologyModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
            role="dialog"
            aria-modal="true"
            aria-label="Chronology Entry Form"
            @click.self="showChronologyModal = false"
        >
            <div class="w-full max-w-lg overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
                <div class="flex items-center justify-between border-b border-border px-5 py-3.5">
                    <h4 class="text-sm font-bold text-text-primary" x-text="chronologyMode === 'edit' ? 'Edit Entri Kronologi' : 'Tambah Entri Kronologi'"></h4>
                    <button
                        type="button"
                        @click="showChronologyModal = false"
                        aria-label="Close chronology form"
                        class="cursor-pointer rounded-md px-2 py-1 text-xs font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary"
                    >
                        Close
                    </button>
                </div>

                <form method="POST" :action="chronologyFormAction" class="space-y-4 p-5 text-xs">
                    @csrf
                    <template x-if="chronologyMode === 'edit'">
                        <input type="hidden" name="_method" value="PATCH">
                    </template>

                    <div>
                        <label for="chronology-evidence-id" class="block font-semibold text-text-primary">Bukti Terkait (Opsional)</label>
                        <select
                            id="chronology-evidence-id"
                            name="evidence_id"
                            x-model="chronologyForm.evidence_id"
                            class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                            <option value="">Catatan Non-Kamera (HT / Koordinasi Lapangan)</option>
                            <template x-for="ev in evidences" :key="ev.id">
                                <option :value="String(ev.id)" x-text="ev.original_filename + ' (' + ev.media_label + ')'"></option>
                            </template>
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="chronology-event-time" class="block font-semibold text-text-primary">Waktu Kejadian <span class="text-red-700 dark:text-red-400">*</span></label>
                            <input
                                id="chronology-event-time"
                                type="datetime-local"
                                name="event_time"
                                x-model="chronologyForm.event_time"
                                required
                                class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs tabular-nums text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            >
                        </div>
                        <div>
                            <label for="chronology-action-tag" class="block font-semibold text-text-primary">Label Aksi / Tag</label>
                            <input
                                id="chronology-action-tag"
                                type="text"
                                name="action_tag"
                                x-model="chronologyForm.action_tag"
                                autocomplete="off"
                                placeholder="Contoh: Intrusi, Patroli, Laporan HT…"
                                class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="chronology-camera-location" class="block font-semibold text-text-primary">Kamera / Lokasi Kejadian</label>
                        <input
                            id="chronology-camera-location"
                            type="text"
                            name="camera_or_location"
                            x-model="chronologyForm.camera_or_location"
                            autocomplete="off"
                            placeholder="Contoh: CAM-04 Gerbang Utara / Pos Jaga Timur…"
                            class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                    </div>

                    <div>
                        <label for="chronology-description" class="block font-semibold text-text-primary">Deskripsi Kronologi <span class="text-red-700 dark:text-red-400">*</span></label>
                        <textarea
                            id="chronology-description"
                            name="description"
                            rows="4"
                            x-model="chronologyForm.description"
                            required
                            placeholder="Jelaskan kejadian secara faktual, urutan aksi, dan pihak yang terlibat…"
                            class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-2 text-xs leading-5 text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        ></textarea>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs text-text-primary">
                        <input type="hidden" name="include_in_pdf" value="0">
                        <input
                            type="checkbox"
                            name="include_in_pdf"
                            value="1"
                            x-model="chronologyForm.include_in_pdf"
                            class="rounded border-border text-accent focus:ring-accent"
                        >
                        <span>Sertakan entri ini dalam Export PDF Kronologi</span>
                    </label>

                    <div class="flex items-center justify-end gap-2 border-t border-border pt-4">
                        <button
                            type="button"
                            @click="showChronologyModal = false"
                            class="cursor-pointer rounded-md border border-border bg-surface px-3.5 py-2 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="cursor-pointer rounded-md bg-accent-solid px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover"
                            x-text="chronologyMode === 'edit' ? 'Simpan Perubahan' : 'Simpan ke Kronologi'"
                        ></button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</section>
