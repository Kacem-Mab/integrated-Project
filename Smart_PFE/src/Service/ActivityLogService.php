<?php

namespace App\Service;

use App\Entity\Project;
use App\Repository\CommentRepository;
use App\Repository\DocumentRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service to track and display project activity timeline
 */
class ActivityLogService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CommentRepository $commentRepository,
        private DocumentRepository $documentRepository
    ) {}

    /**
     * Get project timeline (all activities)
     */
    public function getProjectTimeline(Project $project): array
    {
        $timeline = [];
        
        // 1. Project creation
        $timeline[] = [
            'type' => 'project_created',
            'icon' => '🚀',
            'title' => 'Project Created',
            'description' => 'Project "' . $project->getTitle() . '" was created',
            'user' => $project->getOwner() ? $project->getOwner()->getName() : 'Unknown',
            'date' => $project->getCreatedAt(),
            'color' => '#667eea'
        ];
        
        // 2. Status changes (if updatedAt != createdAt)
        if ($project->getUpdatedAt() && $project->getUpdatedAt() != $project->getCreatedAt()) {
            $timeline[] = [
                'type' => 'project_updated',
                'icon' => '✏️',
                'title' => 'Project Updated',
                'description' => 'Status changed to: ' . ($project->getStatus() ? $project->getStatus()->value : 'Unknown'),
                'user' => $project->getOwner() ? $project->getOwner()->getName() : 'Unknown',
                'date' => $project->getUpdatedAt(),
                'color' => '#f5a425'
            ];
        }
        
        // 3. Comments
        $comments = $this->commentRepository->searchComments(
            null,
            '',
            'project',
            $project->getId(),
            'createdAt',
            'ASC'
        );
        
        foreach ($comments as $comment) {
            $timeline[] = [
                'type' => 'comment_added',
                'icon' => '💬',
                'title' => 'Comment Added',
                'description' => $comment->getSubject() ?? substr($comment->getContent() ?? '', 0, 50) . '...',
                'user' => $comment->getAuthor() ? $comment->getAuthor()->getName() : 'Unknown',
                'date' => $comment->getCreatedAt(),
                'color' => '#4ECDC4'
            ];
        }
        
        // 4. Documents
        $documents = $project->getDocuments();
        foreach ($documents as $document) {
            $timeline[] = [
                'type' => 'document_uploaded',
                'icon' => '📄',
                'title' => 'Document Uploaded',
                'description' => $document->getFilename(),
                'user' => $document->getUploadedBy() ? $document->getUploadedBy()->getName() : 'Unknown',
                'date' => $document->getUploadedAt(),
                'color' => '#28a745'
            ];
        }
        
        // 5. Team members
        $members = $project->getMembers();
        foreach ($members as $member) {
            $timeline[] = [
                'type' => 'member_joined',
                'icon' => '👥',
                'title' => 'Team Member Joined',
                'description' => $member->getUser() ? $member->getUser()->getName() : 'Unknown' . ' joined the team',
                'user' => $member->getUser() ? $member->getUser()->getName() : 'Unknown',
                'date' => $member->getJoinedAt() ?? $project->getCreatedAt(),
                'color' => '#17a2b8'
            ];
        }
        
        // Sort by date (most recent first)
        usort($timeline, function($a, $b) {
            return $b['date'] <=> $a['date'];
        });
        
        return $timeline;
    }
    
    /**
     * Get recent activities across all user's projects
     */
    public function getUserRecentActivities($user, int $limit = 10): array
    {
        // This would aggregate activities from all user's projects
        // For now, simplified version
        return [];
    }
}
