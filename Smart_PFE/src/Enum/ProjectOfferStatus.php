<?php

namespace App\Enum;

enum ProjectOfferStatus: string
{
    case DRAFT = 'draft';
    case OPEN = 'open';
    case PUBLISHED = 'published';
    case CLOSED = 'closed';
    case ASSIGNED = 'assigned';
}
