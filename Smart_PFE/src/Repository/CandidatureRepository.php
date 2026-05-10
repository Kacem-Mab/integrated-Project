<?php

namespace App\Repository;

use App\Entity\Candidature;
use App\Entity\Establishment;
use App\Entity\ProjectOffer;
use App\Entity\User;
use App\Enum\CandidatureStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Candidature>
 */
class CandidatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Candidature::class);
    }

    /**
     * Toutes les candidatures (admin), par date décroissante.
     * @return Candidature[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('o.establishment', 'e')->addSelect('e')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Candidature[]
     */
    public function findByStudent(User $student): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.student = :student')
            ->setParameter('student', $student)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Candidature[]
     */
    public function findByOffer(ProjectOffer $offer): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.offer = :offer')
            ->setParameter('offer', $offer)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Candidatures d'une offre avec filtre et tri (établissement).
     * @param array{q?: string, status?: string, sort?: string, order?: string} $filters
     * @return Candidature[]
     */
    public function findForOffer(ProjectOffer $offer, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->andWhere('c.offer = :offer')
            ->setParameter('offer', $offer);

        if (!empty($filters['q'])) {
            $qb->andWhere('s.name LIKE :q OR s.email LIKE :q')->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'], true)) {
            $qb->andWhere('c.status = :status')->setParameter('status', $filters['status']);
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['createdAt' => 'c.createdAt', 'student' => 's.name', 'status' => 'c.status'];
        $qb->orderBy($allowedSort[$sort] ?? 'c.createdAt', $order);
        return $qb->getQuery()->getResult();
    }

    public function findOneByOfferAndStudent(ProjectOffer $offer, User $student): ?Candidature
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.offer = :offer')
            ->andWhere('c.student = :student')
            ->setParameter('offer', $offer)
            ->setParameter('student', $student)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Candidatures reçues pour les offres d'un établissement.
     * @return Candidature[]
     */
    public function findByEstablishment(Establishment $establishment): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')
            ->andWhere('o.establishment = :establishment')
            ->setParameter('establishment', $establishment)
            ->orderBy('c.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countPendingByEstablishment(Establishment $establishment): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->innerJoin('c.offer', 'o')
            ->andWhere('o.establishment = :establishment')
            ->andWhere('c.status = :pending')
            ->setParameter('establishment', $establishment)
            ->setParameter('pending', CandidatureStatus::PENDING)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Candidatures pour l'établissement avec recherche, filtre, tri.
     * @param array{q?: string, status?: string, offer_id?: int, sort?: string, order?: string} $filters
     * @return Candidature[]
     */
    public function findForEstablishment(Establishment $establishment, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('o.establishment', 'e')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->andWhere('e = :establishment')
            ->setParameter('establishment', $establishment);

        if (!empty($filters['q'])) {
            $qb->andWhere('s.name LIKE :q OR s.email LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'], true)) {
            $qb->andWhere('c.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['offer_id'])) {
            $qb->andWhere('o.id = :oid')->setParameter('oid', (int) $filters['offer_id']);
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['createdAt' => 'c.createdAt', 'student' => 's.name', 'offer' => 'o.title', 'status' => 'c.status'];
        $sortField = $allowedSort[$sort] ?? 'c.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Candidatures pour l'étudiant avec filtre et tri.
     * @param array{q?: string, status?: string, sort?: string, order?: string} $filters
     * @return Candidature[]
     */
    public function findForStudent(User $student, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('o.establishment', 'e')->addSelect('e')
            ->andWhere('c.student = :student')
            ->setParameter('student', $student);

        if (!empty($filters['q'])) {
            $qb->andWhere('o.title LIKE :q OR e.name LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'], true)) {
            $qb->andWhere('c.status = :status')->setParameter('status', $filters['status']);
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['createdAt' => 'c.createdAt', 'offer' => 'o.title', 'status' => 'c.status'];
        $sortField = $allowedSort[$sort] ?? 'c.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Toutes les candidatures (admin) avec recherche, filtre, tri.
     * @param array{q?: string, status?: string, establishment_id?: int, sort?: string, order?: string} $filters
     * @return Candidature[]
     */
    public function findForAdmin(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('o.establishment', 'e')->addSelect('e')
            ->innerJoin('c.student', 's')->addSelect('s');

        if (!empty($filters['q'])) {
            $qb->andWhere('s.name LIKE :q OR s.email LIKE :q OR o.title LIKE :q OR e.name LIKE :q')
                ->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'], true)) {
            $qb->andWhere('c.status = :status')->setParameter('status', $filters['status']);
        }
        if (!empty($filters['establishment_id'])) {
            $qb->andWhere('e.id = :eid')->setParameter('eid', (int) $filters['establishment_id']);
        }
        $sort = $filters['sort'] ?? 'createdAt';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        $allowedSort = ['createdAt' => 'c.createdAt', 'student' => 's.name', 'offer' => 'o.title', 'status' => 'c.status', 'establishment' => 'e.name'];
        $sortField = $allowedSort[$sort] ?? 'c.createdAt';
        $qb->orderBy($sortField, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Statistiques candidatures pour un établissement.
     * @return array{total: int, pending: int, accepted: int, rejected: int}
     */
    public function getStatsForEstablishment(Establishment $establishment): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->executeQuery(
            'SELECT c.status, COUNT(*) as cnt FROM candidatures c INNER JOIN project_offers o ON c.offer_id = o.id WHERE o.establishment_id = ? GROUP BY c.status',
            [$establishment->getId()]
        );
        $counts = ['total' => 0, 'pending' => 0, 'accepted' => 0, 'rejected' => 0];
        while ($row = $stmt->fetchAssociative()) {
            $counts[$row['status']] = (int) $row['cnt'];
            $counts['total'] += (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * Statistiques candidatures pour l'étudiant.
     * @return array{total: int, pending: int, accepted: int, rejected: int}
     */
    public function getStatsForStudent(User $student): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->executeQuery('SELECT status, COUNT(*) as cnt FROM candidatures WHERE student_id = ? GROUP BY status', [$student->getId()]);
        $counts = ['total' => 0, 'pending' => 0, 'accepted' => 0, 'rejected' => 0];
        while ($row = $stmt->fetchAssociative()) {
            $counts[$row['status']] = (int) $row['cnt'];
            $counts['total'] += (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * Statistiques candidatures (admin).
     * @return array{total: int, pending: int, accepted: int, rejected: int}
     */
    public function getStatsForAdmin(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $stmt = $conn->executeQuery('SELECT status, COUNT(*) as cnt FROM candidatures GROUP BY status');
        $counts = ['total' => 0, 'pending' => 0, 'accepted' => 0, 'rejected' => 0];
        while ($row = $stmt->fetchAssociative()) {
            $key = $row['status'];
            if (isset($counts[$key])) {
                $counts[$key] = (int) $row['cnt'];
            }
            $counts['total'] += (int) $row['cnt'];
        }
        return $counts;
    }

    /**
     * Find pending candidatures older than X days for an establishment.
     * @return Candidature[]
     */
    public function findPendingOlderThan(Establishment $establishment, int $days): array
    {
        $date = new \DateTime();
        $date->modify("-{$days} days");

        return $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->andWhere('o.establishment = :establishment')
            ->andWhere('c.status = :pending')
            ->andWhere('c.createdAt < :date')
            ->setParameter('establishment', $establishment)
            ->setParameter('pending', CandidatureStatus::PENDING)
            ->setParameter('date', $date)
            ->orderBy('c.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find candidatures for an offer with matching scores, sorted by score descending
     * @return Candidature[]
     */
    public function findForOfferWithMatchingScores(ProjectOffer $offer, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->leftJoin('c.matchingScore', 'ms')->addSelect('ms')
            ->andWhere('c.offer = :offer')
            ->setParameter('offer', $offer);

        if (!empty($filters['q'])) {
            $qb->andWhere('s.name LIKE :q OR s.email LIKE :q')->setParameter('q', '%' . $filters['q'] . '%');
        }
        if (!empty($filters['status']) && in_array($filters['status'], ['pending', 'accepted', 'rejected'], true)) {
            $qb->andWhere('c.status = :status')->setParameter('status', $filters['status']);
        }
        
        // Sort by matching score if available, otherwise by creation date
        $sort = $filters['sort'] ?? 'score';
        $order = strtoupper($filters['order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';
        
        if ($sort === 'score') {
            $qb->orderBy('ms.score', $order);
            $qb->addOrderBy('c.createdAt', 'DESC'); // Secondary sort
        } else {
            $allowedSort = ['createdAt' => 'c.createdAt', 'student' => 's.name', 'status' => 'c.status'];
            $qb->orderBy($allowedSort[$sort] ?? 'c.createdAt', $order);
        }
        
        return $qb->getQuery()->getResult();
    }
    
    /**
     * Find candidatures by filters (for admin dashboard)
     */
    public function findByFilters(array $filters): array
    {
        $qb = $this->createQueryBuilder('c')
            ->innerJoin('c.offer', 'o')->addSelect('o')
            ->innerJoin('o.establishment', 'e')->addSelect('e')
            ->innerJoin('c.student', 's')->addSelect('s')
            ->leftJoin('c.matchingScore', 'ms')->addSelect('ms');

        if (!empty($filters['status'])) {
            $qb->andWhere('c.status = :status')
                ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['establishment'])) {
            $qb->andWhere('e.id = :establishment')
                ->setParameter('establishment', $filters['establishment']);
        }

        if (!empty($filters['minScore'])) {
            $qb->andWhere('ms.score >= :minScore')
                ->setParameter('minScore', $filters['minScore']);
        }

        if (!empty($filters['dateFrom'])) {
            $qb->andWhere('c.createdAt >= :dateFrom')
                ->setParameter('dateFrom', new \DateTime($filters['dateFrom']));
        }

        if (!empty($filters['dateTo'])) {
            $qb->andWhere('c.createdAt <= :dateTo')
                ->setParameter('dateTo', new \DateTime($filters['dateTo']));
        }

        $qb->orderBy('c.createdAt', 'DESC');

        return $qb->getQuery()->getResult();
    }

    /**
     * Count candidatures since a date
     */
    public function countSince(\DateTime $date): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->andWhere('c.createdAt >= :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count candidatures by month (last N months)
     */
    public function countByMonth(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $count = (int) $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.createdAt >= :start')
                ->andWhere('c.createdAt <= :end')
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
     * Get top establishments by candidature count
     */
    public function getTopEstablishments(int $limit): array
    {
        return $this->createQueryBuilder('c')
            ->select('e.name, COUNT(c.id) as candidature_count')
            ->innerJoin('c.offer', 'o')
            ->innerJoin('o.establishment', 'e')
            ->groupBy('e.id')
            ->orderBy('candidature_count', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Get conversion rate by month (accepted / total)
     */
    public function getConversionRateByMonth(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $total = (int) $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.createdAt >= :start')
                ->andWhere('c.createdAt <= :end')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->getQuery()
                ->getSingleScalarResult();
            
            $accepted = (int) $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.createdAt >= :start')
                ->andWhere('c.createdAt <= :end')
                ->andWhere('c.status = :status')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->setParameter('status', 'accepted')
                ->getQuery()
                ->getSingleScalarResult();
            
            $rate = $total > 0 ? round(($accepted / $total) * 100, 2) : 0;
            
            $result[] = [
                'month' => $date->format('M Y'),
                'rate' => $rate,
                'total' => $total,
                'accepted' => $accepted
            ];
        }
        
        return $result;
    }
    
    /**
     * Get score distribution (ranges: 0-20, 21-40, 41-60, 61-80, 81-100)
     */
    public function getScoreDistribution(): array
    {
        $ranges = [
            '0-20' => 0,
            '21-40' => 0,
            '41-60' => 0,
            '61-80' => 0,
            '81-100' => 0,
        ];
        
        $candidatures = $this->createQueryBuilder('c')
            ->leftJoin('c.matchingScore', 'ms')
            ->addSelect('ms')
            ->getQuery()
            ->getResult();
        
        foreach ($candidatures as $candidature) {
            $matchingScore = $candidature->getMatchingScore();
            if ($matchingScore) {
                $score = $matchingScore->getScore();
                if ($score !== null) {
                    if ($score <= 20) $ranges['0-20']++;
                    elseif ($score <= 40) $ranges['21-40']++;
                    elseif ($score <= 60) $ranges['41-60']++;
                    elseif ($score <= 80) $ranges['61-80']++;
                    else $ranges['81-100']++;
                }
            }
        }
        
        return $ranges;
    }
    
    /**
     * Get average response time in days
     */
    public function getAverageResponseTime(): float
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = "SELECT AVG(DATEDIFF(updated_at, created_at)) as avg_days 
                FROM candidatures 
                WHERE status IN ('accepted', 'rejected') 
                AND updated_at IS NOT NULL";
        
        $result = $conn->executeQuery($sql)->fetchAssociative();
        return round($result['avg_days'] ?? 0, 1);
    }
    
    /**
     * Count candidatures by day of week
     */
    public function countByDayOfWeek(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        $sql = "SELECT DAYNAME(created_at) as day_name, COUNT(*) as count 
                FROM candidatures 
                GROUP BY DAYOFWEEK(created_at), DAYNAME(created_at)
                ORDER BY DAYOFWEEK(created_at)";
        
        $results = $conn->executeQuery($sql)->fetchAllAssociative();
        
        $days = ['Monday' => 0, 'Tuesday' => 0, 'Wednesday' => 0, 'Thursday' => 0, 'Friday' => 0, 'Saturday' => 0, 'Sunday' => 0];
        foreach ($results as $row) {
            $days[$row['day_name']] = (int) $row['count'];
        }
        
        return $days;
    }
    
    /**
     * Get acceptance rate trend over months
     */
    public function getAcceptanceRateTrend(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $total = (int) $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.createdAt >= :start')
                ->andWhere('c.createdAt <= :end')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->getQuery()
                ->getSingleScalarResult();
            
            $accepted = (int) $this->createQueryBuilder('c')
                ->select('COUNT(c.id)')
                ->andWhere('c.createdAt >= :start')
                ->andWhere('c.createdAt <= :end')
                ->andWhere('c.status = :status')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->setParameter('status', 'accepted')
                ->getQuery()
                ->getSingleScalarResult();
            
            $rate = $total > 0 ? round(($accepted / $total) * 100, 2) : 0;
            
            $result[] = [
                'month' => $date->format('M Y'),
                'rate' => $rate
            ];
        }
        
        return $result;
    }

    /**
     * Count candidatures by month for a specific establishment
     */
    public function countByMonthForEstablishment(Establishment $establishment, int $months): array
    {
        $startDate = new \DateTime("-{$months} months");
        $startDate->modify('first day of this month')->setTime(0, 0, 0);
        
        // Get all candidatures for this establishment since start date
        $candidatures = $this->createQueryBuilder('c')
            ->leftJoin('c.offer', 'o')
            ->where('o.establishment = :establishment')
            ->andWhere('c.createdAt >= :startDate')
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
        
        // Count candidatures by month
        foreach ($candidatures as $candidature) {
            $key = $candidature->getCreatedAt()->format('Y-m');
            if (isset($data[$key])) {
                $data[$key]++;
            }
        }
        
        return $data;
    }
}
