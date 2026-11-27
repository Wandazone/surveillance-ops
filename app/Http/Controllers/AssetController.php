<?php

namespace App\Http\Controllers;

use App\Enums\AssetStatus;
use App\Enums\EquipmentType;
use App\Models\Asset;
use App\Models\Location;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(
        protected AssetService $assetService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['status', 'equipment_type', 'location_id', 'search']);
        $assets = $this->assetService->getPaginated($filters, 15);
        $locations = Location::orderBy('name')->get();

        return view('assets.index', compact('assets', 'locations', 'filters'));
    }

    public function create(): View
    {
        $locations = Location::orderBy('name')->get();
        $equipmentTypes = EquipmentType::cases();

        return view('assets.create', compact('locations', 'equipmentTypes'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_tag' => ['required', 'string', 'max:50', 'unique:assets,asset_tag'],
            'name' => ['required', 'string', 'max:150'],
            'equipment_type' => ['required', Rule::enum(EquipmentType::class)],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100', 'unique:assets,serial_number'],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'location_id' => ['nullable', 'exists:locations,id'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $asset = $this->assetService->createAsset($validated, $request->user());

        return redirect()->route('assets.show', $asset)
            ->with('success', "Asset {$asset->asset_tag} successfully created.");
    }

    public function show(Asset $asset): View
    {
        $history = $this->assetService->getMaintenanceHistory($asset);

        return view('assets.show', compact('asset', 'history'));
    }

    public function edit(Asset $asset): View
    {
        $locations = Location::orderBy('name')->get();
        $equipmentTypes = EquipmentType::cases();

        return view('assets.edit', compact('asset', 'locations', 'equipmentTypes'));
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'equipment_type' => ['required', Rule::enum(EquipmentType::class)],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100', Rule::unique('assets', 'serial_number')->ignore($asset->id)],
            'ip_address' => ['nullable', 'string', 'max:45'],
            'mac_address' => ['nullable', 'string', 'max:50'],
            'installation_date' => ['nullable', 'date'],
            'warranty_expiry' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $asset->update($validated);

        return redirect()->route('assets.show', $asset)
            ->with('success', "Asset {$asset->asset_tag} details updated.");
    }

    public function updateStatus(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::enum(AssetStatus::class)],
            'notes' => ['nullable', 'string'],
        ]);

        $targetStatus = AssetStatus::from($validated['status']);
        $this->assetService->changeStatus($asset, $targetStatus, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('assets.show', $asset)
            ->with('success', "Asset status changed to {$targetStatus->value}.");
    }

    public function relocate(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'notes' => ['nullable', 'string'],
        ]);

        $targetLocation = Location::findOrFail($validated['location_id']);
        $this->assetService->relocate($asset, $targetLocation, $request->user(), $validated['notes'] ?? null);

        return redirect()->route('assets.show', $asset)
            ->with('success', "Asset relocated to {$targetLocation->name}.");
    }
}
