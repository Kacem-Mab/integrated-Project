<?php

namespace App\Service;

use App\Entity\Candidature;
use App\Entity\ProjectOffer;
use App\Entity\User;
use Psr\Log\LoggerInterface;

class AIMatchingService
{
    // Common technical skills for matching
    private const TECHNICAL_SKILLS = [
        'php', 'symfony', 'javascript', 'react', 'vue', 'angular', 'node', 'python', 'java',
        'mysql', 'postgresql', 'mongodb', 'redis', 'docker', 'kubernetes', 'git', 'linux',
        'html', 'css', 'typescript', 'laravel', 'spring', 'django', 'flask', 'express',
        'aws', 'azure', 'gcp', 'ci/cd', 'agile', 'scrum', 'rest', 'api', 'graphql',
        'machine learning', 'ai', 'data science', 'devops', 'security', 'testing'
    ];

    public function __construct(
        private HuggingFaceClient $huggingFaceClient,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Calculate matching score between a student CV and an offer
     * Returns a score between 0 and 100
     */
    public function calculateMatchingScore(Candidature $candidature): array
    {
        $student = $candidature->getStudent();
        $offer = $candidature->getOffer();

        try {
            // Extract text from CV and offer
            $cvText = $this->extractCVText($student);
            $offerText = $this->extractOfferText($offer);

            // Check if student has meaningful profile data
            $hasStudentData = $student->getBio() || 
                             ($student->getSkills() && count($student->getSkills()) > 0) ||
                             ($student->getExperiences() && count($student->getExperiences()) > 0) ||
                             ($student->getFormations() && count($student->getFormations()) > 0);

            // Check if offer has meaningful data
            $hasOfferData = !empty(trim($offer->getDescription() ?? '')) ||
                           !empty(trim($offer->getObjectives() ?? '')) ||
                           !empty(trim($offer->getRequiredSkills() ?? ''));

            // Log for debugging
            $this->logger->info('AI Matching Debug', [
                'candidature_id' => $candidature->getId(),
                'student_id' => $student->getId(),
                'offer_id' => $offer->getId(),
                'has_student_data' => $hasStudentData,
                'has_offer_data' => $hasOfferData,
                'cv_text_length' => strlen($cvText),
                'offer_text_length' => strlen($offerText),
                'student_bio' => !empty($student->getBio()),
                'student_skills_count' => $student->getSkills() ? count($student->getSkills()) : 0,
                'student_experiences_count' => $student->getExperiences() ? count($student->getExperiences()) : 0,
                'offer_has_required_skills' => !empty(trim($offer->getRequiredSkills() ?? '')),
            ]);

            // If either profile is incomplete, return a neutral score
            if (!$hasStudentData || !$hasOfferData) {
                return [
                    'score' => 50.0,
                    'skills_score' => 50.0,
                    'description_score' => 50.0,
                    'keywords_score' => 50.0,
                    'matched_skills' => [],
                    'missing_skills' => [],
                    'recommendations' => 'Unable to calculate precise matching score. ' . 
                                       (!$hasStudentData ? 'Student profile is incomplete (add bio, skills, or experiences). ' : '') .
                                       (!$hasOfferData ? 'Offer information is incomplete.' : ''),
                    'match_level' => 'fair',
                ];
            }

            // Calculate different components of the score
            $skillsScore = $this->calculateSkillsMatch($cvText, $offer);
            $descriptionScore = $this->calculateDescriptionMatch($cvText, $offerText);
            $keywordsScore = $this->calculateKeywordsMatch($cvText, $offerText);

            // Weighted average - Skills are most important (60%), then description (25%), then keywords (15%)
            $finalScore = ($skillsScore * 0.6) + ($descriptionScore * 0.25) + ($keywordsScore * 0.15);

            // Ensure minimum score of 30% if student has any relevant skills
            if ($skillsScore > 0 && $finalScore < 30) {
                $finalScore = 30;
            }
            
            // Cap maximum score at 95% (perfection is rare)
            if ($finalScore > 95) {
                $finalScore = 95;
            }

            // Extract matched and missing skills
            $matchedSkills = $this->extractMatchedSkills($cvText, $offer);
            $missingSkills = $this->extractMissingSkills($cvText, $offer);

            // Generate recommendations
            $recommendations = $this->generateRecommendations($finalScore, $missingSkills);

            $this->logger->info('AI Matching Result', [
                'candidature_id' => $candidature->getId(),
                'final_score' => $finalScore,
                'skills_score' => $skillsScore,
                'description_score' => $descriptionScore,
                'keywords_score' => $keywordsScore,
                'matched_skills_count' => count($matchedSkills),
                'missing_skills_count' => count($missingSkills),
            ]);

            return [
                'score' => round($finalScore, 2),
                'skills_score' => round($skillsScore, 2),
                'description_score' => round($descriptionScore, 2),
                'keywords_score' => round($keywordsScore, 2),
                'matched_skills' => $matchedSkills,
                'missing_skills' => $missingSkills,
                'recommendations' => $recommendations,
                'match_level' => $this->getMatchLevel($finalScore),
            ];
        } catch (\Exception $e) {
            $this->logger->error('Error calculating matching score', [
                'error' => $e->getMessage(),
                'candidature_id' => $candidature->getId(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Return a neutral score on error
            return [
                'score' => 50.0,
                'skills_score' => 50.0,
                'description_score' => 50.0,
                'keywords_score' => 50.0,
                'matched_skills' => [],
                'missing_skills' => [],
                'recommendations' => 'Unable to calculate matching score due to an error.',
                'match_level' => 'fair',
            ];
        }
    }

    /**
     * Extract text content from student CV and profile
     */
    private function extractCVText(User $student): string
    {
        $text = [];

        // Add student name and email
        $text[] = $student->getName();
        $text[] = $student->getEmail();

        // Add bio if available (limit to 500 chars)
        if ($student->getBio()) {
            $text[] = substr($student->getBio(), 0, 500);
        }

        // Add skills if available (limit to 20 skills)
        if ($student->getSkills()) {
            $skills = array_slice($student->getSkills(), 0, 20);
            $text[] = implode(' ', $skills);
        }

        // Add experiences if available (limit to 3 experiences)
        if ($student->getExperiences()) {
            $experiences = array_slice($student->getExperiences(), 0, 3);
            foreach ($experiences as $experience) {
                if (is_array($experience)) {
                    $expText = [];
                    if (isset($experience['title'])) $expText[] = $experience['title'];
                    if (isset($experience['company'])) $expText[] = $experience['company'];
                    if (isset($experience['description'])) $expText[] = substr($experience['description'], 0, 200);
                    $text[] = implode(' ', $expText);
                } else {
                    $text[] = substr((string) $experience, 0, 200);
                }
            }
        }

        // Add formations if available (limit to 2 formations)
        if ($student->getFormations()) {
            $formations = array_slice($student->getFormations(), 0, 2);
            foreach ($formations as $formation) {
                if (is_array($formation)) {
                    $formText = [];
                    if (isset($formation['degree'])) $formText[] = $formation['degree'];
                    if (isset($formation['institution'])) $formText[] = $formation['institution'];
                    if (isset($formation['description'])) $formText[] = substr($formation['description'], 0, 200);
                    $text[] = implode(' ', $formText);
                } else {
                    $text[] = substr((string) $formation, 0, 200);
                }
            }
        }

        $result = implode(' ', $text);
        
        // Limit total text size to 2000 chars to prevent memory issues
        return substr($result, 0, 2000);
    }

    /**
     * Extract text content from offer
     */
    private function extractOfferText(ProjectOffer $offer): string
    {
        $text = [];

        $text[] = $offer->getTitle();
        
        // Limit description and objectives to 500 chars each
        if ($offer->getDescription()) {
            $text[] = substr($offer->getDescription(), 0, 500);
        }
        if ($offer->getObjectives()) {
            $text[] = substr($offer->getObjectives(), 0, 500);
        }
        if ($offer->getRequiredSkills()) {
            $text[] = substr($offer->getRequiredSkills(), 0, 300);
        }

        $result = implode(' ', $text);
        
        // Limit total text size to 1500 chars
        return substr($result, 0, 1500);
    }

    /**
     * Calculate skills matching score
     */
    private function calculateSkillsMatch(string $cvText, ProjectOffer $offer): float
    {
        $requiredSkills = $this->extractSkillsFromText($offer->getRequiredSkills() ?? '');
        
        if (empty($requiredSkills)) {
            // If no specific skills required, check for any technical skills in CV
            $cvSkills = $this->extractSkillsFromText($cvText);
            if (!empty($cvSkills)) {
                // Student has some technical skills, give a good score
                return 60.0;
            }
            return 50.0; // Neutral score if no skills specified
        }

        $cvTextLower = strtolower($cvText);
        $matchedCount = 0;

        foreach ($requiredSkills as $skill) {
            if (stripos($cvTextLower, strtolower($skill)) !== false) {
                $matchedCount++;
            }
        }

        $score = ($matchedCount / count($requiredSkills)) * 100;
        
        // If student has at least 1 required skill, ensure minimum 30% score
        if ($matchedCount > 0 && $score < 30) {
            $score = 30;
        }
        
        return $score;
    }

    /**
     * Calculate description similarity using AI
     */
    private function calculateDescriptionMatch(string $cvText, string $offerText): float
    {
        if (empty($cvText) || empty($offerText)) {
            return 0.0;
        }

        // Use Hugging Face API for semantic similarity
        $similarity = $this->huggingFaceClient->calculateSimilarity($cvText, $offerText);

        // The API returns a value between 0 and 1
        $score = $similarity * 100;
        
        // Apply realistic boosting
        // If there's any similarity, ensure minimum 30% score
        if ($score > 0 && $score < 30) {
            $score = 30;
        }
        
        // If score is between 30-50, boost slightly to 50-60 range
        if ($score >= 30 && $score < 50) {
            $score = 50 + ($score - 30) * 0.5;
        }
        
        return $score;
    }

    /**
     * Calculate keywords matching score
     */
    private function calculateKeywordsMatch(string $cvText, string $offerText): float
    {
        $cvKeywords = $this->extractKeywords($cvText);
        $offerKeywords = $this->extractKeywords($offerText);

        if (empty($offerKeywords)) {
            return 50.0;
        }

        if (empty($cvKeywords)) {
            return 0.0;
        }

        $intersection = array_intersect($cvKeywords, $offerKeywords);
        
        // Calculate percentage
        $matchPercentage = (count($intersection) / count($offerKeywords)) * 100;
        
        // Apply realistic scoring
        if ($matchPercentage == 0) {
            return 0;
        } elseif ($matchPercentage < 20) {
            return 30; // Some keywords match
        } elseif ($matchPercentage < 40) {
            return 50; // Fair keyword match
        } elseif ($matchPercentage < 60) {
            return 70; // Good keyword match
        } else {
            return 85; // Excellent keyword match
        }
    }

    /**
     * Extract skills from text
     */
    private function extractSkillsFromText(string $text): array
    {
        $skills = [];
        $textLower = strtolower($text);

        foreach (self::TECHNICAL_SKILLS as $skill) {
            if (stripos($textLower, $skill) !== false) {
                $skills[] = $skill;
            }
        }

        return array_unique($skills);
    }

    /**
     * Extract matched skills between CV and offer
     */
    private function extractMatchedSkills(string $cvText, ProjectOffer $offer): array
    {
        $requiredSkills = $this->extractSkillsFromText($offer->getRequiredSkills() ?? '');
        $cvSkills = $this->extractSkillsFromText($cvText);

        return array_values(array_intersect($requiredSkills, $cvSkills));
    }

    /**
     * Extract missing skills
     */
    private function extractMissingSkills(string $cvText, ProjectOffer $offer): array
    {
        $requiredSkills = $this->extractSkillsFromText($offer->getRequiredSkills() ?? '');
        $cvSkills = $this->extractSkillsFromText($cvText);

        return array_values(array_diff($requiredSkills, $cvSkills));
    }

    /**
     * Extract keywords from text
     */
    private function extractKeywords(string $text): array
    {
        // Simple keyword extraction
        $words = str_word_count(strtolower($text), 1);
        $words = array_filter($words, fn($w) => strlen($w) > 3);
        
        return array_unique($words);
    }

    /**
     * Generate recommendations based on score and missing skills
     */
    private function generateRecommendations(float $score, array $missingSkills): string
    {
        $recommendations = [];

        if ($score >= 80) {
            $recommendations[] = "Excellent match! This candidate has most of the required skills.";
        } elseif ($score >= 60) {
            $recommendations[] = "Good match. The candidate has many relevant skills.";
        } elseif ($score >= 40) {
            $recommendations[] = "Fair match. The candidate has some relevant skills but may need training.";
        } else {
            $recommendations[] = "Low match. The candidate may not have the required skills for this position.";
        }

        if (!empty($missingSkills)) {
            $recommendations[] = "Missing skills: " . implode(', ', array_slice($missingSkills, 0, 5));
        }

        return implode(' ', $recommendations);
    }

    /**
     * Get match level label based on score
     */
    private function getMatchLevel(float $score): string
    {
        if ($score >= 80) {
            return 'excellent';
        } elseif ($score >= 60) {
            return 'good';
        } elseif ($score >= 40) {
            return 'fair';
        } else {
            return 'low';
        }
    }

    /**
     * Get recommended offers for a student
     */
    public function getRecommendedOffers(User $student, array $offers): array
    {
        $cvText = $this->extractCVText($student);
        $recommendations = [];

        foreach ($offers as $offer) {
            $offerText = $this->extractOfferText($offer);
            $score = $this->calculateDescriptionMatch($cvText, $offerText);

            if ($score >= 40) { // Only recommend if score is fair or better
                $recommendations[] = [
                    'offer' => $offer,
                    'score' => round($score, 2),
                    'match_level' => $this->getMatchLevel($score),
                ];
            }
        }

        // Sort by score descending
        usort($recommendations, fn($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($recommendations, 0, 5); // Return top 5
    }
}
