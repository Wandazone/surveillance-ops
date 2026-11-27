<?php

namespace App\Enums;

enum IntegratedHandoverStatus: string
{
    case DRAFT = 'draft';
    case READY_FOR_HANDOVER = 'ready_for_handover';
    case ACKNOWLEDGED = 'acknowledged';
    case IN_PROGRESS = 'in_progress';
    case COMPLETED = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::READY_FOR_HANDOVER => 'Ready for Handover',
            self::ACKNOWLEDGED => 'Acknowledged',
            self::IN_PROGRESS => 'In Progress',
            self::COMPLETED => 'Completed',
        };
    }

    /**
     * Statuses that already consumed the takeover for this shift instance.
     *
     * @return list<string>
     */
    public static function claimedValues(): array
    {
        return [self::ACKNOWLEDGED->value, self::IN_PROGRESS->value, self::COMPLETED->value];
    }
}
