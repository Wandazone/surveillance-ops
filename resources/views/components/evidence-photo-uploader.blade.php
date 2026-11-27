@props([
    'namePrefix' => 'evidence',
    'legacyInputName' => null,
    'module' => 'general',
    'stage' => 'general',
    'label' => 'Evidence Photos (Snapshots)',
    'hint' => 'Format: JPG, PNG, WEBP (Max 5 MB/photo). Supports multiple uploads, captions, replace, and automatic upload queue.',
    'existing' => [],
    'readonly' => false,
    'compact' => false,
])

@php
    $normalizedExisting = collect($existing ?? [])
        ->filter(fn ($item) => is_array($item) && ! empty($item['url']))
        ->map(fn ($item, $idx) => [
            'uid' => (string) ($item['id'] ?? ('existing-' . $idx . '-' . substr(md5($item['url']), 0, 6))),
            'id' => (string) ($item['id'] ?? ('existing-' . $idx)),
            'url' => (string) $item['url'],
            'previewUrl' => (string) $item['url'],
            'caption' => (string) ($item['caption'] ?? ''),
            'stage' => (string) ($item['stage'] ?? $stage),
            'filename' => (string) ($item['filename'] ?? basename((string) $item['url'])),
            'uploaded_by_name' => (string) ($item['uploaded_by_name'] ?? ''),
            'uploaded_at' => (string) ($item['uploaded_at'] ?? ''),
            'status' => 'Uploaded',
            'progress' => 100,
            'error' => null,
        ])
        ->values()
        ->all();

    $componentId = 'evp_' . $namePrefix . '_' . \Illuminate\Support\Str::random(6);
@endphp

