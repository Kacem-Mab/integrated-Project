<?php

namespace App\Repository;

use App\Entity\Comment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CommentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Comment::class);
    }

    /**
     * Search comments with filters
     */
    public function searchComments(
        $user = null,
        ?string $search = null,
        ?string $type = null,
        ?int $elementId = null,
        string $sortBy = 'createdAt',
        string $order = 'DESC'
    ): array {
        $qb = $this->createQueryBuilder('c');
        
        // Filter by user if provided (comments by user or on user's projects)
        if ($user) {
            if (in_array('ROLE_ADMIN', $user->getRoles())) {
                // Admin sees all comments
            } else {
                // Users see their own comments
                $qb->where('c.authorId = :userId')
                   ->setParameter('userId', $user->getId());
            }
        }
        
        // Search in content
        if ($search) {
            $qb->andWhere('c.content LIKE :search OR c.subject LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        // Filter by commentable type
        if ($type) {
            $qb->andWhere('c.commentableTypeValue = :type')
               ->setParameter('type', $type);
        }
        
        // Filter by element ID
        if ($elementId) {
            $qb->andWhere('c.commentableId = :elementId')
               ->setParameter('elementId', $elementId);
        }
        
        // Sort
        $validSortFields = ['content', 'createdAt', 'commentableTypeValue', 'subject'];
        if (in_array($sortBy, $validSortFields)) {
            $qb->orderBy('c.' . $sortBy, $order);
        } else {
            $qb->orderBy('c.createdAt', 'DESC');
        }
        
        return $qb->getQuery()->getResult();
    }

    /**
     * Get comments statistics
     */
    public function getStatistics($user = null): array
    {
        $qb = $this->createQueryBuilder('c');
        
        if ($user && !in_array('ROLE_ADMIN', $user->getRoles())) {
            $qb->where('c.authorId = :userId')
               ->setParameter('userId', $user->getId());
        }
        
        $comments = $qb->getQuery()->getResult();
        
        $stats = [
            'total' => count($comments),
            'today' => 0,
            'thisWeek' => 0,
            'thisMonth' => 0,
            'byType' => [],
        ];
        
        $today = new \DateTime('today');
        $weekAgo = new \DateTime('-7 days');
        $monthAgo = new \DateTime('-30 days');
        
        foreach ($comments as $comment) {
            // Count by date
            if ($comment->getCreatedAt() >= $today) {
                $stats['today']++;
            }
            if ($comment->getCreatedAt() >= $weekAgo) {
                $stats['thisWeek']++;
            }
            if ($comment->getCreatedAt() >= $monthAgo) {
                $stats['thisMonth']++;
            }
            
            // Count by type
            $commentableType = $comment->getCommentableType();
            if ($commentableType) {
                $type = $commentableType->value;
                if (!isset($stats['byType'][$type])) {
                    $stats['byType'][$type] = 0;
                }
                $stats['byType'][$type]++;
            }
        }
        
        return $stats;
    }

    /**
     * Load authors for comments
     */
    public function loadAuthors(array $comments): array
    {
        if (empty($comments)) {
            return $comments;
        }

        // Get all unique author IDs
        $authorIds = array_unique(array_map(fn($c) => $c->getAuthorId(), $comments));
        
        // Load all authors in one query
        $authors = $this->getEntityManager()
            ->getRepository(\App\Entity\User::class)
            ->createQueryBuilder('u')
            ->where('u.id IN (:ids)')
            ->setParameter('ids', $authorIds)
            ->getQuery()
            ->getResult();
        
        // Create a map of author ID => author
        $authorMap = [];
        foreach ($authors as $author) {
            $authorMap[$author->getId()] = $author;
        }
        
        // Assign authors to comments
        foreach ($comments as $comment) {
            $authorId = $comment->getAuthorId();
            if (isset($authorMap[$authorId])) {
                $comment->setAuthor($authorMap[$authorId]);
            }
        }
        
        return $comments;
    }

    /**
     * Find comments with their replies organized in a tree structure
     */
    public function findWithReplies(string $type, int $elementId): array
    {
        // Get all comments (parents and replies)
        $allComments = $this->findBy([
            'commentableTypeValue' => $type,
            'commentableId' => $elementId
        ], ['createdAt' => 'ASC']);
        
        // Load authors for all comments
        $allComments = $this->loadAuthors($allComments);
        
        // Organize into tree structure (parents with their replies)
        $commentTree = [];
        $repliesMap = [];
        
        // First pass: separate parents and replies
        foreach ($allComments as $comment) {
            if ($comment->getParentId() === null) {
                $commentTree[$comment->getId()] = $comment;
            } else {
                if (!isset($repliesMap[$comment->getParentId()])) {
                    $repliesMap[$comment->getParentId()] = [];
                }
                $repliesMap[$comment->getParentId()][] = $comment;
            }
        }
        
        // Second pass: attach replies to parents recursively
        $this->attachReplies($commentTree, $repliesMap);
        
        // Return only parent comments (with their replies attached)
        return array_values($commentTree);
    }
    
    /**
     * Recursively attach replies to comments
     */
    private function attachReplies(array &$comments, array $repliesMap): void
    {
        foreach ($comments as $comment) {
            $commentId = $comment->getId();
            if (isset($repliesMap[$commentId])) {
                foreach ($repliesMap[$commentId] as $reply) {
                    $comment->addReply($reply);
                }
                
                // Recursively attach replies to replies
                $replies = $comment->getReplies();
                $this->attachReplies($replies, $repliesMap);
            }
        }
    }

}
