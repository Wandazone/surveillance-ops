<?php

namespace App\Policies;

use App\Enums\TechnicianTicketStatus;
use App\Models\TechnicianTicket;
use App\Models\User;

class TechnicianTicketPolicy
{
    /**
     * Determine whether the user can view any technician tickets.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('technician-tickets.view');
    }

    /**
     * Determine whether the user can view the technician ticket.
     */
    public function view(User $user, TechnicianTicket $ticket): bool
    {
        if ($ticket->trashed()) {
            return $user->can('technician-tickets.restore') || $user->can('technician-tickets.manage');
        }

        return $user->can('technician-tickets.view');
    }

    /**
     * Determine whether the user can create technician tickets.
     */
    public function create(User $user): bool
    {
        return $user->can('technician-tickets.create');
    }

    /**
     * Determine whether the user can perform administrative data correction on the ticket.
     */
    public function correct(User $user, TechnicianTicket $ticket): bool
    {
        return $user->can('technician-tickets.manage');
    }

    /**
     * Determine whether the user can update the ticket.
     * Supervisors/Admins can edit any ticket.
     * Assigned technicians can only update their own assigned ticket if open/in-progress/pending.
     * Operators and other technicians are forbidden.
     */
    public function update(User $user, TechnicianTicket $ticket): bool
    {
        if ($user->can('technician-tickets.manage')) {
            return true;
        }

        if ($user->can('technician-tickets.execute')) {
            // Must be assigned technician and ticket cannot be closed without supervisor authority
            return $ticket->assigned_to === $user->id && $ticket->status !== TechnicianTicketStatus::CLOSED;
        }

        return false;
    }

    /**
     * Determine whether the user can soft-delete or cancel the ticket.
     */
    public function delete(User $user, TechnicianTicket $ticket): bool
    {
        return $user->can('technician-tickets.delete') || $user->can('technician-tickets.manage');
    }

    /**
     * Determine whether the user can restore a soft-deleted ticket.
     */
    public function restore(User $user, TechnicianTicket $ticket): bool
    {
        return $user->can('technician-tickets.restore') || $user->can('technician-tickets.manage');
    }

    /**
     * Determine whether the user can permanently force-delete the ticket.
     * Completed/closed tickets or tickets with audit histories are protected from permanent deletion.
     */
    public function forceDelete(User $user, TechnicianTicket $ticket): bool
    {
        return false;
    }
}