<div
    x-data="{
        items: {{ Js::from($normalizedExisting) }},
        module: {{ Js::from($module) }},
        stage: {{ Js::from($stage) }},
        readonly: {{ Js::from((bool) $readonly) }},
        uploadUrl: {{ Js::from(route('evidence-photos.upload')) }},
        csrfToken: {{ Js::from(csrf_token()) }},
        isDragging: false,
        replacingUid: null,
        lightboxOpen: false,
        lightboxIndex: 0,

        get activeLightboxItem() {
            return this.items[this.lightboxIndex] || null;
        },

        openLightbox(index) {
            if (!this.items[index]) return;
            this.lightboxIndex = index;
            this.lightboxOpen = true;
        },

        nextLightbox() {
            if (this.items.length < 2) return;
            this.lightboxIndex = (this.lightboxIndex + 1) % this.items.length;
        },

        prevLightbox() {
            if (this.items.length < 2) return;
            this.lightboxIndex = (this.lightboxIndex - 1 + this.items.length) % this.items.length;
        },

        handleFilesSelected(event) {
            const files = Array.from(event.target.files || []);
            if (!files.length) return;
            this.enqueueFiles(files);
        },

        handleDrop(event) {
            this.isDragging = false;
            if (this.readonly) return;
            const files = Array.from(event.dataTransfer?.files || []);
            if (!files.length) return;
            this.enqueueFiles(files);
        },

        triggerReplace(uid) {
            this.replacingUid = uid;
            this.$refs.replaceInput.value = '';
            this.$refs.replaceInput.click();
        },

        handleReplaceSelected(event) {
            const file = event.target.files?.[0];
            const targetUid = this.replacingUid;
            this.replacingUid = null;
            if (!file || !targetUid) return;

            const idx = this.items.findIndex(i => i.uid === targetUid);
            if (idx === -1) return;

            const existingCaption = this.items[idx].caption || '';
            const previewUrl = URL.createObjectURL(file);

            this.items[idx] = {
                ...this.items[idx],
                file: file,
                previewUrl: previewUrl,
                filename: file.name,
                caption: existingCaption,
                status: 'Waiting',
                progress: 0,
                error: null,
            };

            this.processQueue();
        },

        enqueueFiles(files) {
            files.forEach((file) => {
                const uid = 'q-' + Date.now() + '-' + Math.random().toString(36).substring(2, 8);
                const previewUrl = URL.createObjectURL(file);

                this.items.push({
                    uid: uid,
                    id: uid,
                    file: file,
                    url: '',
                    previewUrl: previewUrl,
                    caption: '',
                    stage: this.stage,
                    filename: file.name,
                    uploaded_by_name: '',
                    uploaded_at: '',
                    status: 'Waiting',
                    progress: 0,
                    error: null,
                });
            });

            this.processQueue();
        },

        validateFile(file) {
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const maxBytes = 5 * 1024 * 1024;
            if (!allowedTypes.includes(file.type)) {
                return 'Invalid format. Only JPG, PNG, and WEBP are allowed.';
            }
            if (file.size > maxBytes) {
                return 'File exceeds 5 MB maximum limit.';
            }
            return null;
        },

        processQueue() {
            const nextItem = this.items.find(i => i.status === 'Waiting');
            if (!nextItem) return;
            this.uploadItem(nextItem);
        },

        uploadItem(item) {
            if (!item.file) {
                item.status = 'Uploaded';
                item.progress = 100;
                this.processQueue();
                return;
            }

            const validationError = this.validateFile(item.file);
            if (validationError) {
                item.status = 'Failed';
                item.progress = 0;
                item.error = validationError;
                this.processQueue();
                return;
            }

            item.status = 'Uploading';
            item.progress = 5;
            item.error = null;

            const formData = new FormData();
            formData.append('photo', item.file);
            formData.append('module', this.module);
            formData.append('stage', item.stage || this.stage);
            formData.append('caption', item.caption || '');

            const xhr = new XMLHttpRequest();
            xhr.open('POST', this.uploadUrl, true);
            xhr.setRequestHeader('X-CSRF-TOKEN', this.csrfToken);
            xhr.setRequestHeader('Accept', 'application/json');

            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable) {
                    item.progress = Math.max(10, Math.min(95, Math.round((e.loaded / e.total) * 100)));
                }
            };

            xhr.onload = () => {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        const res = JSON.parse(xhr.responseText);
                        const data = res.data || {};
                        item.id = data.id || item.id;
                        item.url = data.url || '';
                        item.previewUrl = data.url || item.previewUrl;
                        item.filename = data.filename || item.filename;
                        item.uploaded_by_name = data.uploaded_by_name || '';
                        item.uploaded_at = data.uploaded_at || '';
                        item.status = 'Uploaded';
                        item.progress = 100;
                        item.error = null;
                        item.file = null;
                    } catch (err) {
                        item.status = 'Failed';
                        item.error = 'Invalid server response.';
                    }
                } else {
                    let msg = 'Upload failed (' + xhr.status + ').';
                    try {
                        const errRes = JSON.parse(xhr.responseText);
                        msg = errRes.message || msg;
                    } catch (_) {}
                    item.status = 'Failed';
                    item.error = msg;
                }
                this.processQueue();
            };

            xhr.onerror = () => {
                item.status = 'Failed';
                item.error = 'Network error while uploading image.';
                this.processQueue();
            };

            xhr.send(formData);
        },

        retryItem(uid) {
            const item = this.items.find(i => i.uid === uid);
            if (!item) return;
            item.status = 'Waiting';
            item.progress = 0;
            item.error = null;
            this.processQueue();
        },

        removeItem(uid) {
            const idx = this.items.findIndex(i => i.uid === uid);
            if (idx === -1) return;
            this.items.splice(idx, 1);
            if (this.lightboxIndex >= this.items.length) {
                this.lightboxIndex = Math.max(0, this.items.length - 1);
            }
        },

        serializedItems() {
            return JSON.stringify(
                this.items
                    .filter(i => i.status === 'Uploaded' && i.url)
                    .map(i => ({
                        id: i.id,
                        url: i.url,
                        caption: i.caption || '',
                        stage: i.stage || this.stage,
                        filename: i.filename || '',
                        uploaded_by_name: i.uploaded_by_name || '',
                        uploaded_at: i.uploaded_at || '',
                    }))
            );
        }
    }"
    class="evidence-photo-uploader"
    data-evidence-uploader="{{ $namePrefix }}"
