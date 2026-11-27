<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class EvidencePhotoService
{
    /**
     * Store a single uploaded evidence photo and return normalized metadata.
     *
     * @return array{
     *     id: string,
     *     url: string,
     *     caption: string,
     *     stage: string,
     *     filename: string,
     *     mime_type: string|null,
     *     size_bytes: int|false,
     *     uploaded_by: int,
     *     uploaded_by_name: string,
     *     uploaded_at: string,
     * }
     */
    public function storeUploadedFile(
        UploadedFile $file,
        User $actor,
        string $module = 'general',
        string $stage = 'general',
        ?string $caption = null
    ): array {
        $folder = in_array($module, ['incidents', 'tickets', 'footage', 'room_access'], true) ? "evidence/{$module}" : 'evidence/photos';
        $path = $file->store($folder, 'public');

        return [
            'id' => (string) Str::uuid(),
            'url' => '/storage/'.$path,
            'caption' => trim((string) ($caption ?? '')),
            'stage' => $stage,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'size_bytes' => $file->getSize(),
            'uploaded_by' => $actor->id,
            'uploaded_by_name' => $actor->name,
            'uploaded_at' => Carbon::now()->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Resolve and merge evidence photos from a Request (supporting AJAX queue JSON, multiple file inputs, and legacy single file inputs).
     *
     * @param  array<int, array<string, mixed>>  $existing
     * @return array{
     *     all: array<int, array<string, mixed>>,
     *     added: array<int, array<string, mixed>>,
     * }
     */
    public function resolveFromRequest(
        Request $request,
        User $actor,
        string $prefix = 'evidence',
        string $module = 'general',
        string $stage = 'general',
        array $existing = [],
        bool $preserveExistingWhenNoJson = true,
        ?string $legacySingleFileKey = null
    ): array {
        $existingByUrl = [];
        foreach ($existing as $item) {
            if (! empty($item['url'])) {
                $existingByUrl[$item['url']] = $item;
            }
        }

        $jsonKey = "{$prefix}_items_json";
        $filesKey = "{$prefix}_photos";
        $captionsKey = "{$prefix}_captions";
        $singleFileKey = $legacySingleFileKey ?? "{$prefix}_photo";

        $baseList = [];
        $added = [];

        if ($request->filled($jsonKey)) {
            $decoded = json_decode((string) $request->input($jsonKey), true);
            if (is_array($decoded)) {
                foreach ($decoded as $raw) {
                    if (! is_array($raw) || empty($raw['url'])) {
                        continue;
                    }
                    $url = (string) $raw['url'];
                    $normalized = [
                        'id' => (string) ($raw['id'] ?? Str::uuid()),
                        'url' => $url,
                        'caption' => trim((string) ($raw['caption'] ?? '')),
                        'stage' => (string) ($raw['stage'] ?? $stage),
                        'filename' => (string) ($raw['filename'] ?? basename($url)),
                        'uploaded_by' => $raw['uploaded_by'] ?? $actor->id,
                        'uploaded_by_name' => (string) ($raw['uploaded_by_name'] ?? $actor->name),
                        'uploaded_at' => (string) ($raw['uploaded_at'] ?? Carbon::now()->format('Y-m-d H:i:s')),
                    ];
                    $baseList[] = $normalized;
                    if (! isset($existingByUrl[$url])) {
                        $added[] = $normalized;
                    }
                }
            }
        } elseif ($preserveExistingWhenNoJson) {
            $baseList = array_values($existing);
        }

        // Process direct multipart array uploads (e.g. evidence_photos[])
        $uploadedFiles = $request->file($filesKey);
        $captions = (array) $request->input($captionsKey, []);
        if (is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $idx => $file) {
                if ($file instanceof UploadedFile && $file->isValid()) {
                    $caption = isset($captions[$idx]) ? (string) $captions[$idx] : null;
                    $item = $this->storeUploadedFile($file, $actor, $module, $stage, $caption);
                    $baseList[] = $item;
                    $added[] = $item;
                }
            }
        } elseif ($uploadedFiles instanceof UploadedFile && $uploadedFiles->isValid()) {
            $item = $this->storeUploadedFile($uploadedFiles, $actor, $module, $stage, $captions[0] ?? null);
            $baseList[] = $item;
            $added[] = $item;
        }

        // Process legacy single file key (e.g. evidence_before_photo / evidence_after_photo)
        if ($singleFileKey && $request->hasFile($singleFileKey)) {
            $singleFile = $request->file($singleFileKey);
            if ($singleFile instanceof UploadedFile && $singleFile->isValid()) {
                $singleCaption = (string) $request->input("{$prefix}_caption", '');
                $item = $this->storeUploadedFile($singleFile, $actor, $module, $stage, $singleCaption);
                $baseList[] = $item;
                $added[] = $item;
            }
        }

        // Deduplicate by URL while preserving latest caption/metadata
        $deduped = [];
        foreach ($baseList as $item) {
            if (! empty($item['url'])) {
                $deduped[$item['url']] = $item;
            }
        }

        return [
            'all' => array_values($deduped),
            'added' => array_values($added),
        ];
    }

    /**
     * Merge newly resolved items into a parent record's existing evidence collection without losing prior photos.
     *
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, array<string, mixed>>  $newItems
     * @return array<int, array<string, mixed>>
     */
    public function appendPreservingExisting(array $existing, array $newItems): array
    {
        $byUrl = [];
        foreach ($existing as $item) {
            if (! empty($item['url'])) {
                $byUrl[$item['url']] = $item;
            }
        }
        foreach ($newItems as $item) {
            if (! empty($item['url'])) {
                $byUrl[$item['url']] = $item;
            }
        }

        return array_values($byUrl);
    }
}
