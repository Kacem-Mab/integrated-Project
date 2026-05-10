<?php

namespace App\Service;

use App\Entity\Meeting;
use App\Enum\MeetingType;

/**
 * Service métier pour gérer la validation des meetings
 * 
 * Ce service contient la logique métier pure, sans dépendance
 * à la base de données ou au framework Symfony.
 */
class MeetingManager
{
    /**
     * Valide un meeting selon les règles métier
     * 
     * Règles appliquées :
     * 1. Le type de meeting est obligatoire
     * 2. Le projet est obligatoire
     * 3. Le lien de meeting n'est autorisé QUE si le type est ONLINE
     * 
     * @param Meeting $meeting Le meeting à valider
     * @return bool True si le meeting est valide
     * @throws \InvalidArgumentException Si une règle métier n'est pas respectée
     */
    public function validate(Meeting $meeting): bool
    {
        // Règle 1 : Le type de meeting est obligatoire
        if ($meeting->getMeetingType() === null) {
            throw new \InvalidArgumentException(
                'Le type de meeting est obligatoire'
            );
        }

        // Règle 2 : Le projet est obligatoire
        if ($meeting->getProject() === null) {
            throw new \InvalidArgumentException(
                'Le projet est obligatoire'
            );
        }

        // Règle 3 : Le lien n'est autorisé QUE pour les meetings ONLINE
        if ($meeting->hasOnlineLink() && !$meeting->isOnline()) {
            throw new \InvalidArgumentException(
                'Un lien de visioconférence ne peut être généré que pour un meeting de type ONLINE'
            );
        }

        // Si toutes les règles sont respectées
        return true;
    }

    /**
     * Génère un lien de meeting si les conditions sont remplies
     * 
     * @param Meeting $meeting Le meeting pour lequel générer un lien
     * @return string|null Le lien généré ou null si non applicable
     */
    public function generateMeetingLink(Meeting $meeting): ?string
    {
        // On ne génère un lien QUE si le type est ONLINE
        if (!$meeting->isOnline()) {
            return null;
        }

        // Génération d'un lien fictif (dans la vraie vie, on appellerait l'API Jitsi/Google Meet)
        $roomId = uniqid('meeting-', true);
        return sprintf('https://meet.example.com/%s', $roomId);
    }
}
