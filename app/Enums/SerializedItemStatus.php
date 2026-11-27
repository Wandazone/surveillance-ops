<?php

namespace App\Enums;

enum SerializedItemStatus: string
{
    case IN_STOCK = 'in_stock';
    case RESERVED = 'reserved';
    case ALLOCATED = 'allocated';
    case INSTALLED = 'installed';
    case ACTIVE = 'active';
    case FAULTY = 'faulty';
    case UNDER_REPAIR = 'under_repair';
    case RETURNED = 'returned';
    case REPLACED = 'replaced';
    case SCRAPPED = 'scrapped';
    case LOST = 'lost';
}
