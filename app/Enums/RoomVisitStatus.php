<?php

namespace App\Enums;

enum RoomVisitStatus: string
{
    case SCHEDULED = 'scheduled';
    case CHECKED_IN = 'checked_in';
    case CHECKED_OUT = 'checked_out';
    case CANCELLED = 'cancelled';
    case OVERDUE = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::SCHEDULED => 'Scheduled',
            self::CHECKED_IN => 'Checked-in',
            self::CHECKED_OUT => 'Checked-out',
            self::CANCELLED => 'Cancelled',
            self::OVERDUE => 'Overdue',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SCHEDULED => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
            self::CHECKED_IN => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
            self::CHECKED_OUT => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700',
            self::CANCELLED => 'bg-zinc-100 text-zinc-600 border-zinc-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700',
            self::OVERDUE => 'bg-red-100 text-red-800 border-red-300 font-bold dark:bg-red-950/70 dark:text-red-200 dark:border-red-800',
        };
    }

    public function badgeClass(): string
    {
        return $this->badgeClasses();
    }
}
