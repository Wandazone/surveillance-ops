{{-- Forensic Evidence Media Player Modal (Zoom/Pan, Frame Stepping, Timeline Tags, Fabric.js Annotations & Composite Snapshot) --}}
<div
    x-cloak
    x-show="previewItem"
    @keydown.window="forensic.handlePlayerKeydown($event, $refs.previewVideo, Boolean(previewItem))"
    class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 p-3 backdrop-blur-xs sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-label="Forensic Evidence Media Player"
    @click.self="closePreview()"
>
    <div class="flex max-h-[94vh] w-full max-w-6xl flex-col overflow-hidden rounded-lg border border-border bg-surface shadow-xl">
        {{-- Modal Header --}}
        <div class="flex items-start justify-between gap-4 border-b border-border px-5 py-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h4 class="truncate font-mono text-sm font-bold text-text-primary" x-text="previewItem?.original_filename"></h4>
                    <span class="rounded border border-border bg-surface-muted px-1.5 py-0.5 text-[11px] font-semibold text-accent-text">Forensic Player</span>
                </div>
                <p class="mt-0.5 text-xs tabular-nums text-text-secondary">
                    <span x-text="previewItem?.media_label"></span>
                    · <span x-text="previewItem?.human_size"></span>
                    · Path: <span class="font-mono" x-text="previewItem?.storage_path"></span>
                </p>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <a
                    :href="previewItem?.download_url"
                    class="rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-accent-text transition-colors hover:bg-surface-muted"
                >
                    Download
                </a>
                <button
                    type="button"
                    @click="closePreview()"
                    aria-label="Close forensic player"
                    class="cursor-pointer rounded-md border border-border bg-surface px-2.5 py-1 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                >
                    Close
                </button>
            </div>
        </div>

        {{-- Main Body: Left Forensic Viewport + Right Timeline Tags Panel --}}
        <div class="grid min-h-0 flex-1 overflow-y-auto overscroll-contain lg:grid-cols-[1fr_300px]">
            {{-- Left Column: Forensic Toolbar + Viewport + Video Controls --}}
            <div class="flex min-w-0 flex-col bg-slate-950">
                {{-- Top Forensic Mode, Zoom & Annotation Toolbar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 bg-slate-900 px-3.5 py-2 text-[11px] text-slate-200">
                    {{-- Mode Switcher & Zoom Controls --}}
                    <div class="flex flex-wrap items-center gap-1.5">
                        <div class="inline-flex rounded border border-slate-700 bg-slate-950 p-0.5" role="group" aria-label="Interaction mode">
                            <button
                                type="button"
                                @click="forensic.setInteractionMode('pan', $refs.previewVideo)"
                                :class="forensic.interactionMode === 'pan' ? 'bg-accent-solid text-white' : 'text-slate-300 hover:text-white'"
                                class="cursor-pointer rounded-xs px-2 py-1 font-semibold transition-colors"
                            >
                                Pan / Zoom
                            </button>
                            <template x-if="canManage">
                                <button
                                    type="button"
                                    @click="forensic.setInteractionMode('annotate', $refs.previewVideo)"
                                    :class="forensic.interactionMode === 'annotate' ? 'bg-accent-solid text-white' : 'text-slate-300 hover:text-white'"
                                    class="cursor-pointer rounded-xs px-2 py-1 font-semibold transition-colors"
                                >
                                    Anotasi
                                </button>
                            </template>
                        </div>

                        <div class="mx-1 hidden h-4 w-px bg-slate-700 sm:block" aria-hidden="true"></div>

                        {{-- Zoom Controls --}}
                        <div class="inline-flex items-center gap-1" role="group" aria-label="Digital zoom controls">
                            <button
                                type="button"
                                @click="forensic.zoomOut()"
                                :disabled="forensic.zoomScale <= 1"
                                title="Zoom Out (-)"
                                aria-label="Zoom out"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-mono font-bold text-slate-200 transition-colors hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                -
                            </button>
                            <span class="min-w-[44px] text-center font-mono font-semibold tabular-nums text-blue-300" x-text="forensic.zoomPercent + '%'">100%</span>
                            <button
                                type="button"
                                @click="forensic.zoomIn()"
                                :disabled="forensic.zoomScale >= 8"
                                title="Zoom In (+)"
                                aria-label="Zoom in"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-mono font-bold text-slate-200 transition-colors hover:bg-slate-700 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                +
                            </button>
                            <button
                                type="button"
                                @click="forensic.resetZoom()"
                                :disabled="forensic.zoomScale <= 1.01"
                                title="Reset Zoom (0)"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-semibold text-slate-300 transition-colors hover:bg-slate-700 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                1x
                            </button>
                        </div>
                    </div>

                    {{-- Fabric.js Annotation Tools (Editors only) --}}
                    <template x-if="canManage">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <div class="inline-flex flex-wrap items-center gap-1" role="group" aria-label="Annotation tools">
                                @foreach ([
                                    ['select', 'Pilih'],
                                    ['rect', 'Kotak'],
                                    ['ellipse', 'Lingkaran'],
                                    ['arrow', 'Panah'],
                                    ['freehand', 'Coret'],
                                    ['text', 'Teks'],
                                    ['redact', 'Sensor'],
                                ] as [$toolKey, $toolLabel])
                                    <button
                                        type="button"
                                        @click="forensic.selectTool('{{ $toolKey }}', $refs.previewVideo)"
                                        :class="forensic.interactionMode === 'annotate' && forensic.activeTool === '{{ $toolKey }}' ? 'border-blue-400 bg-blue-600/30 text-white' : 'border-slate-700 bg-slate-800/80 text-slate-300 hover:bg-slate-700 hover:text-white'"
                                        class="cursor-pointer rounded border px-2 py-1 font-medium transition-colors"
                                    >
                                        {{ $toolLabel }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="mx-0.5 h-4 w-px bg-slate-700" aria-hidden="true"></div>

                            {{-- Quick Colors --}}
                            <div class="inline-flex items-center gap-1.5" role="group" aria-label="Annotation color">
                                <button
                                    type="button"
                                    @click="forensic.setStrokeColor('#ef4444')"
                                    :class="forensic.strokeColor === '#ef4444' ? 'ring-2 ring-white ring-offset-1 ring-offset-slate-900' : ''"
                                    aria-label="Warna Merah"
                                    title="Merah (Investigasi)"
                                    class="h-4 w-4 cursor-pointer rounded-full bg-red-500"
                                ></button>
                                <button
                                    type="button"
                                    @click="forensic.setStrokeColor('#facc15')"
                                    :class="forensic.strokeColor === '#facc15' ? 'ring-2 ring-white ring-offset-1 ring-offset-slate-900' : ''"
                                    aria-label="Warna Kuning"
                                    title="Kuning (Sorotan)"
                                    class="h-4 w-4 cursor-pointer rounded-full bg-yellow-400"
                                ></button>
                                <button
                                    type="button"
                                    @click="forensic.setStrokeColor('#2563eb')"
                                    :class="forensic.strokeColor === '#2563eb' ? 'ring-2 ring-white ring-offset-1 ring-offset-slate-900' : ''"
                                    aria-label="Warna Biru Cobalt"
                                    title="Biru Cobalt"
                                    class="h-4 w-4 cursor-pointer rounded-full bg-blue-600"
                                ></button>
                            </div>

                            <div class="mx-0.5 h-4 w-px bg-slate-700" aria-hidden="true"></div>

                            {{-- Undo / Delete / Clear --}}
                            <button
                                type="button"
                                @click="forensic.undoAnnotation()"
                                :disabled="!forensic.canUndo"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-medium text-slate-300 transition-colors hover:bg-slate-700 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Undo
                            </button>
                            <button
                                type="button"
                                @click="forensic.deleteSelectedAnnotation()"
                                :disabled="!forensic.hasSelectedObject"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-medium text-red-300 transition-colors hover:bg-red-950/60 disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Hapus
                            </button>
                            <button
                                type="button"
                                @click="forensic.clearAnnotations()"
                                :disabled="forensic.annotationCount === 0"
                                class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 font-medium text-slate-300 transition-colors hover:bg-slate-700 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                Clear
                            </button>
                        </div>
                    </template>
                </div>

                {{-- Viewport: Panzoom Media Stage + Fabric.js Transparent Overlay --}}
                <div
                    x-ref="forensicViewport"
                    class="relative flex h-[44vh] min-h-[280px] max-h-[520px] w-full items-center justify-center overflow-hidden bg-black select-none"
                >
                    <div
                        x-ref="panzoomStage"
                        class="flex h-full w-full items-center justify-center"
                    >
                        <template x-if="previewItem && previewItem.media_type === 'image'">
                            <img
                                x-ref="previewImage"
                                :src="previewItem.stream_url"
                                :alt="previewItem.original_filename"
                                crossorigin="use-credentials"
                                class="h-full w-full object-contain"
                                draggable="false"
                            >
                        </template>
                        <template x-if="previewItem && previewItem.media_type === 'video'">
                            <video
                                x-ref="previewVideo"
                                :src="previewItem.stream_url"
                                preload="metadata"
                                playsinline
                                crossorigin="use-credentials"
                                x-on:error="handleVideoError()"
                                x-on:loadedmetadata="videoPlaybackError = null; forensic.onVideoLoadedMetadata($el)"
                                x-on:timeupdate="forensic.onVideoTimeUpdate($el)"
                                x-on:play="forensic.isPlaying = true"
                                x-on:pause="forensic.isPlaying = false"
                                x-on:ended="forensic.isPlaying = false"
                                class="h-full w-full object-contain"
                            ></video>
                        </template>
                    </div>

                    {{-- Fabric.js Annotation Overlay --}}
                    <div
                        :class="forensic.interactionMode === 'annotate' ? 'pointer-events-auto' : 'pointer-events-none'"
                        class="absolute inset-0 z-10"
                    >
                        <canvas x-ref="annotationCanvas" class="block h-full w-full"></canvas>
                    </div>

                    {{-- Non-intrusive HUD Indicators --}}
                    <div class="pointer-events-none absolute top-2.5 left-2.5 z-20 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                        <span x-show="forensic.zoomPercent > 100" class="rounded bg-slate-950/80 px-2 py-0.5 font-mono tabular-nums text-blue-300 ring-1 ring-blue-500/40">
                            Zoom <span x-text="forensic.zoomPercent"></span>%
                        </span>
                        <span x-show="forensic.interactionMode === 'annotate'" class="rounded bg-amber-950/85 px-2 py-0.5 text-amber-200 ring-1 ring-amber-500/40">
                            Mode Anotasi Aktif (Zoom/Pan Dikunci)
                        </span>
                        <span x-show="forensic.annotationCount > 0" class="rounded bg-slate-950/80 px-2 py-0.5 font-mono tabular-nums text-slate-200 ring-1 ring-slate-700">
                            <span x-text="forensic.annotationCount"></span> anotasi
                        </span>
                    </div>
                </div>

                {{-- Video Codec Error Alert --}}
                <template x-if="videoPlaybackError">
                    <div role="alert" class="border-t border-amber-500/40 bg-amber-950/70 px-4 py-2.5 text-xs text-amber-200">
                        <p x-text="videoPlaybackError"></p>
                    </div>
                </template>

                {{-- Custom Forensic Video Controls & Seek Bar with Tag Pins --}}
                <template x-if="previewItem && previewItem.media_type === 'video'">
                    <div class="space-y-2.5 border-t border-slate-800 bg-slate-900 px-4 py-3 text-xs text-slate-200">
                        {{-- Custom Seek Bar + Tag Pins --}}
                        <div class="relative pt-3 pb-1">
                            {{-- Hovered Tag Tooltip --}}
                            <template x-if="forensic.hoveredTag">
                                <div
                                    class="pointer-events-none absolute -top-6 z-30 -translate-x-1/2 whitespace-nowrap rounded bg-slate-950 px-2 py-0.5 text-[11px] text-slate-100 ring-1 ring-slate-700"
                                    :style="'left: ' + forensic.tagMarkerPosition(forensic.hoveredTag.timestamp_seconds) + '%'"
                                >
                                    <span class="font-mono text-blue-300" x-text="forensic.hoveredTag.formatted_timestamp"></span>
                                    · <span x-text="forensic.hoveredTag.label"></span>
                                </div>
                            </template>

                            <div
                                x-ref="seekBar"
                                @click="forensic.seekToPercent($event, $refs.seekBar, $refs.previewVideo)"
                                role="slider"
                                aria-label="Video timeline seek bar"
                                :aria-valuemin="0"
                                :aria-valuemax="Math.round(forensic.duration)"
                                :aria-valuenow="Math.round(forensic.currentTime)"
                                class="relative h-2.5 w-full cursor-pointer rounded-full bg-slate-800"
                            >
                                <div
                                    class="h-full rounded-full bg-accent-solid transition-[width] duration-75"
                                    :style="'width: ' + forensic.seekProgressPercent + '%'"
                                ></div>

                                {{-- Timeline Tag Marker Pins --}}
                                <template x-for="tag in (previewItem?.tags || [])" :key="tag.id">
                                    <button
                                        type="button"
                                        @click.stop="forensic.jumpToTimestamp(tag.timestamp_seconds, $refs.previewVideo)"
                                        @mouseenter="forensic.hoveredTag = tag"
                                        @mouseleave="forensic.hoveredTag = null"
                                        :style="'left: ' + forensic.tagMarkerPosition(tag.timestamp_seconds) + '%'"
                                        :class="forensic.tagColorClass(tag.color)"
                                        :title="tag.formatted_timestamp + ' - ' + tag.label"
                                        :aria-label="'Lompat ke tag ' + tag.formatted_timestamp + ': ' + tag.label"
                                        class="absolute top-1/2 z-20 h-3.5 w-3.5 -translate-x-1/2 -translate-y-1/2 cursor-pointer rounded-full border-2 transition-transform hover:scale-125"
                                    ></button>
                                </template>
                            </div>
                        </div>

                        {{-- Playback, Frame Stepping & Speed Row --}}
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button
                                    type="button"
                                    @click="forensic.togglePlay($refs.previewVideo)"
                                    class="cursor-pointer rounded-md bg-accent-solid px-3 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover"
                                >
                                    <span x-text="forensic.isPlaying ? 'Pause' : 'Play'">Play</span>
                                </button>

                                <button
                                    type="button"
                                    @click="forensic.stepFrame(-1, $refs.previewVideo)"
                                    title="Mundur 1 Frame (tombol ,)"
                                    class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1.5 font-mono text-[11px] font-semibold text-slate-200 transition-colors hover:bg-slate-700"
                                >
                                    -1F
                                </button>
                                <button
                                    type="button"
                                    @click="forensic.stepFrame(1, $refs.previewVideo)"
                                    title="Maju 1 Frame (tombol .)"
                                    class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1.5 font-mono text-[11px] font-semibold text-slate-200 transition-colors hover:bg-slate-700"
                                >
                                    +1F
                                </button>

                                <span class="ml-1 font-mono text-xs tabular-nums text-slate-200">
                                    <span class="font-semibold text-blue-300" x-text="forensic.formattedCurrentTime">00:00.000</span>
                                    <span class="text-slate-500">/</span>
                                    <span class="text-slate-400" x-text="forensic.formattedDuration">00:00.000</span>
                                </span>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <div class="inline-flex items-center rounded border border-slate-700 bg-slate-950 p-0.5" role="group" aria-label="Playback speed">
                                    <template x-for="spd in forensic.playbackSpeeds" :key="spd">
                                        <button
                                            type="button"
                                            @click="forensic.setPlaybackSpeed(spd, $refs.previewVideo)"
                                            :class="forensic.playbackRate === spd ? 'bg-accent-solid text-white' : 'text-slate-300 hover:text-white'"
                                            class="cursor-pointer rounded-xs px-1.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums transition-colors"
                                            x-text="spd + 'x'"
                                        ></button>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    @click="forensic.toggleMute($refs.previewVideo)"
                                    class="cursor-pointer rounded border border-slate-700 bg-slate-800 px-2 py-1 text-[11px] font-semibold text-slate-300 transition-colors hover:bg-slate-700 hover:text-white"
                                    x-text="forensic.isMuted ? 'Unmute' : 'Mute'"
                                >
                                    Mute
                                </button>

                                <template x-if="canManage">
                                    <button
                                        type="button"
                                        @click="openTagFormAtCurrentTime()"
                                        class="cursor-pointer rounded border border-blue-500/50 bg-blue-950/60 px-2.5 py-1 text-[11px] font-semibold text-blue-200 transition-colors hover:bg-blue-900/70"
                                    >
                                        + Tag Detik Ini
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Saved Snapshot Preview Strip --}}
                <template x-if="previewItem && previewItem.media_type === 'video' && previewItem.has_snapshot && previewItem.snapshot_url">
                    <div class="flex items-center justify-between gap-3 border-t border-slate-800 bg-slate-950 px-4 py-2 text-xs text-slate-200">
                        <div class="flex items-center gap-3">
                            <img :src="previewItem.snapshot_url" alt="Saved PDF snapshot" width="96" height="54" class="h-11 w-20 rounded border border-slate-700 object-cover">
                            <span>Snapshot komposit aktif untuk laporan PDF kronologi sudah tersimpan.</span>
                        </div>
                        <span class="font-mono text-[11px] text-emerald-400">PDF Ready</span>
                    </div>
                </template>
            </div>

            {{-- Right Column: Timeline Tags / Video Bookmarks Panel --}}
            <aside aria-label="Timeline Tags and Bookmarks" class="flex min-h-0 flex-col border-t border-border bg-surface lg:border-t-0 lg:border-l">
                <div class="flex items-center justify-between gap-2 border-b border-border bg-surface-muted/40 px-4 py-3">
                    <div class="flex items-center gap-2">
                        <h5 class="text-xs font-bold tracking-wider text-text-primary uppercase">Timeline Tags</h5>
                        <span class="rounded border border-border bg-surface px-1.5 py-0.5 font-mono text-[11px] font-semibold tabular-nums text-text-secondary" x-text="(previewItem?.tags || []).length">0</span>
                    </div>
                    <template x-if="canManage && previewItem && previewItem.media_type === 'video'">
                        <button
                            type="button"
                            @click="openTagFormAtCurrentTime()"
                            class="cursor-pointer text-xs font-semibold text-accent-text hover:underline"
                        >
                            + Tag Detik Ini
                        </button>
                    </template>
                </div>

                {{-- Add Tag Inline Form --}}
                <template x-if="canManage && forensic.tagFormOpen">
                    <form @submit.prevent="saveVideoTag()" class="space-y-3 border-b border-border bg-surface-muted/35 p-4 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold tracking-wider text-text-secondary uppercase">Tag Baru</span>
                            <span class="rounded bg-accent/10 px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums text-accent-text" x-text="window.formatForensicTimestamp(forensic.tagTimestamp)">00:00.000</span>
                        </div>

                        <div>
                            <label for="forensic-tag-label" class="block text-[11px] font-semibold text-text-primary">Catatan / Label Kejadian <span class="text-red-600 dark:text-red-400">*</span></label>
                            <input
                                id="forensic-tag-label"
                                type="text"
                                x-model="forensic.tagLabel"
                                required
                                maxlength="200"
                                placeholder="Misal: Terduga pelaku keluar gerbang 4"
                                class="mt-1 w-full rounded-md border border-border bg-surface px-2.5 py-1.5 text-xs text-text-primary focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                            >
                        </div>

                        <div>
                            <span class="block text-[11px] font-semibold text-text-secondary">Warna Pin</span>
                            <div class="mt-1.5 flex items-center gap-2">
                                @foreach ([['red', 'bg-red-500', 'Merah'], ['amber', 'bg-amber-400', 'Kuning'], ['cobalt', 'bg-blue-600', 'Biru'], ['emerald', 'bg-emerald-500', 'Hijau']] as [$cKey, $cBg, $cTitle])
                                    <button
                                        type="button"
                                        @click="forensic.tagColor = '{{ $cKey }}'"
                                        :class="forensic.tagColor === '{{ $cKey }}' ? 'ring-2 ring-accent ring-offset-2 ring-offset-surface' : ''"
                                        title="{{ $cTitle }}"
                                        aria-label="Pin warna {{ $cTitle }}"
                                        class="h-5 w-5 cursor-pointer rounded-full {{ $cBg }}"
                                    ></button>
                                @endforeach
                            </div>
                        </div>

                        <template x-if="forensic.tagError">
                            <p role="alert" class="text-[11px] font-medium text-red-700 dark:text-red-400" x-text="forensic.tagError"></p>
                        </template>

                        <div class="flex items-center justify-end gap-2 pt-1">
                            <button
                                type="button"
                                @click="forensic.tagFormOpen = false; forensic.tagError = null;"
                                class="cursor-pointer rounded-md border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-text-secondary hover:bg-surface-muted"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="forensic.tagSaving"
                                class="cursor-pointer rounded-md bg-accent-solid px-3 py-1 text-[11px] font-semibold text-white transition-colors hover:bg-accent-solid-hover disabled:opacity-50"
                            >
                                <span x-text="forensic.tagSaving ? 'Menyimpan...' : 'Simpan Tag'">Simpan Tag</span>
                            </button>
                        </div>
                    </form>
                </template>

                {{-- Tags List --}}
                <div class="sidebar-scroll flex-1 divide-y divide-border overflow-y-auto">
                    <template x-if="previewItem && previewItem.media_type !== 'video'">
                        <div class="p-4 text-xs text-text-secondary">
                            Timeline tags tersedia untuk file rekaman video. Anda tetap dapat menggunakan fitur Zoom, Pan, dan Anotasi pada foto ini.
                        </div>
                    </template>

                    <template x-if="previewItem && previewItem.media_type === 'video' && (!previewItem.tags || previewItem.tags.length === 0)">
                        <div class="p-4 text-xs text-text-secondary">
                            Belum ada bookmark detik pada video ini. Pause di momen penting lalu klik <strong class="font-semibold text-text-primary">+ Tag Detik Ini</strong>.
                        </div>
                    </template>

                    <template x-for="tag in (previewItem?.tags || [])" :key="tag.id">
                        <div class="space-y-2 p-3.5 text-xs transition-colors hover:bg-surface-muted/40">
                            <div class="flex items-start justify-between gap-2">
                                <button
                                    type="button"
                                    @click="forensic.jumpToTimestamp(tag.timestamp_seconds, $refs.previewVideo)"
                                    :class="forensic.tagBadgeClass(tag.color)"
                                    class="cursor-pointer rounded border px-2 py-0.5 font-mono text-[11px] font-bold tabular-nums transition-opacity hover:opacity-85"
                                    title="Klik untuk melompat ke detik ini"
                                    x-text="tag.formatted_timestamp"
                                ></button>
                                <span class="truncate text-[11px] text-text-secondary" x-text="tag.creator_name"></span>
                            </div>

                            <button
                                type="button"
                                @click="forensic.jumpToTimestamp(tag.timestamp_seconds, $refs.previewVideo)"
                                class="block w-full cursor-pointer text-left leading-4 font-medium text-text-primary hover:text-accent-text"
                                x-text="tag.label"
                            ></button>

                            <div class="flex items-center justify-between gap-2 pt-0.5 text-[11px]">
                                <template x-if="canManage">
                                    <button
                                        type="button"
                                        @click="openAddChronologyFromTag(tag)"
                                        class="cursor-pointer font-semibold text-accent-text hover:underline"
                                    >
                                        + Masuk Kronologi
                                    </button>
                                </template>
                                <template x-if="canManage">
                                    <button
                                        type="button"
                                        @click="deleteVideoTag(tag)"
                                        class="cursor-pointer font-semibold text-red-700 hover:underline dark:text-red-400"
                                    >
                                        Hapus
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </aside>
        </div>

        {{-- Modal Footer: Snapshot Feedback & Primary Actions --}}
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
                    <span class="text-text-secondary">Atur zoom, pan, atau anotasi lalu klik Ambil Snapshot untuk PDF (area zoom &amp; coretan otomatis ikut tersimpan).</span>
                </template>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <template x-if="canManage && previewItem && previewItem.media_type === 'video'">
                    <button
                        type="button"
                        @click="captureVideoSnapshot()"
                        :disabled="isCapturingSnapshot || Boolean(videoPlaybackError)"
                        class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span x-text="isCapturingSnapshot ? 'Menyimpan Snapshot...' : 'Ambil Snapshot untuk PDF'"></span>
                    </button>
                </template>
                <template x-if="canManage && previewItem">
                    <button
                        type="button"
                        @click="const selected = previewItem; closePreview(); openAddChronologyForEvidence(selected);"
                        class="cursor-pointer rounded-md border border-border bg-surface px-3.5 py-1.5 text-xs font-semibold text-text-primary transition-colors hover:bg-surface-muted focus-visible:ring-2 focus-visible:ring-focus-ring/40 focus-visible:outline-none"
                    >
                        + Masuk Kronologi
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>
