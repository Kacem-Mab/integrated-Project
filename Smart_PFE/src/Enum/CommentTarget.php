<?php

namespace App\Enum;

enum CommentTarget: string
{
    case CODE = 'code';
    case DESIGN = 'design';
    case DATABASE = 'database';
    case OTHER = 'other';

    public function getLabel(): string
    {
        return match($this) {
            self::CODE => 'Code',
            self::DESIGN => 'Design',
            self::DATABASE => 'Database',
            self::OTHER => 'Other',
        };
    }

    public function getIcon(): string
    {
        return match($this) {
            self::CODE => '💻',
            self::DESIGN => '🎨',
            self::DATABASE => '🗄️',
            self::OTHER => '📝',
        };
    }
}
