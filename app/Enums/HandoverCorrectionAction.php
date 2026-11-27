<?php

namespace App\Enums;

/**
 * Supervision actions recorded against a HandOver Shift record.
 *
 * Corrections are preferred over deletion: an operational record that already
 * happened keeps its identity, team, and actual time, and the correction is
 * written to `handover_corrections` as an append-only audit entry.
 */
enum HandoverCorrectionAction: string
{
    case CORRECTED = 'corrected';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::CORRECTED => 'Dikoreksi',
            self::CANCELLED => 'Dibatalkan',
        };
    }
}
