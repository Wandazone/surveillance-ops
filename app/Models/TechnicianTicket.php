<?php

namespace App\Models;

use App\Enums\TechnicianTicketPriority;
use App\Enums\TechnicianTicketStatus;
use App\Enums\TicketPendingReason;
use App\Enums\TicketSourceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'ticket_number',
    'source_type',
    'reporter_id',
    'reported_at',
    'asset_id',
    'location_id',
    'zone',
    'subzone',
    'incident_id',
    'readiness_check_id',
    'readiness_item_id',
    'category',
    'impact',
    'priority',
    'title',
    'description',
    'status',
    'assigned_to',
    'started_at',
    'pending_reason',
    'pending_description',
    'required_follow_up_action',
    'expected_follow_up_date',
    'pending_at',
    'pending_by',
    'diagnosis',
    'root_cause',
    'action_taken',
    'evidence_before_url',
    'evidence_after_url',
    'evidence_photos',
    'spare_parts_used',
    'recommendations',
    'work_order_id',
    'resolution_notes',
    'resolved_at',
    'closed_at',
    'closed_by',
    'reopened_at',
    'reopened_by',
    'reopen_reason',
    'deleted_at',
    'deleted_by',
    'delete_reason',
])]
class TechnicianTicket extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Standardized surveillance zones for CM Ticket reporting.
     *
     * @var array<int, string>
     */
    public const ZONES = [
        'BIP Traffic',
        'Premises Area',
        'Common Facilities',
        'Resident Area',
        'Dormitory Area',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $ticket) {
            if (empty($ticket->reported_at)) {
                $ticket->reported_at = now();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'started_at' => 'datetime',
            'pending_at' => 'datetime',
            'expected_follow_up_date' => 'date',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
            'source_type' => TicketSourceType::class,
            'status' => TechnicianTicketStatus::class,
            'priority' => TechnicianTicketPriority::class,
            'pending_reason' => TicketPendingReason::class,
            'evidence_photos' => 'array',
            'spare_parts_used' => 'array',
        ];
    }

    /**
     * Return all evidence photos normalized with legacy evidence_before_url / evidence_after_url fallback.
     *
     * @return array<int, array<string, mixed>>
     */
    public function normalizedEvidencePhotos(?string $stageFilter = null): array
    {
        $items = is_array($this->evidence_photos) ? array_values($this->evidence_photos) : [];
        $urls = array_column($items, 'url');

        if (! empty($this->evidence_before_url) && ! in_array($this->evidence_before_url, $urls, true)) {
            array_unshift($items, [
                'id' => 'legacy-before-'.$this->id,
                'url' => $this->evidence_before_url,
                'caption' => 'Initial Defect Evidence (Before)',
                'stage' => 'before',
                'uploaded_by_name' => $this->reporter?->name ?? 'Operator',
                'uploaded_at' => $this->reported_at?->format('Y-m-d H:i') ?? $this->created_at?->format('Y-m-d H:i'),
            ]);
        }

        if (! empty($this->evidence_after_url) && ! in_array($this->evidence_after_url, $urls, true)) {
            $items[] = [
                'id' => 'legacy-after-'.$this->id,
                'url' => $this->evidence_after_url,
                'caption' => 'Resolution / Repair Evidence (After)',
                'stage' => 'after',
                'uploaded_by_name' => $this->closer?->name ?? $this->assignee?->name ?? 'Technician',
                'uploaded_at' => $this->closed_at?->format('Y-m-d H:i') ?? $this->updated_at?->format('Y-m-d H:i'),
            ];
        }

        if ($stageFilter !== null) {
            return array_values(array_filter($items, function (array $item) use ($stageFilter): bool {
                $stage = $item['stage'] ?? 'general';
                if ($stageFilter === 'before') {
                    return in_array($stage, ['before', 'create'], true);
                }
                if ($stageFilter === 'after') {
                    return ! in_array($stage, ['before', 'create'], true);
                }

                return $stage === $stageFilter;
            }));
        }

        return $items;
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function readinessCheck(): BelongsTo
    {
        return $this->belongsTo(OperatorReadinessCheck::class, 'readiness_check_id');
    }

    public function readinessItem(): BelongsTo
    {
        return $this->belongsTo(OperatorReadinessItem::class, 'readiness_item_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function pendingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pending_by');
    }

    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public function deleter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class, 'ticket_id')->orderBy('created_at', 'asc');
    }
}
