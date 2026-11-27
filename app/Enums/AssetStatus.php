<?php

namespace App\Enums;

enum AssetStatus: string
{
    case OPERATIONAL = 'operational';
    case DEGRADED = 'degraded';
    case UNDER_MAINTENANCE = 'under_maintenance';
    case DAMAGED = 'damaged';
    case DISPOSED = 'disposed';

    public function label(): string
    {
        return match ($this) {
            self::OPERATIONAL => 'Operational',
            self::DEGRADED => 'Degraded Performance',
            self::UNDER_MAINTENANCE => 'Under Maintenance',
            self::DAMAGED => 'Damaged / Failed',
            self::DISPOSED => 'Disposed / Scrapped',
        };
    }
}
