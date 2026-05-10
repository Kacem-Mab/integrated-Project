<?php

namespace App\Service;

use Psr\Log\LoggerInterface;

/**
 * Service de filtrage de contenu
 * Détecte le spam, gibberish et contenu inapproprié
 */
class ContentFilterService
{
    // Mots de spam courants
    private const SPAM_KEYWORDS = [
        'viagra', 'cialis', 'casino', 'lottery', 'winner', 'prize',
        'click here', 'buy now', 'limited offer', 'act now',
        'free money', 'make money fast', 'work from home'
    ];

    // Mots inappropriés (liste basique)
    private const INAPPROPRIATE_WORDS = [
        'spam', 'scam', 'hack', 'phishing'
    ];

    // Mots à censurer (bad words)
    private const BAD_WORDS = [
        'damn', 'hell', 'crap', 'stupid', 'idiot', 'fool',
        'hate', 'kill', 'die', 'suck', 'shit', 'fuck',
        'ass', 'bitch', 'bastard', 'dick', 'pussy'
    ];

    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Filtre un contenu pour détecter du contenu inapproprié
     */
    public function filterContent(string $content): array
    {
        $warnings = [];
        $isClean = true;

        // Vérifier le spam
        if ($this->containsSpam($content)) {
            $warnings[] = 'Spam keywords detected';
            $isClean = false;
        }

        // Vérifier le gibberish
        if ($this->isGibberish($content)) {
            $warnings[] = 'Gibberish or meaningless content detected';
            $isClean = false;
        }

        // Vérifier le contenu inapproprié
        if ($this->containsInappropriateContent($content)) {
            $warnings[] = 'Inappropriate content detected';
            $isClean = false;
        }

        $this->logger->info('ContentFilterService::filterContent', [
            'isClean' => $isClean,
            'warnings' => $warnings
        ]);
        
        return [
            'isClean' => $isClean,
            'filtered' => $content,
            'warnings' => $warnings
        ];
    }

    /**
     * Vérifie si un contenu est du gibberish (charabia)
     * Détecte les textes sans sens, trop courts, ou avec trop de caractères répétés
     */
    public function isGibberish(string $content): bool
    {
        // Nettoyer le contenu
        $content = trim($content);

        // Contenu vide (vraiment vide seulement)
        if (strlen($content) < 1) {
            return true;
        }

        // Contenu trop court: moins de 2 mots ET moins de 3 caractères (ex: "a", "ab")
        $words = preg_split('/\s+/', $content);
        if (count($words) < 2 && strlen($content) < 3) {
            return true;
        }

        // Détection de caractères répétés (ex: "aaaaaaa", "111111")
        if (preg_match('/(.)\1{5,}/', $content)) {
            return true;
        }

        // Détection de patterns répétitifs (ex: "asdasdasd")
        if (preg_match('/(.{2,})\1{3,}/', $content)) {
            return true;
        }

        // Ratio voyelles/consonnes anormal (pour textes en langues latines)
        $vowels = preg_match_all('/[aeiouAEIOU]/', $content);
        $consonants = preg_match_all('/[bcdfghjklmnpqrstvwxyzBCDFGHJKLMNPQRSTVWXYZ]/', $content);
        $totalLetters = $vowels + $consonants;

        if ($totalLetters > 10) {
            $vowelRatio = $vowels / $totalLetters;
            // Ratio anormal (moins de 10% ou plus de 70% de voyelles)
            if ($vowelRatio < 0.1 || $vowelRatio > 0.7) {
                return true;
            }
        }

        // Trop de caractères spéciaux
        $specialChars = preg_match_all('/[^a-zA-Z0-9\s]/', $content);
        if ($totalLetters > 0 && ($specialChars / strlen($content)) > 0.5) {
            return true;
        }

        // Contenu qui ressemble à du spam keyboard (ex: "asdfghjkl")
        $keyboardPatterns = [
            'qwerty', 'asdfgh', 'zxcvbn', 'qazwsx', 'qwertyuiop',
            'asdfghjkl', 'zxcvbnm', '123456', 'abcdef'
        ];
        
        $lowerContent = strtolower($content);
        foreach ($keyboardPatterns as $pattern) {
            if (strpos($lowerContent, $pattern) !== false && strlen($content) < 20) {
                return true;
            }
        }

        return false;
    }

    /**
     * Vérifie si un contenu contient des mots de spam
     */
    public function containsSpam(string $content): bool
    {
        $lowerContent = strtolower($content);
        
        foreach (self::SPAM_KEYWORDS as $keyword) {
            if (strpos($lowerContent, $keyword) !== false) {
                $this->logger->warning('Spam keyword detected', ['keyword' => $keyword]);
                return true;
            }
        }
        
        return false;
    }

    /**
     * Vérifie si un contenu contient des mots inappropriés
     */
    public function containsInappropriateContent(string $content): bool
    {
        $lowerContent = strtolower($content);
        
        foreach (self::INAPPROPRIATE_WORDS as $word) {
            if (strpos($lowerContent, $word) !== false) {
                $this->logger->warning('Inappropriate word detected', ['word' => $word]);
                return true;
            }
        }
        
        return false;
    }

    /**
     * Nettoie un contenu en supprimant les caractères dangereux
     */
    public function sanitize(string $content): string
    {
        // Supprimer les balises HTML
        $content = strip_tags($content);
        
        // Supprimer les caractères de contrôle
        $content = preg_replace('/[\x00-\x1F\x7F]/u', '', $content);
        
        // Normaliser les espaces
        $content = preg_replace('/\s+/', ' ', $content);
        
        return trim($content);
    }

    /**
     * Calcule un score de qualité du contenu (0-100)
     */
    public function getQualityScore(string $content): int
    {
        $score = 100;

        // Pénalités
        if ($this->isGibberish($content)) {
            $score -= 50;
        }
        
        if ($this->containsSpam($content)) {
            $score -= 30;
        }
        
        if ($this->containsInappropriateContent($content)) {
            $score -= 20;
        }

        // Bonus pour contenu de qualité
        $wordCount = str_word_count($content);
        if ($wordCount > 10) {
            $score += 10;
        }
        
        if ($wordCount > 50) {
            $score += 10;
        }

        return max(0, min(100, $score));
    }

    /**
     * Filtre et censure les mots inappropriés dans un texte
     * Remplace les bad words par des astérisques
     */
    public function filterBadWords(string $content): string
    {
        if (empty($content)) {
            return $content;
        }

        $filtered = $content;
        
        foreach (self::BAD_WORDS as $badWord) {
            // Créer un pattern pour détecter le mot (insensible à la casse)
            $pattern = '/\b' . preg_quote($badWord, '/') . '\b/i';
            
            // Remplacer par des astérisques (garder la première lettre)
            $replacement = $badWord[0] . str_repeat('*', strlen($badWord) - 1);
            
            $filtered = preg_replace($pattern, $replacement, $filtered);
        }

        // Logger si des mots ont été filtrés
        if ($filtered !== $content) {
            $this->logger->info('Bad words filtered from content');
        }

        return $filtered;
    }
}
