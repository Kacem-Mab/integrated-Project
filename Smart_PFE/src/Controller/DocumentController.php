<?php

namespace App\Controller;

use App\Entity\Document;
use App\Form\DocumentType;
use App\Repository\DocumentRepository;
use App\Repository\ProjectRepository;
use App\Service\FileUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/documents')]
#[IsGranted('ROLE_USER')]
class DocumentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentRepository $documentRepository,
        private ProjectRepository $projectRepository,
        private FileUploadService $fileUploadService
    ) {}

    /**
     * List all documents accessible by the user
     */
    #[Route('/', name: 'document_index', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        
        if ($this->isGranted('ROLE_ADMIN')) {
            // Admin sees all documents
            $documents = $this->documentRepository->findAll();
        } elseif ($this->isGranted('ROLE_SUPERVISOR')) {
            // Supervisor sees documents from supervised projects
            $projects = $this->projectRepository->findBy(['supervisor' => $user]);
            $documents = [];
            foreach ($projects as $project) {
                $documents = array_merge($documents, $project->getDocuments()->toArray());
            }
        } else {
            // Student sees documents from their projects (owner or member)
            $projects = $this->projectRepository->findByUserOwnerOrMember($user);
            $documents = [];
            foreach ($projects as $project) {
                $documents = array_merge($documents, $project->getDocuments()->toArray());
            }
        }
        
        // Sort by upload date (most recent first)
        usort($documents, function($a, $b) {
            return $b->getUploadedAt() <=> $a->getUploadedAt();
        });
        
        // Use different template for admin
        $template = $this->isGranted('ROLE_ADMIN') ? 'document/admin_index.html.twig' : 'document/index.html.twig';
        
        return $this->render($template, [
            'documents' => $documents,
        ]);
    }

    /**
     * Upload a new document
     */
    #[Route('/upload', name: 'document_upload', methods: ['GET', 'POST'])]
    public function upload(Request $request): Response
    {
        // Get user's projects
        $user = $this->getUser();
        if ($this->isGranted('ROLE_ADMIN')) {
            $projects = $this->projectRepository->findAll();
        } else {
            $projects = $this->projectRepository->findByUserOwnerOrMember($user);
        }
        
        $document = new Document();
        $form = $this->createForm(DocumentType::class, $document, [
            'projects' => $projects
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            
            // Check if user has access to the selected project
            $project = $document->getProject();
            
            if (!$this->canAccessProject($project, $this->getUser())) {
                $this->addFlash('error', 'You do not have permission to upload documents to this project.');
                return $this->redirectToRoute('document_upload');
            }
            
            try {
                // Upload the file to the 'documents' subfolder
                $fileData = $this->fileUploadService->upload($file, 'documents');
                
                // Set document properties
                $document->setFilename($fileData['filename']);
                $document->setFilePath($fileData['path']);
                $document->setFileType($fileData['type']);
                $document->setUploadedBy($this->getUser());
                
                // Save to database
                $this->entityManager->persist($document);
                $this->entityManager->flush();
                
                $this->addFlash('success', 'Document uploaded successfully!');
                return $this->redirectToRoute('document_index');
                
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to upload document: ' . $e->getMessage());
                
                // Stay on the form to show the error
                return $this->render('document/upload.html.twig', [
                    'form' => $form,
                ]);
            }
        }

        return $this->render('document/upload.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Download a document
     */
    #[Route('/{id}/download', name: 'document_download', methods: ['GET'])]
    public function download(Document $document): Response
    {
        // Check if user has access to this document
        if (!$this->canAccessProject($document->getProject(), $this->getUser())) {
            throw $this->createAccessDeniedException('You do not have permission to download this document.');
        }
        
        $filePath = $this->fileUploadService->getFullPath($document->getFilePath());
        
        if (!file_exists($filePath)) {
            $this->addFlash('error', 'File not found.');
            return $this->redirectToRoute('document_index');
        }
        
        $response = new BinaryFileResponse($filePath);
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $document->getFilename()
        );
        
        return $response;
    }

    /**
     * Delete a document
     */
    #[Route('/{id}/delete', name: 'document_delete', methods: ['POST'])]
    public function delete(Request $request, Document $document): Response
    {
        // Check if user can delete this document (owner or admin)
        if (!$this->canDeleteDocument($document, $this->getUser())) {
            throw $this->createAccessDeniedException('You do not have permission to delete this document.');
        }
        
        // Check CSRF token
        if ($this->isCsrfTokenValid('delete'.$document->getId(), $request->request->get('_token'))) {
            try {
                // Delete the file from filesystem
                $this->fileUploadService->delete($document->getFilePath());
                
                // Delete from database
                $this->entityManager->remove($document);
                $this->entityManager->flush();
                
                $this->addFlash('success', 'Document deleted successfully!');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Failed to delete document: ' . $e->getMessage());
            }
        } else {
            $this->addFlash('error', 'Invalid security token.');
        }
        
        return $this->redirectToRoute('document_index');
    }

    /**
     * Check if user can access a project
     */
    private function canAccessProject($project, $user): bool
    {
        // Admin can access any project
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }
        
        // Owner can access their project
        if ($project->getOwner() === $user) {
            return true;
        }
        
        // Supervisor can access supervised projects
        if ($project->getSupervisor() === $user) {
            return true;
        }
        
        // Check if user is a member
        foreach ($project->getMembers() as $member) {
            if ($member->getUser() === $user) {
                return true;
            }
        }
        
        return false;
    }

    /**
     * Check if user can delete a document
     */
    private function canDeleteDocument(Document $document, $user): bool
    {
        // Admin can delete any document
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }
        
        // User can delete their own uploads
        if ($document->getUploadedBy() === $user) {
            return true;
        }
        
        return false;
    }

    /**
     * Run OCR on a document image (AJAX)
     */
    #[Route('/{id}/ocr', name: 'document_ocr', methods: ['GET'])]
    public function ocr(Document $document, \App\Service\GeminiService $geminiService): Response
    {
        // Check access
        if (!$this->canAccessProject($document->getProject(), $this->getUser())) {
            return $this->json(['error' => 'Access denied'], 403);
        }

        // Check if OCR already done
        if ($document->getOcrText()) {
            return $this->json([
                'success' => true,
                'text' => $document->getOcrText(),
                'cached' => true,
            ]);
        }

        // Check if file is compatible (Image, PDF, or Text)
        $compatibleMimeTypes = [
            'image/jpeg', 'image/png', 'image/gif', 'image/webp',
            'application/pdf', 'text/plain'
        ];
        $fileType = strtolower($document->getFileType() ?? '');
        $extension = strtolower(pathinfo($document->getFilename(), PATHINFO_EXTENSION));
        
        $isCompatible = false;
        foreach ($compatibleMimeTypes as $type) {
            if (str_contains($fileType, $type)) {
                $isCompatible = true;
                break;
            }
        }
        
        if (!$isCompatible && in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt'])) {
            $isCompatible = true;
        }

        if (!$isCompatible) {
            return $this->json([
                'success' => false,
                'error' => 'OCR works with Images, PDFs, and Text files. This file is: ' . ($fileType ?: $extension),
            ]);
        }

        // Smart Path Resolver: Check stored path, then check with 'documents/' prefix
        $path = $document->getFilePath();
        $filePath = $this->fileUploadService->getFullPath($path);
        
        if (!file_exists($filePath) && !str_starts_with($path, 'documents/')) {
            $filePath = $this->fileUploadService->getFullPath('documents/' . $path);
        }

        if (!file_exists($filePath)) {
            return $this->json(['success' => false, 'error' => 'File not found on server at: ' . $path]);
        }

        // Run OCR / Extraction
        $extractedText = $geminiService->extractTextFromDocument($filePath);

        // Save result
        $document->setOcrText($extractedText);
        $this->entityManager->flush();

        return $this->json([
            'success' => true,
            'text' => $extractedText,
            'cached' => false,
        ]);
    }

    /**
     * Perform AI Analysis on a document (AJAX)
     */
    #[Route('/{id}/analyze', name: 'document_analyze', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function analyze(Document $projectDocument, \App\Service\GeminiService $geminiService, EntityManagerInterface $entityManager): Response
    {
        // Simple security check (could be more advanced based on project ownership)
        if (!$this->isGranted('ROLE_USER')) {
            return $this->json(['error' => 'Access denied'], 403);
        }

        // Check compatibility
        $extension = strtolower(pathinfo($projectDocument->getFilename(), PATHINFO_EXTENSION));
        $compatible = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt'];
        if (!in_array($extension, $compatible)) {
            return $this->json(['error' => 'Unsupported format for analysis: ' . $extension], 400);
        }

        // Smart Path Resolver
        $path = $projectDocument->getFilePath();
        $filePath = $this->fileUploadService->getFullPath($path);

        if (!file_exists($filePath) && !str_starts_with($path, 'documents/')) {
            $filePath = $this->fileUploadService->getFullPath('documents/' . $path);
        }

        if (!file_exists($filePath)) {
            return $this->json(['error' => 'File not found on server at: ' . $path], 404);
        }
        
        $project = $projectDocument->getProject();
        $analysis = $geminiService->analyzeDocumentContent(
            $filePath, 
            $project->getTitle(), 
            $project->getDescription() ?? 'No description'
        );
        
        $projectDocument->setAnalysisText($analysis);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'analysis' => $analysis
        ]);
    }

    /**
     * Export documents to Excel/CSV
     */
    #[Route('/export-excel', name: 'document_export_excel', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function exportExcel(\App\Service\ExcelExportService $excelService): Response
    {
        $user = $this->getUser();
        
        if ($this->isGranted('ROLE_ADMIN')) {
            $documents = $this->documentRepository->findAll();
        } elseif ($this->isGranted('ROLE_SUPERVISOR')) {
            $projects = $this->projectRepository->findBy(['supervisor' => $user]);
            $documents = [];
            foreach ($projects as $project) {
                $documents = array_merge($documents, $project->getDocuments()->toArray());
            }
        } else {
            $projects = $this->projectRepository->findByUserOwnerOrMember($user);
            $documents = [];
            foreach ($projects as $project) {
                $documents = array_merge($documents, $project->getDocuments()->toArray());
            }
        }
        
        // Sort by upload date
        usort($documents, function($a, $b) {
            return $b->getUploadedAt() <=> $a->getUploadedAt();
        });
        
        // Generate CSV
        $csv = $excelService->exportDocumentsToCsv($documents);
        
        // Create response
        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="documents-' . date('Y-m-d') . '.csv"');
        
        return $response;
    }
}
