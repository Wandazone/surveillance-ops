<?php

namespace App\Enums;

enum RoomAccessRequestStatus: string
{
    case SUBMITTED = 'submitted';
    case HOST_VERIFICATION = 'host_verification';
    case SECURITY_REVIEW = 'security_review';
    case AUTHORIZED_APPROVAL = 'authorized_approval';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case SCHEDULED = 'scheduled';

    public function label(): string
    {
        return match ($this) {
            self::SUBMITTED => 'Submitted',
            self::HOST_VERIFICATION => 'Host Verification',
            self::SECURITY_REVIEW => 'Security Review',
            self::AUTHORIZED_APPROVAL => 'Authorized Approval',
            self::APPROVED => 'Approved',
            self::REJECTED => 'Rejected',
            self::SCHEDULED => 'Scheduled',
        };
    }

    /**
     * Single-level Operator approval workflow:
     * Submitted -> Approved (by Operator) / Rejected -> Scheduled.
     * Legacy intermediate states also transition directly to Approved / Rejected / Scheduled.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::SUBMITTED => [self::APPROVED, self::SCHEDULED, self::REJECTED, self::HOST_VERIFICATION, self::SECURITY_REVIEW],
            self::HOST_VERIFICATION => [self::APPROVED, self::SCHEDULED, self::REJECTED, self::SECURITY_REVIEW, self::AUTHORIZED_APPROVAL],
            self::SECURITY_REVIEW => [self::APPROVED, self::SCHEDULED, self::REJECTED, self::AUTHORIZED_APPROVAL],
            self::AUTHORIZED_APPROVAL => [self::APPROVED, self::SCHEDULED, self::REJECTED],
            self::APPROVED => [self::SCHEDULED],
            self::SCHEDULED, self::REJECTED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isApproved(): bool
    {
        return in_array($this, [self::APPROVED, self::SCHEDULED], true);
    }

    /**
     * @return list<string>
     */
    public static function pendingValues(): array
    {
        return [
            self::SUBMITTED->value,
            self::HOST_VERIFICATION->value,
            self::SECURITY_REVIEW->value,
            self::AUTHORIZED_APPROVAL->value,
        ];
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SUBMITTED => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800',
            self::HOST_VERIFICATION => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800',
            self::SECURITY_REVIEW => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800',
            self::AUTHORIZED_APPROVAL => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800',
            self::APPROVED => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800',
            self::SCHEDULED => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/50 dark:text-teal-300 dark:border-teal-800',
            self::REJECTED => 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800',
        };
    }

    public function badgeClass(): string
    {
        return $this->badgeClasses();
    }
}
