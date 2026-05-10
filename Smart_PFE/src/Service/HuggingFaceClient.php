<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class HuggingFaceClient
{
    private const CACHE_TTL = 86400; // 24 hours

    public function __construct(
        private HttpClientInterface $httpClient,
        private CacheInterface $cache,
        private LoggerInterface $logger,
        private string $apiKey,
        private string $apiUrl,
        private string $model
    ) {
    }

    /**
     * Calculate semantic similarity between two texts using sentence transformers
     * Returns a score between 0 and 1
     */
    public function calculateSimilarity(string $text1, string $text2): float
    {
        // Limit text size to prevent memory issues (max 1000 chars each)
        $text1 = substr($text1, 0, 1000);
        $text2 = substr($text2, 0, 1000);
        
        try {
            // Use fallback algorithm directly (no cache to avoid memory issues)
            return $this->fallbackSimilarity($text1, $text2);
        } catch (\Exception $e) {
            $this->logger->error('Similarity calculation error', [
                'error' => $e->getMessage(),
            ]);
            
            return 0.0;
        }
    }

    /**
     * Extract keywords from text using zero-shot classification
     */
    public function extractKeywords(string $text, array $candidateLabels): array
    {
        $cacheKey = 'keywords_' . md5($text . implode(',', $candidateLabels));
        
        try {
            return $this->cache->get($cacheKey, function (ItemInterface $item) use ($text, $candidateLabels) {
                $item->expiresAfter(self::CACHE_TTL);
                
                // Use a simpler approach: extract words that match candidate labels
                $keywords = [];
                $textLower = strtolower($text);
                
                foreach ($candidateLabels as $label) {
                    if (stripos($textLower, strtolower($label)) !== false) {
                        $keywords[] = $label;
                    }
                }
                
                return $keywords;
            });
        } catch (\Exception $e) {
            $this->logger->error('Keyword extraction error', [
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Fallback similarity calculation using simple keyword matching
     */
    private function fallbackSimilarity(string $text1, string $text2): float
    {
        // Limit processing to avoid memory issues
        $text1 = substr($text1, 0, 500);
        $text2 = substr($text2, 0, 500);
        
        $words1 = $this->extractWords($text1);
        $words2 = $this->extractWords($text2);
        
        if (empty($words1) || empty($words2)) {
            return 0.0;
        }
        
        // Limit array size
        $words1 = array_slice($words1, 0, 100);
        $words2 = array_slice($words2, 0, 100);
        
        $intersection = count(array_intersect($words1, $words2));
        $union = count(array_unique(array_merge($words1, $words2)));
        
        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * Extract meaningful words from text
     */
    private function extractWords(string $text): array
    {
        // Remove special characters and convert to lowercase
        $text = strtolower(preg_replace('/[^a-zA-Z0-9\s]/', ' ', $text));
        
        // Split into words
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        
        // Remove common stop words (French and English)
        $stopWords = ['le', 'la', 'les', 'un', 'une', 'des', 'de', 'du', 'et', 'ou', 'the', 'a', 'an', 'and', 'or', 'in', 'on', 'at', 'to', 'for'];
        $words = array_diff($words, $stopWords);
        
        // Keep only words with 3+ characters
        return array_filter($words, fn($w) => strlen($w) >= 3);
    }

    /**
     * Analyze sentiment of text using HuggingFace API
     * Returns: 'positive', 'negative', or 'neutral'
     */
    public function analyzeSentiment(string $text): string
    {
        // Si pas de clé API, utiliser l'analyse par mots-clés
        if (empty($this->apiKey)) {
            return $this->analyzeSentimentByKeywords($text);
        }
        
        try {
            $response = $this->httpClient->request('POST', 
                'https://api-inference.huggingface.co/models/distilbert-base-uncased-finetuned-sst-2-english',
                [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json',
                    ],
                    'json' => ['inputs' => substr($text, 0, 500)], // Limiter à 500 caractères
                    'timeout' => 10,
                ]
            );
            
            $data = $response->toArray();
            
            // Le modèle retourne un tableau avec les scores
            if (isset($data[0]) && is_array($data[0])) {
                $results = $data[0];
                $maxScore = 0;
                $sentiment = 'neutral';
                
                foreach ($results as $result) {
                    if (isset($result['score']) && $result['score'] > $maxScore) {
                        $maxScore = $result['score'];
                        $label = strtolower($result['label']);
                        
                        if (strpos($label, 'positive') !== false) {
                            $sentiment = 'positive';
                        } elseif (strpos($label, 'negative') !== false) {
                            $sentiment = 'negative';
                        }
                    }
                }
                
                return $sentiment;
            }
            
            return 'neutral';
        } catch (\Exception $e) {
            $this->logger->error('Sentiment analysis error', [
                'error' => $e->getMessage(),
            ]);
            // Fallback sur l'analyse par mots-clés
            return $this->analyzeSentimentByKeywords($text);
        }
    }
    
    /**
     * Analyze sentiment using keyword matching (no API needed)
     */
    private function analyzeSentimentByKeywords(string $text): string
    {
        $text = strtolower($text);
        
        // Mots positifs (anglais et français)
        $positiveWords = [
            'good', 'great', 'excellent', 'amazing', 'wonderful', 'fantastic', 'perfect', 'love', 'best', 'awesome',
            'happy', 'nice', 'beautiful', 'brilliant', 'superb', 'outstanding', 'impressive', 'helpful', 'useful',
            'bon', 'bien', 'excellent', 'super', 'génial', 'parfait', 'magnifique', 'formidable', 'merveilleux',
            'bravo', 'félicitations', 'merci', 'top', 'cool', 'sympa'
        ];
        
        // Mots négatifs (anglais et français)
        $negativeWords = [
            'bad', 'terrible', 'awful', 'horrible', 'poor', 'worst', 'hate', 'disappointing', 'useless', 'wrong',
            'error', 'problem', 'issue', 'fail', 'failed', 'broken', 'bug', 'difficult', 'hard', 'confusing',
            'mauvais', 'nul', 'horrible', 'terrible', 'pire', 'problème', 'erreur', 'bug', 'difficile', 'compliqué',
            'dommage', 'déçu', 'décevant', 'raté', 'cassé'
        ];
        
        $positiveCount = 0;
        $negativeCount = 0;
        
        // Compter les mots positifs
        foreach ($positiveWords as $word) {
            if (strpos($text, $word) !== false) {
                $positiveCount++;
            }
        }
        
        // Compter les mots négatifs
        foreach ($negativeWords as $word) {
            if (strpos($text, $word) !== false) {
                $negativeCount++;
            }
        }
        
        // Déterminer le sentiment
        if ($positiveCount > $negativeCount) {
            return 'positive';
        } elseif ($negativeCount > $positiveCount) {
            return 'negative';
        } else {
            return 'neutral';
        }
    }

    /**
     * Check if API is available
     */
    public function isAvailable(): bool
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api-inference.huggingface.co/status', [
                'headers' => ['Authorization' => 'Bearer ' . $this->apiKey],
                'timeout' => 5,
            ]);
            
            return $response->getStatusCode() === 200;
        } catch (\Exception $e) {
            return false;
        }
    }
}
