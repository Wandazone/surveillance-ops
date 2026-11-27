<?php

namespace App\Models;

use App\Enums\RoomAccessRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'request_number',
    'tracking_token',
    'qr_token',
    'requester_type',
    'requester_name',
    'employee_id',
    'company_organization',
    'department',
    'position',
    'identity_number',
    'contact_number',
    'email',
    'visit_purpose',
    'visit_date',
    'planned_check_in_at',
    'planned_check_out_at',
    'number_of_visitors',
    'visitor_count',
    'visitor_list',
    'internal_host_name',
    'internal_host_user_id',
    'host_pic_name',
    'host_pic_contact',
    'room_area',
    'supporting_documents',
    'status',
    'host_verified_by',
    'host_verified_at',
    'host_verification_notes',
    'security_reviewed_by',
    'security_reviewed_at',
    'security_review_notes',
    'approved_by',
    'approved_at',
    'approval_notes',
    'rejection_reason',
    'review_notes',
    'created_by',
    'submitted_ip',
])]
class RoomAccessRequest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RoomAccessRequestStatus::class,
            'visit_date' => 'date',
            'planned_check_in_at' => 'datetime',
            'planned_check_out_at' => 'datetime',
            'visitor_list' => 'array',
            'supporting_documents' => 'array',
            'host_verified_at' => 'datetime',
            'security_reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function hostVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_verified_by');
    }

    public function securityReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'security_reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function visitLogs(): HasMany
    {
        return $this->hasMany(RoomVisitLog::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RoomAccessRequestEvent::class)->orderBy('id');
    }

    /**
     * Determine if this access request is approved for room entry.
     */
    public function isApproved(): bool
    {
        return in_array($this->status, [
            RoomAccessRequestStatus::APPROVED,
            RoomAccessRequestStatus::SCHEDULED,
        ], true);
    }

    /**
     * Mask identity number for safe display in general lists.
     */
    public function maskedIdentityNumber(): string
    {
        if (empty($this->identity_number)) {
            return '—';
        }
        $len = strlen($this->identity_number);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }

        return substr($this->identity_number, 0, 2).str_repeat('*', max(2, $len - 4)).substr($this->identity_number, -2);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function normalizedSupportingDocuments(): array
    {
        return is_array($this->supporting_documents) ? array_values($this->supporting_documents) : [];
    }
}
