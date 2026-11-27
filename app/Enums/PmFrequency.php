<?php

namespace App\Enums;

enum PmFrequency: string
{
    case DAILY = 'daily';
    case WEEKLY = 'weekly';
    case MONTHLY = 'monthly';
    case QUARTERLY = 'quarterly';
    case ANNUAL = 'annual';

    public function label(): string
    {
        return match ($this) {
            self::DAILY => 'Harian (Daily)',
            self::WEEKLY => 'Mingguan (Weekly)',
            self::MONTHLY => 'Bulanan (Monthly)',
            self::QUARTERLY => 'Triwulan (Quarterly)',
            self::ANNUAL => 'Tahunan (Annual)',
        };
    }
}
