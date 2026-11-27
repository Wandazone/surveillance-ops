<?php

namespace App\Models;

use App\Enums\StakeholderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IncidentStakeholder extends Model
{
    use HasFactory;

    /**
     * The 7 predefined enterprise stakeholder departments.
     *
     * @var array<string, string>
     */
    public const STANDARD_DEPARTMENTS = [
        'Department Estate' => 'Infrastructure-related matters',
        'UMT' => 'Utilities',
        'PHD' => 'Department-specific operational matters',
        'Infra' => 'Electrical matters',
        'CSD' => 'Tenant relations and coordination',
        'BKO' => 'Coordination with on-duty police',
        'OHSS' => 'Safety and environmental impacts',
    ];

    protected $fillable = [
        'incident_id',
        'department',
        'department_description',
        'pic_name',
        'pic_contact',
        'status',
        'escalated_at',
        'acknowledged_at',
        'action_summary',
        'resolution_notes',
        'resolved_at',
        'attachment_url',
        'evidence_photos',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => StakeholderStatus::class,
            'escalated_at' => 'datetime',
            'acknowledged_at' => 'datetime',
            'resolved_at' => 'datetime',
            'evidence_photos' => 'array',
        ];
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function updates(): HasMany
    {
        return $this->hasMany(IncidentStakeholderUpdate::class, 'incident_stakeholder_id')->latest('id');
    }

    public function isStandard(): bool
    {
        return array_key_exists($this->department, self::STANDARD_DEPARTMENTS);
    }
}
