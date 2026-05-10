<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return User[] Returns an array of User objects
     */
    public function findBySearchQuery(?string $query, ?string $role, ?string $status): array
    {
        $qb = $this->createQueryBuilder('u')
            ->orderBy('u.createdAt', 'DESC');

        if ($query) {
            $qb->andWhere('u.name LIKE :query OR u.email LIKE :query')
                ->setParameter('query', '%' . $query . '%');
        }

        if ($role) {
            $qb->andWhere('u.role = :role')
                ->setParameter('role', $role);
        }

        if ($status !== null && $status !== '') {
            if ($status === 'active') {
                $qb->andWhere('u.isActive = :active')
                    ->setParameter('active', true);
            } elseif ($status === 'inactive') {
                $qb->andWhere('u.isActive = :active')
                    ->setParameter('active', false);
            } elseif ($status === 'verified') {
                $qb->andWhere('u.isVerified = :verified')
                    ->setParameter('verified', true);
            }
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Find users by role
     * @return User[]
     */
    public function findByRole(string $role): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.role = :role')
            ->setParameter('role', $role)
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count users by month (last N months)
     */
    public function countByMonth(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $count = (int) $this->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->andWhere('u.createdAt >= :start')
                ->andWhere('u.createdAt <= :end')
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
     * Count users by role
     */
    public function countByRole(): array
    {
        return $this->createQueryBuilder('u')
            ->select('u.role, COUNT(u.id) as count')
            ->groupBy('u.role')
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Count active vs inactive users
     */
    public function countByStatus(): array
    {
        $active = (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getSingleScalarResult();
        
        $inactive = (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.isActive = :active')
            ->setParameter('active', false)
            ->getQuery()
            ->getSingleScalarResult();
        
        return [
            'active' => $active,
            'inactive' => $inactive
        ];
    }
    
    /**
     * Get user growth rate (last 6 months)
     */
    public function getUserGrowthRate(int $months): array
    {
        $result = [];
        $now = new \DateTime();
        
        for ($i = $months - 1; $i >= 0; $i--) {
            $date = (clone $now)->modify("-{$i} months");
            $startOfMonth = (clone $date)->modify('first day of this month')->setTime(0, 0, 0);
            $endOfMonth = (clone $date)->modify('last day of this month')->setTime(23, 59, 59);
            
            $newUsers = (int) $this->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->andWhere('u.createdAt >= :start')
                ->andWhere('u.createdAt <= :end')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth)
                ->getQuery()
                ->getSingleScalarResult();
            
            $totalUsers = (int) $this->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->andWhere('u.createdAt <= :end')
                ->setParameter('end', $endOfMonth)
                ->getQuery()
                ->getSingleScalarResult();
            
            $result[] = [
                'month' => $date->format('M Y'),
                'new' => $newUsers,
                'total' => $totalUsers
            ];
        }
        
        return $result;
    }

    /**
     * Find all users with minimal data for dashboard statistics
     * Uses partial objects to load only necessary fields
     */
    public function findAllForDashboardStats(): array
    {
        return $this->createQueryBuilder('u')
            ->select('partial u.{id, role, isActive, createdAt}')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count users without loading entities
     * Much faster than count(findAll())
     */
    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Count new users this month without loading entities
     */
    public function countNewThisMonth(): int
    {
        $startOfMonth = new \DateTime('first day of this month 00:00:00');
        
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.createdAt >= :start')
            ->setParameter('start', $startOfMonth)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
