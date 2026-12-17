{{-- Zero-Upload Local / NAS Folder Browser Toolbar --}}
@if ($canManage)
    <div class="border-b border-border bg-surface-muted/35 px-5 py-3.5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-text-primary">Tautkan Video &amp; Foto Langsung dari Folder Lokal / NAS (Tanpa Upload)</p>
                <p class="mt-0.5 text-[11px] text-text-secondary">
                    Pilih file rekaman CCTV yang sudah tersimpan di disk lokal atau NAS agar bisa langsung diputar (streaming 206) dan diambil snapshot-nya tanpa menyalin file.
                </p>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="toggleDirectoryEditor()"
                    class="inline-flex cursor-pointer items-center rounded-md border border-border bg-surface px-3 py-2 text-xs font-semibold text-text-primary transition-colors hover:border-text-secondary/40 hover:bg-surface-muted"
                    x-text="directoryEditorOpen ? 'Batal Ubah Direktori' : 'Ubah Direktori'"
                ></button>
                <button
                    type="button"
                    @click="browserOpen ? (browserOpen = false) : openFolderBrowser()"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-md bg-accent-solid px-3.5 py-2 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover"
                    x-text="browserOpen ? 'Tutup Browser Folder' : 'Pilih dari Folder Lokal / NAS'"
                ></button>
            </div>
        </div>

        {{-- Inline Directory Configuration Bar --}}
        <div x-cloak x-show="directoryEditorOpen" class="mt-3 border-y border-border bg-surface px-4 py-3 text-xs">
            <form @submit.prevent="saveRootDirectory(false)" class="space-y-2.5">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="incident-nas-root-input" class="block font-semibold text-text-primary">
                            Path Direktori Lokal / NAS (Folder Rekaman CCTV)
                        </label>
                        <input
                            id="incident-nas-root-input"
                            type="text"
                            x-model="directoryInput"
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Contoh: D:\Rekaman CCTV\2026 atau \\NAS-CCTV\Archive…"
                            class="mt-1.5 w-full rounded-md border border-border bg-surface px-3 py-1.5 font-mono text-xs text-text-primary placeholder:text-text-secondary/80 focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                        >
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <button
                            type="submit"
                            :disabled="directorySaving"
                            class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span x-text="directorySaving ? 'Menyimpan…' : 'Simpan Direktori'"></span>
                        </button>
                        <button
                            type="button"
                            @click="saveRootDirectory(true)"
                            :disabled="directorySaving"
                            class="cursor-pointer rounded-md border border-border bg-surface px-3 py-1.5 text-xs font-semibold text-text-secondary transition-colors hover:bg-surface-muted hover:text-text-primary disabled:opacity-50"
                        >
                            Reset Default
                        </button>
                    </div>
                </div>
                <p class="text-[11px] text-text-secondary">
                    Tips: Bisa langsung tempel hasil "Copy as path" dari Windows Explorer. File yang sudah tertaut dari direktori sebelumnya tetap bisa diputar.
                </p>
                <p x-show="directoryError" role="alert" class="text-[11px] font-medium text-red-700 dark:text-red-400" x-text="directoryError"></p>
            </form>
        </div>

        {{-- Inline Local / NAS Directory Browser --}}
        <div x-cloak x-show="browserOpen" class="mt-3.5 border-y border-border bg-surface">
            {{-- Breadcrumb & Filter Bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-surface-muted/40 px-4 py-2.5 text-xs">
                <nav aria-label="Local NAS folder path" class="flex min-w-0 flex-wrap items-center gap-1.5 font-mono text-[11px]">
                    <template x-for="(crumb, idx) in breadcrumbs" :key="crumb.path">
                        <span class="inline-flex items-center gap-1.5">
                            <span x-show="idx > 0" class="text-text-secondary">/</span>
                            <button
                                type="button"
                                @click="loadDirectory(crumb.path)"
                                class="cursor-pointer font-semibold text-accent-text hover:underline"
                                x-text="crumb.label"
                            ></button>
                        </span>
                    </template>
                </nav>
                <div class="flex flex-wrap items-center gap-2">
                    <label for="nas-browser-search" class="sr-only">Filter file di folder ini</label>
                    <input
                        id="nas-browser-search"
                        type="search"
                        x-model="browserSearch"
                        autocomplete="off"
                        placeholder="Filter nama file…"
                        class="w-48 rounded-md border border-border bg-surface px-2.5 py-1 text-xs text-text-primary placeholder:text-text-secondary/80 focus-visible:border-accent focus-visible:ring-2 focus-visible:ring-focus-ring/30 focus-visible:outline-none"
                    >
                    <button
                        type="button"
                        @click="loadDirectory(currentDir)"
                        class="cursor-pointer rounded-md border border-border bg-surface px-2.5 py-1 text-[11px] font-semibold text-text-secondary hover:bg-surface-muted hover:text-text-primary"
                    >
                        Refresh
                    </button>
                </div>
            </div>

            {{-- Browser Error --}}
            <div x-show="browserError" role="alert" class="border-b border-red-200 bg-red-50 px-4 py-2 text-xs text-red-900 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200" x-text="browserError"></div>

            {{-- Loading State --}}
            <div x-show="browserLoading" class="px-4 py-6 text-center text-xs text-text-secondary">
                Memuat daftar folder dan file media…
            </div>

            {{-- Folders & Media Files List --}}
            <div x-show="!browserLoading" class="max-h-72 divide-y divide-border overflow-y-auto overscroll-contain text-xs">
                <template x-for="folder in folders" :key="folder.relative_path">
                    <button
                        type="button"
                        @click="loadDirectory(folder.relative_path)"
                        class="flex w-full cursor-pointer items-center justify-between gap-3 px-4 py-2.5 text-left transition-colors hover:bg-surface-muted/60"
                    >
                        <span class="font-mono font-semibold text-text-primary" x-text="'[Folder] ' + folder.name"></span>
                        <span class="text-[11px] font-semibold text-accent-text">Buka</span>
                    </button>
                </template>

                <template x-for="file in filteredFolderFiles" :key="file.relative_path">
                    <label
                        class="flex items-center justify-between gap-3 px-4 py-2.5 transition-colors hover:bg-surface-muted/50"
                        :class="file.already_linked ? 'opacity-60' : 'cursor-pointer'"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <input
                                type="checkbox"
                                :disabled="file.already_linked"
                                :checked="file.already_linked || selectedPaths.includes(file.relative_path)"
                                @change="toggleFileSelection(file.relative_path)"
                                class="rounded border-border text-accent focus:ring-accent"
                            >
                            <div class="min-w-0">
                                <span class="block truncate font-mono font-semibold text-text-primary" x-text="file.name"></span>
                                <span class="text-[11px] tabular-nums text-text-secondary">
                                    <span x-text="file.media_label"></span>
                                    · <span x-text="file.human_size"></span>
                                    · <span x-text="file.modified_at"></span>
                                </span>
                            </div>
                        </div>
                        <span
                            x-show="file.already_linked"
                            class="shrink-0 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400"
                        >
                            Sudah Tertaut
                        </span>
                    </label>
                </template>

                <div x-show="folders.length === 0 && filteredFolderFiles.length === 0" class="px-4 py-6 text-center text-xs text-text-secondary">
                    Tidak ada file foto/video (.mp4, .mov, .webm, .mkv, .avi, .jpg, .png, .webp) di folder ini. Letakkan atau arahkan <span class="font-mono">INCIDENT_NAS_ROOT</span> di <span class="font-mono">.env</span> ke folder rekaman CCTV lokal.
                </div>
            </div>

            {{-- Browser Selection Action Footer --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border bg-surface-muted/40 px-4 py-2.5 text-xs">
                <div class="flex items-center gap-3">
                    <span class="tabular-nums text-text-secondary">
                        Terpilih: <strong class="text-text-primary" x-text="selectedPaths.length"></strong> file
                    </span>
                    <button
                        type="button"
                        @click="selectAllUnlinked()"
                        x-show="filteredFolderFiles.some((f) => !f.already_linked)"
                        class="cursor-pointer text-[11px] font-semibold text-accent-text hover:underline"
                    >
                        Pilih Semua
                    </button>
                </div>
                <button
                    type="button"
                    @click="linkSelectedFiles()"
                    :disabled="selectedPaths.length === 0 || isLinking"
                    class="cursor-pointer rounded-md bg-accent-solid px-3.5 py-1.5 text-xs font-semibold text-white transition-colors hover:bg-accent-solid-hover disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span x-text="isLinking ? 'Menautkan…' : 'Tautkan File Terpilih (0 Upload)'"></span>
                </button>
            </div>
        </div>
    </div>
@endif

{{-- Evidence Ledger Table --}}
<div class="overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="border-b border-border bg-surface-muted/40 text-[11px] font-semibold tracking-wider text-text-secondary uppercase">
            <tr>
                <th scope="col" class="py-2.5 pr-3 pl-5">File Bukti (Nama Asli)</th>
                <th scope="col" class="px-3 py-2.5">Tipe &amp; Ukuran</th>
                <th scope="col" class="px-3 py-2.5">Lokasi Relatif NAS</th>
                <th scope="col" class="px-3 py-2.5">Status Kronologi &amp; PDF</th>
                <th scope="col" class="py-2.5 pr-5 pl-3 text-right">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <template x-for="item in evidences" :key="item.id">
                <tr class="transition-colors hover:bg-surface-muted/50">
                    <td class="py-3 pr-3 pl-5">
                        <div class="flex items-center gap-3">
                            <button
                                type="button"
                                @click="openPreview(item)"
                                :aria-label="'Preview ' + item.original_filename"
                                class="relative flex h-11 w-16 shrink-0 cursor-pointer items-center justify-center overflow-hidden rounded border border-border bg-slate-950/90 text-[11px] font-semibold text-white transition-opacity hover:opacity-90"
                            >
                                <template x-if="item.media_type === 'image'">
                                    <img :src="item.stream_url" :alt="item.original_filename" width="64" height="44" loading="lazy" class="h-full w-full object-cover">
                                </template>
                                <template x-if="item.media_type === 'video' && item.has_snapshot && item.snapshot_url">
                                    <img :src="item.snapshot_url" :alt="item.original_filename" width="64" height="44" loading="lazy" class="h-full w-full object-cover">
                                </template>
                                <template x-if="item.media_type === 'video' && !item.has_snapshot">
                                    <span class="font-mono text-[10px] tracking-wider uppercase">VIDEO</span>
                                </template>
                            </button>
                            <div class="min-w-0">
                                <button
                                    type="button"
                                    @click="openPreview(item)"
                                    class="block max-w-xs cursor-pointer truncate text-left font-mono font-bold text-text-primary transition-colors hover:text-accent-text hover:underline"
                                    :title="item.original_filename"
                                    x-text="item.original_filename"
                                ></button>
                                <p class="mt-0.5 text-[11px] text-text-secondary">
                                    <span x-text="item.uploaded_by_name"></span>
                                    · <span class="tabular-nums" x-text="item.created_at_label"></span>
                                </p>
                            </div>
                        </div>
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap">
                        <span class="font-semibold text-text-primary" x-text="item.media_label"></span>
                        <span class="block text-[11px] tabular-nums text-text-secondary" x-text="item.human_size"></span>
                    </td>
                    <td class="px-3 py-3">
                        <span class="block max-w-52 truncate font-mono text-[11px] text-text-secondary" :title="item.storage_path" x-text="item.storage_path"></span>
                        <span x-show="item.short_hash" class="block font-mono text-[10px] text-text-secondary/80" :title="item.file_hash" x-text="'SHA: ' + item.short_hash + '…'"></span>
                    </td>
                    <td class="px-3 py-3 whitespace-nowrap">
                        <div class="flex flex-col gap-0.5 text-[11px]">
                            <span
                                :class="item.in_chronology_count > 0 ? 'font-semibold text-emerald-700 dark:text-emerald-400' : 'text-text-secondary'"
                                x-text="item.in_chronology_count > 0 ? ('Di Kronologi (' + item.in_chronology_count + ')') : 'Belum di Kronologi'"
                            ></span>
                            <template x-if="item.media_type === 'video'">
                                <span
                                    :class="item.has_snapshot ? 'text-accent-text font-medium' : 'text-amber-700 dark:text-amber-400'"
                                    x-text="item.has_snapshot ? 'Snapshot PDF tersedia' : 'Belum ada snapshot PDF'"
                                ></span>
                            </template>
                        </div>
                    </td>
                    <td class="py-3 pr-5 pl-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-3">
                            <button
                                type="button"
                                @click="openPreview(item)"
                                class="cursor-pointer font-semibold text-accent-text hover:underline"
                                x-text="item.media_type === 'video' ? 'Play / Snapshot' : 'Preview'"
                            ></button>
                            <template x-if="canManage">
                                <button
                                    type="button"
                                    @click="openAddChronologyForEvidence(item)"
                                    class="cursor-pointer font-semibold text-text-primary transition-colors hover:text-accent-text hover:underline"
                                >
                                    + Masuk Kronologi
                                </button>
                            </template>
                            <template x-if="canManage">
                                <form method="POST" :action="item.delete_url" class="inline" @submit="if (!confirm('Lepas tautan bukti ini dari Evidence Library? File asli di folder lokal/NAS tidak akan dihapus.')) $event.preventDefault()">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer font-semibold text-red-700 hover:underline dark:text-red-400">
                                        Lepas
                                    </button>
                                </form>
                            </template>
                        </div>
                    </td>
                </tr>
            </template>
            <tr x-show="evidences.length === 0">
                <td colspan="5" class="px-5 py-10 text-center">
                    <p class="text-xs font-semibold text-text-primary">Belum ada file bukti yang ditautkan ke insiden ini</p>
                    <p class="mt-1 text-xs text-text-secondary">
                        {{ $canManage ? 'Klik "Pilih dari Folder Lokal / NAS" di atas untuk memilih foto atau video langsung tanpa proses upload.' : 'Belum ada bukti yang ditautkan oleh operator.' }}
                    </p>
                </td>
            </tr>
        </tbody>
    </table>
</div>
