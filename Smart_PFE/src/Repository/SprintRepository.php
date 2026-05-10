<?php

namespace App\Repository;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Enum\SprintStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SprintRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Sprint::class);
    }

    public function save(Sprint $sprint, bool $flush = false): void
    {
        $this->getEntityManager()->persist($sprint);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Sprint $sprint, bool $flush = false): void
    {
        $this->getEntityManager()->remove($sprint);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findByProject(Project $project): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.project = :project')
            ->setParameter('project', $project)
            ->orderBy('s.sprintNumber', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function searchAndFilter(Project $project, ?string $search = null, ?string $status = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->where('s.project = :project')
            ->setParameter('project', $project);

        if ($search) {
            $qb->andWhere('s.name LIKE :search OR s.goal LIKE :search')
                ->setParameter('search', '%' . $search . '%');
        }

        if ($status) {
            $qb->andWhere('s.status = :status')
                ->setParameter('status', $status);
        }

        return $qb->orderBy('s.sprintNumber', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOverlappingSprints(Project $project, \DateTimeInterface $startDate, \DateTimeInterface $endDate, ?Sprint $excludeSprint = null): array
    {
        $qb = $this->createQueryBuilder('s')
            ->where('s.project = :project')
            ->andWhere('(s.startDate <= :endDate AND s.endDate >= :startDate)')
            ->setParameter('project', $project)
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate);

        if ($excludeSprint) {
            $qb->andWhere('s.id != :excludeId')
                ->setParameter('excludeId', $excludeSprint->getId());
        }

        return $qb->getQuery()->getResult();
    }

    public function getNextSprintNumber(Project $project): int
    {
        $result = $this->createQueryBuilder('s')
            ->select('MAX(s.sprintNumber)')
            ->where('s.project = :project')
            ->setParameter('project', $project)
            ->getQuery()
            ->getSingleScalarResult();

        return ($result ?? 0) + 1;
    }

    public function findActiveSprint(Project $project): ?Sprint
    {
        return $this->createQueryBuilder('s')
            ->where('s.project = :project')
            ->andWhere('s.status = :status')
            ->setParameter('project', $project)
            ->setParameter('status', SprintStatus::ACTIVE)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Get sprint statistics grouped by status for a supervisor's projects
     */
    public function getSprintStatisticsByStatus(array $projects): array
    {
        if (empty($projects)) {
            return [
                'total' => 0,
                'planned' => 0,
                'active' => 0,
                'closed' => 0,
            ];
        }

        $result = $this->createQueryBuilder('s')
            ->select('s.status, COUNT(s.id) as count')
            ->where('s.project IN (:projects)')
            ->setParameter('projects', $projects)
            ->groupBy('s.status')
            ->getQuery()
            ->getResult();

        $statistics = [
            'total' => 0,
            'planned' => 0,
            'active' => 0,
            'closed' => 0,
        ];

        foreach ($result as $row) {
            $status = $row['status'];
            $count = (int) $row['count'];
            $statistics['total'] += $count;
            
            if ($status === SprintStatus::PLANNED) {
                $statistics['planned'] = $count;
            } elseif ($status === SprintStatus::ACTIVE) {
                $statistics['active'] = $count;
            } elseif ($status === SprintStatus::CLOSED) {
                $statistics['closed'] = $count;
            }
        }

        return $statistics;
    }
}
