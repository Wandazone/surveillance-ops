<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'room_access_request_id',
    'actor_id',
    'actor_name',
    'event_type',
    'from_status',
    'to_status',
    'ip_address',
    'notes',
    'meta',
    'metadata',
    'created_at',
])]
class RoomAccessRequestEvent extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'meta' => 'array',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Room access request audit events are append-only.'));
        static::deleting(fn () => throw new LogicException('Room access request audit events are append-only.'));
    }

    public function accessRequest(): BelongsTo
    {
        return $this->belongsTo(RoomAccessRequest::class, 'room_access_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
