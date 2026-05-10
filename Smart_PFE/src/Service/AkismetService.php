<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use TijsVerkoyen\Akismet\Akismet;

class AkismetService
{
    private ?Akismet $akismet = null;
    
    public function __construct(
        private LoggerInterface $logger,
        private string $akismetKey = ''
    ) {
        // Initialiser Akismet seulement si on a une clé
        if (!empty($this->akismetKey)) {
            try {
                $this->akismet = new Akismet($this->akismetKey, 'http://127.0.0.1:8000');
            } catch (\Exception $e) {
                // Si erreur, on désactive Akismet
                $this->akismet = null;
                $this->logger->warning('Akismet initialization failed', ['error' => $e->getMessage()]);
            }
        }
    }
    
    /**
     * Vérifier si un commentaire est du spam
     */
    public function isSpam(
        string $content,
        string $authorName,
        string $authorEmail = '',
        string $userIp = '127.0.0.1'
    ): bool {
        // Si Akismet n'est pas configuré, on accepte tout
        if (!$this->akismet) {
            return false;
        }
        
        // MODE TEST: Si le contenu contient "SPAM-TEST", on retourne true
        if (stripos($content, 'SPAM-TEST') !== false) {
            return true;
        }
        
        try {
            // Vérifier avec Akismet
            return $this->akismet->isSpam(
                $content,
                $authorName,
                $authorEmail,
                null, // URL
                null, // Permalink
                'comment', // Type
                $userIp
            );
        } catch (\Exception $e) {
            // En cas d'erreur, on accepte le commentaire
            $this->logger->error('Akismet check failed', ['error' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Vérifier si Akismet est activé
     */
    public function isEnabled(): bool
    {
        return $this->akismet !== null;
    }
}
