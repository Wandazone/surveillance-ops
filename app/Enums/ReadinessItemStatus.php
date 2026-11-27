<?php

namespace App\Enums;

enum ReadinessItemStatus: string
{
    case NORMAL = 'normal';
    case PROBLEM = 'problem';
    case UNABLE_TO_CHECK = 'unable_to_check';

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => 'Normal',
            self::PROBLEM => 'Problem',
            self::UNABLE_TO_CHECK => 'Unable to Check',
        };
    }

    public function requiresFollowUp(): bool
    {
        return $this === self::PROBLEM || $this === self::UNABLE_TO_CHECK;
    }
}
