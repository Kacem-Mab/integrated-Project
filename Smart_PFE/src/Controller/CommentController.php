<?php

namespace App\Controller;

use App\Entity\Comment;
use App\Form\CommentType;
use App\Repository\CommentRepository;
use App\Enum\CommentableType as CommentableTypeEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/comments')]
class CommentController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CommentRepository $commentRepository,
        private \App\Service\AkismetService $akismetService,
        private \App\Service\GeminiService $geminiService,
        private \App\Service\HuggingFaceClient $huggingFace,
        private \App\Service\ContentFilterService $contentFilter
    ) {}

    /**
     * List all comments
     */
    #[Route('/', name: 'comment_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered comments
        $comments = $this->commentRepository->searchComments(
            $user,
            $search,
            $type,
            null,
            $sortBy,
            $order
        );
        
        // Load authors for comments
        $comments = $this->commentRepository->loadAuthors($comments);
        
        // Get statistics
        $stats = $this->commentRepository->getStatistics($user);
        
        return $this->render('comment/index.html.twig', [
            'comments' => $comments,
            'stats' => $stats,
            'currentFilters' => [
                'search' => $search,
                'type' => $type,
                'sort' => $sortBy,
                'order' => $order,
            ],
        ]);
    }

    /**
     * List comments by type and ID
     */
    #[Route('/by/{type}/{id}', name: 'comment_by_element', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function byElement(string $type, int $id): Response
    {
        // Use the new method to get comments with replies in tree structure
        $comments = $this->commentRepository->findWithReplies($type, $id);
        
        return $this->render('comment/by_element.html.twig', [
            'comments' => $comments,
            'type' => $type,
            'elementId' => $id,
        ]);
    }

    /**
     * Show a specific comment
     */
    #[Route('/{id}', name: 'comment_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Comment $comment): Response
    {
        // Load author manually
        if ($comment->getAuthorId()) {
            $author = $this->entityManager->getRepository(\App\Entity\User::class)->find($comment->getAuthorId());
            $comment->setAuthor($author);
        }

        return $this->render('comment/show.html.twig', [
            'comment' => $comment,
        ]);
    }


    /**
     * Create a new comment
     */
    #[Route('/new', name: 'comment_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request): Response
    {
        $comment = new Comment();
        $comment->setAuthor($this->getUser());
        
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $securityResult = $this->processCommentSecurity($comment, $request);
            if ($securityResult instanceof Response) {
                return $securityResult;
            }

            $this->entityManager->persist($comment);
            $this->entityManager->flush();

            $this->addFlash('success', 'Comment added successfully!');
            return $this->redirectToRoute('comment_show', ['id' => $comment->getId()]);
        }

        return $this->render('comment/new.html.twig', [
            'comment' => $comment,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Create a comment for a specific element
     */
    #[Route('/new/{type}/{id}', name: 'comment_new_for_element', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function newForElement(Request $request, string $type, int $id): Response
    {
        $comment = new Comment();
        $comment->setCommentableTypeValue($type); // Use string value directly
        $comment->setCommentableId($id);
        $comment->setAuthor($this->getUser()); // Set author BEFORE form handling
        
        // Set default values for required fields
        $comment->setSubject(''); // Will be filled by form
        $comment->setCommentType('question'); // Default value
        $comment->setTarget('other'); // Default value
        $comment->setImportance('medium'); // Default value
        
        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $securityResult = $this->processCommentSecurity($comment, $request, 'comment/new_for_element.html.twig', [
                'type' => $type,
                'elementId' => $id
            ]);
            
            if ($securityResult instanceof Response) {
                return $securityResult;
            }

            $this->entityManager->persist($comment);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Comment added successfully!');
            
            return $this->redirectToRoute('comment_by_element', [
                'type' => $type,
                'id' => $id
            ]);
        }

        return $this->render('comment/new_for_element.html.twig', [
            'comment' => $comment,
            'form' => $form,
            'type' => $type,
            'elementId' => $id,
        ]);
    }

    /**
     * Edit an existing comment
     */
    #[Route('/{id}/edit', name: 'comment_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, Comment $comment): Response
    {
        // Load author manually
        if ($comment->getAuthorId()) {
            $author = $this->entityManager->getRepository(\App\Entity\User::class)->find($comment->getAuthorId());
            $comment->setAuthor($author);
        }
        
        // Check if user can edit this comment
        if ($comment->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot edit this comment.');
        }

        $form = $this->createForm(CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            $this->addFlash('success', 'Comment updated successfully!');
            
            return $this->redirectToRoute('comment_show', ['id' => $comment->getId()]);
        }

        return $this->render('comment/edit.html.twig', [
            'comment' => $comment,
            'form' => $form,
        ]);
    }

    /**
     * Reply to a comment
     */
    #[Route('/{id}/reply', name: 'comment_reply', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function reply(Request $request, Comment $parentComment): Response
    {
        // Load parent comment author
        if ($parentComment->getAuthorId()) {
            $author = $this->entityManager->getRepository(\App\Entity\User::class)->find($parentComment->getAuthorId());
            $parentComment->setAuthor($author);
        }
        
        // Create a new reply comment
        $reply = new Comment();
        $reply->setParentId($parentComment->getId());
        $reply->setCommentableTypeValue($parentComment->getCommentableTypeValue());
        $reply->setCommentableId($parentComment->getCommentableId());
        $reply->setAuthor($this->getUser());
        
        // Set default values
        $reply->setCommentType('question');
        $reply->setTarget('other');
        $reply->setImportance('medium');
        
        $form = $this->createForm(CommentType::class, $reply);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $securityResult = $this->processCommentSecurity($reply, $request, 'comment/reply.html.twig', [
                'parentComment' => $parentComment
            ]);

            if ($securityResult instanceof Response) {
                return $securityResult;
            }

            $this->entityManager->persist($reply);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Reply added successfully!');
            
            return $this->redirectToRoute('comment_by_element', [
                'type' => $reply->getCommentableTypeValue(),
                'id' => $reply->getCommentableId()
            ]);
        }

        return $this->render('comment/reply.html.twig', [
            'parentComment' => $parentComment,
            'reply' => $reply,
            'form' => $form,
        ]);
    }

    /**
     * Delete a comment
     */
    #[Route('/{id}/delete', name: 'comment_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function delete(Request $request, Comment $comment): Response
    {
        // Load author manually
        if ($comment->getAuthorId()) {
            $author = $this->entityManager->getRepository(\App\Entity\User::class)->find($comment->getAuthorId());
            $comment->setAuthor($author);
        }
        
        // Check if user can delete this comment
        if ($comment->getAuthor() !== $this->getUser() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException('You cannot delete this comment.');
        }

        // Check CSRF token for security
        if ($this->isCsrfTokenValid('delete'.$comment->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($comment);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Comment deleted successfully!');
        } else {
            $this->addFlash('error', 'Invalid security token.');
        }

        return $this->redirectToRoute('comment_index');
    }

    /**
     * Export comments list to PDF
     */
    #[Route('/export-pdf', name: 'comment_export_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function exportPdf(Request $request, \App\Service\PdfGeneratorService $pdfGenerator): Response
    {
        $user = $this->getUser();
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $type = $request->query->get('type', '');
        $elementId = $request->query->get('id', null);
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // If type and elementId are provided, export comments for that element
        if ($type && $elementId) {
            $comments = $this->commentRepository->findWithReplies($type, $elementId);
            
            // Flatten the tree structure for PDF
            $flatComments = $this->flattenComments($comments);
            
            // Generate the PDF for element comments
            $pdfContent = $pdfGenerator->generateCommentsByElementPdf($flatComments, $type, $elementId);
            
            $filename = "comments-{$type}-{$elementId}-" . date('Y-m-d') . '.pdf';
        } else {
            // Get filtered comments
            $comments = $this->commentRepository->searchComments(
                $user,
                $search,
                $type,
                null,
                $sortBy,
                $order
            );
            
            // Get statistics
            $stats = $this->commentRepository->getStatistics($user);
            
            // Generate the PDF
            $pdfContent = $pdfGenerator->generateCommentListPdf($comments, $stats);
            
            $filename = 'comments-report-' . date('Y-m-d') . '.pdf';
        }
        
        // Create the response
        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="' . $filename . '"'
        );
        
        return $response;
    }
    
    /**
     * Flatten comment tree structure for PDF export
     */
    private function flattenComments(array $comments, int $level = 0): array
    {
        $result = [];
        foreach ($comments as $comment) {
            $comment->level = $level; // Add level property for indentation
            $result[] = $comment;
            
            $replies = $comment->getReplies();
            if (!empty($replies)) {
                $result = array_merge($result, $this->flattenComments($replies, $level + 1));
            }
        }
        return $result;
    }

    /**
     * Analyze sentiment of a comment (AJAX)
     */
    #[Route('/{id}/sentiment', name: 'comment_sentiment', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function analyzeSentiment(Comment $comment, \App\Service\HuggingFaceClient $huggingFace): Response
    {
        try {
            // Check if sentiment is already stored
            if ($comment->getSentiment()) {
                return $this->json([
                    'success' => true,
                    'sentiment' => $comment->getSentiment()
                ]);
            }

            $sentiment = $huggingFace->analyzeSentiment($comment->getContent());
            
            // Save the sentiment to DB
            $comment->setSentiment($sentiment);
            $this->entityManager->flush();
            
            return $this->json([
                'success' => true,
                'sentiment' => $sentiment
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'success' => false,
                'sentiment' => 'neutral',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    /**
     * Verify URL of a comment (AJAX)
     */
    #[Route('/{id}/verify-url', name: 'comment_verify_url', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function verifyCommentUrl(Comment $comment, \App\Service\GeminiService $geminiService): Response
    {
        try {
            $urlCandidate = null;
            if (preg_match('/https?:\/\/[^\s\)]+/', $comment->getContent(), $matches)) {
                $urlCandidate = rtrim($matches[0], '.,!?;');
            } elseif ($comment->getReference() && str_starts_with($comment->getReference(), 'http')) {
                $urlCandidate = $comment->getReference();
            }

            if ($urlCandidate) {
                $verification = $geminiService->verifyUrl($urlCandidate);
                
                $comment->setUrlVerification($verification);
                $this->entityManager->flush();
                
                return $this->json([
                    'success' => true,
                    'verification' => $verification,
                    'url' => $urlCandidate
                ]);
            }
            
            return $this->json(['success' => false, 'error' => 'No URL found in comment content or reference']);
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
    /**
     * Export comments to Excel/CSV
     */
    #[Route('/export-excel', name: 'comment_export_excel', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function exportExcel(Request $request, \App\Service\ExcelExportService $excelService): Response
    {
        $user = $this->getUser();
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $type = $request->query->get('type', '');
        $elementId = $request->query->get('id', null);
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered comments
        $comments = $this->commentRepository->searchComments(
            $user,
            $search,
            $type,
            $elementId,
            $sortBy,
            $order
        );
        
        // Generate CSV
        $csv = $excelService->exportCommentsToCsv($comments);
        
        // Create response
        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="comments-' . date('Y-m-d') . '.csv"');
        
        return $response;
    }

    /**
     * Centralized security processing for comments and replies
     */
    private function processCommentSecurity(Comment $comment, Request $request, ?string $renderTemplate = null, array $renderParams = []): ?Response
    {
        try {
            // 1. Akismet Spam Check
            if ($this->akismetService->isEnabled()) {
                $isSpam = $this->akismetService->isSpam(
                    $comment->getContent() ?? '',
                    $comment->getAuthor()->getName(),
                    $comment->getAuthor()->getEmail(),
                    $request->getClientIp() ?? '127.0.0.1'
                );
                
                if ($isSpam) {
                    $this->addFlash('error', '🚫 Your comment has been detected as spam.');
                    return $this->redirectToRoute('comment_index');
                }
            }

            // 2. Local Junk/Gibberish Check (Subject + Content)
            if ($this->contentFilter->isGibberish($comment->getContent() ?? '') || $this->contentFilter->isGibberish($comment->getSubject() ?? '')) {
                $this->addFlash('error', '🚫 Junk detected: Please provide a meaningful Subject and Comment.');
                if ($renderTemplate) {
                    return $this->render($renderTemplate, array_merge($renderParams, [
                        'comment' => $comment,
                        'reply' => $comment,
                        'form' => $this->createForm(CommentType::class, $comment)->createView()
                    ]));
                }
                return $this->redirectToRoute('comment_index');
            }

            // 3. Bad Words Filtering (Censorship)
            $comment->setSubject($this->contentFilter->filterBadWords($comment->getSubject() ?? ''));
            $comment->setContent($this->contentFilter->filterBadWords($comment->getContent() ?? ''));

            // 4. Sentiment Analysis
            try {
                $sentiment = $this->huggingFace->analyzeSentiment($comment->getContent());
                $comment->setSentiment($sentiment);
            } catch (\Exception $e) { /* ignore */ }

            // 5. AI URL Verification & Blocking
            try {
                $urlCandidate = null;
                if (preg_match('/https?:\/\/[^\s\)]+/', $comment->getContent(), $matches)) {
                    $urlCandidate = rtrim($matches[0], '.,!?;');
                } elseif ($comment->getReference() && str_starts_with($comment->getReference(), 'http')) {
                    $urlCandidate = $comment->getReference();
                }

                if ($urlCandidate) {
                    $verification = $this->geminiService->verifyUrl($urlCandidate);
                    
                    // ROBUST CHECK: Check if response contains the warning emoji
                    if (mb_stripos($verification, '⚠️') !== false) {
                        $this->addFlash('error', '🛑 Security Block: ' . str_replace('⚠️', '', $verification));
                        if ($renderTemplate) {
                            return $this->render($renderTemplate, array_merge($renderParams, [
                                'comment' => $comment,
                                'reply' => $comment,
                                'form' => $this->createForm(CommentType::class, $comment)->createView()
                            ]));
                        }
                        return $this->redirectToRoute('comment_index');
                    }
                    
                    $comment->setUrlVerification($verification);
                }
            } catch (\Exception $e) { /* ignore AI/URL errors */ }

            return null; // All clear
        } catch (\Exception $e) {
            return null; // Proceed if security system fails
        }
    }
}
