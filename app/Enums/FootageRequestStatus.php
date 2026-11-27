<?php

namespace App\Enums;

enum FootageRequestStatus: string
{
    case SUBMITTED = 'submitted';
    case VERIFICATION = 'verification';
    case APPROVAL = 'approval';
    case PROCESSING = 'processing';
    case READY_FOR_REVIEW = 'ready_for_review';
    case DELIVERED = 'delivered';
    case COMPLETED = 'completed';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Submitted',
            self::VERIFICATION => 'Verification',
            self::APPROVAL => 'Approval',
            self::PROCESSING => 'Processing',
            self::READY_FOR_REVIEW => 'Ready for Review',
            self::DELIVERED => 'Delivered',
            self::COMPLETED => 'Completed',
            self::REJECTED => 'Rejected',
        };
    }

    /**
     * Canonical workflow:
     * Submitted -> Verification -> Approval -> Processing -> Ready for Review -> Delivered -> Completed / Rejected.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::SUBMITTED => [self::VERIFICATION, self::APPROVAL, self::PROCESSING, self::REJECTED],
            self::VERIFICATION => [self::APPROVAL, self::PROCESSING, self::REJECTED],
            self::APPROVAL => [self::PROCESSING, self::REJECTED],
            self::PROCESSING => [self::READY_FOR_REVIEW, self::REJECTED],
            self::READY_FOR_REVIEW => [self::DELIVERED, self::PROCESSING, self::REJECTED],
            self::DELIVERED => [self::COMPLETED],
            self::COMPLETED, self::REJECTED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isApprovedForRelease(): bool
    {
        return in_array($this, [
            self::PROCESSING,
            self::READY_FOR_REVIEW,
            self::DELIVERED,
            self::COMPLETED,
        ], true);
    }

    /**
     * @return list<string>
     */
    public static function openValues(): array
    {
        return [
            self::SUBMITTED->value,
            self::VERIFICATION->value,
            self::APPROVAL->value,
            self::PROCESSING->value,
            self::READY_FOR_REVIEW->value,
            self::DELIVERED->value,
        ];
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
            self::VERIFICATION => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
            self::APPROVAL => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
            self::PROCESSING => 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/50 dark:text-orange-300 dark:border-orange-800',
            self::READY_FOR_REVIEW => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
            self::DELIVERED => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800',
            self::COMPLETED => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
            self::REJECTED => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800',
        };
    }

    public function badgeClass(): string
    {
        return $this->badgeClasses();
    }
}
