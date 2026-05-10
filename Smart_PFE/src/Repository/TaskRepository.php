<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Entity\Task;
use App\Enum\TaskStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function searchAndFilter(
        Project $project,
        ?string $search = null,
        ?string $status = null,
        ?string $priority = null,
        ?int $sprintId = null
    ): array {
        $qb = $this->createQueryBuilder('t')
            ->where('t.project = :project')
            ->setParameter('project', $project);

        if ($search) {
            $qb->andWhere('t.title LIKE :search OR t.description LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($status) {
            $qb->andWhere('t.status = :status')
                ->setParameter('status', $status);
        }

        if ($priority) {
            $qb->andWhere('t.priority = :priority')
                ->setParameter('priority', $priority);
        }

        if ($sprintId !== null) {
            if ($sprintId === 0) {
                // Product backlog (no sprint)
                $qb->andWhere('t.sprint IS NULL');
            } else {
                $qb->andWhere('t.sprint = :sprint')
                    ->setParameter('sprint', $sprintId);
            }
        }

        return $qb->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function getRemainingStoryPoints(Sprint $sprint): int
    {
        $result = $this->createQueryBuilder('t')
            ->select('SUM(t.storyPoints)')
            ->where('t.sprint = :sprint')
            ->andWhere('t.status != :done')
            ->setParameter('sprint', $sprint)
            ->setParameter('done', TaskStatus::DONE)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) ($result ?? 0);
    }

    public function getSprintStatistics(Sprint $sprint): array
    {
        $qb = $this->createQueryBuilder('t')
            ->where('t.sprint = :sprint')
            ->setParameter('sprint', $sprint);

        $totalTasks = (clone $qb)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();
        $completedTasks = (clone $qb)->andWhere('t.status = :done')->setParameter('done', TaskStatus::DONE)->select('COUNT(t.id)')->getQuery()->getSingleScalarResult();
        $totalPoints = (clone $qb)->select('SUM(t.storyPoints)')->getQuery()->getSingleScalarResult();
        $completedPoints = (clone $qb)->andWhere('t.status = :done')->setParameter('done', TaskStatus::DONE)->select('SUM(t.storyPoints)')->getQuery()->getSingleScalarResult();

        $totalTasks = (int) ($totalTasks ?? 0);
        $completedTasks = (int) ($completedTasks ?? 0);
        $totalPoints = (int) ($totalPoints ?? 0);
        $completedPoints = (int) ($completedPoints ?? 0);

        return [
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'totalPoints' => $totalPoints,
            'completedPoints' => $completedPoints,
            'completionPercentage' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0,
        ];
    }
}
