<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'incident_id',
    'evidence_id',
    'event_time',
    'camera_or_location',
    'action_tag',
    'description',
    'include_in_pdf',
    'sort_order',
    'created_by',
])]
class IncidentChronology extends Model
{
    protected $table = 'incident_chronologies';

    protected function casts(): array
    {
        return [
            'event_time' => 'datetime',
            'include_in_pdf' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function evidence(): BelongsTo
    {
        return $this->belongsTo(IncidentEvidence::class, 'evidence_id')->withTrashed();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
