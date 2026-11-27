<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShiftScheduleRequest;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Services\ShiftScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftScheduleController extends Controller
{
    public function __construct(protected ShiftScheduleService $schedules) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['date', 'team_id', 'status', 'from', 'to']);

        return view('shift-schedules.index', [
            'schedules' => $this->schedules->getPaginated($filters),
            'filters' => $filters,
            'teams' => ShiftTeam::orderBy('code')->get(),
        ]);
    }

    public function store(StoreShiftScheduleRequest $request): RedirectResponse
    {
        $this->schedules->create($request->validated(), $request->user());

        return back()->with('status', 'Roster shift berhasil disimpan.');
    }

    public function update(Request $request, ShiftSchedule $schedule): RedirectResponse
    {
        $this->authorize('shifts.manage');

        $validated = $request->validate([
            'shift_officer_id' => ['required', 'exists:shift_officers,id'],
            'scheduled_take_time' => ['required', 'date'],
            'scheduled_end_time' => ['required', 'date', 'after:scheduled_take_time'],
        ]);

        $this->schedules->update($schedule, $validated, $request->user());

        return back()->with('status', 'Roster shift berikutnya berhasil diperbarui.');
    }
}
