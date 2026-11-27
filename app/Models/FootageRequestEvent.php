<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'footage_request_id',
    'actor_id',
    'actor_name',
    'event_type',
    'from_status',
    'to_status',
    'ip_address',
    'user_agent',
    'notes',
    'meta',
    'metadata',
    'created_at',
])]
class FootageRequestEvent extends Model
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
        static::updating(fn () => throw new LogicException('Footage request audit events are append-only.'));
        static::deleting(fn () => throw new LogicException('Footage request audit events are append-only.'));
    }

    public function footageRequest(): BelongsTo
    {
        return $this->belongsTo(FootageRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
