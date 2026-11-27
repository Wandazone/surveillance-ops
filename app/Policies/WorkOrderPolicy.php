<?php

namespace App\Policies;

use App\Enums\WorkOrderStatus;
use App\Models\User;
use App\Models\WorkOrder;

class WorkOrderPolicy
{
    /**
     * Determine whether the user can view any work orders.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('work-orders.view');
    }

    /**
     * Determine whether the user can view the work order.
     */
    public function view(User $user, WorkOrder $workOrder): bool
    {
        if ($workOrder->trashed()) {
            return $user->can('work-orders.restore') || $user->can('work-orders.manage');
        }

        return $user->can('work-orders.view');
    }

    /**
     * Determine whether the user can create work orders.
     */
    public function create(User $user): bool
    {
        return $user->can('work-orders.create');
    }

    /**
     * Determine whether the user can perform administrative data correction on the work order.
     */
    public function correct(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('work-orders.manage');
    }

    /**
     * Determine whether the user can update the work order.
     * Supervisors/Admins can edit any work order.
     * Assigned technicians can only update technical repair details of their own assigned work order.
     * Operators and other technicians are forbidden.
     */
    public function update(User $user, WorkOrder $workOrder): bool
    {
        if ($user->can('work-orders.manage')) {
            return true;
        }

        if ($user->can('work-orders.execute')) {
            return $workOrder->assigned_to === $user->id && $workOrder->status !== WorkOrderStatus::CLOSED;
        }

        return false;
    }

    /**
     * Determine whether the user can soft-delete or cancel the work order.
     */
    public function delete(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('work-orders.delete') || $user->can('work-orders.manage');
    }

    /**
     * Determine whether the user can restore a soft-deleted work order.
     */
    public function restore(User $user, WorkOrder $workOrder): bool
    {
        return $user->can('work-orders.restore') || $user->can('work-orders.manage');
    }

    /**
     * Determine whether the user can permanently force-delete the work order.
     * Completed/closed work orders or work orders with history are protected.
     */
    public function forceDelete(User $user, WorkOrder $workOrder): bool
    {
        return false;
    }
}
