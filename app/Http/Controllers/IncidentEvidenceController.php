<?php

namespace App\Http\Controllers;

use App\Http\Requests\LinkLocalEvidenceRequest;
use App\Http\Requests\StoreEvidenceSnapshotRequest;
use App\Http\Requests\StoreEvidenceTagRequest;
use App\Http\Requests\UpdateEvidenceDirectoryRequest;
use App\Models\Incident;
use App\Models\IncidentEvidence;
use App\Models\IncidentEvidenceTag;
use App\Services\IncidentEvidenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IncidentEvidenceController extends Controller
{
    public function __construct(
        protected IncidentEvidenceService $evidenceService
    ) {}

    public function browse(Request $request, Incident $incident): JsonResponse
    {
        $this->authorize('manageEvidence', $incident);

        $dir = (string) $request->query('dir', '');
        $listing = $this->evidenceService->browseDirectory($incident, $dir);

        return response()->json([
            'status' => 'ok',
            'data' => $listing,
        ]);
    }

    public function updateDirectory(UpdateEvidenceDirectoryRequest $request, Incident $incident): JsonResponse
    {
        $rootPath = $this->evidenceService->updateRootDirectory(
            $incident,
            $request->validated('root_path'),
            $request->user()
        );

        $listing = $this->evidenceService->browseDirectory($incident, '');

        return response()->json([
            'status' => 'ok',
            'message' => "Direktori lokal/NAS aktif diubah ke: {$rootPath}",
            'data' => [
                'root_path' => $rootPath,
                'has_custom_root' => $this->evidenceService->hasCustomRootDirectory(),
                'listing' => $listing,
            ],
        ]);
    }

    public function linkLocal(LinkLocalEvidenceRequest $request, Incident $incident): JsonResponse
    {
        $created = $this->evidenceService->linkLocalFiles(
            $incident,
            $request->validated('paths'),
            $request->user()
        );

        $serialized = array_map(
            fn (IncidentEvidence $ev): array => $this->serializeEvidence($incident, $ev),
            $created
        );

        $count = count($serialized);
        $message = $count > 0
            ? "{$count} file lokal/NAS berhasil ditautkan tanpa upload."
            : 'Semua file yang dipilih sudah tertaut pada insiden ini.';

        return response()->json([
            'status' => 'ok',
            'message' => $message,
            'data' => $serialized,
        ], $count > 0 ? 201 : 200);
    }

    public function stream(Request $request, Incident $incident, IncidentEvidence $evidence): Response
    {
        $this->authorize('view', $incident);

        return $this->evidenceService->streamMediaResponse(
            $evidence,
            $request,
            false,
            $request->boolean('download')
        );
    }

    public function showSnapshot(Request $request, Incident $incident, IncidentEvidence $evidence): Response
    {
        $this->authorize('view', $incident);

        return $this->evidenceService->streamMediaResponse($evidence, $request, true, false);
    }

    public function storeSnapshot(
        StoreEvidenceSnapshotRequest $request,
        Incident $incident,
        IncidentEvidence $evidence
    ): JsonResponse {
        $updated = $this->evidenceService->saveSnapshot(
            $evidence,
            $request->validated('snapshot'),
            $request->user()
        );

        return response()->json([
            'status' => 'ok',
            'message' => 'Snapshot frame video tersimpan untuk laporan PDF kronologi.',
            'data' => $this->serializeEvidence($incident, $updated),
        ]);
    }

    public function storeTag(
        StoreEvidenceTagRequest $request,
        Incident $incident,
        IncidentEvidence $evidence
    ): JsonResponse {
        $tag = $this->evidenceService->addTag($evidence, $request->validated(), $request->user());

        return response()->json([
            'status' => 'ok',
            'message' => "Tag detik {$tag->formattedTimestamp()} tersimpan.",
            'data' => $this->serializeTag($incident, $evidence, $tag),
        ], 201);
    }

    public function destroyTag(
        Request $request,
        Incident $incident,
        IncidentEvidence $evidence,
        IncidentEvidenceTag $tag
    ): JsonResponse {
        $this->authorize('manageEvidence', $incident);

        $this->evidenceService->deleteTag($evidence, $tag, $request->user());

        return response()->json([
            'status' => 'ok',
            'message' => 'Tag detik video berhasil dihapus.',
        ]);
    }

    public function destroy(Request $request, Incident $incident, IncidentEvidence $evidence): RedirectResponse|JsonResponse
    {
        $this->authorize('manageEvidence', $incident);

        $this->evidenceService->deleteEvidence($evidence, $request->user());

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => "Tautan '{$evidence->original_filename}' dihapus dari Evidence Library.",
            ]);
        }

        return redirect()
            ->route('incidents.show', ['incident' => $incident, 'panel' => 'evidence'])
            ->with('status', "Tautan '{$evidence->original_filename}' dihapus dari Evidence Library.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeEvidence(Incident $incident, IncidentEvidence $evidence): array
    {
        return [
            'id' => $evidence->id,
            'original_filename' => $evidence->original_filename,
            'stored_filename' => $evidence->stored_filename,
            'storage_path' => $evidence->storage_path,
            'media_type' => $evidence->media_type->value,
            'media_label' => $evidence->media_type->label(),
            'mime_type' => $evidence->mime_type,
            'file_size' => $evidence->file_size,
            'human_size' => $evidence->humanFileSize(),
            'file_hash' => $evidence->file_hash,
            'short_hash' => $evidence->file_hash ? substr($evidence->file_hash, 0, 12) : null,
            'has_snapshot' => ! empty($evidence->snapshot_path),
            'captured_at' => $evidence->captured_at?->format('Y-m-d\TH:i'),
            'uploaded_by_name' => $evidence->uploader?->name ?? 'System',
            'created_at_label' => $evidence->created_at?->format('d M Y H:i'),
            'in_chronology_count' => $evidence->chronologies->count(),
            'stream_url' => route('incidents.evidences.stream', [$incident, $evidence]),
            'download_url' => route('incidents.evidences.stream', [$incident, $evidence, 'download' => 1]),
            'snapshot_url' => $evidence->snapshot_path
                ? route('incidents.evidences.snapshot.show', [$incident, $evidence]).'?v='.$evidence->updated_at?->timestamp
                : null,
            'snapshot_store_url' => route('incidents.evidences.snapshot.store', [$incident, $evidence]),
            'tag_store_url' => route('incidents.evidences.tags.store', [$incident, $evidence]),
            'delete_url' => route('incidents.evidences.destroy', [$incident, $evidence]),
            'tags' => $evidence->tags->map(
                fn (IncidentEvidenceTag $tag): array => $this->serializeTag($incident, $evidence, $tag)
            )->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function serializeTag(Incident $incident, IncidentEvidence $evidence, IncidentEvidenceTag $tag): array
    {
        return [
            'id' => $tag->id,
            'timestamp_seconds' => (float) $tag->timestamp_seconds,
            'formatted_timestamp' => $tag->formattedTimestamp(),
            'label' => $tag->label,
            'color' => $tag->color,
            'creator_name' => $tag->creator?->name ?? 'System',
            'delete_url' => route('incidents.evidences.tags.destroy', [$incident, $evidence, $tag]),
        ];
    }
}
