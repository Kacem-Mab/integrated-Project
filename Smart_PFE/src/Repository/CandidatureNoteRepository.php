<?php

namespace App\Repository;

use App\Entity\Candidature;
use App\Entity\CandidatureNote;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CandidatureNote>
 */
class CandidatureNoteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CandidatureNote::class);
    }

    /**
     * Find all notes for a candidature, ordered by creation date (newest first)
     */
    public function findByCandidature(Candidature $candidature): array
    {
        return $this->createQueryBuilder('n')
            ->leftJoin('n.author', 'a')
            ->addSelect('a')
            ->where('n.candidature = :candidature')
            ->setParameter('candidature', $candidature)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Get average rating for a candidature
     */
    public function getAverageRating(Candidature $candidature): ?float
    {
        $result = $this->createQueryBuilder('n')
            ->select('AVG(n.rating) as avgRating')
            ->where('n.candidature = :candidature')
            ->andWhere('n.rating IS NOT NULL')
            ->setParameter('candidature', $candidature)
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? round((float) $result, 1) : null;
    }

    /**
     * Count notes for a candidature
     */
    public function countByCandidature(Candidature $candidature): int
    {
        return $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.candidature = :candidature')
            ->setParameter('candidature', $candidature)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Get latest note for a candidature
     */
    public function getLatestNote(Candidature $candidature): ?CandidatureNote
    {
        return $this->createQueryBuilder('n')
            ->leftJoin('n.author', 'a')
            ->addSelect('a')
            ->where('n.candidature = :candidature')
            ->setParameter('candidature', $candidature)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
