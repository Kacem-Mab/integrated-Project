<?php

namespace App\Controller;

use App\Entity\Project;
use App\Form\ProjectType;
use App\Repository\ProjectRepository;
use App\Repository\CommentRepository;
use App\Enum\CommentableType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/projects')]
class ProjectController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProjectRepository $projectRepository,
        private CommentRepository $commentRepository,
        private \App\Service\EmailService $emailService
    ) {}

    /**
     * List all projects
     */
    #[Route('/', name: 'project_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        // Get projects based on user role
        $user = $this->getUser();
        
        if ($this->isGranted('ROLE_ADMIN')) {
            // Redirect admin to admin projects page
            return $this->redirectToRoute('admin_projects');
        }
        
        if ($this->isGranted('ROLE_SUPERVISOR')) {
            // Redirect supervisor to supervisor projects page
            return $this->redirectToRoute('supervisor_projects');
        }
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Student - use new student_index template
        $projects = $this->projectRepository->searchProjects(
            $user,
            $search,
            $status,
            $type,
            $sortBy,
            $order
        );
        $template = 'project/student_index.html.twig';
        if ($request->query->get('ajax')) {
            return $this->render($template, [
                'projects' => $projects,
                'ajax' => true
            ]);
        }
        
        return $this->render($template, [
            'projects' => $projects,
            'currentSearch' => $search,
            'currentStatus' => $status,
            'currentType' => $type,
            'currentSort' => $sortBy,
            'currentOrder' => $order,
            'statusCounts' => $this->getStatusCounts($projects),
            'typeCounts' => $this->getTypeCounts($projects),
        ]);
    }
    
    private function getStatusCounts(array $projects): array
    {
        $counts = [];
        foreach ($projects as $project) {
            $status = $project->getStatus()->value;
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }
        return $counts;
    }
    
    private function getTypeCounts(array $projects): array
    {
        $counts = [];
        foreach ($projects as $project) {
            if ($project->getProjectType()) {
                $type = $project->getProjectType()->value;
                $counts[$type] = ($counts[$type] ?? 0) + 1;
            }
        }
        return $counts;
    }

    /**
     * Show a specific project
     */
    #[Route('/{id}', name: 'project_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Project $project): Response
    {
        // Get comments for this project
        $comments = $this->commentRepository->searchComments(
            null,
            null,
            CommentableType::PROJECT->value,
            $project->getId(),
            'createdAt',
            'DESC'
        );
        
        // Load authors for comments
        $comments = $this->commentRepository->loadAuthors($comments);
        
        // Use appropriate template based on user role
        if ($this->isGranted('ROLE_ADMIN')) {
            $template = 'admin/project_show.html.twig';
        } elseif ($this->isGranted('ROLE_STUDENT')) {
            $template = 'project/dashboard_show.html.twig';
        } else {
            $template = 'project/show.html.twig';
        }
        
        return $this->render($template, [
            'project' => $project,
            'comments' => $comments,
        ]);
    }

    /**
     * Create a new project
     */
    #[Route('/new', name: 'project_new', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function new(Request $request): Response
    {
        $project = new Project();
        
        // Automatically set the establishment from the logged-in user
        $user = $this->getUser();
        if ($user && $user->getEstablishment()) {
            $project->setEstablishment($user->getEstablishment());
        }
        
        $form = $this->createForm(ProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Set logged user as owner
            $project->setOwner($user);
            
            // Ensure establishment is set (in case it wasn't set before)
            if (!$project->getEstablishment() && $user->getEstablishment()) {
                $project->setEstablishment($user->getEstablishment());
            }
            
            // Ensure status is set (use default if not provided)
            if (!$project->getStatus()) {
                $project->setStatus(\App\Enum\ProjectStatus::CREATED);
            }
            
            // Generate unique join code
            $project->setJoinCode($this->generateUniqueJoinCode());
            
            $this->entityManager->persist($project);
            $this->entityManager->flush();

            // Send email notification
            $this->emailService->sendProjectCreatedEmail($project);

            $this->addFlash('success', 'Project created successfully!');
            
            // Redirect to dashboard if user is student, otherwise to project show
            if ($this->isGranted('ROLE_STUDENT')) {
                return $this->redirectToRoute('student_dashboard');
            }
            
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        // Use dashboard template for students
        $template = $this->isGranted('ROLE_STUDENT') ? 'project/dashboard_new.html.twig' : 'project/new.html.twig';

        return $this->render($template, [
            'project' => $project,
            'form' => $form,
        ]);
    }

    /**
     * Edit an existing project
     */
    #[Route('/{id}/edit', name: 'project_edit', methods: ['GET', 'POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function edit(Request $request, Project $project): Response
    {
        // Check if user can edit this project (owner, approved member, or admin)
        if (!$this->canEditProject($project, $this->getUser())) {
            throw $this->createAccessDeniedException('You cannot edit this project.');
        }

        // Store old status before form submission
        $oldStatus = $project->getStatus() ? $project->getStatus()->value : null;

        $form = $this->createForm(ProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();

            // Send email if status changed
            $newStatus = $project->getStatus() ? $project->getStatus()->value : null;
            if ($oldStatus && $newStatus && $oldStatus !== $newStatus) {
                $this->emailService->sendProjectStatusChangedEmail($project, $oldStatus);
            }

            $this->addFlash('success', 'Project updated successfully!');
            
            // Redirect admin to admin projects list, others to project show
            if ($this->isGranted('ROLE_ADMIN')) {
                return $this->redirectToRoute('admin_projects');
            }
            
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        // Use appropriate template based on user role
        if ($this->isGranted('ROLE_ADMIN')) {
            $template = 'admin/project_edit.html.twig';
        } elseif ($this->isGranted('ROLE_STUDENT')) {
            $template = 'project/dashboard_edit.html.twig';
        } else {
            $template = 'project/edit.html.twig';
        }

        return $this->render($template, [
            'project' => $project,
            'form' => $form,
        ]);
    }

    /**
     * Delete a project
     */
    #[Route('/{id}/delete', name: 'project_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function delete(Request $request, Project $project): Response
    {
        // Check if user can delete this project (owner, approved member, or admin)
        if (!$this->canEditProject($project, $this->getUser())) {
            throw $this->createAccessDeniedException('You cannot delete this project.');
        }

        // Check CSRF token for security
        if ($this->isCsrfTokenValid('delete'.$project->getId(), $request->request->get('_token'))) {
            $this->entityManager->remove($project);
            $this->entityManager->flush();
            
            $this->addFlash('success', 'Project deleted successfully!');
        } else {
            $this->addFlash('error', 'Invalid security token.');
        }

        // Redirect admin to admin projects list, others to project index
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_projects');
        }

        return $this->redirectToRoute('project_index');
    }

    /**
     * Show join project form
     */
    #[Route('/join', name: 'project_join_form', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function joinForm(): Response
    {
        return $this->render('project/join.html.twig');
    }

    /**
     * Join a project using join code
     */
    #[Route('/join', name: 'project_join', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function join(Request $request): Response
    {
        // Check CSRF token
        if (!$this->isCsrfTokenValid('join_project', $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('project_join_form');
        }

        $joinCode = strtoupper(trim($request->request->get('joinCode', '')));
        
        // Validate join code format (server-side validation)
        if (empty($joinCode)) {
            $this->addFlash('error', 'Please enter a join code.');
            return $this->redirectToRoute('project_join_form');
        }
        
        if (strlen($joinCode) !== 8) {
            $this->addFlash('error', 'Join code must be exactly 8 characters long.');
            return $this->redirectToRoute('project_join_form');
        }
        
        if (!preg_match('/^[A-Z0-9]+$/', $joinCode)) {
            $this->addFlash('error', 'Join code can only contain letters and numbers.');
            return $this->redirectToRoute('project_join_form');
        }

        // Find project by join code
        $project = $this->projectRepository->findOneBy(['joinCode' => $joinCode]);
        
        if (!$project) {
            $this->addFlash('error', 'Invalid join code. Please check and try again.');
            return $this->redirectToRoute('project_join_form');
        }

        $user = $this->getUser();

        // Check if user is the owner
        if ($project->getOwner() === $user) {
            $this->addFlash('error', 'You are already the owner of this project.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        // Check if user is already a member
        foreach ($project->getMembers() as $member) {
            if ($member->getUser() === $user) {
                $this->addFlash('error', 'You are already a member of this project.');
                return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
            }
        }

        // Check if project is team type
        if ($project->getProjectType() !== \App\Enum\ProjectType::TEAM) {
            $this->addFlash('error', 'This project does not accept team members.');
            return $this->redirectToRoute('project_join_form');
        }

        // Create new project member
        $projectMember = new \App\Entity\ProjectMember();
        $projectMember->setProject($project);
        $projectMember->setUser($user);
        $projectMember->setStatus(\App\Enum\ProjectMemberStatus::APPROVED);
        
        $this->entityManager->persist($projectMember);
        $this->entityManager->flush();

        $this->addFlash('success', 'Successfully joined the project!');
        return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
    }

    /**
     * Generate a unique join code
     */
    private function generateUniqueJoinCode(): string
    {
        do {
            $code = strtoupper(substr(md5(uniqid()), 0, 8));
        } while ($this->projectRepository->findOneBy(['joinCode' => $code]));
        
        return $code;
    }

    /**
     * Check if user can edit/delete a project
     * User can edit if they are:
     * - The project owner
     * - An approved member of the project
     * - An admin
     */
    private function canEditProject(Project $project, $user): bool
    {
        // Admin can edit any project
        if ($this->isGranted('ROLE_ADMIN')) {
            return true;
        }

        // Check if user exists
        if (!$user) {
            return false;
        }

        // Owner can edit their project - compare by ID
        $owner = $project->getOwner();
        if ($owner) {
            if ($owner->getId() === $user->getId()) {
                return true;
            }
        }

        // If no owner, allow the current user to edit (orphaned project)
        if (!$owner) {
            return true;
        }

        // Check if user is an approved member
        foreach ($project->getMembers() as $member) {
            if ($member->getUser() && 
                $member->getUser()->getId() === $user->getId() && 
                $member->getStatus() === \App\Enum\ProjectMemberStatus::APPROVED) {
                return true;
            }
        }

        return false;
    }

    /**
     * Export single project to PDF
     */
    #[Route('/{id}/pdf', name: 'project_export_pdf', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function exportPdf(Project $project, \App\Service\PdfGeneratorService $pdfGenerator): Response
    {
        // Check if user can access this project
        if (!$this->canEditProject($project, $this->getUser())) {
            throw $this->createAccessDeniedException('You cannot access this project.');
        }
        
        // Generate the PDF
        $pdfContent = $pdfGenerator->generateProjectPdf($project);
        
        // Create the response
        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="project-' . $project->getId() . '-' . date('Y-m-d') . '.pdf"'
        );
        
        return $response;
    }

    /**
     * Export project list to PDF (for current user's projects)
     */
    #[Route('/export-pdf', name: 'project_list_export_pdf', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function exportListPdf(Request $request, \App\Service\PdfGeneratorService $pdfGenerator): Response
    {
        $user = $this->getUser();
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered projects
        $projects = $this->projectRepository->searchProjects(
            $user,
            $search,
            $status,
            $type,
            $sortBy,
            $order
        );
        
        // Calculate statistics
        $stats = [
            'total' => count($projects),
            'active' => 0,
            'completed' => 0,
            'team' => 0,
        ];
        
        foreach ($projects as $project) {
            if ($project->getStatus()) {
                $statusValue = $project->getStatus()->value;
                if (in_array($statusValue, ['in_progress', 'supervised', 'waiting_validation'])) {
                    $stats['active']++;
                } elseif (in_array($statusValue, ['finished', 'archived'])) {
                    $stats['completed']++;
                }
            }
            
            if ($project->getProjectType() && $project->getProjectType()->value === 'team') {
                $stats['team']++;
            }
        }
        
        // Generate the PDF
        $pdfContent = $pdfGenerator->generateProjectListPdf($projects, $stats);
        
        // Create the response
        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="projects-report-' . date('Y-m-d') . '.pdf"'
        );
        
        return $response;
    }

    /**
     * Get AI suggestions for a project (AJAX)
     */
    #[Route('/{id}/ai-suggestions', name: 'project_ai_suggestions', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function aiSuggestions(Project $project, \App\Service\GeminiService $geminiService): Response
    {
        // Check if we have cached suggestions
        $cachedSuggestions = $project->getAiSuggestions();
        $isForced = $this->container->get('request_stack')->getCurrentRequest()->query->get('force') === 'true';

        // If not forced and we have cache, return it
        if (!$isForced && $cachedSuggestions && !str_contains($cachedSuggestions, 'Rate Limit')) {
            return $this->json([
                'success' => true,
                'suggestions' => $cachedSuggestions,
                'cached' => true
            ]);
        }

        $suggestions = $geminiService->getProjectSuggestions(
            $project->getTitle(),
            $project->getDescription() ?? 'No description provided'
        );

        // Save to DB if it's not a rate limit message
        if (!str_contains($suggestions, 'Rate Limit')) {
            $project->setAiSuggestions($suggestions);
            $this->entityManager->flush();
        }

        return $this->json([
            'success' => true,
            'suggestions' => $suggestions,
            'cached' => false
        ]);
    }

    /**
     * Get project timeline/history (AJAX)
     */
    #[Route('/{id}/timeline', name: 'project_timeline', methods: ['GET'], requirements: ['id' => '\d+'])]
    #[IsGranted('ROLE_USER')]
    public function timeline(Project $project, \App\Service\ActivityLogService $activityLog): Response
    {
        // Check if user can access this project
        if (!$this->canEditProject($project, $this->getUser())) {
            return $this->json(['error' => 'Access denied'], 403);
        }
        
        $timeline = $activityLog->getProjectTimeline($project);
        
        return $this->json([
            'success' => true,
            'timeline' => $timeline
        ]);
    }

    /**
     * Export projects list to Excel/CSV
     */
    #[Route('/export-excel', name: 'project_export_excel', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function exportExcel(Request $request, \App\Service\ExcelExportService $excelService): Response
    {
        $user = $this->getUser();
        
        // Get filter parameters
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered projects
        $projects = $this->projectRepository->searchProjects(
            $user,
            $search,
            $status,
            $type,
            $sortBy,
            $order
        );
        
        // Generate CSV
        $csv = $excelService->exportProjectsToCsv($projects);
        
        // Create response
        $response = new Response($csv);
        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="projects-' . date('Y-m-d') . '.csv"');
        
        return $response;
    }
}