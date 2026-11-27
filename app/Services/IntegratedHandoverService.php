<?php

namespace App\Services;

use App\Enums\HandoverCorrectionAction;
use App\Enums\IntegratedHandoverStatus;
use App\Enums\OperationalReadinessItem;
use App\Enums\WorkOrderStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\FootageRequest;
use App\Models\FootageRequestEvent;
use App\Models\HandoverCorrection;
use App\Models\HandoverOwnershipTransfer;
use App\Models\Incident;
use App\Models\IncidentEvent;
use App\Models\IntegratedHandover;
use App\Models\ShiftOfficer;
use App\Models\ShiftSchedule;
use App\Models\ShiftTeam;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkOrderEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * HandOver Shift domain service.
 *
 * The handover is driven by what actually happens in the field: the operator
 * selects the team they are taking over for, their identity comes from the
 * officer master linked to their account, and the actual time is recorded.
 * A planned roster row is optional reporting context, never a prerequisite.
 */
class IntegratedHandoverService
{
    public function __construct(protected ShiftResolverService $shiftResolver) {}

    /**
     * Resolve the officer identity of the signed-in account.
     *
     * Identity is never re-typed and never substituted with another officer.
     *
     * @return array{officer: ShiftOfficer|null, team: ShiftTeam|null, issue: string|null}
     */
    public function resolveIdentity(User $actor): array
    {
        $officer = ShiftOfficer::query()
            ->with('team')
            ->where('user_id', $actor->id)
            ->orderByDesc('is_active')
            ->first();

        if (! $officer) {
            return [
                'officer' => null,
                'team' => null,
                'issue' => 'Akun Anda belum tertaut ke Master Petugas. Minta Supervisor atau Admin melengkapi data petugas pada menu Shift Teams & Petugas sebelum melakukan HandOver Shift.',
            ];
        }

        if (! $officer->is_active) {
            return [
                'officer' => $officer,
                'team' => $officer->team,
                'issue' => 'Data petugas Anda berstatus tidak aktif. Minta Supervisor atau Admin mengaktifkan atau memperbaiki data petugas terlebih dahulu.',
            ];
        }

        if (! $officer->team || ! $officer->team->is_active) {
            return [
                'officer' => $officer,
                'team' => $officer->team,
                'issue' => 'Team petugas Anda tidak valid atau tidak aktif. Minta Supervisor atau Admin memperbaiki penempatan team.',
            ];
        }

        return ['officer' => $officer, 'team' => $officer->team, 'issue' => null];
    }

    /**
     * The duty currently owned by a team/officer, independent of roster order.
     */
    public function activeDuty(): ?IntegratedHandover
    {
        return IntegratedHandover::query()
            ->activeDuty()
            ->with($this->relations())
            ->latest('actual_take_time')
            ->first();
    }

    /**
     * Everything the single HandOver Shift form needs to render.
     *
     * @return array<string, mixed>
     */
    public function formContext(User $actor, ?ShiftSchedule $schedule = null): array
    {
        $identity = $this->resolveIdentity($actor);
        $myTeamId = $identity['team']?->id;

        $pendingForMyTeam = $myTeamId
            ? IntegratedHandover::query()
                ->with($this->relations())
                ->where('current_team_id', $myTeamId)
                ->where(function (Builder $q) use ($myTeamId): void {
                    $q->whereNull('previous_team_id')
                        ->orWhere('previous_team_id', '!=', $myTeamId);
                })
                ->whereIn('status', [IntegratedHandoverStatus::DRAFT->value, IntegratedHandoverStatus::READY_FOR_HANDOVER->value])
                ->whereNull('actual_take_time')
                ->latest('id')
                ->get()
            : collect();

        $pendingFromMyTeam = $myTeamId
            ? IntegratedHandover::query()
                ->with($this->relations())
                ->where('previous_team_id', $myTeamId)
                ->whereIn('status', [IntegratedHandoverStatus::DRAFT->value, IntegratedHandoverStatus::READY_FOR_HANDOVER->value])
                ->whereNull('actual_take_time')
                ->latest('id')
                ->get()
            : collect();

        return [
            'identity' => $identity,
            'teams' => ShiftTeam::query()->active()->orderBy('code')->get(),
            'activeDuty' => $this->activeDuty(),
            'outstanding' => $this->outstanding(),
            'schedule' => $schedule?->loadMissing(['team', 'officer']),
            'readinessItems' => OperationalReadinessItem::cases(),
            'canTakeOver' => $identity['issue'] === null,
            'pendingForMyTeam' => $pendingForMyTeam,
            'pendingFromMyTeam' => $pendingFromMyTeam,
        ];
    }

