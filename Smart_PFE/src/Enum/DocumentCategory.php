<?php

namespace App\Enum;

enum DocumentCategory: string
{
    case PROPOSAL = 'proposal';
    case REPORT = 'report';
    case PRESENTATION = 'presentation';
    case CODE = 'code';
    case OTHER = 'other';
}
