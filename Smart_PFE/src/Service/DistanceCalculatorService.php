<?php

namespace App\Service;

/**
 * Distance Calculator Service (Travail des collègues - Meetings)
 * Service temporaire pour éviter les erreurs
 */
class DistanceCalculatorService
{
    public function __construct(
        private string $googleMapsApiKey
    ) {}

    /**
     * Calculate distance between two addresses
     */
    public function calculateDistance(string $address1, string $address2): ?float
    {
        // Implementation par les collègues
        return null;
    }
}
