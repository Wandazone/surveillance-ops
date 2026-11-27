<?php

namespace App\Enums;

enum WorkOrderPriority: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case HIGH = 'high';
    case URGENT = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
