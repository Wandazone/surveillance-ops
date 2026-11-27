<?php

namespace App\Models;

use App\Enums\FootageRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'request_number',
    'requester_type',
    'requester_name',
    'employee_id',
    'company_organization',
    'employee_or_company_id',
    'department',
    'contact_number',
    'email',
    'incident_id',
    'incident_at',
    'incident_occurred_at',
    'incident_location',
    'incident_location_zone',
    'camera_location',
    'camera_id',
    'camera_location_or_id',
    'footage_start_at',
    'footage_end_at',
    'purpose',
    'description',
    'supporting_documents',
    'requested_by',
    'status',
    'approval_status',
    'verified_by',
    'verified_at',
    'approved_by',
    'approved_at',
    'rejection_reason',
    'footage_storage_location',
    'footage_reference_hash',
    'assigned_engineer_id',
    'processing_notes',
    'ready_for_review_at',
    'delivery_method',
    'delivered_at',
    'delivered_by',
    'completed_at',
    'final_status',
    'sla_due_at',
    'operational_team_id',
    'operational_officer_id',
    'operational_assigned_at',
])]
class FootageRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => FootageRequestStatus::class,
            'supporting_documents' => 'array',
            'incident_at' => 'datetime',
            'incident_occurred_at' => 'datetime',
            'footage_start_at' => 'datetime',
            'footage_end_at' => 'datetime',
            'verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'ready_for_review_at' => 'datetime',
            'delivered_at' => 'datetime',
            'completed_at' => 'datetime',
            'sla_due_at' => 'datetime',
            'operational_assigned_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function requesterUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function assignedEngineer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_engineer_id');
    }

    public function deliverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }

    public function operationalTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'operational_team_id');
    }

    public function operationalOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'operational_officer_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(FootageRequestEvent::class)->orderBy('id');
    }

    /**
     * Scope to unresolved / pending requests that require ongoing operational attention.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->whereNotIn('status', [
            FootageRequestStatus::DELIVERED->value,
            FootageRequestStatus::COMPLETED->value,
            FootageRequestStatus::REJECTED->value,
        ]);
    }

    /**
     * Check if footage is authorized for release/download.
     */
    public function canReleaseFootage(): bool
    {
        return $this->approval_status === 'approved'
            && $this->status->isApprovedForRelease();
    }

    /**
     * Check whether the request has exceeded its SLA deadline.
     */
    public function isOverdue(): bool
    {
        if (in_array($this->status, [
            FootageRequestStatus::DELIVERED,
            FootageRequestStatus::COMPLETED,
            FootageRequestStatus::REJECTED,
        ], true)) {
            return false;
        }

        return $this->sla_due_at !== null && $this->sla_due_at->isPast();
    }

    /**
     * Calculate pending aging in hours.
     */
    public function pendingAgingHours(): int
    {
        if (! $this->created_at) {
            return 0;
        }

        $end = $this->completed_at ?? $this->delivered_at ?? Carbon::now();

        return (int) max(0, round($this->created_at->floatDiffInHours($end)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function normalizedSupportingDocuments(): array
    {
        return is_array($this->supporting_documents) ? array_values($this->supporting_documents) : [];
    }
}
