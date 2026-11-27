<?php

namespace App\Models;

use App\Enums\IntegratedHandoverStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['handover_number', 'shift_date', 'current_schedule_id', 'previous_schedule_id', 'next_schedule_id', 'previous_handover_id', 'current_team_id', 'current_officer_id', 'previous_team_id', 'previous_officer_id', 'next_team_id', 'next_officer_id', 'team_assignment_mismatch', 'active_team_id', 'active_officer_id', 'scheduled_take_time', 'actual_take_time', 'ended_at', 'status', 'notes', 'outstanding_notes', 'readiness_checklist', 'operational_notes', 'receiver_notes', 'acknowledged_by', 'acknowledged_at', 'created_by', 'updated_by', 'deleted_by', 'deletion_reason'])]
class IntegratedHandover extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => IntegratedHandoverStatus::class,
            'readiness_checklist' => 'array',
            'team_assignment_mismatch' => 'boolean',
            'shift_date' => 'date',
            'scheduled_take_time' => 'datetime',
            'actual_take_time' => 'datetime',
            'ended_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function currentSchedule(): BelongsTo
    {
        return $this->belongsTo(ShiftSchedule::class, 'current_schedule_id');
    }

    public function previousSchedule(): BelongsTo
    {
        return $this->belongsTo(ShiftSchedule::class, 'previous_schedule_id');
    }

    public function nextSchedule(): BelongsTo
    {
        return $this->belongsTo(ShiftSchedule::class, 'next_schedule_id');
    }

    /**
     * The handover record this duty was taken over from.
     */
    public function previousHandover(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_handover_id');
    }

    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'current_team_id');
    }

    public function currentOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'current_officer_id');
    }

    public function previousTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'previous_team_id');
    }

    public function previousOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'previous_officer_id');
    }

    public function nextTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'next_team_id');
    }

    public function nextOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'next_officer_id');
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function ownershipTransfers(): HasMany
    {
        return $this->hasMany(HandoverOwnershipTransfer::class)->orderBy('id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(HandoverCorrection::class)->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * True when the record already consumed its take over.
     */
    public function isClaimed(): bool
    {
        return $this->actual_take_time !== null
            && in_array($this->status->value, IntegratedHandoverStatus::claimedValues(), true);
    }

    /**
     * The duty currently owned by a team, without depending on roster order.
     */
    public function scopeActiveDuty(Builder $query): Builder
    {
        return $query->whereNotNull('active_team_id');
    }

    public function scopeAwaitingAcknowledgement(Builder $query): Builder
    {
        return $query->whereNull('acknowledged_at');
    }

    public function scopeForTeam(Builder $query, int|string $teamId): Builder
    {
        return $query->where('current_team_id', $teamId);
    }

    public function scopeForOfficer(Builder $query, int|string $officerId): Builder
    {
        return $query->where('current_officer_id', $officerId);
    }

    /**
     * Claim the operational duty gate for a team/officer pair.
     *
     * A unique index on `active_team_id` / `active_officer_id` guarantees that
     * the same duty cannot be claimed twice, even under concurrent requests.
     */
    public function claimDuty(int $teamId, int $officerId): void
    {
        $this->forceFill(['active_team_id' => $teamId, 'active_officer_id' => $officerId])->save();
    }

    /**
     * Release the operational duty gate, keeping the record intact.
     */
    public function releaseDuty(): void
    {
        $this->forceFill([
            'active_team_id' => null,
            'active_officer_id' => null,
            'ended_at' => $this->ended_at ?? now(),
        ])->save();
    }
}
