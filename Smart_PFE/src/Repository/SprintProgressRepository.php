<?php

namespace App\Repository;

use App\Entity\Sprint;
use App\Entity\SprintProgress;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SprintProgressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SprintProgress::class);
    }

    public function findBySprintAndDate(Sprint $sprint, \DateTimeInterface $date): ?SprintProgress
    {
        return $this->createQueryBuilder('sp')
            ->where('sp.sprint = :sprint')
            ->andWhere('sp.date = :date')
            ->setParameter('sprint', $sprint)
            ->setParameter('date', $date)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findBySprint(Sprint $sprint): array
    {
        return $this->createQueryBuilder('sp')
            ->where('sp.sprint = :sprint')
            ->setParameter('sprint', $sprint)
            ->orderBy('sp.date', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