    /**
     * Filtered handover log for supervision: date range, team, officer, status,
     * and acknowledgement state.
     *
     * @param  array<string, mixed>  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return IntegratedHandover::query()
            ->with($this->relations())
            ->withCount(['corrections', 'ownershipTransfers'])
            ->when(! empty($filters['date']), fn (Builder $q) => $q->whereDate('shift_date', $filters['date']))
            ->when(! empty($filters['from']), fn (Builder $q) => $q->whereDate('shift_date', '>=', $filters['from']))
            ->when(! empty($filters['to']), fn (Builder $q) => $q->whereDate('shift_date', '<=', $filters['to']))
            ->when(! empty($filters['team_id']), fn (Builder $q) => $q->where('current_team_id', $filters['team_id']))
            ->when(! empty($filters['officer_id']), fn (Builder $q) => $q->where('current_officer_id', $filters['officer_id']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(($filters['unacknowledged'] ?? null) === '1', fn (Builder $q) => $q->whereNull('acknowledged_at'))
            ->when(($filters['anomaly'] ?? null) === '1', function (Builder $q): void {
                $q->where(function (Builder $inner): void {
                    $inner->where('team_assignment_mismatch', true)
                        ->orWhereNull('current_officer_id')
                        ->orWhereNull('acknowledged_at');
                });
            })
            ->latest('actual_take_time')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Roster-backed draft (kept for reporting continuity). The record is created
     * from the planned slot but the takeover itself happens on the main form.
     */
    public function getForSchedule(ShiftSchedule $schedule, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($schedule, $actor): IntegratedHandover {
            $current = ShiftSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();
            $existing = IntegratedHandover::where('current_schedule_id', $current->id)->first();
            if ($existing) {
                return $existing->load($this->relations());
            }

            $previous = ShiftSchedule::where('scheduled_take_time', '<', $current->scheduled_take_time)->orderByDesc('scheduled_take_time')->first();
            $next = ShiftSchedule::where('scheduled_take_time', '>', $current->scheduled_take_time)->orderBy('scheduled_take_time')->first();
            $handover = IntegratedHandover::create([
                'handover_number' => null, 'shift_date' => $current->shift_date,
                'current_schedule_id' => $current->id, 'previous_schedule_id' => $previous?->id, 'next_schedule_id' => $next?->id,
                'current_team_id' => $current->shift_team_id, 'current_officer_id' => $current->shift_officer_id,
                'previous_team_id' => $previous?->shift_team_id, 'previous_officer_id' => $previous?->shift_officer_id,
                'next_team_id' => $next?->shift_team_id, 'next_officer_id' => $next?->shift_officer_id,
                'scheduled_take_time' => $current->scheduled_take_time,
                'status' => IntegratedHandoverStatus::DRAFT,
                'readiness_checklist' => $this->defaultChecklist(),
                'created_by' => $actor->id,
            ]);
            $handover->update(['handover_number' => $this->buildNumber($handover)]);

            return $handover->load($this->relations());
        });
    }

    /**
     * Store the operational readiness checklist recorded on the HandOver Shift form.
     *
     * @param  array<string, array{status?: string|null, notes?: string|null}>  $checklist
     */
    public function recordReadiness(IntegratedHandover $handover, array $checklist, ?string $operationalNotes, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($handover, $checklist, $operationalNotes, $actor): IntegratedHandover {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();

            if ($locked->actual_take_time !== null) {
                throw new BusinessRuleViolation('Readiness cannot be changed after the shift has been taken over.');
            }

            $locked->readiness_checklist = $checklist;
            $locked->operational_notes = $operationalNotes;
            $locked->updated_by = $actor->id;
            $locked->save();

            return $locked->load($this->relations());
        });
    }

    public function ready(IntegratedHandover $handover, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($handover, $actor): IntegratedHandover {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== IntegratedHandoverStatus::DRAFT) {
                throw new BusinessRuleViolation('Only Draft handovers can be made ready.');
            }
            if (empty($locked->readiness_checklist)) {
                throw new BusinessRuleViolation('Operational readiness checklist must be completed before the handover can be marked ready.');
            }
            $locked->status = IntegratedHandoverStatus::READY_FOR_HANDOVER;
            $locked->updated_by = $actor->id;
            $locked->save();

            return $locked->load($this->relations());
        });
    }

    /**
     * Create and submit a HandOver Shift report from the outgoing operator's team
     * to a designated incoming/receiving team.
     *
     * Strict Segregation of Duties:
     * - The team creating the handover (outgoing team) CANNOT hand over to itself.
     * - The handover is created in READY_FOR_HANDOVER status and must be accepted
     *   (taken over) by an operator belonging to the target receiving team.
     *
     * @param  array<string, mixed>  $data
     */
    public function submitHandover(array $data, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($data, $actor): IntegratedHandover {
            $identity = $this->resolveIdentity($actor);
            if ($identity['issue'] !== null) {
                throw new BusinessRuleViolation($identity['issue']);
            }

            /** @var ShiftOfficer $officer */
            $officer = $identity['officer'];
            /** @var ShiftTeam $outgoingTeam */
            $outgoingTeam = $identity['team'];

            $targetTeam = ShiftTeam::query()->active()->whereKey($data['team_id'] ?? null)->first();
            if (! $targetTeam) {
                throw new BusinessRuleViolation('Team tujuan yang dipilih tidak valid atau tidak aktif. Pilih Team A, B, C, atau D dari master team.');
            }

            if ((int) $targetTeam->id === (int) $outgoingTeam->id) {
                throw new BusinessRuleViolation(
                    "Pelanggaran Pemisahan Tugas (Segregation of Duties): {$outgoingTeam->name} tidak dapat membuat laporan handover untuk diterima oleh timnya sendiri ({$outgoingTeam->name}). Pilih tim penerima yang berbeda."
                );
            }

            $reportTime = ! empty($data['actual_take_time'])
                ? Carbon::parse($data['actual_take_time'])
                : Carbon::now();

            if ($reportTime->isFuture()) {
                throw new BusinessRuleViolation('Waktu laporan handover tidak boleh melewati waktu sekarang.');
            }

            $existingPending = IntegratedHandover::query()
                ->where('previous_team_id', $outgoingTeam->id)
                ->whereIn('status', [IntegratedHandoverStatus::DRAFT->value, IntegratedHandoverStatus::READY_FOR_HANDOVER->value])
                ->whereNull('actual_take_time')
                ->lockForUpdate()
                ->first();

            if ($existingPending) {
                throw BusinessRuleViolation::conflict(
                    "Laporan handover ganda ditolak: {$outgoingTeam->name} masih memiliki laporan handover ({$existingPending->handover_number}) yang menunggu penerimaan oleh {$existingPending->currentTeam?->name}."
                );
            }

            $schedule = ! empty($data['current_schedule_id'])
                ? ShiftSchedule::query()->whereKey($data['current_schedule_id'])->first()
                : null;

            $previous = $this->activeDuty();

            $handover = new IntegratedHandover([
                'shift_date' => $this->businessDate($reportTime),
                'current_schedule_id' => $schedule?->id,
                'previous_handover_id' => $previous?->id,
                'current_team_id' => $targetTeam->id,
                'current_officer_id' => null,
                'previous_team_id' => $outgoingTeam->id,
                'previous_officer_id' => $officer->id,
                'next_team_id' => $targetTeam->id,
                'team_assignment_mismatch' => false,
                'scheduled_take_time' => $schedule?->scheduled_take_time,
                'actual_take_time' => null,
                'status' => IntegratedHandoverStatus::READY_FOR_HANDOVER,
                'readiness_checklist' => $this->normaliseChecklist($data['readiness'] ?? []),
                'operational_notes' => $data['operational_notes'] ?? null,
                'outstanding_notes' => $data['outstanding_notes'] ?? null,
                'notes' => $data['notes'] ?? null,
                'receiver_notes' => null,
                'acknowledged_by' => null,
                'acknowledged_at' => null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $handover->save();
            $handover->update(['handover_number' => $this->buildNumber($handover, $reportTime)]);

            return $handover->load($this->relations());
        });
    }

    /**
     * Take over / accept a handover record prepared by another team.
     *
     * Strict Segregation of Duties:
     * - The team that created/initiated the handover CANNOT accept/take over the handover.
     * - Only an active officer from the designated receiving team (`current_team_id`) can accept it.
     */
    public function takeOver(IntegratedHandover $handover, User $actor, ?string $receiverNotes = null, ?string $actualTakeTime = null): IntegratedHandover
    {
        return DB::transaction(function () use ($handover, $actor, $receiverNotes, $actualTakeTime): IntegratedHandover {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [IntegratedHandoverStatus::DRAFT, IntegratedHandoverStatus::READY_FOR_HANDOVER], true)) {
                throw new BusinessRuleViolation('Handover harus berstatus Draft atau Ready for Handover sebelum dapat diterima (Take Over).');
            }
            if ($locked->actual_take_time) {
                throw BusinessRuleViolation::conflict('Handover ini sudah diterima (taken over) sebelumnya.');
            }

            $identity = $this->resolveIdentity($actor);
            if ($identity['issue'] !== null) {
                throw new BusinessRuleViolation($identity['issue']);
            }

            /** @var ShiftOfficer $officer */
            $officer = $identity['officer'];

            $team = ShiftTeam::query()->active()->whereKey($locked->current_team_id)->first();
            if (! $team) {
                throw new BusinessRuleViolation('Team penerima pada handover ini tidak valid atau tidak aktif. Perbaiki master team terlebih dahulu.');
            }

            $outgoingTeamId = $locked->previous_team_id;
            if ($outgoingTeamId === null && $locked->current_schedule_id === null && $locked->created_by) {
                $outgoingTeamId = ShiftOfficer::query()->where('user_id', $locked->created_by)->value('shift_team_id');
            }

            // 1. Outgoing / creating team cannot receive its own handover
            if ($outgoingTeamId !== null && (int) $officer->shift_team_id === (int) $outgoingTeamId) {
                $outgoingTeamName = $locked->previousTeam?->name ?? $officer->team?->name ?? 'Tim pembuat';
                throw new BusinessRuleViolation(
                    "Pelanggaran Pemisahan Tugas (Segregation of Duties): {$outgoingTeamName} adalah tim yang membuat laporan handover ini sehingga tidak dapat menerima handover sendiri."
                );
            }

            // 2. Outgoing officer cannot receive their own handover
            if ($locked->previous_officer_id !== null && (int) $officer->id === (int) $locked->previous_officer_id) {
                throw new BusinessRuleViolation(
                    "Pelanggaran Pemisahan Tugas (Segregation of Duties): Petugas yang menyerahkan handover ({$officer->name}) tidak dapat menerima handover sendiri."
                );
            }

            // 3. Only an officer belonging to the designated receiving team can accept the handover
            if ((int) $officer->shift_team_id !== (int) $team->id) {
                throw new BusinessRuleViolation(
                    "Handover ini ditujukan kepada {$team->name}. Petugas dari {$officer->team?->name} tidak berhak menerima handover milik tim lain."
                );
            }

            $takeTime = ! empty($actualTakeTime)
                ? Carbon::parse($actualTakeTime)
                : Carbon::now();

            if ($takeTime->isFuture()) {
                throw new BusinessRuleViolation('Waktu aktual take over tidak boleh melewati waktu sekarang.');
            }

            $previous = $this->activeDuty();

            if ($previous && $previous->id !== $locked->id) {
                $this->assertDutyIsFree($previous, $team, $officer);
                $previous->releaseDuty();
            }

            $locked->forceFill([
                'current_officer_id' => $officer->id,
                'team_assignment_mismatch' => $officer->shift_team_id !== $team->id,
                'previous_team_id' => $locked->previous_team_id ?? $previous?->current_team_id,
                'previous_officer_id' => $locked->previous_officer_id ?? $previous?->current_officer_id,
                'previous_handover_id' => $locked->previous_handover_id ?? $previous?->id,
                'shift_date' => $this->businessDate($takeTime),
                'actual_take_time' => $takeTime,
                'acknowledged_at' => $takeTime,
                'acknowledged_by' => $actor->id,
                'status' => IntegratedHandoverStatus::ACKNOWLEDGED,
                'receiver_notes' => $receiverNotes ?? $locked->receiver_notes,
                'updated_by' => $actor->id,
            ])->save();

            try {
                $locked->claimDuty($team->id, $officer->id);
            } catch (QueryException) {
                throw BusinessRuleViolation::conflict('Handover ini baru saja diterima oleh petugas lain.');
            }

            $currentSchedule = $locked->current_schedule_id
                ? ShiftSchedule::whereKey($locked->current_schedule_id)->lockForUpdate()->first()
                : null;

            if ($currentSchedule && $currentSchedule->actual_take_time === null) {
                $currentSchedule->update([
                    'actual_take_time' => $takeTime,
                    'status' => 'active',
                    'updated_by' => $actor->id,
                ]);
            }

            $this->transferOperationalResponsibilities(
                $locked,
                $locked->previous_team_id,
                $locked->previous_officer_id,
                $team,
                $officer,
                $actor,
                $takeTime,
            );

            return $locked->load($this->relations());
        });
    }

    /**
     * Supervisor correction. The operational record keeps its identity; every
     * changed field is written to the append-only correction trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function correct(IntegratedHandover $handover, array $data, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($handover, $data, $actor): IntegratedHandover {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();
            $reason = $this->requireReason($data['reason'] ?? null, 'koreksi');

            $changes = [];

            foreach (['operational_notes', 'receiver_notes', 'outstanding_notes'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== $locked->{$field}) {
                    $changes[$field] = ['from' => $locked->{$field}, 'to' => $data[$field]];
                    $locked->{$field} = $data[$field];
                }
            }

            if (! empty($data['actual_take_time'])) {
                $corrected = Carbon::parse($data['actual_take_time']);
                $current = $locked->actual_take_time;

                if (! $current || ! $current->equalTo($corrected)) {
                    if ($corrected->isFuture()) {
                        throw new BusinessRuleViolation('Waktu aktual take over hasil koreksi tidak boleh melewati waktu sekarang.');
                    }

                    $changes['actual_take_time'] = [
                        'from' => $current?->toDateTimeString(),
                        'to' => $corrected->toDateTimeString(),
                    ];
                    $locked->actual_take_time = $corrected;
                    $locked->shift_date = $this->businessDate($corrected);
                }
            }

            if ($changes === []) {
                throw new BusinessRuleViolation('Tidak ada perubahan yang dapat disimpan. Ubah minimal satu field sebelum menyimpan koreksi.');
            }

            $locked->updated_by = $actor->id;
            $locked->save();

            HandoverCorrection::create([
                'integrated_handover_id' => $locked->id,
                'action' => HandoverCorrectionAction::CORRECTED,
                'changes' => $changes,
                'reason' => $reason,
                'actor_id' => $actor->id,
            ]);

            return $locked->load([...$this->relations(), 'corrections.actor']);
        });
    }

    /**
     * Cancel a handover without destroying it. Operational ownership is released
     * so the next team can take over, and the cancellation is audited.
     */
    public function cancel(IntegratedHandover $handover, ?string $reason, User $actor): IntegratedHandover
    {
        return DB::transaction(function () use ($handover, $reason, $actor): IntegratedHandover {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $locked->status;

            $locked->releaseDuty();
            $locked->forceFill([
                'status' => IntegratedHandoverStatus::COMPLETED,
                'ended_at' => $locked->ended_at ?? Carbon::now(),
                'deletion_reason' => $this->requireReason($reason, 'pembatalan', false),
                'updated_by' => $actor->id,
            ])->save();

            HandoverCorrection::create([
                'integrated_handover_id' => $locked->id,
                'action' => HandoverCorrectionAction::CANCELLED,
                'changes' => ['status' => ['from' => $previousStatus->value, 'to' => IntegratedHandoverStatus::COMPLETED->value]],
                'reason' => $this->requireReason($reason, 'pembatalan'),
                'actor_id' => $actor->id,
            ]);

            return $locked->load([...$this->relations(), 'corrections.actor']);
        });
    }

    /**
     * Soft delete is only accepted when the record carries no operational
     * evidence. Otherwise the correction trail must be used instead.
     */
    public function delete(IntegratedHandover $handover, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($handover, $reason, $actor): void {
            $locked = IntegratedHandover::whereKey($handover->id)->lockForUpdate()->firstOrFail();
            $reason = $this->requireReason($reason, 'penghapusan');

            if ($this->hasOperationalEvidence($locked)) {
                throw new BusinessRuleViolation(
                    "Handover {$locked->handover_number} tidak dapat dihapus karena sudah memindahkan tanggung jawab operasional dan/atau memiliki histori koreksi. Gunakan pembatalan atau koreksi agar audit trail tetap utuh."
                );
            }

            HandoverCorrection::create([
                'integrated_handover_id' => $locked->id,
                'action' => HandoverCorrectionAction::CANCELLED,
                'changes' => ['deleted' => ['from' => false, 'to' => true]],
                'reason' => $reason,
                'actor_id' => $actor->id,
            ]);

            $locked->forceFill(['deleted_by' => $actor->id, 'deletion_reason' => $reason])->save();
            $locked->delete();
        });
    }

    /**
     * Outstanding work for the receiving shift: the same records are carried
     * over, never duplicated.
     *
     * @return array{incidents: Collection<int, Incident>, work_orders: Collection<int, WorkOrder>, footage_requests: Collection<int, FootageRequest>}
     */
    public function outstanding(): array
    {
        return [
            'incidents' => Incident::open()->with(['operationalTeam', 'operationalOfficer'])->latest('occurred_at')->get(),
            'work_orders' => WorkOrder::query()
                ->whereNotIn('status', [WorkOrderStatus::CLOSED->value, WorkOrderStatus::CANCELLED->value])
                ->with(['assignee', 'operationalTeam', 'operationalOfficer'])
                ->latest()
                ->get(),
            'footage_requests' => FootageRequest::pending()
                ->with(['operationalTeam', 'operationalOfficer', 'requester', 'assignedEngineer'])
                ->latest()
                ->get(),
        ];
    }

    /**
     * A team or officer can only hold one active operational duty at a time.
     */
    private function assertDutyIsFree(?IntegratedHandover $active, ShiftTeam $team, ShiftOfficer $officer): void
    {
        if (! $active) {
            return;
        }

        if ($active->current_officer_id === $officer->id) {
            throw BusinessRuleViolation::conflict(
                "Take over ganda ditolak: {$officer->name} masih memegang tanggung jawab operasional pada handover {$active->handover_number}."
            );
        }

        if ($active->current_team_id === $team->id) {
            throw BusinessRuleViolation::conflict(
                "Take over ganda ditolak: {$team->name} masih memiliki tanggung jawab operasional aktif pada handover {$active->handover_number}."
            );
        }
    }

    /**
     * Move operational monitoring responsibility only. Technical assignment
     * (work_orders.assigned_to), work order status, and repair history stay untouched.
     */
    private function transferOperationalResponsibilities(
        IntegratedHandover $handover,
        ?int $previousTeamId,
        ?int $previousOfficerId,
        ShiftTeam $team,
        ShiftOfficer $officer,
        User $actor,
        ?Carbon $transferredAt = null,
    ): void {
        $newTeamId = $team->id;
        $newOfficerId = $officer->id;
        $transferredAt ??= $handover->actual_take_time ?? Carbon::now();

        foreach (Incident::open()->lockForUpdate()->get() as $incident) {
            $this->recordTransfer($handover, $incident, $incident->incident_number, $previousTeamId, $previousOfficerId, $newTeamId, $newOfficerId, $actor, $transferredAt);

            $incident->forceFill([
                'operational_team_id' => $newTeamId,
                'operational_officer_id' => $newOfficerId,
                'operational_assigned_at' => $transferredAt,
            ])->save();

            IncidentEvent::create([
                'incident_id' => $incident->id,
                'actor_id' => $actor->id,
                'event_type' => 'operational_handover',
                'from_status' => $incident->status->value,
                'to_status' => $incident->status->value,
                'notes' => "Operational responsibility transferred to {$team->name} / {$officer->name} via handover {$handover->handover_number}.",
            ]);
        }

        $openWorkOrders = WorkOrder::query()
            ->whereNotIn('status', [WorkOrderStatus::CLOSED->value, WorkOrderStatus::CANCELLED->value])
            ->lockForUpdate()
            ->get();

        foreach ($openWorkOrders as $workOrder) {
            $this->recordTransfer($handover, $workOrder, $workOrder->wo_number, $previousTeamId, $previousOfficerId, $newTeamId, $newOfficerId, $actor, $transferredAt);

            // Only operational columns are updated; assigned_to and status are preserved.
            $workOrder->forceFill([
                'operational_team_id' => $newTeamId,
                'operational_officer_id' => $newOfficerId,
                'operational_assigned_at' => $transferredAt,
            ])->save();

            WorkOrderEvent::create([
                'work_order_id' => $workOrder->id,
                'actor_id' => $actor->id,
                'event_type' => 'operational_handover',
                'from_status' => $workOrder->status->value,
                'to_status' => $workOrder->status->value,
                'notes' => "Operational monitoring transferred to {$team->name}; technical assignment unchanged.",
            ]);
        }

        $pendingFootageRequests = FootageRequest::pending()
            ->lockForUpdate()
            ->get();

        foreach ($pendingFootageRequests as $footageRequest) {
            $this->recordTransfer($handover, $footageRequest, $footageRequest->request_number, $previousTeamId, $previousOfficerId, $newTeamId, $newOfficerId, $actor, $transferredAt);

            $footageRequest->forceFill([
                'operational_team_id' => $newTeamId,
                'operational_officer_id' => $newOfficerId,
                'operational_assigned_at' => $transferredAt,
            ])->save();

            FootageRequestEvent::create([
                'footage_request_id' => $footageRequest->id,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'event_type' => 'operational_handover',
                'from_status' => $footageRequest->status->value,
                'to_status' => $footageRequest->status->value,
                'notes' => "Operational responsibility transferred to {$team->name} / {$officer->name} via handover {$handover->handover_number}.",
            ]);
        }
    }

    private function recordTransfer(
        IntegratedHandover $handover,
        Model $record,
        ?string $reference,
        ?int $previousTeamId,
        ?int $previousOfficerId,
        int $newTeamId,
        int $newOfficerId,
        User $actor,
        Carbon $transferredAt
    ): void {
        HandoverOwnershipTransfer::firstOrCreate(
            [
                'integrated_handover_id' => $handover->id,
                'transferable_type' => $record->getMorphClass(),
                'transferable_id' => $record->getKey(),
            ],
            [
                'record_reference' => $reference,
                'previous_team_id' => $record->operational_team_id ?? $previousTeamId,
                'previous_officer_id' => $record->operational_officer_id ?? $previousOfficerId,
                'new_team_id' => $newTeamId,
                'new_officer_id' => $newOfficerId,
                'actor_id' => $actor->id,
                'transferred_at' => $transferredAt,
            ]
        );
    }

    /**
     * A record that already moved operational ownership, or was corrected,
     * must not be hard-removed from the log.
     */
    private function hasOperationalEvidence(IntegratedHandover $handover): bool
    {
        return $handover->actual_take_time !== null
            || $handover->acknowledged_at !== null
            || $handover->ownershipTransfers()->exists()
            || $handover->corrections()->exists();
    }

    private function requireReason(mixed $reason, string $action, bool $requireMinimum = true): string
    {
        $reason = trim((string) $reason);

        if ($reason === '' || ($requireMinimum && mb_strlen($reason) < 10)) {
            throw new BusinessRuleViolation(
                "Alasan {$action} wajib diisi minimal 10 karakter agar audit trail dapat dipertanggungjawabkan."
            );
        }

        return $reason;
    }

    private function allowsTeamMismatch(): bool
    {
        return (bool) config('operations.handover.allow_team_mismatch', true);
    }

    private function businessDate(Carbon $moment): string
    {
        return $this->shiftResolver->toBusinessTime($moment)->toDateString();
    }

    private function buildNumber(IntegratedHandover $handover, ?Carbon $anchor = null): string
    {
        $anchor ??= $handover->actual_take_time ?? $handover->scheduled_take_time ?? Carbon::now();

        return sprintf(
            'IHO-%s-%04d',
            $this->shiftResolver->toBusinessTime($anchor)->format('YmdHis'),
            $handover->id
        );
    }

    /**
     * @param  array<string, mixed>  $submitted
     * @return array<string, array{status: string, notes: string|null}>
     */
    private function normaliseChecklist(array $submitted): array
    {
        $checklist = [];

        foreach (OperationalReadinessItem::cases() as $item) {
            $row = $submitted[$item->value] ?? [];
            $status = $row['status'] ?? 'not_checked';
            $checklist[$item->value] = [
                'status' => in_array($status, ['ready', 'attention', 'not_checked'], true) ? $status : 'not_checked',
                'notes' => $row['notes'] ?? null,
            ];
        }

        return $checklist;
    }

    /**
     * @return array<string, array{status: string, notes: string|null}>
     */
    private function defaultChecklist(): array
    {
        return collect(OperationalReadinessItem::cases())
            ->mapWithKeys(fn (OperationalReadinessItem $item) => [$item->value => ['status' => 'ready', 'notes' => null]])
            ->all();
    }

    private function relations(): array
    {
        return [
            'currentSchedule.team', 'currentSchedule.officer',
            'previousSchedule.team', 'previousSchedule.officer',
            'nextSchedule.team', 'nextSchedule.officer',
            'currentTeam', 'currentOfficer',
            'previousTeam', 'previousOfficer',
            'nextTeam', 'nextOfficer',
            'previousHandover',
            'acknowledgedBy', 'creator',
        ];
    }
}
