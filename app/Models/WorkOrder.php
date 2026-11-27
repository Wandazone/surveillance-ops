<?php

namespace App\Models;

use App\Enums\WorkOrderPriority;
use App\Enums\WorkOrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'wo_number',
    'type',
    'status',
    'priority',
    'title',
    'description',
    'location_id',
    'asset_id',
    'incident_id',
    'ticket_id',
    'pm_schedule_id',
    'source_work_order_id',
    'scheduled_date',
    'due_date',
    'scheduled_period_key',
    'started_at',
    'diagnosis',
    'root_cause',
    'action_taken',
    'test_results',
    'final_condition',
    'parts_used',
    'waiting_parts_at',
    'created_by',
    'assigned_to',
    'operational_team_id',
    'operational_officer_id',
    'operational_assigned_at',
    'completed_at',
    'closed_at',
    'deleted_at',
    'deleted_by',
    'delete_reason',
])]
class WorkOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => WorkOrderStatus::class,
            'priority' => WorkOrderPriority::class,
            'scheduled_date' => 'date',
            'due_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'closed_at' => 'datetime',
            'waiting_parts_at' => 'datetime',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    public function ticket(): HasOne
    {
        return $this->hasOne(TechnicianTicket::class, 'work_order_id');
    }

    public function pmSchedule(): BelongsTo
    {
        return $this->belongsTo(PmSchedule::class, 'pm_schedule_id');
    }

    public function sourceWorkOrder(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_work_order_id');
    }

    public function derivedWorkOrders(): HasMany
    {
        return $this->hasMany(self::class, 'source_work_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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
        return $this->hasMany(WorkOrderEvent::class)->orderBy('id');
    }

    public function readinessItems(): HasMany
    {
        return $this->hasMany(OperatorReadinessItem::class, 'work_order_id');
    }

    public function checklists(): HasMany
    {
        return $this->hasMany(PmWorkOrderChecklist::class, 'work_order_id');
    }

    public function replacements(): HasMany
    {
        return $this->hasMany(EquipmentReplacement::class, 'work_order_id')->orderByDesc('created_at');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
