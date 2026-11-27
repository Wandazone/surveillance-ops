<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'work_order_id',
    'task_key',
    'task_description',
    'is_mandatory',
    'requires_measurement',
    'measurement_unit',
    'measurement_value',
    'is_passed',
    'technician_notes',
    'checked_at',
    'checked_by',
])]
class PmWorkOrderChecklist extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'requires_measurement' => 'boolean',
            'is_passed' => 'boolean',
            'checked_at' => 'datetime',
        ];
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }
}
