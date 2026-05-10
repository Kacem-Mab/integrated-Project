<?php

namespace App\Enum;

enum CommentType: string
{
    case CORRECTION = 'correction';
    case SUGGESTION = 'suggestion';
    case VALIDATION = 'validation';
    case QUESTION = 'question';

    public function getLabel(): string
    {
        return match($this) {
            self::CORRECTION => 'Correction',
            self::SUGGESTION => 'Suggestion',
            self::VALIDATION => 'Validation',
            self::QUESTION => 'Question',
        };
    }

    public function getIcon(): string
    {
        return match($this) {
            self::CORRECTION => '🔧',
            self::SUGGESTION => '💡',
            self::VALIDATION => '✅',
            self::QUESTION => '❓',
        };
    }

    public function getColor(): string
    {
        return match($this) {
            self::CORRECTION => '#dc3545',
            self::SUGGESTION => '#ffc107',
            self::VALIDATION => '#28a745',
            self::QUESTION => '#17a2b8',
        };
    }
}
