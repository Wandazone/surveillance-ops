<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelHandoverRequest;
use App\Http\Requests\CorrectHandoverRequest;
use App\Http\Requests\SubmitHandoverRequest;
use App\Http\Requests\UpdateIntegratedHandoverReadinessRequest;
use App\Models\IntegratedHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Services\IntegratedHandoverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IntegratedHandoverController extends Controller
{
    public function __construct(protected IntegratedHandoverService $handovers) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['date', 'from', 'to', 'team_id', 'officer_id', 'status', 'unacknowledged', 'anomaly']);

        return view('integrated-handovers.index', [
            'handovers' => $this->handovers->getPaginated($filters),
            'filters' => $filters,
            'teams' => ShiftTeam::orderBy('code')->get(),
            'officers' => ShiftOfficer::with('team')->orderBy('name')->get(),
            'activeDuty' => $this->handovers->activeDuty(),
            'outstanding' => $this->handovers->outstanding(),
            'identity' => $this->handovers->resolveIdentity($request->user()),
        ]);
    }

    /**
     * The single HandOver Shift form.
     */
    public function create(Request $request): View
    {
        $schedule = $request->filled('schedule')
            ? ShiftSchedule::find($request->integer('schedule'))
            : null;

        return view('integrated-handovers.create', $this->handovers->formContext($request->user(), $schedule));
    }

    public function store(SubmitHandoverRequest $request): RedirectResponse
    {
        $handover = $this->handovers->submitHandover($request->validated(), $request->user());

        return redirect()->route('integrated-handovers.index')
            ->with('status', "Laporan HandOver Shift {$handover->handover_number} dari {$handover->previousTeam?->name} ke {$handover->currentTeam?->name} berhasil dibuat. Menunggu penerimaan oleh {$handover->currentTeam?->name}.");
    }

    public function show(IntegratedHandover $handover): View
    {
        $handover->load([
            'currentTeam', 'currentOfficer', 'previousTeam', 'previousOfficer', 'nextTeam', 'nextOfficer',
            'previousHandover', 'currentSchedule.team', 'currentSchedule.officer',
            'acknowledgedBy', 'creator', 'deletedBy',
            'corrections.actor', 'ownershipTransfers.newTeam', 'ownershipTransfers.newOfficer', 'ownershipTransfers.transferable',
        ]);
        $handover->loadCount('ownershipTransfers');

        return view('integrated-handovers.show', [
            'handover' => $handover,
            'outstanding' => $this->handovers->outstanding(),
            'identity' => $this->handovers->resolveIdentity(request()->user()),
        ]);
    }

    public function prepare(ShiftSchedule $schedule, Request $request): RedirectResponse
    {
        $handover = $this->handovers->getForSchedule($schedule, $request->user());

        return redirect()->route('integrated-handovers.show', $handover)
            ->with('status', "Handover {$handover->handover_number} siap diproses.");
    }

    public function readiness(UpdateIntegratedHandoverReadinessRequest $request, IntegratedHandover $handover): RedirectResponse
    {
        $this->handovers->recordReadiness($handover, $request->validated('readiness'), $request->validated('operational_notes'), $request->user());

        return back()->with('status', 'Kesiapan operasional HandOver Shift berhasil disimpan.');
    }

    public function ready(IntegratedHandover $handover, Request $request): RedirectResponse
    {
        $this->handovers->ready($handover, $request->user());

        return back()->with('status', 'Handover siap diambil alih.');
    }

    public function takeOver(IntegratedHandover $handover, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'receiver_notes' => ['nullable', 'string', 'max:2000'],
            'actual_take_time' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $this->handovers->takeOver(
            $handover,
            $request->user(),
            $validated['receiver_notes'] ?? null,
            $validated['actual_take_time'] ?? null
        );

        return back()->with('status', 'Handover berhasil diterima (Take Over) dan tanggung jawab operasional telah berpindah.');
    }

    public function correct(CorrectHandoverRequest $request, IntegratedHandover $handover): RedirectResponse
    {
        $this->handovers->correct($handover, $request->validated(), $request->user());

        return back()->with('status', 'Koreksi handover tersimpan dan tercatat pada audit trail.');
    }

    public function cancel(CancelHandoverRequest $request, IntegratedHandover $handover): RedirectResponse
    {
        $this->handovers->cancel($handover, $request->validated('reason'), $request->user());

        return back()->with('status', 'Handover dibatalkan. Record dan audit trail tetap tersimpan.');
    }

    public function destroy(CancelHandoverRequest $request, IntegratedHandover $handover): RedirectResponse
    {
        $this->handovers->delete($handover, $request->validated('reason'), $request->user());

        return redirect()->route('integrated-handovers.index')
            ->with('status', 'Handover dihapus dengan alasan tercatat pada audit trail.');
    }
}
