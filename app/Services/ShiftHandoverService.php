<?php

namespace App\Services;

use App\Enums\ShiftHandoverStatus;
use App\Exceptions\BusinessRuleViolation;
use App\Models\FootageRequest;
use App\Models\FootageRequestEvent;
use App\Models\Incident;
use App\Models\Shift;
use App\Models\ShiftHandover;
use App\Models\ShiftOfficer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ShiftHandoverService
{
    public function __construct(
        protected ShiftResolverService $shiftResolver
    ) {}

    /**
     * Get paginated handovers with filters.
     *
     * @param  array{
     *     status?: string|null,
     *     shift_id?: int|string|null,
     *     date?: string|null,
     * }  $filters
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return ShiftHandover::query()
            ->with(['fromShift', 'toShift', 'outgoingOperator', 'incomingOperator'])
            ->withCount('carriedIncidents')
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['shift_id']), fn (Builder $q) => $q->where('from_shift_id', $filters['shift_id']))
            ->when(! empty($filters['date']), fn (Builder $q) => $q->whereDate('shift_date', $filters['date']))
            ->latest('created_at')
            ->paginate($perPage);
    }

    /**
     * Create a draft Shift Handover prepared by the outgoing operator.
     *
     * @param  array{
     *     from_shift_id?: int|null,
     *     to_shift_id?: int|null,
     *     shift_date?: string|null,
     *     checklist?: array<string, bool>|null,
     *     notes: string,
     * }  $data
     */
    public function createDraft(array $data, User $actor): ShiftHandover
    {
        return DB::transaction(function () use ($data, $actor): ShiftHandover {
            $currentShift = isset($data['from_shift_id'])
                ? $this->shiftResolver->getActiveShifts()->firstWhere('id', $data['from_shift_id'])
                : $this->shiftResolver->getCurrentShift();

            if (! $currentShift) {
                $currentShift = $this->shiftResolver->getActiveShifts()->first();
            }

            if (! $currentShift) {
                throw new BusinessRuleViolation('No active shift found for handover.');
            }

            $followingShift = isset($data['to_shift_id'])
                ? $this->shiftResolver->getActiveShifts()->firstWhere('id', $data['to_shift_id'])
                : $this->shiftResolver->getFollowingShift($currentShift);

            if (! $followingShift) {
                $followingShift = $currentShift;
            }

            $shiftDate = $data['shift_date'] ?? $this->shiftResolver->getShiftDate($currentShift);

            // Resolve officer/team identity from the roster when available so the
            // form never relies on re-typed names.
            $officer = isset($data['outgoing_officer_id'])
                ? ShiftOfficer::find($data['outgoing_officer_id'])
                : null;

            if (! $officer) {
                $officer = ShiftOfficer::query()
                    ->where('user_id', $actor->id)
                    ->where('is_active', true)
                    ->first();
            }

            $outgoingTeamId = $officer?->shift_team_id ?? $data['outgoing_team_id'] ?? null;
            $incomingOfficer = isset($data['incoming_officer_id']) ? ShiftOfficer::find($data['incoming_officer_id']) : null;
            $incomingTeamId = $incomingOfficer?->shift_team_id ?? $data['incoming_team_id'] ?? null;

            if ($outgoingTeamId && $incomingTeamId && (int) $outgoingTeamId === (int) $incomingTeamId) {
                throw new BusinessRuleViolation(
                    'Segregation of duties violation: Tim yang membuat handover tidak dapat menyerahkan handover ke timnya sendiri.'
                );
            }

            // Check if there is already an active non-rejected handover for this exact shift & date
            $existing = ShiftHandover::where('from_shift_id', $currentShift->id)
                ->where('shift_date', $shiftDate)
                ->whereIn('status', ShiftHandoverStatus::blockingValues())
                ->first();

            if ($existing) {
                throw BusinessRuleViolation::conflict(
                    "A handover ({$existing->handover_number}) already exists for {$currentShift->name} on {$shiftDate} with status {$existing->status->label()}."
                );
            }

            $handover = new ShiftHandover([
                'from_shift_id' => $currentShift->id,
                'to_shift_id' => $followingShift->id,
                'shift_date' => $shiftDate,
                'outgoing_operator_id' => $actor->id,
                'outgoing_team_id' => $outgoingTeamId,
                'outgoing_officer_id' => $officer?->id,
                'incoming_team_id' => $incomingTeamId,
                'incoming_officer_id' => $incomingOfficer?->id,
                'status' => ShiftHandoverStatus::DRAFT,
                'checklist' => $data['checklist'] ?? [],
                'notes' => $data['notes'] ?? $data['outgoing_notes'] ?? null,
            ]);

            $handover->save();

            $datePart = Carbon::parse($shiftDate)->format('Ymd');
            $handover->handover_number = sprintf('SHO-%s-%s-%04d', $datePart, $currentShift->code, $handover->id);
            $handover->saveQuietly();

            return $handover->load(['fromShift', 'toShift', 'outgoingOperator', 'outgoingTeam', 'outgoingOfficer', 'incomingTeam', 'incomingOfficer']);
        });
    }

    /**
     * Outgoing operator submits the handover.
     * Takes a frozen snapshot of all currently OPEN incidents.
     */
    public function submit(ShiftHandover $handover, User $actor): ShiftHandover
    {
        return DB::transaction(function () use ($handover, $actor): ShiftHandover {
            $locked = ShiftHandover::where('id', $handover->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShiftHandoverStatus::DRAFT && $locked->status !== ShiftHandoverStatus::REJECTED) {
                throw new BusinessRuleViolation(
                    "Only Draft or Rejected handovers can be submitted. Current status: {$locked->status->label()}."
                );
            }

            if ($locked->outgoing_operator_id !== $actor->id && ! $actor->hasRole(['Admin', 'Supervisor'])) {
                throw new BusinessRuleViolation('Only the outgoing operator or a supervisor can submit this handover.');
            }

            $locked->status = ShiftHandoverStatus::SUBMITTED;
            $locked->submitted_at = Carbon::now();
            $locked->save();

            // Snapshot all unresolved incidents that need carry-over
            $openIncidents = Incident::open()->get();
            $attachData = [];
            foreach ($openIncidents as $incident) {
                $attachData[$incident->id] = [
                    'status_snapshot' => $incident->status->value,
                    'severity_snapshot' => $incident->severity->value,
                ];
            }

            $locked->carriedIncidents()->sync($attachData);

            return $locked->fresh(['fromShift', 'toShift', 'outgoingOperator', 'carriedIncidents']);
        });
    }

    /**
     * Incoming operator accepts the handover.
     * STRICT SEGREGATION OF DUTIES: incoming cannot be outgoing operator.
     */
    public function accept(ShiftHandover $handover, User $incomingOperator, ?string $notes = null): ShiftHandover
    {
        return DB::transaction(function () use ($handover, $incomingOperator, $notes): ShiftHandover {
            $locked = ShiftHandover::where('id', $handover->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShiftHandoverStatus::SUBMITTED) {
                throw new BusinessRuleViolation(
                    "Handover must be in Submitted status to be accepted. Current status: {$locked->status->label()}."
                );
            }

            // Segregation of Duties enforcement (Individual)
            if ($incomingOperator->id === $locked->outgoing_operator_id) {
                throw new BusinessRuleViolation(
                    'Segregation of duties violation: The incoming operator cannot be the same person as the outgoing operator.'
                );
            }

            // Incoming identity follows the officer master linked to the account.
            $incomingOfficer = ShiftOfficer::query()
                ->with('team')
                ->where('user_id', $incomingOperator->id)
                ->where('is_active', true)
                ->first();

            $outgoingTeamId = $locked->outgoing_team_id
                ?? ShiftOfficer::query()->where('user_id', $locked->outgoing_operator_id)->value('shift_team_id');

            // Segregation of Duties enforcement (Team-level: creating team cannot receive its own handover)
            if ($outgoingTeamId && $incomingOfficer && (int) $incomingOfficer->shift_team_id === (int) $outgoingTeamId) {
                $teamName = $locked->outgoingTeam?->name ?? $incomingOfficer->team?->name ?? 'Tim pembuat';
                throw new BusinessRuleViolation(
                    "Segregation of duties violation: Tim yang membuat handover ({$teamName}) tidak dapat menerima handover sendiri."
                );
            }

            // Target receiving team enforcement
            if ($locked->incoming_team_id && $incomingOfficer && (int) $incomingOfficer->shift_team_id !== (int) $locked->incoming_team_id) {
                $targetTeamName = $locked->incomingTeam?->name ?? 'designated team';
                throw new BusinessRuleViolation(
                    "Handover ini ditujukan kepada {$targetTeamName}. Petugas dari {$incomingOfficer->team?->name} tidak dapat menerima handover ini."
                );
            }

            if ($locked->incoming_officer_id) {
                $designated = ShiftOfficer::find($locked->incoming_officer_id);

                if ($designated?->user_id && $designated->user_id !== $incomingOperator->id) {
                    throw new BusinessRuleViolation(
                        "This handover is designated to {$designated->name}. Only that officer can accept it."
                    );
                }
            } elseif ($incomingOfficer) {
                $locked->incoming_officer_id = $incomingOfficer->id;
                $locked->incoming_team_id = $incomingOfficer->shift_team_id;
            }

            $locked->incoming_operator_id = $incomingOperator->id;
            $locked->status = ShiftHandoverStatus::ACCEPTED;
            $locked->accepted_at = Carbon::now();

            if ($notes) {
                $locked->notes .= "\n\n[Incoming Operator Note]: {$notes}";
            }

            $locked->save();

            // Transfer operational responsibility of pending footage requests to incoming shift
            if ($incomingOfficer) {
                $pendingFootage = FootageRequest::pending()->lockForUpdate()->get();
                foreach ($pendingFootage as $req) {
                    $req->forceFill([
                        'operational_team_id' => $incomingOfficer->shift_team_id,
                        'operational_officer_id' => $incomingOfficer->id,
                        'operational_assigned_at' => Carbon::now(),
                    ])->save();

                    FootageRequestEvent::create([
                        'footage_request_id' => $req->id,
                        'actor_id' => $incomingOperator->id,
                        'actor_name' => $incomingOperator->name,
                        'event_type' => 'operational_handover',
                        'from_status' => $req->status->value,
                        'to_status' => $req->status->value,
                        'notes' => "Operational responsibility transferred to {$incomingOfficer->name} via shift handover {$locked->handover_number}.",
                    ]);
                }
            }

            return $locked->fresh(['fromShift', 'toShift', 'outgoingOperator', 'incomingOperator', 'carriedIncidents']);
        });
    }

    /**
     * Incoming operator rejects the handover with mandatory remarks.
     */
    public function reject(ShiftHandover $handover, User $incomingOperator, string $reason): ShiftHandover
    {
        return DB::transaction(function () use ($handover, $incomingOperator, $reason): ShiftHandover {
            $locked = ShiftHandover::where('id', $handover->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ShiftHandoverStatus::SUBMITTED) {
                throw new BusinessRuleViolation(
                    "Handover must be in Submitted status to be rejected. Current status: {$locked->status->label()}."
                );
            }

            if ($incomingOperator->id === $locked->outgoing_operator_id) {
                throw new BusinessRuleViolation(
                    'Segregation of duties violation: The outgoing operator cannot reject their own submitted handover as the incoming operator.'
                );
            }

            $incomingOfficer = ShiftOfficer::query()
                ->with('team')
                ->where('user_id', $incomingOperator->id)
                ->where('is_active', true)
                ->first();

            $outgoingTeamId = $locked->outgoing_team_id
                ?? ShiftOfficer::query()->where('user_id', $locked->outgoing_operator_id)->value('shift_team_id');

            if ($outgoingTeamId && $incomingOfficer && (int) $incomingOfficer->shift_team_id === (int) $outgoingTeamId) {
                $teamName = $locked->outgoingTeam?->name ?? $incomingOfficer->team?->name ?? 'Tim pembuat';
                throw new BusinessRuleViolation(
                    "Segregation of duties violation: Tim yang membuat handover ({$teamName}) tidak dapat memproses penerimaan/penolakan handover sendiri."
                );
            }

            if (empty(trim($reason))) {
                throw new BusinessRuleViolation('A rejection reason is required.');
            }

            $locked->incoming_operator_id = $incomingOperator->id;
            $locked->status = ShiftHandoverStatus::REJECTED;
            $locked->rejected_at = Carbon::now();
            $locked->rejection_reason = $reason;
            $locked->save();

            return $locked->fresh(['fromShift', 'toShift', 'outgoingOperator', 'incomingOperator']);
        });
    }
}
