<?php

namespace App\Enums;

enum PmScheduleStatus: string
{
    case ACTIVE = 'active';
    case PAUSED = 'paused';
    case RETIRED = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Active',
            self::PAUSED => 'Paused',
            self::RETIRED => 'Retired',
        };
    }
}
