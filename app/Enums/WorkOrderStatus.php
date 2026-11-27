<?php

namespace App\Enums;

enum WorkOrderStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case ASSIGNED = 'assigned';
    case IN_PROGRESS = 'in_progress';
    case PENDING_APPROVAL = 'pending_approval';
    case COMPLETED = 'completed';
    case CLOSED = 'closed';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::SUBMITTED => 'Submitted',
            self::ASSIGNED => 'Assigned',
            self::IN_PROGRESS => 'In Progress',
            self::PENDING_APPROVAL => 'Pending Approval',
            self::COMPLETED => 'Completed',
            self::CLOSED => 'Closed',
            self::CANCELLED => 'Cancelled',
        };
    }

    /**
     * Canonical CM lifecycle (WORKFLOWS.md §A). Kanban columns derive from this.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::DRAFT => [self::SUBMITTED, self::CANCELLED],
            self::SUBMITTED => [self::ASSIGNED, self::IN_PROGRESS, self::CANCELLED],
            self::ASSIGNED => [self::IN_PROGRESS, self::SUBMITTED, self::CANCELLED],
            self::IN_PROGRESS => [self::PENDING_APPROVAL, self::COMPLETED, self::CLOSED],
            self::PENDING_APPROVAL => [self::COMPLETED, self::CLOSED, self::IN_PROGRESS],
            self::COMPLETED => [self::CLOSED, self::IN_PROGRESS],
            self::CLOSED, self::CANCELLED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    /**
     * Permission required to move a work order INTO this status.
     * Supervisor-level checkpoints use work-orders.assign.
     */
    public function requiredPermission(): string
    {
        return match ($this) {
            self::IN_PROGRESS, self::PENDING_APPROVAL, self::COMPLETED, self::CLOSED => 'work-orders.execute',
            default => 'work-orders.assign',
        };
    }

    /**
     * Statuses shown as Kanban columns (terminal CANCELLED is excluded).
     *
     * @return list<self>
     */
    public static function kanbanColumns(): array
    {
        return [
            self::DRAFT, self::SUBMITTED, self::ASSIGNED, self::IN_PROGRESS,
            self::PENDING_APPROVAL, self::COMPLETED, self::CLOSED,
        ];
    }
}
