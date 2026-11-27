<?php

namespace App\Enums;

enum DamageStatus: string
{
    case REPORTED = 'reported';
    case INSPECTED = 'inspected';
    case UNDER_REPAIR = 'under_repair';
    case WAITING_PART = 'waiting_part';
    case REPAIRED = 'repaired';
    case REPLACED = 'replaced';
    case RETURNED = 'returned';
    case SCRAPPED = 'scrapped';
    case CLOSED = 'closed';
}
