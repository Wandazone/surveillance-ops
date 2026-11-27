<?php

namespace App\Enums;

enum RequestStatus: string
{
    case DRAFT = 'draft';
    case SUBMITTED = 'submitted';
    case REVIEWED = 'reviewed';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
    case ISSUED = 'issued';
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
}
