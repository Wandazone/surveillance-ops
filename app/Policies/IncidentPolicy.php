<?php

namespace App\Policies;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;

class IncidentPolicy
{
    /**
     * Roles allowed to override the verified/closed lock for supervised corrections.
     *
     * @var list<string>
     */
    private const SUPERVISOR_OVERRIDE_ROLES = [
        'SRV Engineer',
        'Supervisor',
        'Admin',
        'Administrator',
        'Engineer',
        'Surveillance Engineer',
    ];

    public function viewAny(User $user): bool
    {
        return $user->can('incidents.view');
    }

    public function view(User $user, Incident $incident): bool
    {
        return $user->can('incidents.view');
    }

    public function manageEvidence(User $user, Incident $incident): bool
    {
        if (! $user->can('incidents.update')) {
            return false;
        }

        if ($incident->isLockedForEvidenceMutation()) {
            return $user->hasRole(self::SUPERVISOR_OVERRIDE_ROLES);
        }

        return true;
    }

    public function manageChronology(User $user, Incident $incident): bool
    {
        return $this->manageEvidence($user, $incident);
    }

    public function exportChronologyPdf(User $user, Incident $incident): bool
    {
        return $user->can('incidents.view');
    }

    public function isSupervisorOverride(User $user, Incident $incident): bool
    {
        return $incident->status === IncidentStatus::CLOSED || $incident->supervisor_verified_at !== null
            ? $user->hasRole(self::SUPERVISOR_OVERRIDE_ROLES)
            : false;
    }
}
