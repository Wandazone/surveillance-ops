<?php

namespace App\Enums;

enum TicketSourceType: string
{
    case OPERATOR_COMPLAINT = 'OPERATOR_COMPLAINT';
    case SHIFT_CHECKLIST = 'SHIFT_CHECKLIST';

    public function label(): string
    {
        return match ($this) {
            self::OPERATOR_COMPLAINT => 'Operator Complaint / Finding',
            self::SHIFT_CHECKLIST => 'Shift Checklist Finding',
        };
    }
}
