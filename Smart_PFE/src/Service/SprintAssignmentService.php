<?php

namespace App\Service;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Entity\User;
use App\Enum\ProjectMemberStatus;
use App\Enum\ProjectType;
use Psr\Log\LoggerInterface;

class SprintAssignmentService
{
    public function __construct(
        private HuggingFaceService $huggingFaceService,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Get AI-powered student recommendations for a sprint
     * 
     * @param Sprint $sprint
     * @return array<int, array<string, mixed>> Top 3 recommended students with scores, or empty if should be team sprint
     */
    public function getRecommendations(Sprint $sprint): array
    {
        $project = $sprint->getProject();

        // Validate project exists
        if (!$project) {
            $this->logger->error('Sprint has no associated project', [
                'sprint_id' => $sprint->getId(),
            ]);
            return [];
        }

        // Only process team projects
        $projectType = $project->getProjectType();
        if ($projectType !== ProjectType::TEAM) {
            $this->logger->info('Sprint assignment skipped: not a team project', [
                'project_id' => $project->getId(),
                'project_type' => $projectType ? $projectType->value : 'unknown',
            ]);
            return [];
        }

        // Get team members (approved only)
        $teamMembers = $this->getApprovedTeamMembers($project);

        if (empty($teamMembers)) {
            $this->logger->warning('No approved team members found for sprint assignment', [
                'project_id' => $project->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            return [];
        }

        // Extract skills from sprint description
        $sprintDescription = $sprint->getGoal() ?? $sprint->getName();
        $requiredSkills = $this->huggingFaceService->extractSkills($sprintDescription ?? '');

        if (empty($requiredSkills)) {
            $this->logger->info('No skills extracted from sprint description - making team sprint', [
                'sprint_id' => $sprint->getId(),
                'description' => $sprintDescription ? substr($sprintDescription, 0, 100) : '',
            ]);
            // Return empty array to indicate this should be a team sprint
            return [];
        }

        // Calculate match scores for each team member
        $recommendations = [];
        foreach ($teamMembers as $member) {
            $score = $this->calculateMatchScore($member, $requiredSkills);
            $recommendations[] = $score;
        }

        // Sort by score (descending)
        usort($recommendations, fn($a, $b) => $b['score'] <=> $a['score']);

        // Check if all scores are too low (no meaningful match)
        $topScore = $recommendations[0]['score'] ?? 0;
        if ($topScore < 5) {
            $this->logger->info('No meaningful skill matches found - making team sprint', [
                'sprint_id' => $sprint->getId(),
                'top_score' => $topScore,
            ]);
            // Return empty array to indicate this should be a team sprint
            return [];
        }

        // Return top 3
        $topRecommendations = array_slice($recommendations, 0, 3);

        // Project is guaranteed to exist at this point due to early validation
        $projectId = $project->getId();
        if ($projectId === null) {
            throw new \RuntimeException('Project ID cannot be null');
        }

        $this->logger->info('Sprint assignment recommendations generated', [
            'sprint_id' => $sprint->getId(),
            'project_id' => $projectId,
            'candidates_evaluated' => count($teamMembers),
            'top_score' => $topRecommendations[0]['score'] ?? 0,
        ]);

        return $topRecommendations;
    }

    /**
     * Automatically assign sprint to the best-matched student
     * 
     * @param Sprint $sprint
     * @return array<string, mixed> Result with assigned user and recommendations
     */
    public function autoAssignSprint(Sprint $sprint): array
    {
        $recommendations = $this->getRecommendations($sprint);

        if (empty($recommendations)) {
            return [
                'success' => false,
                'message' => 'No suitable team members found for assignment',
                'recommendations' => [],
            ];
        }

        // Assign to top recommendation
        $topRecommendation = $recommendations[0];
        $sprint->setAssignedTo($topRecommendation['user']);
        // Convert recommendations to associative array format for storage
        $aiRecommendationsData = [];
        foreach ($recommendations as $index => $rec) {
            $aiRecommendationsData['recommendation_' . $index] = [
                'user_id' => $rec['user']->getId(),
                'user_name' => $rec['user']->getName(),
                'score' => $rec['score'],
                'matched_skills' => $rec['matchedSkills'],
                'reason' => $rec['reason'],
            ];
        }
        $sprint->setAiRecommendations($aiRecommendationsData);

        $this->logger->info('Sprint auto-assigned', [
            'sprint_id' => $sprint->getId(),
            'assigned_to' => $topRecommendation['user']->getId(),
            'score' => $topRecommendation['score'],
        ]);

        return [
            'success' => true,
            'message' => 'Sprint automatically assigned to ' . $topRecommendation['user']->getName(),
            'assignedTo' => $topRecommendation['user'],
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Calculate match score between a user and required skills
     * @param User $user
     * @param array<int, array{skill: string, confidence: float}> $requiredSkills
     * @return array<string, mixed>
     */
    private function calculateMatchScore(User $user, array $requiredSkills): array
    {
        $userSkills = $user->getSkills() ?? [];
        $userExperiences = $user->getExperiences() ?? [];
        $userFormations = $user->getFormations() ?? [];

        $score = 0;
        $matchedSkills = [];
        $matchDetails = [];

        // Normalize user skills to lowercase for comparison
        $normalizedUserSkills = array_map('strtolower', $userSkills);

        foreach ($requiredSkills as $requiredSkill) {
            $skillName = $requiredSkill['skill'];
            $skillConfidence = $requiredSkill['confidence'];
            $skillNameLower = strtolower($skillName);

            // Check direct skill match
            if (in_array($skillNameLower, $normalizedUserSkills)) {
                $points = 10 * $skillConfidence;
                $score += $points;
                $matchedSkills[] = $skillName;
                $matchDetails[] = [
                    'skill' => $skillName,
                    'source' => 'skills',
                    'points' => round($points, 2),
                ];
                continue;
            }

            // Check in experiences
            foreach ($userExperiences as $experience) {
                $experienceText = is_array($experience) 
                    ? implode(' ', $experience) 
                    : (string)$experience;
                
                if (stripos(strtolower($experienceText), $skillNameLower) !== false) {
                    $points = 7 * $skillConfidence;
                    $score += $points;
                    $matchedSkills[] = $skillName;
                    $matchDetails[] = [
                        'skill' => $skillName,
                        'source' => 'experience',
                        'points' => round($points, 2),
                    ];
                    break;
                }
            }

            // Check in formations
            foreach ($userFormations as $formation) {
                $formationText = is_array($formation) 
                    ? implode(' ', $formation) 
                    : (string)$formation;
                
                if (stripos(strtolower($formationText), $skillNameLower) !== false) {
                    $points = 5 * $skillConfidence;
                    $score += $points;
                    if (!in_array($skillName, $matchedSkills)) {
                        $matchedSkills[] = $skillName;
                        $matchDetails[] = [
                            'skill' => $skillName,
                            'source' => 'formation',
                            'points' => round($points, 2),
                        ];
                    }
                    break;
                }
            }
        }

        // Bonus points for having more skills overall
        $skillCountBonus = min(count($userSkills) * 0.5, 5);
        $score += $skillCountBonus;

        // Bonus points for having experience entries
        $experienceBonus = min(count($userExperiences) * 0.3, 3);
        $score += $experienceBonus;

        return [
            'user' => $user,
            'score' => round($score, 2),
            'matchedSkills' => $matchedSkills,
            'matchDetails' => $matchDetails,
            'reason' => $this->generateRecommendationReason($matchedSkills, $score),
        ];
    }

    /**
     * Get approved team members from a project
     * @return array<int, User>
     */
    private function getApprovedTeamMembers(Project $project): array
    {
        $members = [];

        // Add project owner
        if ($project->getOwner()) {
            $members[] = $project->getOwner();
        }

        // Add approved project members
        foreach ($project->getMembers() as $projectMember) {
            if ($projectMember->getStatus() === ProjectMemberStatus::APPROVED) {
                $members[] = $projectMember->getUser();
            }
        }

        return $members;
    }

    /**
     * Generate human-readable recommendation reason
     * @param array<int, string> $matchedSkills
     * @param float $score
     * @return string
     */
    private function generateRecommendationReason(array $matchedSkills, float $score): string
    {
        if (empty($matchedSkills)) {
            return 'Available team member';
        }

        $skillCount = count($matchedSkills);
        $skillList = implode(', ', array_slice($matchedSkills, 0, 3));

        if ($skillCount > 3) {
            $skillList .= ' and ' . ($skillCount - 3) . ' more';
        }

        if ($score >= 20) {
            return "Excellent match with skills: {$skillList}";
        } elseif ($score >= 10) {
            return "Good match with skills: {$skillList}";
        } else {
            return "Partial match with skills: {$skillList}";
        }
    }
}
