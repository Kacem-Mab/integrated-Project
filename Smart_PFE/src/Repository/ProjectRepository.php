<?php

namespace App\Repository;

use App\Entity\Project;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ProjectRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Project::class);
    }

    /**
     * Find all projects where user is owner or member
     */
    public function findByUserOwnerOrMember($user): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.members', 'm')
            ->where('p.owner = :user')
            ->orWhere('m.user = :user AND m.status = :approved')
            ->setParameter('user', $user)
            ->setParameter('approved', \App\Enum\ProjectMemberStatus::APPROVED)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all projects supervised by a specific user
     */
    public function findBySupervisor($supervisor): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.supervisor = :supervisor')
            ->setParameter('supervisor', $supervisor)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search projects with filters
     */
    public function searchProjects(
        $user = null,
        ?string $search = null,
        ?string $status = null,
        ?string $type = null,
        string $sortBy = 'createdAt',
        string $order = 'DESC'
    ): array {
        $qb = $this->createQueryBuilder('p');
        
        // Filter by user if provided
        if ($user) {
            $qb->leftJoin('p.members', 'm')
               ->where('p.owner = :user')
               ->orWhere('p.supervisor = :user')
               ->orWhere('m.user = :user AND m.status = :approved')
               ->setParameter('user', $user)
               ->setParameter('approved', \App\Enum\ProjectMemberStatus::APPROVED);
        }
        
        // Search in title and description
        if ($search) {
            $qb->andWhere('p.title LIKE :search OR p.description LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        // Filter by status
        if ($status) {
            $qb->andWhere('p.status = :status')
               ->setParameter('status', $status);
        }
        
        // Filter by type
        if ($type) {
            $qb->andWhere('p.projectType = :type')
               ->setParameter('type', $type);
        }
        
        // Sort
        $validSortFields = ['title', 'createdAt', 'status', 'projectType'];
        if (in_array($sortBy, $validSortFields)) {
            $qb->orderBy('p.' . $sortBy, $order);
        } else {
            $qb->orderBy('p.createdAt', 'DESC');
        }
        
        return $qb->getQuery()->getResult();
    }

    /**
     * Find all projects with minimal data for dashboard statistics
     * Uses partial objects to load only necessary fields
     */
    public function findAllForDashboardStats(): array
    {
        return $this->createQueryBuilder('p')
            ->select('partial p.{id, status, createdAt}')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all projects with owner and supervisor for display
     * Optimized with JOIN FETCH to avoid N+1 queries
     */
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.owner', 'o')->addSelect('o')
            ->leftJoin('p.supervisor', 's')->addSelect('s')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
