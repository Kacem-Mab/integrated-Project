<?php

namespace App\Enum;

enum CommentImportance: string
{
    case LOW = 'low';
    case MEDIUM = 'medium';
    case URGENT = 'urgent';

    public function getLabel(): string
    {
        return match($this) {
            self::LOW => 'Low',
            self::MEDIUM => 'Medium',
            self::URGENT => 'Urgent',
        };
    }

    public function getIcon(): string
    {
        return match($this) {
            self::LOW => '🟢',
            self::MEDIUM => '🟡',
            self::URGENT => '🔴',
        };
    }

    public function getColor(): string
    {
        return match($this) {
            self::LOW => '#28a745',
            self::MEDIUM => '#ffc107',
            self::URGENT => '#dc3545',
        };
    }
}
