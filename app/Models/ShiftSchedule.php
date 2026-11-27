<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['shift_date', 'shift_team_id', 'shift_officer_id', 'scheduled_take_time', 'scheduled_end_time', 'actual_take_time', 'status', 'created_by', 'updated_by'])]
class ShiftSchedule extends Model
{
    protected function casts(): array
    {
        return [
            'shift_date' => 'date',
            'scheduled_take_time' => 'datetime',
            'scheduled_end_time' => 'datetime',
            'actual_take_time' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'shift_team_id');
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'shift_officer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function integratedHandover(): HasOne
    {
        return $this->hasOne(IntegratedHandover::class, 'current_schedule_id');
    }

    public function scopeScheduled(Builder $query): Builder
    {
        return $query->where('status', 'scheduled');
    }
}
