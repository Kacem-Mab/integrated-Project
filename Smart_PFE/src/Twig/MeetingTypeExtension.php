<?php

namespace App\Twig;

use App\Enum\MeetingType;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class MeetingTypeExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('meeting_type_label', [$this, 'getMeetingTypeLabel']),
        ];
    }

    public function getMeetingTypeLabel(string $value): string
    {
        return match($value) {
            'online' => '💻 Online',
            'in_person' => '🏢 In-Person',
            default => ucfirst(str_replace('_', ' ', $value))
        };
    }
}
