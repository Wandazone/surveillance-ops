<?php

namespace App\Models;

use App\Enums\ShiftHandoverStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'from_shift_id', 'to_shift_id', 'shift_date', 'outgoing_operator_id', 'incoming_operator_id',
    'outgoing_team_id', 'outgoing_officer_id', 'incoming_team_id', 'incoming_officer_id',
    'status', 'checklist', 'notes', 'rejection_reason', 'submitted_at', 'accepted_at', 'rejected_at',
])]
class ShiftHandover extends Model
{
    /**
     * Standard control-room checklist keys captured at handover.
     *
     * @var array<string, string>
     */
    public const CHECKLIST_ITEMS = [
        'monitors_operational' => 'All monitors / video wall operational',
        'vms_recording' => 'VMS / NVR recording verified',
        'network_status_checked' => 'Network & PoE switch status checked',
        'ups_power_checked' => 'UPS / power status checked',
        'open_incidents_briefed' => 'Open incidents briefed to incoming operator',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShiftHandoverStatus::class,
            'checklist' => 'array',
            'shift_date' => 'date',
            'submitted_at' => 'datetime',
            'accepted_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function fromShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'from_shift_id');
    }

    public function toShift(): BelongsTo
    {
        return $this->belongsTo(Shift::class, 'to_shift_id');
    }

    public function outgoingOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'outgoing_operator_id');
    }

    public function incomingOperator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'incoming_operator_id');
    }

    public function outgoingTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'outgoing_team_id');
    }

    public function outgoingOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'outgoing_officer_id');
    }

    public function incomingTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'incoming_team_id');
    }

    public function incomingOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'incoming_officer_id');
    }

    public function carriedIncidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, 'shift_handover_incidents')
            ->withPivot(['status_snapshot', 'severity_snapshot']);
    }
}
