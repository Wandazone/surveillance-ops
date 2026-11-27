<?php

namespace App\Models;

use App\Enums\HandoverCorrectionAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['integrated_handover_id', 'action', 'changes', 'reason', 'actor_id'])]
class HandoverCorrection extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'action' => HandoverCorrectionAction::class,
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Append-only audit trail for supervision of handover records.
        static::updating(fn () => throw new LogicException('Handover correction records are append-only.'));
        static::deleting(fn () => throw new LogicException('Handover correction records are append-only.'));
    }

    public function handover(): BelongsTo
    {
        return $this->belongsTo(IntegratedHandover::class, 'integrated_handover_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
