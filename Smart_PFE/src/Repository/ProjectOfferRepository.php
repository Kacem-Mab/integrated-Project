<?php

namespace App\Repository;

use App\Entity\Establishment;
use App\Entity\ProjectOffer;
use App\Enum\ProjectOfferStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ProjectOffer>
 */
class ProjectOfferRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ProjectOffer::class);
    }

    /**
     * @return ProjectOffer[]
     */
    public function findByEstablishment(Establishment $establishment): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByEstablishment(Establishment $establishment): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->andWhere('o.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Toutes les offres (admin), par date décroissante.
     * @return ProjectOffer[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.establishment', 'e')->addSelect('e')
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Offres ouvertes (acceptent les candidatures) pour un établissement.
     * @return ProjectOffer[]
     */
    public function findOpenByEstablishment(Establishment $establishment): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.establishment = :establishment')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('establishment', $establishment)
            ->setParameter('statuses', [ProjectOfferStatus::OPEN, ProjectOfferStatus::PUBLISHED])
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Offres pour l'établissement avec recherche, filtre, tri.
     * @param array{q?: string, status?: string, sort?: string, order?: string} $filters
     * @return ProjectOffer[]
     */
    public function findForEstablishment(Establishment $establishment, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('o')
            ->andWhere('o.establishment = :establishment')
            ->setParameter('establishment', $establishment);

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'open', 'published', 'closed', 'assigned'], true)) {
            $qb->andWhere('o.status = :status')->setParameter('status', $filters['status']);
        }

        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['title' => 'o.title', 'createdAt' => 'o.createdAt', 'deadline' => 'o.deadline'];
        $sortField = $allowedSort[$sort] ?? 'o.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Offres (ouvertes) pour l'étudiant avec recherche et tri.
     * @param array{q?: string, status?: string, sort?: string, order?: string} $filters
     * @return ProjectOffer[]
     */
    public function findForStudent(Establishment $establishment, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('o')
            ->andWhere('o.establishment = :establishment')
            ->setParameter('establishment', $establishment);

        // If status filter is provided, use it; otherwise show open/published offers
        if (!empty($filters['status'])) {
            if (in_array($filters['status'], ['open', 'published', 'closed', 'assigned'], true)) {
                $qb->andWhere('o.status = :status')->setParameter('status', $filters['status']);
            }
        } else {
            $qb->andWhere('o.status IN (:statuses)')
                ->setParameter('statuses', [ProjectOfferStatus::OPEN, ProjectOfferStatus::PUBLISHED]);
        }

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q OR o.objectives LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['title' => 'o.title', 'createdAt' => 'o.createdAt', 'deadline' => 'o.deadline'];
        $sortField = $allowedSort[$sort] ?? 'o.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Toutes les offres (admin) avec recherche, filtre, tri.
     * @param array{q?: string, status?: string, establishment_id?: int, sort?: string, order?: string} $filters
     * @return ProjectOffer[]
     */
    public function findForAdmin(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.establishment', 'e')->addSelect('e');

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q OR e.name LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['draft', 'open', 'published', 'closed', 'assigned'], true)) {
            $qb->andWhere('o.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['establishment_id'])) {
            $qb->andWhere('e.id = :eid')->setParameter('eid', (int) $filters['establishment_id']);
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['title' => 'o.title', 'createdAt' => 'o.createdAt', 'deadline' => 'o.deadline', 'establishment' => 'e.name'];
        $sortField = $allowedSort[$sort] ?? 'o.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Statistiques offres pour un établissement.
     * @return array{total: int, open: int, closed: int, assigned: int, total_candidatures: int}
     */
    public function getStatsForEstablishment(Establishment $establishment): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = 'SELECT
            COUNT(o.id) as total,
            SUM(CASE WHEN o.status IN (\'open\', \'published\') THEN 1 ELSE 0 END) as open_count,
            SUM(CASE WHEN o.status = \'closed\' THEN 1 ELSE 0 END) as closed_count,
            SUM(CASE WHEN o.status = \'assigned\' THEN 1 ELSE 0 END) as assigned_count
            FROM project_offers o WHERE o.establishment_id = :eid';
        $stmt = $conn->executeQuery($sql, ['eid' => $establishment->getId()]);
        $row = $stmt->fetchAssociative();
        $totalCandidatures = (int) $this->getEntityManager()->getConnection()->executeQuery(
            'SELECT COUNT(c.id) FROM candidatures c INNER JOIN project_offers o ON c.offer_id = o.id WHERE o.establishment_id = ?',
            [$establishment->getId()]
        )->fetchOne();
        return [
            'total' => (int) ($row['total'] ?? 0),
            'open' => (int) ($row['open_count'] ?? 0),
            'closed' => (int) ($row['closed_count'] ?? 0),
            'assigned' => (int) ($row['assigned_count'] ?? 0),
            'total_candidatures' => $totalCandidatures,
        ];
    }

    /**
     * Statistiques offres (admin).
     * @return array{total: int, by_status: array, total_candidatures: int}
     */
    public function getStatsForAdmin(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->executeQuery('SELECT status, COUNT(*) as cnt FROM project_offers GROUP BY status');
        $byStatus = [];
        while ($row = $stmt->fetchAssociative()) {
            $byStatus[$row['status']] = (int) $row['cnt'];
        }
        $total = array_sum($byStatus);
        $totalCandidatures = (int) $conn->executeQuery('SELECT COUNT(*) FROM candidatures')->fetchOne();
        return ['total' => $total, 'by_status' => $byStatus, 'total_candidatures' => $totalCandidatures];
    }

    /**
     * Find all open offers for students (from all establishments)
     * @param array{q?: string, sort?: string, order?: string} $filters
     * @return ProjectOffer[]
     */
    public function findAllOpenOffers(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.establishment', 'e')->addSelect('e')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('statuses', [ProjectOfferStatus::OPEN, ProjectOfferStatus::PUBLISHED]);

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR o.description LIKE :q OR o.objectives LIKE :q OR e.name LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['title' => 'o.title', 'createdAt' => 'o.createdAt', 'deadline' => 'o.deadline'];
        $sortField = $allowedSort[$sort] ?? 'o.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }
    
    /**
     * Count offers since a date
     */
    public function countSince(\DateTime $date): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->andWhere('o.createdAt >= :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->getSingleScalarResult();
    }
    
    /**
     * Count offers by month (last N months)
     */
    public function countByMonth(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $count = (int) $this->createQueryBuilder('o')
                ->select('COUNT(o.id)')
                ->andWhere('o.createdAt >= :start')
                ->andWhere('o.createdAt <= :end')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->getQuery()
                ->getSingleScalarResult();
            
            $result[] = [
                'month' => $date->format('M Y'),
                'count' => $count
            ];
        }
        
        return $result;
    }
    
    /**
     * Count offers by type
     * Note: ProjectOffer entity doesn't have a 'type' field
     * Returning empty array for now
     */
    public function countByType(): array
    {
        // Since ProjectOffer doesn't have a 'type' field, return empty array
        // You can add a 'type' field to the entity if needed (stage, pfe, etc.)
        return [];
    }
    
    /**
     * Count offers by status
     */
    public function countByStatus(): array
    {
        return $this->createQueryBuilder('o')
            ->select('o.status, COUNT(o.id) as count')
            ->groupBy('o.status')
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Get top required skills
     */
    public function getTopSkills(int $limit): array
    {
        $offers = $this->createQueryBuilder('o')
            ->select('o.requiredSkills')
            ->andWhere('o.requiredSkills IS NOT NULL')
            ->getQuery()
            ->getResult();
        
        $skillsCount = [];
        foreach ($offers as $offer) {
            $skills = explode(',', $offer['requiredSkills']);
            foreach ($skills as $skill) {
                $skill = trim($skill);
                if (!empty($skill)) {
                    $skillsCount[$skill] = ($skillsCount[$skill] ?? 0) + 1;
                }
            }
        }
        
        arsort($skillsCount);
        return array_slice($skillsCount, 0, $limit, true);
    }

    /**
     * Count offers by month for a specific establishment
     */
    public function countByMonthForEstablishment(Establishment $establishment, int $months): array
    {
        $startDate = new \DateTime("-{$months} months");
        $startDate->modify('first day of this month')->setTime(0, 0, 0);
        
        // Get all offers for this establishment since start date
        $offers = $this->createQueryBuilder('o')
            ->where('o.establishment = :establishment')
            ->andWhere('o.createdAt >= :startDate')
            ->setParameter('establishment', $establishment)
            ->setParameter('startDate', $startDate)
            ->getQuery()
            ->getResult();
        
        // Initialize array with 0 for all months
        $data = [];
        $currentDate = clone $startDate;
        $now = new \DateTime();
        
        while ($currentDate <= $now) {
            $key = $currentDate->format('Y-m');
            $data[$key] = 0;
            $currentDate->modify('+1 month');
        }
        
        // Count offers by month
        foreach ($offers as $offer) {
            $key = $offer->getCreatedAt()->format('Y-m');
            if (isset($data[$key])) {
                $data[$key]++;
            }
        }
        
        return $data;
    }

    /**
     * Get top offers by candidature count for a specific establishment
     */
    public function getTopOffersByEstablishment(Establishment $establishment, int $limit): array
    {
        return $this->createQueryBuilder('o')
            ->select('o, COUNT(c.id) as candidatureCount')
            ->leftJoin('o.candidatures', 'c')
            ->where('o.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->groupBy('o.id')
            ->orderBy('candidatureCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
