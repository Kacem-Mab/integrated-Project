<?php

namespace App\Enum;

enum MeetingType: string
{
    case ONLINE = 'online';
    case IN_PERSON = 'in_person';
    case PLANNING = 'planning';
    case TECHNICAL = 'technical';
}
