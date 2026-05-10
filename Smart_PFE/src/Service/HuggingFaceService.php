<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class HuggingFaceService
{
    private const API_BASE = 'https://api-inference.huggingface.co/models/';
    private const MODEL = 'Falconsai/text_summarization'; // Simpler model that's always loaded
    
    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        private string $hfApiToken
    ) {
    }

    /**
     * Extract skills/keywords from text using HuggingFace AI
     * 
     * @param string $text The text to analyze (sprint description/goal)
     * @return array Array of skills with confidence scores
     */
    public function extractSkills(string $text): array
    {
        if (empty(trim($text))) {
            return [];
        }

        try {
            // Predefined skill categories to look for
            $candidateLabels = [
                'PHP', 'JavaScript', 'Python', 'Java', 'C++', 'C#', 'Ruby', 'Go',
                'React', 'Vue', 'Angular', 'Symfony', 'Laravel', 'Django', 'Spring',
                'Database', 'SQL', 'MySQL', 'PostgreSQL', 'MongoDB', 'Redis',
                'API', 'REST', 'GraphQL', 'Microservices', 'Docker', 'Kubernetes',
                'Frontend', 'Backend', 'Full Stack', 'DevOps', 'Testing', 'QA',
                'UI/UX', 'Design', 'Mobile', 'Android', 'iOS', 'React Native',
                'Machine Learning', 'AI', 'Data Science', 'Analytics',
                'Security', 'Authentication', 'Authorization', 'Encryption',
                'Git', 'CI/CD', 'Agile', 'Scrum', 'Project Management'
            ];

            $response = $this->httpClient->request('POST', self::API_BASE . self::MODEL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->hfApiToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'inputs' => $text,
                    'parameters' => [
                        'candidate_labels' => $candidateLabels,
                        'multi_label' => true,
                    ],
                ],
                'timeout' => 10, // Reduced timeout
            ]);

            $statusCode = $response->getStatusCode();
            
            if ($statusCode !== 200) {
                $this->logger->warning('HuggingFace API returned non-200 status, using fallback', [
                    'status_code' => $statusCode,
                    'response' => $response->getContent(false),
                ]);
                return $this->fallbackKeywordExtraction($text);
            }

            $data = $response->toArray();
            
            // Extract skills with confidence > 0.3 (30%)
            $extractedSkills = [];
            if (isset($data['labels']) && isset($data['scores'])) {
                foreach ($data['labels'] as $index => $label) {
                    $score = $data['scores'][$index];
                    if ($score >= 0.3) {
                        $extractedSkills[] = [
                            'skill' => $label,
                            'confidence' => round($score, 3),
                        ];
                    }
                }
            }

            $this->logger->info('Skills extracted successfully via API', [
                'text_length' => strlen($text),
                'skills_found' => count($extractedSkills),
            ]);

            return $extractedSkills;

        } catch (\Exception $e) {
            $this->logger->warning('Failed to extract skills from HuggingFace, using fallback', [
                'error' => $e->getMessage(),
                'text' => substr($text, 0, 100),
            ]);
            
            // Fallback: simple keyword extraction
            return $this->fallbackKeywordExtraction($text);
        }
    }

    /**
     * Fallback method for keyword extraction when API fails
     */
    private function fallbackKeywordExtraction(string $text): array
    {
        $keywords = [
            'php' => 'PHP',
            'javascript' => 'JavaScript',
            'js' => 'JavaScript',
            'typescript' => 'TypeScript',
            'python' => 'Python',
            'java' => 'Java',
            'c++' => 'C++',
            'c#' => 'C#',
            'ruby' => 'Ruby',
            'go' => 'Go',
            'golang' => 'Go',
            'react' => 'React',
            'vue' => 'Vue',
            'angular' => 'Angular',
            'symfony' => 'Symfony',
            'laravel' => 'Laravel',
            'django' => 'Django',
            'spring' => 'Spring',
            'database' => 'Database',
            'sql' => 'SQL',
            'mysql' => 'MySQL',
            'postgresql' => 'PostgreSQL',
            'postgres' => 'PostgreSQL',
            'mongodb' => 'MongoDB',
            'redis' => 'Redis',
            'api' => 'API',
            'rest' => 'REST',
            'restful' => 'REST',
            'graphql' => 'GraphQL',
            'microservices' => 'Microservices',
            'docker' => 'Docker',
            'kubernetes' => 'Kubernetes',
            'k8s' => 'Kubernetes',
            'frontend' => 'Frontend',
            'backend' => 'Backend',
            'fullstack' => 'Full Stack',
            'full stack' => 'Full Stack',
            'devops' => 'DevOps',
            'testing' => 'Testing',
            'test' => 'Testing',
            'qa' => 'QA',
            'ui' => 'UI/UX',
            'ux' => 'UI/UX',
            'design' => 'Design',
            'mobile' => 'Mobile',
            'android' => 'Android',
            'ios' => 'iOS',
            'react native' => 'React Native',
            'machine learning' => 'Machine Learning',
            'ml' => 'Machine Learning',
            'ai' => 'AI',
            'artificial intelligence' => 'AI',
            'data science' => 'Data Science',
            'analytics' => 'Analytics',
            'security' => 'Security',
            'authentication' => 'Authentication',
            'auth' => 'Authentication',
            'authorization' => 'Authorization',
            'encryption' => 'Encryption',
            'git' => 'Git',
            'ci/cd' => 'CI/CD',
            'cicd' => 'CI/CD',
            'agile' => 'Agile',
            'scrum' => 'Scrum',
            'project management' => 'Project Management',
            'node' => 'Node.js',
            'nodejs' => 'Node.js',
            'express' => 'Express',
            'nest' => 'NestJS',
            'nestjs' => 'NestJS',
            'html' => 'HTML',
            'css' => 'CSS',
            'sass' => 'SASS',
            'scss' => 'SCSS',
            'tailwind' => 'Tailwind',
            'bootstrap' => 'Bootstrap',
            'jwt' => 'JWT',
            'oauth' => 'OAuth',
            'aws' => 'AWS',
            'azure' => 'Azure',
            'gcp' => 'Google Cloud',
            'cloud' => 'Cloud',
        ];

        $textLower = strtolower($text);
        $found = [];
        $foundSkills = []; // Track unique skills

        foreach ($keywords as $keyword => $skillName) {
            if (stripos($textLower, $keyword) !== false && !in_array($skillName, $foundSkills)) {
                $found[] = [
                    'skill' => $skillName,
                    'confidence' => 0.7, // Higher confidence for fallback since it's exact match
                ];
                $foundSkills[] = $skillName;
            }
        }

        $this->logger->info('Using fallback keyword extraction', [
            'keywords_found' => count($found),
        ]);

        return $found;
    }
}
