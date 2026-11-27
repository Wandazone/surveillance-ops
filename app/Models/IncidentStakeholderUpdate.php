<?php

namespace App\Models;

use App\Enums\StakeholderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidentStakeholderUpdate extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'incident_stakeholder_id',
        'incident_id',
        'actor_id',
        'from_status',
        'to_status',
        'action_taken',
        'notes',
        'pic_name',
        'pic_contact',
        'attachment_url',
        'evidence_photos',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => StakeholderStatus::class,
            'to_status' => StakeholderStatus::class,
            'evidence_photos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(IncidentStakeholder::class, 'incident_stakeholder_id');
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
