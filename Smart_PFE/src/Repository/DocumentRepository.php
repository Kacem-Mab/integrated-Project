<?php

namespace App\Repository;

use App\Entity\Document;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class DocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    /**
     * Search documents with various filters
     */
    public function searchDocuments(?string $search = null, ?string $category = null, ?string $type = null, string $sortBy = 'uploadedAt', string $order = 'DESC'): array
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.project', 'p')
            ->leftJoin('d.uploadedBy', 'u')
            ->addSelect('p', 'u');

        if ($search) {
            $qb->andWhere('d.filename LIKE :search OR d.description LIKE :search OR p.title LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if ($category) {
            $qb->andWhere('d.category = :category')
               ->setParameter('category', $category);
        }

        if ($type) {
            $qb->andWhere('d.fileType = :type')
               ->setParameter('type', $type);
        }

        $qb->orderBy('d.' . $sortBy, $order);

        return $qb->getQuery()->getResult();
    }

    /**
     * Get document statistics
     */
    public function getStatistics(): array
    {
        $qb = $this->createQueryBuilder('d');
        $docs = $qb->getQuery()->getResult();

        $stats = [
            'total' => count($docs),
            'byCategory' => [],
            'byType' => [],
        ];

        foreach ($docs as $doc) {
            if ($doc->getCategory()) {
                $cat = $doc->getCategory()->value;
                $stats['byCategory'][$cat] = ($stats['byCategory'][$cat] ?? 0) + 1;
            } else {
                $stats['byCategory']['none'] = ($stats['byCategory']['none'] ?? 0) + 1;
            }

            $type = $doc->getFileType();
            if ($type) {
                $stats['byType'][$type] = ($stats['byType'][$type] ?? 0) + 1;
            }
        }

        return $stats;
    }
}
