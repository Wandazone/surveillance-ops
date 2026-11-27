<?php

namespace App\Enums;

enum StakeholderStatus: string
{
    case NOT_CONTACTED = 'not_contacted';
    case CONTACTED = 'contacted';
    case ACKNOWLEDGED = 'acknowledged';
    case IN_PROGRESS = 'in_progress';
    case MONITORING = 'monitoring';
    case RESOLVED = 'resolved';
    case NOT_REQUIRED = 'not_required';

    public function label(): string
    {
        return match ($this) {
            self::NOT_CONTACTED => 'Not Contacted',
            self::CONTACTED => 'Contacted',
            self::ACKNOWLEDGED => 'Acknowledged',
            self::IN_PROGRESS => 'In Progress',
            self::MONITORING => 'Monitoring',
            self::RESOLVED => 'Resolved',
            self::NOT_REQUIRED => 'Not Required',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NOT_CONTACTED => 'bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700',
            self::CONTACTED => 'bg-sky-50 text-sky-800 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800',
            self::ACKNOWLEDGED => 'bg-indigo-50 text-indigo-800 border border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800',
            self::IN_PROGRESS => 'bg-amber-50 text-amber-800 border border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            self::MONITORING => 'bg-purple-50 text-purple-800 border border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800',
            self::RESOLVED => 'bg-emerald-50 text-emerald-800 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            self::NOT_REQUIRED => 'bg-zinc-100 text-zinc-500 border border-zinc-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700',
        };
    }

    public function category(): string
    {
        return match ($this) {
            self::NOT_CONTACTED, self::CONTACTED => 'pending',
            self::ACKNOWLEDGED, self::IN_PROGRESS, self::MONITORING => 'active',
            self::RESOLVED, self::NOT_REQUIRED => 'resolved',
        };
    }

    public function isPending(): bool
    {
        return $this->category() === 'pending';
    }

    public function isActive(): bool
    {
        return $this->category() === 'active';
    }

    public function isResolved(): bool
    {
        return $this->category() === 'resolved';
    }
}
