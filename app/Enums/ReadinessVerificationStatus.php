<?php

namespace App\Enums;

enum ReadinessVerificationStatus: string
{
    case NORMAL = 'normal';
    case PENDING = 'pending_verification';
    case VERIFIED = 'verified';

    public function label(): string
    {
        return match ($this) {
            self::NORMAL => 'Normal',
            self::PENDING => 'Pending Post-Repair Verification',
            self::VERIFIED => 'Verified Ready',
        };
    }
}
