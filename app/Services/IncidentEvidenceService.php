<?php

namespace App\Services;

use App\Enums\EvidenceMediaType;
use App\Exceptions\BusinessRuleViolation;
use App\Models\AppSetting;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IncidentEvidence;
use App\Models\IncidentEvidenceTag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IncidentEvidenceService
{
    public const NAS_DISK = 'incident_nas';

    public const SNAPSHOT_DISK = 'local';

    public const ROOT_SETTING_KEY = 'incident_nas_root';

    private const MAX_SNAPSHOT_BYTES = 5_242_880; // 5 MB

    // shortcut: skip sync sha256 above 50 MB so multi-GB local videos link instantly; add async/on-demand hash job if forensic checksums are needed for large videos
    private const SYNC_HASH_MAX_BYTES = 52_428_800; // 50 MB

    /**
     * Browse subdirectories and supported media files inside the configured local/NAS root.
     *
     * @return array{
     *     root_label: string,
     *     current_dir: string,
     *     breadcrumbs: list<array{label: string, path: string}>,
     *     folders: list<array{name: string, relative_path: string}>,
     *     files: list<array{
     *         name: string,
     *         relative_path: string,
     *         media_type: string,
     *         media_label: string,
     *         file_size: int,
     *         human_size: string,
     *         modified_at: string,
     *         already_linked: bool,
     *     }>,
     * }
     */
    public function browseDirectory(Incident $incident, string $subDir = ''): array
    {
        $rootReal = $this->ensureAndResolveRootPath();
        $normalizedDir = $this->normalizeRelativePath($subDir);
        $targetAbsolute = $normalizedDir === ''
            ? $rootReal
            : $this->resolvePathInsideRoot($rootReal, $normalizedDir, true);

        $linkedPaths = IncidentEvidence::where('incident_id', $incident->id)
            ->pluck('storage_path')
            ->map(fn (string $p): string => strtolower($this->normalizeRelativePath($p)))
            ->all();

        $folders = [];
        $files = [];
        $allowedExt = EvidenceMediaType::allowedExtensions();
        $entries = @scandir($targetAbsolute) ?: [];

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || str_starts_with($entry, '.') || $entry === '_snapshots') {
                continue;
            }

            $entryAbs = $targetAbsolute.DIRECTORY_SEPARATOR.$entry;
            $entryReal = realpath($entryAbs);
            if ($entryReal === false || ! $this->isPathWithinRoot($rootReal, $entryReal)) {
                continue;
            }

            $relPath = $normalizedDir === '' ? $entry : "{$normalizedDir}/{$entry}";

            if (is_dir($entryReal)) {
                $folders[] = [
                    'name' => $entry,
                    'relative_path' => $relPath,
                ];

                continue;
            }

            if (! is_file($entryReal)) {
                continue;
            }

            $ext = strtolower(pathinfo($entry, PATHINFO_EXTENSION));
            if (! in_array($ext, $allowedExt, true)) {
                continue;
            }

            $size = (int) (@filesize($entryReal) ?: 0);
            $mtime = @filemtime($entryReal);
            $mediaType = in_array($ext, EvidenceMediaType::imageExtensions(), true)
                ? EvidenceMediaType::IMAGE
                : EvidenceMediaType::VIDEO;

            $files[] = [
                'name' => $entry,
                'relative_path' => $relPath,
                'media_type' => $mediaType->value,
                'media_label' => $mediaType->label(),
                'file_size' => $size,
                'human_size' => $this->formatBytes($size),
                'modified_at' => $mtime ? Carbon::createFromTimestamp($mtime)->format('d M Y H:i') : '-',
                'already_linked' => in_array(strtolower($relPath), $linkedPaths, true),
            ];
        }

        usort($folders, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
        usort($files, fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return [
            'root_label' => $this->configuredRootLabel(),
            'current_dir' => $normalizedDir,
            'breadcrumbs' => $this->buildBreadcrumbs($normalizedDir),
            'folders' => $folders,
            'files' => $files,
        ];
    }

    /**
     * Update or reset the active local/NAS root directory used by the Evidence Folder Browser.
     */
    public function updateRootDirectory(Incident $incident, ?string $rawPath, User $actor): string
    {
        $previousRoot = $this->configuredRootLabel();
        $trimmed = trim((string) ($rawPath ?? ''), " \t\n\r\0\x0B\"'");

        if ($trimmed === '') {
            DB::transaction(function () use ($incident, $previousRoot, $actor): void {
                AppSetting::setValue(self::ROOT_SETTING_KEY, null, $actor->id);

                IncidentEvent::create([
                    'incident_id' => $incident->id,
                    'actor_id' => $actor->id,
                    'event_type' => 'evidence_root_changed',
                    'from_status' => $incident->status->value,
                    'to_status' => $incident->status->value,
                    'notes' => "Reset local/NAS evidence directory to default by {$actor->name}.",
                    'metadata' => [
                        'previous_root' => $previousRoot,
                        'new_root' => $this->defaultDiskRootPath(),
                    ],
                ]);
            });

            return $this->configuredRootLabel();
        }

        if (str_contains($trimmed, "\0") || str_contains($trimmed, '..')) {
            throw new BusinessRuleViolation('Path direktori tidak valid.');
        }

        $real = realpath($trimmed);
        if ($real === false || ! is_dir($real) || ! is_readable($real)) {
            throw new BusinessRuleViolation('Direktori tidak ditemukan atau tidak dapat dibaca oleh server.');
        }

        $real = rtrim($real, DIRECTORY_SEPARATOR);
        $this->assertSafeMediaRoot($real);

        DB::transaction(function () use ($incident, $previousRoot, $real, $actor): void {
            AppSetting::setValue(self::ROOT_SETTING_KEY, $real, $actor->id);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'evidence_root_changed',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Changed local/NAS evidence directory to '{$real}' by {$actor->name}.",
                'metadata' => [
                    'previous_root' => $previousRoot,
                    'new_root' => $real,
                ],
            ]);
        });

        return $real;
    }

    /**
     * Link existing local/NAS media files directly to an incident without uploading or copying bytes.
     *
     * @param  list<string>  $relativePaths
     * @return list<IncidentEvidence>
     */
    public function linkLocalFiles(Incident $incident, array $relativePaths, User $actor): array
    {
        $rootReal = $this->ensureAndResolveRootPath();
        $customRoot = AppSetting::getValue(self::ROOT_SETTING_KEY) ? $rootReal : null;
        $prepared = [];

        foreach ($relativePaths as $rawPath) {
            $normalized = $this->normalizeRelativePath($rawPath);
            if ($normalized === '') {
                throw new BusinessRuleViolation('File path cannot be empty.');
            }

            $absolutePath = $this->resolvePathInsideRoot($rootReal, $normalized, false);
            $filename = basename($absolutePath);
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            if (! in_array($extension, EvidenceMediaType::allowedExtensions(), true)) {
                throw new BusinessRuleViolation("Unsupported file type for '{$filename}'.");
            }

            $fileSize = (int) (@filesize($absolutePath) ?: 0);
            if ($fileSize <= 0) {
                throw new BusinessRuleViolation("File '{$filename}' is empty and cannot be linked.");
            }

            $detectedMime = $this->detectMimeType($absolutePath, $extension);
            $mediaType = EvidenceMediaType::fromMimeAndExtension($detectedMime, $extension);
            if (! $mediaType) {
                throw new BusinessRuleViolation("File '{$filename}' ({$detectedMime}) is not a valid photo or video.");
            }

            $fileHash = $fileSize <= self::SYNC_HASH_MAX_BYTES
                ? (hash_file('sha256', $absolutePath) ?: null)
                : null;

            $mtime = @filemtime($absolutePath);
            $prepared[$normalized] = [
                'original_filename' => $filename,
                'stored_filename' => $filename,
                'storage_path' => $normalized,
                'root_path' => $customRoot,
                'media_type' => $mediaType,
                'mime_type' => $detectedMime,
                'file_size' => $fileSize,
                'file_hash' => $fileHash,
                'captured_at' => $mtime ? Carbon::createFromTimestamp($mtime) : null,
            ];
        }

        return DB::transaction(function () use ($incident, $prepared, $actor): array {
            $existingPaths = IncidentEvidence::where('incident_id', $incident->id)
                ->pluck('storage_path')
                ->map(fn (string $p): string => strtolower($this->normalizeRelativePath($p)))
                ->all();

            $created = [];
            foreach ($prepared as $item) {
                if (in_array(strtolower($item['storage_path']), $existingPaths, true)) {
                    continue;
                }

                $evidence = IncidentEvidence::create([
                    'incident_id' => $incident->id,
                    'original_filename' => $item['original_filename'],
                    'stored_filename' => $item['stored_filename'],
                    'storage_path' => $item['storage_path'],
                    'root_path' => $item['root_path'],
                    'media_type' => $item['media_type'],
                    'mime_type' => $item['mime_type'],
                    'file_size' => $item['file_size'],
                    'file_hash' => $item['file_hash'],
                    'captured_at' => $item['captured_at'],
                    'uploaded_by' => $actor->id,
                ]);

                IncidentEvent::create([
                    'incident_id' => $incident->id,
                    'actor_id' => $actor->id,
                    'event_type' => 'evidence_linked',
                    'from_status' => $incident->status->value,
                    'to_status' => $incident->status->value,
                    'notes' => "Linked local {$item['media_type']->label()} '{$item['original_filename']}' ({$evidence->humanFileSize()}) by {$actor->name}.",
                    'metadata' => [
                        'evidence_id' => $evidence->id,
                        'original_filename' => $item['original_filename'],
                        'storage_path' => $item['storage_path'],
                        'media_type' => $item['media_type']->value,
                        'file_size' => $item['file_size'],
                        'file_hash' => $item['file_hash'],
                    ],
                ]);

                $existingPaths[] = strtolower($item['storage_path']);
                $created[] = $evidence->load(['uploader', 'chronologies']);
            }

            return $created;
        });
    }

    /**
     * Save a browser-captured HTML5 canvas snapshot (base64 JPEG/PNG) to private app storage,
     * keeping the local/NAS video archive read-only.
     */
    public function saveSnapshot(IncidentEvidence $evidence, string $dataUrl, User $actor): IncidentEvidence
    {
        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/s', trim($dataUrl), $matches)) {
            throw new BusinessRuleViolation('Invalid snapshot payload format. Expected a base64 JPEG or PNG image.');
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) === 0) {
            throw new BusinessRuleViolation('Snapshot image payload could not be decoded.');
        }

        if (strlen($binary) > self::MAX_SNAPSHOT_BYTES) {
            throw new BusinessRuleViolation('Snapshot image exceeds the 5 MB limit.');
        }

        if (@getimagesizefromstring($binary) === false) {
            throw new BusinessRuleViolation('Snapshot payload is not a valid image.');
        }

        $jpegBinary = $this->normalizeToJpeg($binary);
        $baseName = Str::slug(pathinfo($evidence->stored_filename, PATHINFO_FILENAME)) ?: 'evidence';
        $snapshotPath = "incident-snapshots/{$evidence->incident_id}/{$baseName}_snap_{$evidence->id}.jpg";

        // Write snapshot bytes before opening DB transaction to avoid holding locks during I/O
        Storage::disk(self::SNAPSHOT_DISK)->put($snapshotPath, $jpegBinary);

        return DB::transaction(function () use ($evidence, $snapshotPath, $actor): IncidentEvidence {
            $locked = IncidentEvidence::where('id', $evidence->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;

            $locked->snapshot_path = $snapshotPath;
            $locked->save();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'evidence_snapshot_saved',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Saved video frame snapshot for '{$locked->original_filename}' by {$actor->name}.",
                'metadata' => [
                    'evidence_id' => $locked->id,
                    'original_filename' => $locked->original_filename,
                    'snapshot_path' => $snapshotPath,
                ],
            ]);

            return $locked->fresh(['uploader', 'chronologies', 'tags.creator']);
        });
    }

    /**
     * Add a forensic timeline bookmark/tag to an evidence media file.
     *
     * @param  array{timestamp_seconds: float|int|string, label: string, color?: string|null}  $data
     */
    public function addTag(IncidentEvidence $evidence, array $data, User $actor): IncidentEvidenceTag
    {
        return DB::transaction(function () use ($evidence, $data, $actor): IncidentEvidenceTag {
            $locked = IncidentEvidence::where('id', $evidence->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;

            $timestampSeconds = round(max(0.0, (float) $data['timestamp_seconds']), 3);
            $label = trim((string) $data['label']);
            $color = in_array($data['color'] ?? '', IncidentEvidenceTag::ALLOWED_COLORS, true)
                ? (string) $data['color']
                : 'cobalt';

            $tag = IncidentEvidenceTag::create([
                'incident_evidence_id' => $locked->id,
                'timestamp_seconds' => $timestampSeconds,
                'label' => $label,
                'color' => $color,
                'created_by' => $actor->id,
            ]);

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'evidence_tag_added',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Added video tag at {$tag->formattedTimestamp()} on '{$locked->original_filename}': {$label} by {$actor->name}.",
                'metadata' => [
                    'evidence_id' => $locked->id,
                    'tag_id' => $tag->id,
                    'timestamp_seconds' => $timestampSeconds,
                    'label' => $label,
                    'color' => $color,
                ],
            ]);

            return $tag->load('creator');
        });
    }

    /**
     * Delete a forensic timeline bookmark/tag from an evidence media file.
     */
    public function deleteTag(IncidentEvidence $evidence, IncidentEvidenceTag $tag, User $actor): void
    {
        DB::transaction(function () use ($evidence, $tag, $actor): void {
            $locked = IncidentEvidenceTag::where('id', $tag->id)
                ->where('incident_evidence_id', $evidence->id)
                ->lockForUpdate()
                ->firstOrFail();

            $incident = $evidence->incident;
            $formatted = $locked->formattedTimestamp();
            $label = $locked->label;
            $tagId = $locked->id;
            $timestamp = $locked->timestamp_seconds;

            $locked->delete();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'evidence_tag_deleted',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Removed video tag at {$formatted} on '{$evidence->original_filename}' ({$label}) by {$actor->name}.",
                'metadata' => [
                    'evidence_id' => $evidence->id,
                    'tag_id' => $tagId,
                    'timestamp_seconds' => $timestamp,
                    'label' => $label,
                ],
            ]);
        });
    }

    /**
     * Soft-delete an evidence link while leaving the operator's original local/NAS file untouched.
     */
    public function deleteEvidence(IncidentEvidence $evidence, User $actor): void
    {
        DB::transaction(function () use ($evidence, $actor): void {
            $locked = IncidentEvidence::where('id', $evidence->id)->lockForUpdate()->firstOrFail();
            $incident = $locked->incident;

            $locked->delete();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'evidence_deleted',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Unlinked evidence '{$locked->original_filename}' from Evidence Library by {$actor->name}.",
                'metadata' => [
                    'evidence_id' => $locked->id,
                    'original_filename' => $locked->original_filename,
                    'storage_path' => $locked->storage_path,
                    'file_hash' => $locked->file_hash,
                ],
            ]);
        });
    }

    /**
     * Stream local/NAS media securely with full HTTP Range Request (206 Partial Content) support.
     */
    public function streamMediaResponse(
        IncidentEvidence $evidence,
        Request $request,
        bool $snapshot = false,
        bool $download = false
    ): Response {
        $resolved = $snapshot
            ? $this->resolveSnapshotFile($evidence->snapshot_path)
            : $this->resolveNasMediaFile($evidence->storage_path, $evidence->root_path);

        if ($resolved === null) {
            abort(404, 'Requested media file is not available.');
        }

        $absolutePath = $resolved;
        $fileSize = (int) filesize($absolutePath);
        $mimeType = $snapshot ? 'image/jpeg' : $evidence->mime_type;
        $filename = $snapshot ? basename($absolutePath) : $evidence->original_filename;
        $disposition = $download ? 'attachment' : 'inline';

        $baseHeaders = [
            'Content-Type' => $mimeType,
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
            'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
        ];

        $rangeHeader = $request->headers->get('Range');
        if ($rangeHeader && $fileSize > 0 && ! $download) {
            if (! preg_match('/^bytes=(\d*)-(\d*)$/', trim($rangeHeader), $matches)) {
                return response('', 416, array_merge($baseHeaders, [
                    'Content-Range' => "bytes */{$fileSize}",
                ]));
            }

            $startStr = $matches[1];
            $endStr = $matches[2];

            if ($startStr === '' && $endStr === '') {
                return response('', 416, array_merge($baseHeaders, [
                    'Content-Range' => "bytes */{$fileSize}",
                ]));
            }

            if ($startStr === '') {
                $suffixLength = (int) $endStr;
                if ($suffixLength <= 0) {
                    return response('', 416, array_merge($baseHeaders, [
                        'Content-Range' => "bytes */{$fileSize}",
                    ]));
                }
                $start = max(0, $fileSize - $suffixLength);
                $end = $fileSize - 1;
            } else {
                $start = (int) $startStr;
                $end = $endStr === '' ? $fileSize - 1 : min((int) $endStr, $fileSize - 1);
            }

            if ($start < 0 || $start >= $fileSize || $start > $end) {
                return response('', 416, array_merge($baseHeaders, [
                    'Content-Range' => "bytes */{$fileSize}",
                ]));
            }

            $length = ($end - $start) + 1;

            return new StreamedResponse(function () use ($absolutePath, $start, $length): void {
                $handle = fopen($absolutePath, 'rb');
                if ($handle === false) {
                    return;
                }
                try {
                    fseek($handle, $start);
                    $remaining = $length;
                    while ($remaining > 0 && ! feof($handle)) {
                        $chunk = fread($handle, min(65536, $remaining));
                        if ($chunk === false || $chunk === '') {
                            break;
                        }
                        echo $chunk;
                        $remaining -= strlen($chunk);
                        if (ob_get_level() > 0) {
                            @ob_flush();
                        }
                        flush();
                    }
                } finally {
                    fclose($handle);
                }
            }, 206, array_merge($baseHeaders, [
                'Content-Range' => "bytes {$start}-{$end}/{$fileSize}",
                'Content-Length' => (string) $length,
            ]));
        }

        return new StreamedResponse(function () use ($absolutePath): void {
            $handle = fopen($absolutePath, 'rb');
            if ($handle === false) {
                return;
            }
            try {
                while (! feof($handle)) {
                    $chunk = fread($handle, 65536);
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    echo $chunk;
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            } finally {
                fclose($handle);
            }
        }, 200, array_merge($baseHeaders, [
            'Content-Length' => (string) $fileSize,
        ]));
    }

    public function configuredRootLabel(): string
    {
        return AppSetting::getValue(self::ROOT_SETTING_KEY) ?: $this->defaultDiskRootPath();
    }

    public function hasCustomRootDirectory(): bool
    {
        return AppSetting::getValue(self::ROOT_SETTING_KEY) !== null;
    }

    protected function defaultDiskRootPath(): string
    {
        return (string) config('filesystems.disks.'.self::NAS_DISK.'.root', storage_path('app/incident-nas'));
    }

    /**
     * Read snapshot bytes (from private local storage, falling back to NAS disk for legacy paths).
     */
    public function readSnapshotBytes(?string $snapshotPath): ?string
    {
        $resolved = $this->resolveSnapshotFile($snapshotPath);
        if ($resolved === null) {
            return null;
        }

        $bytes = @file_get_contents($resolved);

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }

    /**
     * Read photo bytes safely from the NAS disk or the evidence's recorded root directory.
     */
    public function readNasMediaBytes(?string $storagePath, ?string $rootPath = null): ?string
    {
        $resolved = $this->resolveNasMediaFile($storagePath, $rootPath);
        if ($resolved === null) {
            return null;
        }

        $bytes = @file_get_contents($resolved);

        return is_string($bytes) && $bytes !== '' ? $bytes : null;
    }

    protected function resolveSnapshotFile(?string $snapshotPath): ?string
    {
        if (! $snapshotPath) {
            return null;
        }

        if (Storage::disk(self::SNAPSHOT_DISK)->exists($snapshotPath)) {
            return Storage::disk(self::SNAPSHOT_DISK)->path($snapshotPath);
        }

        if (Storage::disk(self::NAS_DISK)->exists($snapshotPath)) {
            return Storage::disk(self::NAS_DISK)->path($snapshotPath);
        }

        return null;
    }

    protected function resolveNasMediaFile(?string $storagePath, ?string $rootPath = null): ?string
    {
        if (! $storagePath) {
            return null;
        }

        try {
            if ($rootPath !== null && trim($rootPath) !== '') {
                $rootReal = realpath($rootPath);
                if ($rootReal === false || ! is_dir($rootReal)) {
                    return null;
                }
                $rootReal = rtrim($rootReal, DIRECTORY_SEPARATOR);
            } else {
                $rootReal = $this->ensureAndResolveRootPath();
            }

            $normalized = $this->normalizeRelativePath($storagePath);

            return $this->resolvePathInsideRoot($rootReal, $normalized, false);
        } catch (BusinessRuleViolation) {
            return null;
        }
    }

    protected function ensureAndResolveRootPath(): string
    {
        $custom = AppSetting::getValue(self::ROOT_SETTING_KEY);
        if ($custom !== null) {
            $real = realpath($custom);
            if ($real !== false && is_dir($real) && is_readable($real)) {
                return rtrim($real, DIRECTORY_SEPARATOR);
            }
            throw new BusinessRuleViolation("Direktori lokal/NAS '{$custom}' tidak dapat diakses.");
        }

        $disk = Storage::disk(self::NAS_DISK);
        $rootPath = $disk->path('');

        if (! is_dir($rootPath)) {
            $disk->makeDirectory('');
        }

        $real = realpath($rootPath);
        if ($real === false || ! is_dir($real)) {
            throw new BusinessRuleViolation('Configured local/NAS media folder is not accessible.');
        }

        return rtrim($real, DIRECTORY_SEPARATOR);
    }

    protected function assertSafeMediaRoot(string $realPath): void
    {
        // Reject filesystem / drive root (e.g. "/", "C:", "D:")
        if ($realPath === '' || $realPath === '/' || preg_match('/^[A-Za-z]:$/', $realPath)) {
            throw new BusinessRuleViolation('Pilih subfolder spesifik, bukan root drive sistem.');
        }

        // Reject Laravel project root or any parent containing .env
        $appRoot = realpath(base_path());
        if ($appRoot !== false) {
            $appRoot = rtrim($appRoot, DIRECTORY_SEPARATOR);
            if ($this->isPathWithinRoot($realPath, $appRoot)) {
                throw new BusinessRuleViolation('Direktori aplikasi tidak boleh dipilih sebagai folder media.');
            }
        }

        // Reject common OS system directories
        $cmp = strtolower(str_replace('\\', '/', $realPath));
        foreach (['c:/windows', '/etc', '/root', '/bin', '/sbin', '/usr', '/proc', '/sys'] as $blocked) {
            if ($cmp === $blocked || str_starts_with($cmp, $blocked.'/')) {
                throw new BusinessRuleViolation('Direktori sistem operasi tidak diizinkan sebagai folder media.');
            }
        }
    }

    protected function normalizeRelativePath(string $path): string
    {
        $clean = str_replace('\\', '/', trim($path));
        if (str_contains($clean, "\0") || preg_match('/^[A-Za-z]:/', $clean)) {
            throw new BusinessRuleViolation('Invalid path.');
        }

        $segments = array_values(array_filter(explode('/', $clean), fn (string $s): bool => $s !== '' && $s !== '.'));

        foreach ($segments as $seg) {
            if ($seg === '..') {
                throw new BusinessRuleViolation('Path traversal is not permitted.');
            }
        }

        return implode('/', $segments);
    }

    protected function resolvePathInsideRoot(string $rootReal, string $normalizedRelative, bool $expectDirectory): string
    {
        $candidate = $rootReal.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $normalizedRelative);
        $real = realpath($candidate);

        if ($real === false || ! $this->isPathWithinRoot($rootReal, $real)) {
            throw new BusinessRuleViolation('Requested path is outside the configured local/NAS root or does not exist.');
        }

        if ($expectDirectory && ! is_dir($real)) {
            throw new BusinessRuleViolation('Requested folder does not exist.');
        }

        if (! $expectDirectory && ! is_file($real)) {
            throw new BusinessRuleViolation('Requested file does not exist.');
        }

        return $real;
    }

    protected function isPathWithinRoot(string $rootReal, string $targetReal): bool
    {
        $rootCmp = DIRECTORY_SEPARATOR === '\\' ? strtolower($rootReal) : $rootReal;
        $targetCmp = DIRECTORY_SEPARATOR === '\\' ? strtolower($targetReal) : $targetReal;

        return $targetCmp === $rootCmp || str_starts_with($targetCmp, $rootCmp.DIRECTORY_SEPARATOR);
    }

    /**
     * @return list<array{label: string, path: string}>
     */
    protected function buildBreadcrumbs(string $normalizedDir): array
    {
        $crumbs = [['label' => 'Root', 'path' => '']];
        if ($normalizedDir === '') {
            return $crumbs;
        }

        $acc = [];
        foreach (explode('/', $normalizedDir) as $part) {
            $acc[] = $part;
            $crumbs[] = [
                'label' => $part,
                'path' => implode('/', $acc),
            ];
        }

        return $crumbs;
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1).' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 1).' MB';
        }

        return number_format($bytes / 1073741824, 2).' GB';
    }

    protected function detectMimeType(string $absolutePath, string $extension): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected = $finfo !== false ? (finfo_file($finfo, $absolutePath) ?: 'application/octet-stream') : 'application/octet-stream';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if ($detected === 'application/octet-stream' && in_array($extension, EvidenceMediaType::videoExtensions(), true)) {
            return match ($extension) {
                'mp4' => 'video/mp4',
                'mov' => 'video/quicktime',
                'webm' => 'video/webm',
                'mkv' => 'video/x-matroska',
                'avi' => 'video/x-msvideo',
                default => $detected,
            };
        }

        return $detected;
    }

    protected function normalizeToJpeg(string $binary): string
    {
        if (! function_exists('imagecreatefromstring')) {
            return $binary;
        }

        $image = @imagecreatefromstring($binary);
        if ($image === false) {
            throw new BusinessRuleViolation('Unable to process snapshot image.');
        }

        try {
            $width = imagesx($image);
            $height = imagesy($image);
            $maxWidth = 1280;

            if ($width > $maxWidth && $width > 0) {
                $targetHeight = max(1, (int) round($height * ($maxWidth / $width)));
                $resized = imagecreatetruecolor($maxWidth, $targetHeight);
                if ($resized !== false) {
                    imagecopyresampled($resized, $image, 0, 0, 0, 0, $maxWidth, $targetHeight, $width, $height);
                    imagedestroy($image);
                    $image = $resized;
                }
            }

            ob_start();
            imagejpeg($image, null, 82);
            $output = ob_get_clean();

            return is_string($output) && $output !== '' ? $output : $binary;
        } finally {
            imagedestroy($image);
        }
    }
}
