<?php

namespace App\Models;

use App\Enums\RoomVisitStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'visit_log_number',
    'room_access_request_id',
    'is_walk_in',
    'walk_in_auth_status',
    'walk_in_justification',
    'walk_in_authorized_by',
    'walk_in_authorized_at',
    'visitor_name',
    'visitor_type',
    'department_or_company',
    'identity_reference',
    'contact_number',
    'visit_purpose',
    'room_area',
    'host_pic_name',
    'host_pic',
    'visit_date',
    'planned_check_in_at',
    'planned_check_out_at',
    'actual_check_in_at',
    'actual_check_out_at',
    'check_in_method',
    'operator_on_duty_id',
    'status',
    'remarks',
    'evidence_photos',
])]
class RoomVisitLog extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => RoomVisitStatus::class,
            'is_walk_in' => 'boolean',
            'visit_date' => 'date',
            'planned_check_in_at' => 'datetime',
            'planned_check_out_at' => 'datetime',
            'actual_check_in_at' => 'datetime',
            'actual_check_out_at' => 'datetime',
            'walk_in_authorized_at' => 'datetime',
            'evidence_photos' => 'array',
        ];
    }

    public function accessRequest(): BelongsTo
    {
        return $this->belongsTo(RoomAccessRequest::class, 'room_access_request_id');
    }

    public function operatorOnDuty(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_on_duty_id');
    }

    public function walkInAuthorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'walk_in_authorized_by');
    }

    public function walkInAuthorizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'walk_in_authorized_by');
    }

    public function events(): HasMany
    {
        return $this->hasMany(RoomVisitLogEvent::class)->orderBy('id');
    }

    /**
     * Determine if a currently checked-in visitor has exceeded their planned check-out time.
     */
    public function isCurrentlyOverdue(?Carbon $now = null): bool
    {
        $now ??= Carbon::now();

        if ($this->status === RoomVisitStatus::OVERDUE) {
            return true;
        }

        if ($this->status === RoomVisitStatus::CHECKED_IN && $this->planned_check_out_at !== null) {
            return $this->planned_check_out_at->lt($now);
        }

        return false;
    }

    /**
     * Alias for overdue check used in dashboard and views.
     */
    public function isOverdue(?Carbon $now = null): bool
    {
        return $this->isCurrentlyOverdue($now);
    }

    /**
     * Compute visit duration in minutes (actual check-in to actual check-out or now).
     */
    public function durationMinutes(): ?int
    {
        if (! $this->actual_check_in_at) {
            return null;
        }

        $end = $this->actual_check_out_at ?? Carbon::now();

        return (int) max(0, round($this->actual_check_in_at->floatDiffInMinutes($end)));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function normalizedEvidencePhotos(): array
    {
        return is_array($this->evidence_photos) ? array_values($this->evidence_photos) : [];
    }
}
