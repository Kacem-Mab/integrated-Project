<?php

namespace App\Service;

use App\Entity\Meeting;
use Psr\Log\LoggerInterface;

/**
 * Service pour générer des liens Jitsi Meet GRATUITS
 * Pas besoin d'API, pas de configuration, 100% gratuit !
 */
class JitsiMeetingService
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Génère un lien Jitsi Meet unique pour une réunion
     * 
     * @param Meeting $meeting L'entité Meeting
     * @return string Le lien Jitsi Meet généré
     */
    public function generateMeetLink(Meeting $meeting): string
    {
        try {
            // Créer un nom de salle unique basé sur le projet et l'ID du meeting
            $projectTitle = $this->sanitizeRoomName($meeting->getProject()?->getTitle() ?? 'Meeting');
            $meetingId = $meeting->getId();
            $randomString = bin2hex(random_bytes(4)); // 8 caractères aléatoires
            
            // Format: ProjectName-MeetingID-RandomString
            $roomName = sprintf('%s-%d-%s', $projectTitle, $meetingId, $randomString);
            
            // Générer le lien Jitsi Meet
            $meetLink = 'https://meet.jit.si/' . $roomName;
            
            $this->logger->info('Jitsi Meet link generated successfully', [
                'meeting_id' => $meeting->getId(),
                'meet_link' => $meetLink,
                'room_name' => $roomName
            ]);
            
            return $meetLink;
            
        } catch (\Exception $e) {
            $this->logger->error('Failed to generate Jitsi Meet link', [
                'meeting_id' => $meeting->getId(),
                'error' => $e->getMessage()
            ]);
            throw new \RuntimeException('Failed to generate Jitsi Meet link: ' . $e->getMessage());
        }
    }

    /**
     * Nettoie le nom du projet pour créer un nom de salle valide
     * 
     * @param string $name Le nom à nettoyer
     * @return string Le nom nettoyé
     */
    private function sanitizeRoomName(string $name): string
    {
        // Convertir en minuscules
        $name = strtolower($name);
        
        // Remplacer les espaces et caractères spéciaux par des tirets
        $name = preg_replace('/[^a-z0-9]+/', '-', $name);
        
        // Supprimer les tirets en début et fin
        $name = trim($name, '-');
        
        // Limiter à 30 caractères
        $name = substr($name, 0, 30);
        
        return $name ?: 'meeting';
    }

    /**
     * Vérifie si le service est disponible (toujours true pour Jitsi)
     * 
     * @return bool Toujours true
     */
    public function isConfigured(): bool
    {
        return true; // Jitsi est toujours disponible, pas de configuration nécessaire !
    }
}
