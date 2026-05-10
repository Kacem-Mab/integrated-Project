<?php

namespace App\Enum;

enum ProjectStatus: string
{
    case CREATED = 'created';
    case WAITING_SUPERVISOR = 'waiting_supervisor';
    case SUPERVISED = 'supervised';
    case WAITING_VALIDATION = 'waiting_validation';
    case IN_PROGRESS = 'in_progress';
    case SUSPENDED = 'suspended';
    case FINISHED = 'finished';
    case ARCHIVED = 'archived';
}
