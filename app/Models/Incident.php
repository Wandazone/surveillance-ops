<?php

namespace App\Models;

use App\Casts\SafeIncidentTypeCast;
use App\Enums\FootageAvailability;
use App\Enums\IncidentSeverity;
use App\Enums\IncidentStatus;
use App\Enums\IncidentType;
use App\Enums\StakeholderStatus;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'incident_number', 'shift_id', 'shift_date', 'location_id', 'reported_by', 'operational_team_id', 'operational_officer_id', 'operational_assigned_at', 'incident_type', 'severity',
    'status', 'equipment_reference', 'title', 'description', 'resolution_notes',
    'footage_availability', 'footage_storage_location', 'footage_reference', 'footage_time_range',
    'evidence_photos',
    'occurred_at', 'escalated_at', 'resolved_at', 'closed_at',
    'supervisor_verified_at', 'supervisor_verified_by',
])]
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'incident_type' => SafeIncidentTypeCast::class,
            'severity' => IncidentSeverity::class,
            'status' => IncidentStatus::class,
            'footage_availability' => FootageAvailability::class,
            'evidence_photos' => 'array',
            'shift_date' => 'date',
            'occurred_at' => 'datetime',
            'escalated_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'supervisor_verified_at' => 'datetime',
        ];
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function operationalTeam(): BelongsTo
    {
        return $this->belongsTo(ShiftTeam::class, 'operational_team_id');
    }

    public function operationalOfficer(): BelongsTo
    {
        return $this->belongsTo(ShiftOfficer::class, 'operational_officer_id');
    }

    public function workOrder(): HasOne
    {
        return $this->hasOne(WorkOrder::class);
    }

    public function technicianTicket(): HasOne
    {
        return $this->hasOne(TechnicianTicket::class);
    }

    public function technicianTickets(): HasMany
    {
        return $this->hasMany(TechnicianTicket::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(IncidentEvent::class)->orderBy('id');
    }

    public function stakeholders(): HasMany
    {
        return $this->hasMany(IncidentStakeholder::class)->orderBy('id');
    }

    public function stakeholderUpdates(): HasMany
    {
        return $this->hasMany(IncidentStakeholderUpdate::class)->latest('id');
    }

    public function supervisorVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_verified_by');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(IncidentEvidence::class)->latest('id');
    }

    /**
     * Alias for Laravel scoped route-model binding because Str::plural('evidence') is 'evidence'.
     */
    public function evidence(): HasMany
    {
        return $this->evidences();
    }

    public function chronologies(): HasMany
    {
        return $this->hasMany(IncidentChronology::class)
            ->orderBy('event_time')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Whether incident evidence and chronology mutations are locked for regular operators.
     */
    public function isLockedForEvidenceMutation(): bool
    {
        return $this->status === IncidentStatus::CLOSED;
    }

    /**
     * Check if any stakeholder has pending actions (not resolved or not required).
     */
    public function hasPendingStakeholders(): bool
    {
        return $this->stakeholders()
            ->whereNotIn('status', [StakeholderStatus::RESOLVED->value, StakeholderStatus::NOT_REQUIRED->value, StakeholderStatus::NOT_CONTACTED->value])
            ->exists();
    }

    /**
     * Ensures all 7 standard enterprise stakeholder rows exist for this incident.
     */
    public function ensureStandardStakeholdersInitialized(): void
    {
        foreach (IncidentStakeholder::STANDARD_DEPARTMENTS as $dept => $desc) {
            $this->stakeholders()->firstOrCreate(
                ['department' => $dept],
                [
                    'department_description' => $desc,
                    'status' => StakeholderStatus::NOT_CONTACTED,
                ]
            );
        }
    }

    /**
     * Return all evidence photos recorded on this incident.
     *
     * @return array<int, array<string, mixed>>
     */
    public function normalizedEvidencePhotos(): array
    {
        return is_array($this->evidence_photos) ? array_values($this->evidence_photos) : [];
    }

    /**
     * Raw string key for incident_type (safe for active, legacy, or unknown DB values).
     */
    public function incidentTypeKey(): string
    {
        $type = $this->incident_type;

        if ($type instanceof IncidentType) {
            return $type->value;
        }

        return trim((string) $type);
    }

    /**
     * Human-readable label for incident_type with fallback for historical or unrecognized values.
     */
    public function incidentTypeLabel(): string
    {
        return IncidentType::labelFor($this->incident_type);
    }

    /**
     * Whether this incident type belongs to technical CCTV/infrastructure disruption.
     */
    public function incidentTypeSuggestsWorkOrder(): bool
    {
        return $this->incident_type instanceof IncidentType && $this->incident_type->suggestsWorkOrder();
    }

    /**
     * @param  Builder<Incident>  $query
     * @return Builder<Incident>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', IncidentStatus::openValues());
    }
}
