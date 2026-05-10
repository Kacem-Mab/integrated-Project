<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Google Gemini AI Service
 * Free tier: 15 requests per minute
 * Used for: AI suggestions + Vision OCR
 */
class GeminiService
{
    private const API_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private string $geminiApiKey,
        private string $geminiApiKeySecondary = ''
    ) {}

    /**
     * Check if Gemini API is configured
     */
    public function isConfigured(): bool
    {
        return !empty($this->geminiApiKey) && $this->geminiApiKey !== 'your_gemini_api_key_here';
    }

    /**
     * Get AI suggestions for a project based on title + description
     */
    public function getProjectSuggestions(string $title, string $description): string
    {
        if (!$this->isConfigured()) {
            return $this->getFallbackSuggestions($title, $description);
        }

        $prompt = "You are an expert PFE (Final Year Project) advisor. Analyze this student project and give 5 practical suggestions to improve it.\n\n"
            . "Project Title: {$title}\n"
            . "Description: {$description}\n\n"
            . "Give exactly 5 suggestions in this format:\n"
            . "1. **[Category]**: suggestion text\n"
            . "2. **[Category]**: suggestion text\n"
            . "etc.\n\n"
            . "Categories can be: Architecture, Security, Performance, UX/UI, Testing, Documentation, Scalability, Innovation.\n"
            . "Keep each suggestion under 2 sentences. Be specific and actionable. Answer in English.";

        $result = $this->callGemini($prompt);

        // If the API is busy, show fallback instead of an error message
        if (str_contains($result, 'Rate Limit')) {
            return $this->getFallbackSuggestions($title, $description) . "\n\n_🔄 (Real-time AI is currently busy, showing project best practices)_";
        }

        return $result;
    }

    /**
     * OCR: Extract text from a document (Image, PDF, or Text) using Gemini
     */
    public function extractTextFromDocument(string $filePath): string
    {
        if (!$this->isConfigured()) {
            return 'Gemini API key not configured.';
        }

        if (!file_exists($filePath)) {
            return 'File not found.';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($filePath);

        // Handle plain text files directly
        if ($mimeType === 'text/plain') {
            return file_get_contents($filePath);
        }

        // Supported visual types for Gemini Vision
        $supportedVisualTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
        if (!in_array($mimeType, $supportedVisualTypes)) {
            return 'Unsupported file type for OCR: ' . $mimeType;
        }

        $imageData = file_get_contents($filePath);
        $base64Data = base64_encode($imageData);

        try {
            $response = $this->doRequest('/gemini-2.5-flash', [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => "Extract ALL text from this file. Return only the extracted text, nothing else. If you can't read any text, say 'No text detected'."],
                            ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64Data]]
                        ]
                    ]
                ]
            ]);

            $data = $response->toArray(false);
            return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'No text extracted.';
        } catch (\Exception $e) {
            $this->logger->error('Gemini OCR error', ['error' => $e->getMessage()]);
            return 'OCR Error: ' . $e->getMessage();
        }
    }

    /**
     * Advanced Analysis: Describe document and check relevance to project
     */
    public function analyzeDocumentContent(string $filePath, string $projectTitle = '', string $projectDescription = ''): string
    {
        if (!$this->isConfigured()) {
            return 'Gemini API key not configured.';
        }

        if (!file_exists($filePath)) {
            return 'File not found.';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($filePath);

        $prompt = "Analyze this document strictly in the context of the student project: '{$projectTitle}'.\n"
                . "Project Context: {$projectDescription}\n\n"
                . "Tasks:\n"
                . "1. Provide a 2-sentence summary of what this document is.\n"
                . "2. **Relevance Check**: Is this document directly related and useful for this PFE project? Answer with [YES/NO/PARTIAL] and a 1-sentence explanation.\n\n"
                . "Answer in English concisely.";

        // If it's a plain text file, we can just send the text
        if ($mimeType === 'text/plain') {
            $textContext = file_get_contents($filePath);
            return $this->callGemini("Document Content:\n{$textContext}\n\n{$prompt}");
        }

        // For Visual files (Images, PDFs)
        $supportedVisualTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
        if (!in_array($mimeType, $supportedVisualTypes)) {
            return 'Analysis Error: File type ' . $mimeType . ' not supported for deep analysis.';
        }

        $imageData = file_get_contents($filePath);
        $base64Data = base64_encode($imageData);

        try {
            $response = $this->doRequest('/gemini-2.5-flash', [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            ['inline_data' => ['mime_type' => $mimeType, 'data' => $base64Data]]
                        ]
                    ]
                ]
            ]);

            $data = $response->toArray(false);
            return $data['candidates'][0]['content']['parts'][0]['text'] ?? 'No analysis available.';
        } catch (\Exception $e) {
            return 'Analysis Error: ' . $e->getMessage();
        }
    }

    /**
     * URL Verification: Check if a URL is valid and relevant to a project context
     */
    public function verifyUrl(string $url): string
    {
        if (!$this->isConfigured()) {
            return 'Gemini API not configured.';
        }

        $prompt = "You are a web safety and project management expert. Analyze this URL: {$url}\n\n"
            . "1. Is it a valid URL format?\n"
            . "2. What kind of website is it (e.g., documentation, tool, social media, junk)?\n"
            . "3. Is it generally safe and relevant for a student project environment?\n\n"
            . "Provide a short response (max 20 words). You MUST start your response with '✅' if it is safe and useful, or '⚠️' if it is risky, junk, or suspicious. Format: '[Emoji] [Brief Summary]'";

        return $this->callGemini($prompt);
    }

    /**
     * Call Gemini API for text generation
     */
    private function callGemini(string $prompt): string
    {
        try {
            $response = $this->doRequest('/gemini-2.5-flash', [
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ]
            ]);

            $data = $response->toArray(false);
            if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                return $data['candidates'][0]['content']['parts'][0]['text'];
            }

            if (isset($data['error']['message'])) {
                 return 'AI Error: ' . $data['error']['message'];
            }

            return '🔄 The AI is busy. Please try again in 1 minute.';
        } catch (\Exception $e) {
            $this->logger->error('Gemini API error', ['error' => $e->getMessage()]);
            if (str_contains($e->getMessage(), '429')) {
                return '🔄 The AI is very busy right now (Rate Limit). Please wait about 1 minute.';
            }
            return 'AI Error: ' . $e->getMessage();
        }
    }

    /**
     * Internal request helper with automatic failover to secondary key on 429 errors
     */
    private function doRequest(string $modelEndpoint, array $payload): \Symfony\Contracts\HttpClient\ResponseInterface
    {
        $keys = [$this->geminiApiKey];
        if (!empty($this->geminiApiKeySecondary)) {
            $keys[] = $this->geminiApiKeySecondary;
        }

        $lastException = null;
        foreach ($keys as $index => $key) {
            try {
                $response = $this->httpClient->request('POST',
                    self::API_URL . $modelEndpoint . ':generateContent?key=' . $key,
                    [
                        'headers' => ['Content-Type' => 'application/json'],
                        'json' => $payload,
                        'timeout' => 30,
                    ]
                );

                // Log the hit
                $this->logger->info('GEMINI_API_HIT', [
                    'key_index' => $index,
                    'endpoint' => $modelEndpoint,
                    'prompt_snippet' => isset($payload['contents'][0]['parts'][0]['text']) 
                        ? substr($payload['contents'][0]['parts'][0]['text'], 0, 50) . '...' 
                        : 'image_request'
                ]);

                // Check for 429
                if ($response->getStatusCode() === 429) {
                    $this->logger->warning('GEMINI_RATE_LIMIT_HIT', ['key_index' => $index]);
                    if ($index < count($keys) - 1) {
                        continue; // Try next key
                    }
                }

                return $response;
            } catch (\Exception $e) {
                $lastException = $e;
                if ($index < count($keys) - 1 && str_contains($e->getMessage(), '429')) {
                    continue; // Try next key
                }
                throw $e;
            }
        }

        throw $lastException ?? new \Exception('Unknown API error');
    }

    /**
     * Fallback suggestions when API is busy or no key set
     */
    private function getFallbackSuggestions(string $title, string $description): string
    {
        $cleanTitle = htmlspecialchars($title);
        $suggestions = "1. **[Architecture]**: Design a scalable and modular structure tailored for the **{$cleanTitle}** project requirements.\n\n";
        $suggestions .= "2. **[Documentation]**: Create comprehensive technical guides and user manuals specific to the **{$cleanTitle}** domain.\n\n";
        $suggestions .= "3. **[Testing]**: Implement a robust testing suite (Unit & Integration) covering the core logic of **{$cleanTitle}**.\n\n";
        $suggestions .= "4. **[Security]**: Apply industry-standard security protocols to protect sensitive data within **{$cleanTitle}**.\n\n";
        $suggestions .= "5. **[Innovation]**: Explore modern frameworks or AI-driven enhancements to give **{$cleanTitle}** a competitive edge.\n\n";

        return $suggestions;
    }
}
