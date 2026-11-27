<?php

namespace App\Models;

use App\Enums\ReadinessCheckItem;
use App\Enums\ReadinessItemStatus;
use App\Enums\ReadinessVerificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'readiness_check_id',
    'item_key',
    'status',
    'issue_details',
    'action_taken',
    'work_order_id',
    'incident_id',
    'verification_status',
    'verified_at',
    'verified_by',
    'verification_notes',
])]
class OperatorReadinessItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'item_key' => ReadinessCheckItem::class,
            'status' => ReadinessItemStatus::class,
            'verification_status' => ReadinessVerificationStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function check(): BelongsTo
    {
        return $this->belongsTo(OperatorReadinessCheck::class, 'readiness_check_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class, 'incident_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
