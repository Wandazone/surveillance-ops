<?php

namespace App\Enums;

enum TicketPendingReason: string
{
    case WAITING_FOR_SPARE_PART = 'Waiting for Spare Part';
    case WAITING_FOR_APPROVAL = 'Waiting for Approval';
    case WAITING_FOR_VENDOR = 'Waiting for Vendor';
    case WAITING_FOR_ACCESS = 'Waiting for Access';
    case WAITING_FOR_SCHEDULE = 'Waiting for Schedule';
    case EQUIPMENT_UNAVAILABLE = 'Equipment Unavailable';
    case REQUIRES_FURTHER_INSPECTION = 'Requires Further Inspection';
    case OTHER = 'Other';

    public function label(): string
    {
        return $this->value;
    }
}
