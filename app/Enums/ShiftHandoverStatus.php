<?php

namespace App\Enums;

enum ShiftHandoverStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case ACCEPTED = 'accepted';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Statuses that block a second handover for the same shift instance.
     *
     * @return list<string>
     */
    public static function blockingValues(): array
    {
        return [self::DRAFT->value, self::SUBMITTED->value, self::ACCEPTED->value];
    }
}
