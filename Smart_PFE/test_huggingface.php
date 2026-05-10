<?php

/**
 * Test script for HuggingFace AI Service
 * 
 * Usage: php test_huggingface.php
 */

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpClient\HttpClient;
use Psr\Log\NullLogger;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

// Get API token
$apiToken = $_ENV['HF_API_TOKEN'] ?? null;

if (!$apiToken) {
    echo "❌ Error: HF_API_TOKEN not found in .env file\n";
    exit(1);
}

echo "🤖 Testing HuggingFace AI Service\n";
echo "================================\n\n";

// Create HTTP client
$httpClient = HttpClient::create();

// Create a simple logger that outputs to console
class ConsoleLogger extends Psr\Log\AbstractLogger {
    public function log($level, $message, array $context = []): void {
        echo "[{$level}] {$message}\n";
        if (!empty($context)) {
            echo "  Context: " . json_encode($context, JSON_PRETTY_PRINT) . "\n";
        }
    }
}

$logger = new ConsoleLogger();

// Create service instance
require_once __DIR__.'/src/Service/HuggingFaceService.php';
$service = new App\Service\HuggingFaceService($httpClient, $logger, $apiToken);

// Test cases
$testCases = [
    "Develop a REST API using PHP and Symfony framework with MySQL database",
    "Create a React frontend with TypeScript and integrate with backend API",
    "Implement user authentication and authorization using JWT tokens",
    "Build a mobile app using React Native for iOS and Android",
    "Set up CI/CD pipeline with Docker and Kubernetes deployment",
];

foreach ($testCases as $index => $description) {
    echo "Test Case " . ($index + 1) . ":\n";
    echo "Description: $description\n";
    echo "Extracting skills...\n";
    
    try {
        $skills = $service->extractSkills($description);
        
        if (empty($skills)) {
            echo "⚠️  No skills extracted\n";
        } else {
            echo "✓ Extracted " . count($skills) . " skills:\n";
            foreach ($skills as $skill) {
                $confidence = round($skill['confidence'] * 100);
                $bar = str_repeat('█', (int)($confidence / 5));
                echo "  - {$skill['skill']}: {$confidence}% {$bar}\n";
            }
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
}

echo "================================\n";
echo "✓ Test completed\n";
