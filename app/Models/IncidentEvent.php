<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['incident_id', 'actor_id', 'event_type', 'from_status', 'to_status', 'notes', 'metadata'])]
class IncidentEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Immutable audit trail: reject application-level edits and deletes.
        static::updating(fn () => throw new LogicException('Incident events are append-only.'));
        static::deleting(fn () => throw new LogicException('Incident events are append-only.'));
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
