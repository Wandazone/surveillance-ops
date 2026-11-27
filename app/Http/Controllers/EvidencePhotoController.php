<?php

namespace App\Http\Controllers;

use App\Services\EvidencePhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EvidencePhotoController extends Controller
{
    public function __construct(
        protected EvidencePhotoService $evidencePhotoService
    ) {}

    /**
     * Handle asynchronous Upload Queue requests for a single evidence image (JPG, PNG, WEBP up to 5MB).
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'module' => ['nullable', 'string', 'in:incidents,tickets,footage,room_access,general'],
            'stage' => ['nullable', 'string', 'max:60'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $item = $this->evidencePhotoService->storeUploadedFile(
            $request->file('photo'),
            $request->user(),
            $validated['module'] ?? 'general',
            $validated['stage'] ?? 'general',
            $validated['caption'] ?? null
        );

        return response()->json([
            'message' => 'Evidence photo uploaded successfully.',
            'data' => $item,
        ], 201);
    }
}
