<?php

namespace App\Repository;

use App\Entity\MatchingScore;
use App\Entity\Candidature;
use App\Entity\ProjectOffer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MatchingScore>
 */
class MatchingScoreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MatchingScore::class);
    }

    /**
     * Find matching score for a candidature
     */
    public function findByCandidature(Candidature $candidature): ?MatchingScore
    {
        return $this->findOneBy(['candidature' => $candidature]);
    }

    /**
     * Find all matching scores for an offer, ordered by score descending
     */
    public function findByOffer(ProjectOffer $offer): array
    {
        return $this->createQueryBuilder('ms')
            ->innerJoin('ms.candidature', 'c')
            ->where('c.offer = :offer')
            ->setParameter('offer', $offer)
            ->orderBy('ms.score', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get average matching score for an offer
     */
    public function getAverageScoreForOffer(ProjectOffer $offer): float
    {
        $result = $this->createQueryBuilder('ms')
            ->select('AVG(ms.score) as avg_score')
            ->innerJoin('ms.candidature', 'c')
            ->where('c.offer = :offer')
            ->setParameter('offer', $offer)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (float) $result : 0.0;
    }

    /**
     * Get statistics for matching scores
     */
    public function getStatistics(): array
    {
        $conn = $this->getEntityManager()->getConnection();
        
        $sql = 'SELECT 
            COUNT(*) as total,
            AVG(score) as avg_score,
            MIN(score) as min_score,
            MAX(score) as max_score,
            SUM(CASE WHEN match_level = \'excellent\' THEN 1 ELSE 0 END) as excellent_count,
            SUM(CASE WHEN match_level = \'good\' THEN 1 ELSE 0 END) as good_count,
            SUM(CASE WHEN match_level = \'fair\' THEN 1 ELSE 0 END) as fair_count,
            SUM(CASE WHEN match_level = \'low\' THEN 1 ELSE 0 END) as low_count
            FROM matching_scores';
        
        $stmt = $conn->executeQuery($sql);
        $row = $stmt->fetchAssociative();
        
        return [
            'total' => (int) ($row['total'] ?? 0),
            'avg_score' => round((float) ($row['avg_score'] ?? 0), 2),
            'min_score' => round((float) ($row['min_score'] ?? 0), 2),
            'max_score' => round((float) ($row['max_score'] ?? 0), 2),
            'excellent_count' => (int) ($row['excellent_count'] ?? 0),
            'good_count' => (int) ($row['good_count'] ?? 0),
            'fair_count' => (int) ($row['fair_count'] ?? 0),
            'low_count' => (int) ($row['low_count'] ?? 0),
        ];
    }
}
