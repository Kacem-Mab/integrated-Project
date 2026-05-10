<?php

namespace App\Service;

/**
 * Simple Excel/CSV Export Service (No external dependencies)
 */
class ExcelExportService
{
    /**
     * Export projects to CSV format
     */
    public function exportProjectsToCsv(array $projects): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Headers
        fputcsv($output, [
            'ID',
            'Title',
            'Status',
            'Type',
            'Owner',
            'Supervisor',
            'Establishment',
            'Created At',
            'Updated At',
            'Description'
        ]);
        
        // Data rows
        foreach ($projects as $project) {
            fputcsv($output, [
                $project->getId(),
                $project->getTitle(),
                $project->getStatus() ? $project->getStatus()->value : '',
                $project->getProjectType() ? $project->getProjectType()->value : '',
                $project->getOwner() ? $project->getOwner()->getName() : '',
                $project->getSupervisor() ? $project->getSupervisor()->getName() : '',
                $project->getEstablishment() ? $project->getEstablishment()->getName() : '',
                $project->getCreatedAt() ? $project->getCreatedAt()->format('Y-m-d H:i:s') : '',
                $project->getUpdatedAt() ? $project->getUpdatedAt()->format('Y-m-d H:i:s') : '',
                $project->getDescription() ?? ''
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
    
    /**
     * Export comments to CSV format
     */
    public function exportCommentsToCsv(array $comments): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Headers
        fputcsv($output, [
            'ID',
            'Subject',
            'Content',
            'Type',
            'Target',
            'Importance',
            'Sentiment',
            'Author',
            'Created At',
            'Element Type',
            'Element ID'
        ]);
        
        // Data rows
        foreach ($comments as $comment) {
            fputcsv($output, [
                $comment->getId(),
                $comment->getSubject() ?? '',
                strip_tags($comment->getContent() ?? ''),
                $comment->getCommentType() ?? '',
                $comment->getTarget() ?? '',
                $comment->getImportance() ?? '',
                $comment->getSentiment() ?? '',
                $comment->getAuthor() ? $comment->getAuthor()->getName() : '',
                $comment->getCreatedAt() ? $comment->getCreatedAt()->format('Y-m-d H:i:s') : '',
                $comment->getCommentableTypeValue() ?? '',
                $comment->getCommentableId() ?? ''
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
    
    /**
     * Export documents to CSV format
     */
    public function exportDocumentsToCsv(array $documents): string
    {
        $output = fopen('php://temp', 'r+');
        
        // Headers
        fputcsv($output, [
            'ID',
            'Filename',
            'Category',
            'Description',
            'Project',
            'Uploaded By',
            'Uploaded At',
            'File Type'
        ]);
        
        // Data rows
        foreach ($documents as $document) {
            fputcsv($output, [
                $document->getId(),
                $document->getFilename(),
                $document->getCategory() ? $document->getCategory()->value : '',
                $document->getDescription() ?? '',
                $document->getProject() ? $document->getProject()->getTitle() : '',
                $document->getUploadedBy() ? $document->getUploadedBy()->getName() : '',
                $document->getUploadedAt() ? $document->getUploadedAt()->format('Y-m-d H:i:s') : '',
                $document->getFileType() ?? ''
            ]);
        }
        
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        
        return $csv;
    }
}
