<?php

namespace App\Enum;

enum CommentableType: string
{
    case PROJECT = 'project';
    case SPRINT = 'sprint';
    case TASK = 'task';
}
