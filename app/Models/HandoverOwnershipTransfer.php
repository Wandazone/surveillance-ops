<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

#[Fillable(['integrated_handover_id', 'transferable_type', 'transferable_id', 'record_reference', 'previous_team_id', 'previous_officer_id', 'new_team_id', 'new_officer_id', 'actor_id', 'transferred_at', 'notes'])]
class HandoverOwnershipTransfer extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['transferred_at' => 'datetime', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Append-only audit trail for operational responsibility transfers.
        static::updating(fn () => throw new LogicException('Ownership transfer audit records are append-only.'));
        static::deleting(fn () => throw new LogicException('Ownership transfer audit records are append-only.'));
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(IntegratedHandover::class, 'integrated_handover_id');
    }

    public function transferable(): MorphTo
    {
        return $this->morphTo();
    }

    public function previousTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'previous_team_id');
    }

    public function previousOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'previous_officer_id');
    }

    public function newTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'new_team_id');
    }

    public function newOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'new_officer_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
