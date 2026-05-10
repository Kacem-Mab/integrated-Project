<?php

namespace App\Service;

use App\Entity\Sprint;
use App\Entity\SprintProgress;
use App\Repository\SprintProgressRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

class BurndownService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TaskRepository $taskRepository,
        private SprintProgressRepository $sprintProgressRepository
    ) {
    }

    public function recordDailyProgress(Sprint $sprint): void
    {
        $today = new \DateTime('today');
        
        // Check if already recorded today
        $existing = $this->sprintProgressRepository->findBySprintAndDate($sprint, $today);
        
        $remainingPoints = $this->taskRepository->getRemainingStoryPoints($sprint);

        if ($existing) {
            $existing->setRemainingPoints($remainingPoints);
        } else {
            $progress = new SprintProgress();
            $progress->setSprint($sprint);
            $progress->setDate($today);
            $progress->setRemainingPoints($remainingPoints);
            $this->entityManager->persist($progress);
        }

        $this->entityManager->flush();
    }

    /**
     * Get burndown chart data for a sprint
     * @return array<string, array<int, mixed>>
     */
    public function getBurndownData(Sprint $sprint): array
    {
        $progressData = $this->sprintProgressRepository->findBySprint($sprint);

        $data = [
            'dates' => [],
            'remaining' => [],
            'ideal' => [],
        ];

        if (empty($progressData)) {
            return $data;
        }

        // Calculate ideal burndown line
        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();
        
        if (!$startDate || !$endDate) {
            return $data;
        }

        $totalDays = $startDate->diff($endDate)->days;
        $statistics = $this->taskRepository->getSprintStatistics($sprint);
        $totalPoints = $statistics['totalPoints'];

        foreach ($progressData as $progress) {
            $data['dates'][] = $progress->getDate()->format('Y-m-d');
            $data['remaining'][] = $progress->getRemainingPoints();

            // Calculate ideal line
            $daysPassed = $startDate->diff($progress->getDate())->days;
            $idealRemaining = $totalDays > 0 
                ? $totalPoints - (($totalPoints / $totalDays) * $daysPassed)
                : 0;
            $data['ideal'][] = max(0, round($idealRemaining));
        }

        return $data;
    }
}
