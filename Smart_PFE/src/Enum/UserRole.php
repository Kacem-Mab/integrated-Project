<?php

namespace App\Enum;

enum UserRole: string
{
    case ADMIN = 'admin';
    case STUDENT = 'student';
    case SUPERVISOR = 'supervisor';
    case ESTABLISHMENT = 'establishment';
}
