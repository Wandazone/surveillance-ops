<?php

namespace App\Enums;

enum IncidentSeverity: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case CRITICAL = 'critical';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Default CM work order priority when an incident is escalated.
     */
    public function workOrderPriority(): WorkOrderPriority
    {
        return match ($this) {
            self::LOW => WorkOrderPriority::LOW,
            self::MEDIUM => WorkOrderPriority::MEDIUM,
            self::HIGH => WorkOrderPriority::HIGH,
            self::CRITICAL => WorkOrderPriority::URGENT,
        };
    }
}
