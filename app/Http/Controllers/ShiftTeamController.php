<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShiftOfficerRequest;
use App\Models\ShiftOfficer;
use App\Models\ShiftTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftTeamController extends Controller
{
    public function index(): View
    {
        return view('shift-teams.index', [
            'teams' => ShiftTeam::with(['officers' => fn ($query) => $query->latest('name')])->orderBy('code')->get(),
            'officers' => ShiftOfficer::with('team')->latest('name')->get(),
        ]);
    }

    public function storeOfficer(StoreShiftOfficerRequest $request): RedirectResponse
    {
        ShiftOfficer::create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('status', 'Petugas berhasil ditambahkan.');
    }

    public function updateOfficer(Request $request, ShiftOfficer $officer): RedirectResponse
    {
        $this->authorize('shifts.manage');

        $validated = $request->validate([
            'shift_team_id' => ['required', 'exists:shift_teams,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:shift_officers,employee_code,'.$officer->id],
            'name' => ['required', 'string', 'max:150'],
            'is_active' => ['required', 'boolean'],
        ]);

        $officer->update($validated);

        return back()->with('status', 'Data petugas berhasil diperbarui.');
    }

    public function toggleOfficer(ShiftOfficer $officer): RedirectResponse
    {
        $this->authorize('shifts.manage');
        $officer->update(['is_active' => ! $officer->is_active]);

        return back()->with('status', 'Status petugas berhasil diperbarui.');
    }
}
