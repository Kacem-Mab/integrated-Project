<?php

namespace App\Enum;

enum ProjectMemberStatus: string
{
    case PENDING = 'pending';
    case APPROVED = 'approved';
    case REJECTED = 'rejected';
}
