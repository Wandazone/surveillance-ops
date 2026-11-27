<?php

namespace App\Enums;

enum TechnicianTicketStatus: string
{
    case OPEN = 'open';
    case IN_PROGRESS = 'in_progress';
    case PENDING = 'pending';
    case RESOLVED = 'resolved';
    case CLOSED = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::OPEN => 'Open / Waiting',
            self::IN_PROGRESS => 'In Progress',
            self::PENDING => 'Pending',
            self::RESOLVED => 'Awaiting Verification',
            self::CLOSED => 'Closed',
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::OPEN => in_array($target, [self::IN_PROGRESS, self::RESOLVED, self::CLOSED], true),
            self::IN_PROGRESS => in_array($target, [self::PENDING, self::RESOLVED, self::CLOSED], true),
            self::PENDING => in_array($target, [self::IN_PROGRESS, self::RESOLVED, self::CLOSED], true),
            self::RESOLVED => in_array($target, [self::IN_PROGRESS, self::CLOSED], true),
            self::CLOSED => in_array($target, [self::OPEN, self::IN_PROGRESS], true), // Reopen via Surveillance Engineer
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::OPEN => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            self::IN_PROGRESS => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800',
            self::PENDING => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-300 dark:border-orange-800',
            self::RESOLVED => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800',
            self::CLOSED => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
        };
    }
}