>
    @if (! $readonly)
        {{-- Serialized JSON state of preserved + newly uploaded queue items --}}
        <input type="hidden" name="{{ $namePrefix }}_items_json" :value="serializedItems()">

        {{-- Hidden single file input for Replace action --}}
        <input
            type="file"
            x-ref="replaceInput"
            accept="image/jpeg,image/png,image/webp"
            class="hidden"
            @change="handleReplaceSelected($event)"
        >

        <div class="flex items-center justify-between mb-1.5">
            <label for="{{ $componentId }}_input" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">
                {{ $label }}
            </label>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="items.length + ' photo(s)'"></span>
                <template x-if="items.some(i => i.status === 'Uploading' || i.status === 'Waiting')">
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-50 px-2 py-0.5 font-semibold text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-600 animate-ping"></span>
                        Queue Processing...
                    </span>
                </template>
            </div>
        </div>

        {{-- Dropzone & Multi-file Picker --}}
        <div
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="handleDrop($event)"
            :class="isDragging ? 'border-primary bg-orange-50/40 dark:bg-orange-950/20' : 'border-slate-300 bg-slate-50/60 dark:border-slate-700 dark:bg-slate-800/40'"
            class="rounded-xl border-2 border-dashed p-3.5 transition-colors"
        >
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-orange-600 dark:bg-orange-950/60 dark:text-orange-400">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21 15 16 10 5 21"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                            Drag &amp; drop evidence photos here, or select files
                        </p>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ $hint }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <label
                        for="{{ $componentId }}_input"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-orange-600 px-3 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-orange-700 transition-colors"
                    >
                        <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        <span>Add Photos</span>
                    </label>
                    <input
                        id="{{ $componentId }}_input"
                        type="file"
                        name="{{ $namePrefix }}_photos[]"
                        multiple
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="handleFilesSelected($event)"
                    >
                    @if ($legacyInputName)
                        <input
                            type="file"
                            name="{{ $legacyInputName }}"
                            accept="image/jpeg,image/png,image/webp"
                            class="hidden"
                        >
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Upload Queue & Thumbnail Grid --}}
    <div x-show="items.length > 0" class="{{ $readonly ? '' : 'mt-3' }}">
        <div class="grid gap-3 {{ $compact ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-1 sm:grid-cols-2' }}">
            <template x-for="(item, idx) in items" :key="item.uid">
                <div class="group relative flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900">
                    {{-- Image Thumbnail with Lightbox Trigger --}}
                    <div class="relative {{ $compact ? 'h-24' : 'h-36' }} w-full overflow-hidden bg-slate-100 dark:bg-slate-800">
                        <img
                            :src="item.previewUrl || item.url"
                            :alt="item.caption || item.filename || 'Evidence photo'"
                            class="h-full w-full object-cover cursor-zoom-in transition duration-200 group-hover:scale-[1.02]"
                            @click="openLightbox(idx)"
                        >

                        {{-- Status Badge Overlay --}}
                        <div class="absolute top-2 left-2 flex flex-wrap items-center gap-1">
                            <span
                                x-show="item.status === 'Waiting'"
                                class="inline-flex items-center gap-1 rounded-full bg-slate-900/80 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-slate-100 backdrop-blur-xs"
                            >
                                Waiting
                            </span>
                            <span
                                x-show="item.status === 'Uploading'"
                                class="inline-flex items-center gap-1 rounded-full bg-blue-600/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white backdrop-blur-xs"
                            >
                                Uploading <span x-text="item.progress + '%'"></span>
                            </span>
                            <span
                                x-show="item.status === 'Uploaded'"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-600/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white backdrop-blur-xs"
                            >
                                Uploaded
                            </span>
                            <span
                                x-show="item.status === 'Failed'"
                                class="inline-flex items-center gap-1 rounded-full bg-red-600/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white backdrop-blur-xs"
                            >
                                Failed
                            </span>
                        </div>

                        {{-- Full-size Lightbox Zoom Button --}}
                        <button
                            type="button"
                            @click="openLightbox(idx)"
                            title="Preview Full-Size in Lightbox"
                            class="absolute top-2 right-2 inline-flex h-7 w-7 items-center justify-center rounded-lg bg-slate-900/75 text-white opacity-90 hover:bg-slate-900 transition"
                        >
                            <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="15 3 21 3 21 9"/>
                                <polyline points="9 21 3 21 3 15"/>
                                <line x1="21" y1="3" x2="14" y2="10"/>
                                <line x1="3" y1="21" x2="10" y2="14"/>
                            </svg>
                        </button>

                        {{-- Progress Bar Overlay when Waiting/Uploading --}}
                        <div
                            x-show="item.status === 'Uploading' || item.status === 'Waiting'"
                            class="absolute inset-x-0 bottom-0 h-1.5 bg-slate-900/40"
                        >
                            <div
                                class="h-full bg-blue-500 transition-all duration-200"
                                :style="'width: ' + (item.progress || 10) + '%'"
                            ></div>
                        </div>
                    </div>

                    {{-- Card Body: Caption, Error/Retry, Replace, Remove --}}
                    <div class="flex flex-1 flex-col justify-between p-2.5 text-xs space-y-2">
                        @if ($readonly)
                            <div>
                                <p
                                    class="font-medium text-slate-800 dark:text-slate-200 line-clamp-2 text-[11px]"
                                    x-text="item.caption || item.filename || 'Evidence Snapshot'"
                                ></p>
                                <div class="mt-1 flex items-center justify-between text-[10px] text-slate-400">
                                    <span x-show="item.uploaded_by_name" x-text="'By ' + item.uploaded_by_name"></span>
                                    <span x-show="item.uploaded_at" x-text="item.uploaded_at" class="font-mono"></span>
                                </div>
                            </div>
                        @else
                            <div class="space-y-1.5">
                                <input
                                    type="text"
                                    x-model="item.caption"
                                    :name="'{{ $namePrefix }}_captions[' + idx + ']'"
                                    placeholder="Add caption for this photo..."
                                    class="w-full rounded-md border border-slate-200 bg-slate-50/70 px-2.5 py-1 text-[11px] text-slate-800 focus:border-primary focus:bg-white focus:outline-hidden dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                >

                                <template x-if="item.status === 'Failed' && item.error">
                                    <div class="rounded-md bg-red-50 border border-red-200 px-2 py-1 text-[10px] text-red-700 dark:bg-red-950/40 dark:border-red-800 dark:text-red-300" x-text="item.error"></div>
                                </template>
                            </div>

                            <div class="flex items-center justify-between gap-1.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                                <span class="truncate text-[10px] text-slate-400 font-mono max-w-[130px]" x-text="item.filename || 'Snapshot'"></span>

                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        x-show="item.status === 'Failed'"
                                        @click="retryItem(item.uid)"
                                        class="inline-flex items-center gap-1 rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800 hover:bg-amber-200 dark:bg-amber-950/60 dark:text-amber-300"
                                    >
                                        Retry
                                    </button>

                                    <button
                                        type="button"
                                        @click="triggerReplace(item.uid)"
                                        class="inline-flex items-center gap-1 rounded border border-slate-200 bg-white px-2 py-0.5 text-[10px] font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                                    >
                                        Replace
                                    </button>

                                    <button
                                        type="button"
                                        @click="removeItem(item.uid)"
                                        class="inline-flex items-center gap-1 rounded border border-red-200 bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700 hover:bg-red-100 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Full-Size Lightbox Preview Modal --}}
    <div
        x-show="lightboxOpen && activeLightboxItem"
        x-cloak
        @keydown.escape.window="lightboxOpen = false"
        @keydown.arrow-right.window="if (lightboxOpen) nextLightbox()"
        @keydown.arrow-left.window="if (lightboxOpen) prevLightbox()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/85 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-label="Evidence Photo Lightbox Preview"
    >
        <div
            @click.outside="lightboxOpen = false"
            class="relative flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-slate-800 bg-slate-900 text-white shadow-2xl"
        >
            {{-- Lightbox Top Bar --}}
            <div class="flex items-center justify-between border-b border-slate-800 px-4 py-3 text-xs">
                <div class="flex items-center gap-2">
                    <span class="rounded-full bg-orange-600/20 border border-orange-500/40 px-2.5 py-0.5 text-[10px] font-bold uppercase text-orange-300" x-text="(activeLightboxItem?.stage || 'Evidence').replace('_', ' ')"></span>
                    <span class="font-semibold text-slate-200 truncate max-w-md" x-text="activeLightboxItem?.caption || activeLightboxItem?.filename || 'Evidence Photo'"></span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-[11px] text-slate-400 font-mono" x-text="(lightboxIndex + 1) + ' / ' + items.length"></span>
                    <a
                        :href="activeLightboxItem?.url || activeLightboxItem?.previewUrl"
                        target="_blank"
                        class="rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:bg-slate-700"
                    >
                        Open Original
                    </a>
                    <button
                        type="button"
                        @click="lightboxOpen = false"
                        class="rounded-lg bg-slate-800 p-1.5 text-slate-300 hover:bg-slate-700 hover:text-white"
                        aria-label="Close Lightbox"
                    >
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- Lightbox Main Image Canvas --}}
            <div class="relative flex min-h-[320px] max-h-[72vh] items-center justify-center bg-slate-950 p-4">
                <button
                    type="button"
                    x-show="items.length > 1"
                    @click="prevLightbox()"
                    class="absolute left-3 inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800 border border-slate-700"
                    aria-label="Previous photo"
                >
                    &#8592;
                </button>

                <img
                    :src="activeLightboxItem?.url || activeLightboxItem?.previewUrl"
                    :alt="activeLightboxItem?.caption || 'Evidence Full Preview'"
                    class="max-h-[68vh] max-w-full rounded-lg object-contain shadow-lg"
                >

                <button
                    type="button"
                    x-show="items.length > 1"
                    @click="nextLightbox()"
                    class="absolute right-3 inline-flex h-9 w-9 items-center justify-center rounded-full bg-slate-900/80 text-white hover:bg-slate-800 border border-slate-700"
                    aria-label="Next photo"
                >
                    &#8594;
                </button>
            </div>

            {{-- Lightbox Footer Caption & Attribution --}}
            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-800 bg-slate-900 px-4 py-2.5 text-xs text-slate-300">
                <div class="font-medium" x-text="activeLightboxItem?.caption || 'No caption provided.'"></div>
                <div class="flex items-center gap-3 text-[11px] text-slate-400">
                    <span x-show="activeLightboxItem?.uploaded_by_name" x-text="'Uploaded by: ' + activeLightboxItem?.uploaded_by_name"></span>
                    <span x-show="activeLightboxItem?.uploaded_at" class="font-mono" x-text="activeLightboxItem?.uploaded_at"></span>
                </div>
            </div>
        </div>
    </div>
</div>

