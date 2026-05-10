<?php

namespace App\Controller;

use App\Entity\Sprint;
use App\Enum\SprintStatus;
use App\Form\SprintType;
use App\Repository\ProjectRepository;
use App\Repository\SprintRepository;
use App\Service\BurndownService;
use App\Service\PdfGeneratorService;
use App\Service\SprintService;
use App\Security\SprintPermissionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

class StudentSprintController extends AbstractController
{
    public function __construct(
        private SprintPermissionService $permissionService,
        private \App\Service\EmailNotificationService $emailService
    ) {
    }
    #[Route('/student/sprints', name: 'student_sprints')]
    public function index(
        Request $request,
        ProjectRepository $projectRepository,
        SprintRepository $sprintRepository
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            $this->addFlash('sprint_error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project (students typically work on one project at a time)
        $project = $projects[0];

        $search = $request->query->get('search');
        $status = $request->query->get('status');

        $sprints = $sprintRepository->searchAndFilter(
            $project, 
            is_string($search) ? $search : null, 
            is_string($status) ? $status : null
        );
        
        // Calculate statistics
        $allSprints = $sprintRepository->findByProject($project);
        $totalSprints = count($allSprints);
        $plannedSprints = count(array_filter($allSprints, fn($s) => $s->getStatus() === SprintStatus::PLANNED));
        $activeSprints = count(array_filter($allSprints, fn($s) => $s->getStatus() === SprintStatus::ACTIVE));
        $closedSprints = count(array_filter($allSprints, fn($s) => $s->getStatus() === SprintStatus::CLOSED));
        
        $totalTasks = 0;
        $completedTasks = 0;
        foreach ($allSprints as $sprint) {
            $tasks = $sprint->getTasks();
            $totalTasks += count($tasks);
            $completedTasks += count(array_filter($tasks->toArray(), function(\App\Entity\Task $t): bool {
                $status = $t->getStatus();
                return $status !== null && $status === \App\Enum\TaskStatus::DONE;
            }));
        }

        // Get permissions for each sprint
        $sprintPermissions = [];
        foreach ($sprints as $sprint) {
            $sprintId = $sprint->getId();
            if ($sprintId !== null) {
                $sprintPermissions[$sprintId] = $this->permissionService->getPermissions($user, $sprint);
            }
        }

        return $this->render('student/sprints/index.html.twig', [
            'sprints' => $sprints,
            'project' => $project,
            'currentSearch' => $search,
            'currentStatus' => $status,
            'sprintPermissions' => $sprintPermissions,
            'stats' => [
                'totalSprints' => $totalSprints,
                'plannedSprints' => $plannedSprints,
                'activeSprints' => $activeSprints,
                'closedSprints' => $closedSprints,
                'totalTasks' => $totalTasks,
                'completedTasks' => $completedTasks,
            ],
        ]);
    }

    #[Route('/student/sprint/create', name: 'student_sprint_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        ProjectRepository $projectRepository,
        SprintService $sprintService,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'You need to create or join a project first.'], 400);
            }
            $this->addFlash('sprint_error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project
        $project = $projects[0];

        $sprint = new Sprint();
        $form = $this->createForm(SprintType::class, $sprint, [
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX requests, manually handle the form data with validation
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('sprint');
            
            // Server-side validation
            $errors = $this->validateSprintData($data);
            
            if (!empty($errors)) {
                return new JsonResponse([
                    'success' => false, 
                    'message' => implode(', ', $errors),
                    'errors' => $errors
                ], 400);
            }
            
            if ($data) {
                $form->submit($data);
            }
        } else {
            $form->handleRequest($request);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $sprintService->createSprint($sprint, $project, $user);
                
                // Send email notification to supervisor
                $emailSent = $this->emailService->notifySupervisorSprintCreated($sprint, $user);
                
                $message = 'Sprint created successfully!';
                if ($emailSent) {
                    $message .= ' (Supervisor notified)';
                }
                
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse([
                        'success' => true,
                        'message' => $message,
                        'sprint' => [
                            'id' => $sprint->getId(),
                            'name' => $sprint->getName(),
                            'goal' => $sprint->getGoal(),
                            'startDate' => $sprint->getStartDate()?->format('Y-m-d') ?? '',
                            'endDate' => $sprint->getEndDate()?->format('Y-m-d') ?? '',
                            'status' => ($status = $sprint->getStatus()) ? $status->value : 'planned',
                            'sprintNumber' => $sprint->getSprintNumber(),
                            'totalTasks' => 0,
                            'completedTasks' => 0,
                            'inProgressTasks' => 0,
                            'todoTasks' => 0,
                        ],
                        'emailSent' => $emailSent
                    ]);
                }
                
                $this->addFlash('sprint_success', $message);
                return $this->redirectToRoute('student_sprints');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('sprint_error', $e->getMessage());
            }
        }

        if ($request->isXmlHttpRequest() && $form->isSubmitted()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                if ($error instanceof \Symfony\Component\Form\FormError) {
                    $errors[] = $error->getMessage();
                }
            }
            return new JsonResponse(['success' => false, 'message' => implode(', ', $errors), 'errors' => $errors], 400);
        }

        return $this->render('student/sprints/create.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/student/sprint/{id}', name: 'student_sprint_show')]
    public function show(
        Sprint $sprint,
        SprintService $sprintService,
        BurndownService $burndownService,
        Request $request
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check if user can view this sprint
        if (!$this->permissionService->canViewSprint($user, $sprint)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'You do not have permission to view this sprint.'], 403);
            }
            $this->addFlash('sprint_error', 'You do not have permission to view this sprint.');
            return $this->redirectToRoute('student_sprints');
        }

        $statistics = $sprintService->getSprintStatistics($sprint);
        $burndownData = ['dates' => [], 'remaining' => [], 'ideal' => []];

        if ($sprint->getStatus() === SprintStatus::ACTIVE) {
            $burndownData = $burndownService->getBurndownData($sprint);
        }

        // Get permissions for this sprint
        $permissions = $this->permissionService->getPermissions($user, $sprint);

        // AJAX request for sprint details
        if ($request->isXmlHttpRequest()) {
            $tasks = [];
            foreach ($sprint->getTasks() as $task) {
                $taskStatus = $task->getStatus();
                $taskPriority = $task->getPriority();
                $tasks[] = [
                    'id' => $task->getId(),
                    'title' => $task->getTitle(),
                    'description' => $task->getDescription(),
                    'status' => $taskStatus ? $taskStatus->value : 'todo',
                    'priority' => $taskPriority ? $taskPriority->value : null,
                    'storyPoints' => $task->getStoryPoints(),
                    'assignedTo' => $task->getAssignedTo() ? $task->getAssignedTo()->getName() : null,
                ];
            }

            return new JsonResponse([
                'success' => true,
                'sprint' => [
                    'id' => $sprint->getId(),
                    'name' => $sprint->getName(),
                    'goal' => $sprint->getGoal(),
                    'startDate' => $sprint->getStartDate()?->format('d/m/Y') ?? '',
                    'endDate' => $sprint->getEndDate()?->format('d/m/Y') ?? '',
                    'status' => ($status = $sprint->getStatus()) ? $status->value : 'planned',
                    'sprintNumber' => $sprint->getSprintNumber(),
                    'assignedTo' => $sprint->getAssignedTo() ? [
                        'id' => $sprint->getAssignedTo()->getId(),
                        'name' => $sprint->getAssignedTo()->getName(),
                    ] : null,
                ],
                'statistics' => $statistics,
                'tasks' => $tasks,
                'burndownData' => $burndownData,
                'permissions' => $permissions,
            ]);
        }

        return $this->render('student/sprints/show.html.twig', [
            'sprint' => $sprint,
            'tasks' => $sprint->getTasks(),
            'statistics' => $statistics,
            'burndownData' => $burndownData,
            'permissions' => $permissions,
        ]);
    }

    #[Route('/student/sprint/{id}/edit', name: 'student_sprint_edit')]
    public function edit(
        Sprint $sprint,
        Request $request,
        SprintService $sprintService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check permissions
        if (!$this->permissionService->canModifySprint($user, $sprint)) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'edit');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('sprint_error', $errorMessage);
            return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
        }

        if ($sprint->getStatus() !== SprintStatus::PLANNED) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'Cannot edit sprint: sprint is not in planned status.'], 400);
            }
            $this->addFlash('sprint_error', 'Cannot edit sprint: sprint is not in planned status.');
            return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
        }

        $form = $this->createForm(SprintType::class, $sprint, [
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX requests, manually handle the form data with validation
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('sprint');
            
            // Server-side validation
            $errors = $this->validateSprintData($data, true);
            
            if (!empty($errors)) {
                return new JsonResponse([
                    'success' => false, 
                    'message' => implode(', ', $errors),
                    'errors' => $errors
                ], 400);
            }
            
            if ($data) {
                $form->submit($data);
            }
        } else {
            $form->handleRequest($request);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $sprintService->updateSprint($sprint, $user);
                
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse([
                        'success' => true,
                        'message' => 'Sprint updated successfully!',
                        'sprint' => [
                            'id' => $sprint->getId(),
                            'name' => $sprint->getName(),
                            'goal' => $sprint->getGoal(),
                            'startDate' => $sprint->getStartDate()?->format('Y-m-d') ?? '',
                            'endDate' => $sprint->getEndDate()?->format('Y-m-d') ?? '',
                            'status' => ($status = $sprint->getStatus()) ? $status->value : 'planned',
                        ]
                    ]);
                }
                
                $this->addFlash('sprint_success', 'Sprint updated successfully!');
                return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('sprint_error', $e->getMessage());
            }
        }

        if ($request->isXmlHttpRequest() && $form->isSubmitted()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                if ($error instanceof \Symfony\Component\Form\FormError) {
                    $errors[] = $error->getMessage();
                }
            }
            return new JsonResponse(['success' => false, 'message' => implode(', ', $errors), 'errors' => $errors], 400);
        }

        // Return form HTML for AJAX
        if ($request->isXmlHttpRequest() && $request->isMethod('GET')) {
            return new JsonResponse([
                'success' => true,
                'sprint' => [
                    'id' => $sprint->getId(),
                    'name' => $sprint->getName(),
                    'goal' => $sprint->getGoal(),
                    'startDate' => $sprint->getStartDate()?->format('Y-m-d') ?? '',
                    'endDate' => $sprint->getEndDate()?->format('Y-m-d') ?? '',
                ]
            ]);
        }

        return $this->render('student/sprints/edit.html.twig', [
            'form' => $form->createView(),
            'sprint' => $sprint,
        ]);
    }

    #[Route('/student/sprint/{id}/start', name: 'student_sprint_start')]
    public function start(
        Sprint $sprint,
        SprintService $sprintService,
        Request $request
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check permissions
        if (!$this->permissionService->canModifySprint($user, $sprint)) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'start');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('sprint_error', $errorMessage);
            return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
        }

        try {
            $sprintService->startSprint($sprint, $user);
            
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Sprint started successfully!',
                    'sprint' => [
                        'id' => $sprint->getId(),
                        'status' => ($status = $sprint->getStatus()) ? $status->value : 'active',
                    ]
                ]);
            }
            
            $this->addFlash('sprint_success', 'Sprint started successfully!');
        } catch (\RuntimeException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
            }
            $this->addFlash('sprint_error', $e->getMessage());
        }

        return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/student/sprint/{id}/close', name: 'student_sprint_close')]
    public function close(
        Sprint $sprint,
        SprintService $sprintService,
        Request $request
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check permissions
        if (!$this->permissionService->canModifySprint($user, $sprint)) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'close');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('sprint_error', $errorMessage);
            return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
        }

        try {
            $sprintService->closeSprint($sprint, $user);
            
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Sprint closed successfully!',
                    'sprint' => [
                        'id' => $sprint->getId(),
                        'status' => ($status = $sprint->getStatus()) ? $status->value : 'closed',
                    ]
                ]);
            }
            
            $this->addFlash('sprint_success', 'Sprint closed successfully!');
        } catch (\RuntimeException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
            }
            $this->addFlash('sprint_error', $e->getMessage());
        }

        return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/student/sprint/{id}/delete', name: 'student_sprint_delete', methods: ['POST', 'DELETE'])]
    public function delete(
        Sprint $sprint,
        Request $request,
        SprintService $sprintService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check permissions
        if (!$this->permissionService->canModifySprint($user, $sprint)) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'delete');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('sprint_error', $errorMessage);
            return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
        }

        $token = $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token');
        $tokenString = is_string($token) ? $token : '';
        
        if ($this->isCsrfTokenValid('delete' . $sprint->getId(), $tokenString)) {
            try {
                $sprintService->deleteSprint($sprint, $user);
                
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse([
                        'success' => true,
                        'message' => 'Sprint deleted successfully! All tasks have been moved to the product backlog.'
                    ]);
                }
                
                $this->addFlash('sprint_success', 'Sprint deleted successfully! All tasks have been moved to the product backlog.');
                return $this->redirectToRoute('student_sprints');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('sprint_error', $e->getMessage());
                return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
            }
        }

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
        }
        
        $this->addFlash('sprint_error', 'Invalid CSRF token.');
        return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/student/sprints/export/pdf', name: 'student_sprint_export_pdf', methods: ['GET'])]
    public function exportPdf(
        ProjectRepository $projectRepository,
        SprintRepository $sprintRepository,
        PdfGeneratorService $pdfGenerator
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member (same as index method)
        $projects = $projectRepository->findByUserOwnerOrMember($user);

        if (empty($projects)) {
            $this->addFlash('sprint_error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project (students typically work on one project at a time)
        $project = $projects[0];

        // Get all sprints for this student's project
        /** @var array<int, \App\Entity\Sprint> $allSprints */
        $allSprints = $sprintRepository->findBy(
            ['project' => $project],
            ['sprintNumber' => 'DESC']
        );
        
        // Filter to show:
        // 1. Sprints assigned to this student
        // 2. Sprints with no assignment (team sprints)
        $sprints = array_filter($allSprints, function(\App\Entity\Sprint $sprint) use ($user): bool {
            $assignedTo = $sprint->getAssignedTo();
            // Include if assigned to this user OR if not assigned to anyone (team sprint)
            return $assignedTo === null || $assignedTo === $user;
        });

        // Calculate statistics (only for assigned/team sprints)
        $stats = [
            'total' => count($sprints),
            'planned' => count(array_filter($sprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'planned';
            })),
            'active' => count(array_filter($sprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'active';
            })),
            'closed' => count(array_filter($sprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'closed';
            })),
        ];

        // Generate PDF
        $pdfContent = $pdfGenerator->generateSprintListPdf(
            $sprints,
            $stats,
            $user->getName() ?? $user->getUserIdentifier(),
            'Student'
        );

        // Return PDF response
        return new Response(
            $pdfContent,
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="my_sprints_' . date('Y-m-d') . '.pdf"',
            ]
        );
    }

    #[Route('/student/sprints/statistics', name: 'student_sprint_statistics')]
    public function statistics(
        ProjectRepository $projectRepository,
        SprintRepository $sprintRepository
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            $this->addFlash('sprint_error', 'You need to create a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project
        $project = $projects[0];

        $sprints = $sprintRepository->findByProject($project);
        
        // Calculate statistics
        $totalSprints = count($sprints);
        $plannedSprints = count(array_filter($sprints, fn($s) => $s->getStatus() === SprintStatus::PLANNED));
        $activeSprints = count(array_filter($sprints, fn($s) => $s->getStatus() === SprintStatus::ACTIVE));
        $closedSprints = count(array_filter($sprints, fn($s) => $s->getStatus() === SprintStatus::CLOSED));
        
        $totalTasks = 0;
        $completedTasks = 0;
        foreach ($sprints as $sprint) {
            $tasks = $sprint->getTasks();
            $totalTasks += count($tasks);
            $completedTasks += count(array_filter($tasks->toArray(), fn($t) => $t->getStatus() === \App\Enum\TaskStatus::DONE));
        }

        return $this->render('student/sprints/statistics.html.twig', [
            'sprints' => $sprints,
            'project' => $project,
            'stats' => [
                'totalSprints' => $totalSprints,
                'plannedSprints' => $plannedSprints,
                'activeSprints' => $activeSprints,
                'closedSprints' => $closedSprints,
                'totalTasks' => $totalTasks,
                'completedTasks' => $completedTasks,
            ],
        ]);
    }
    
    /**
     * Validate sprint data with comprehensive server-side checks
     * 
     * @param array<string, mixed> $data The sprint data to validate
     * @param bool $isEdit Whether this is an edit operation
     * @return array<int, string> Array of error messages (empty if valid)
     */
    private function validateSprintData(array $data, bool $isEdit = false): array
    {
        $errors = [];
        
        // Validate sprint name
        if (empty($data['name'])) {
            $errors[] = 'Sprint name is required.';
        } else {
            $name = trim($data['name']);
            
            // Check minimum length
            if (strlen($name) < 3) {
                $errors[] = 'Sprint name must be at least 3 characters long.';
            }
            
            // Check maximum length
            if (strlen($name) > 100) {
                $errors[] = 'Sprint name cannot be longer than 100 characters.';
            }
            
            // Check for valid characters (alphanumeric, spaces, and common punctuation)
            if (!preg_match('/^[a-zA-Z0-9\s\-_:.,!()]+$/u', $name)) {
                $errors[] = 'Sprint name contains invalid characters.';
            }
        }
        
        // Validate sprint goal (optional but with constraints if provided)
        if (!empty($data['goal'])) {
            $goal = trim($data['goal']);
            
            // Check maximum length
            if (strlen($goal) > 500) {
                $errors[] = 'Sprint goal cannot be longer than 500 characters.';
            }
        }
        
        // Validate start date
        if (empty($data['startDate'])) {
            $errors[] = 'Start date is required.';
        } else {
            try {
                $startDate = new \DateTime($data['startDate']);
                
                // Check if start date is not too far in the past (more than 1 year)
                $oneYearAgo = new \DateTime('-1 year');
                if ($startDate < $oneYearAgo) {
                    $errors[] = 'Start date cannot be more than 1 year in the past.';
                }
                
                // Check if start date is not too far in the future (more than 2 years)
                $twoYearsFromNow = new \DateTime('+2 years');
                if ($startDate > $twoYearsFromNow) {
                    $errors[] = 'Start date cannot be more than 2 years in the future.';
                }
            } catch (\Exception $e) {
                $errors[] = 'Invalid start date format.';
            }
        }
        
        // Validate end date
        if (empty($data['endDate'])) {
            $errors[] = 'End date is required.';
        } else {
            try {
                $endDate = new \DateTime($data['endDate']);
                
                // Check if end date is not too far in the future (more than 2 years)
                $twoYearsFromNow = new \DateTime('+2 years');
                if ($endDate > $twoYearsFromNow) {
                    $errors[] = 'End date cannot be more than 2 years in the future.';
                }
                
                // Validate date range if both dates are valid
                if (!empty($data['startDate'])) {
                    try {
                        $startDate = new \DateTime($data['startDate']);
                        
                        // End date must be after start date
                        if ($endDate <= $startDate) {
                            $errors[] = 'End date must be after start date.';
                        }
                        
                        // Check sprint duration (should be between 1 day and 6 months)
                        $interval = $startDate->diff($endDate);
                        $days = $interval->days;
                        
                        if ($days < 1) {
                            $errors[] = 'Sprint must be at least 1 day long.';
                        }
                        
                        if ($days > 180) {
                            $errors[] = 'Sprint cannot be longer than 6 months (180 days).';
                        }
                        
                        // Recommended sprint duration warning (1-4 weeks)
                        if ($days > 28) {
                            // This is a warning, not an error, so we don't add it to errors
                            // but you could add a warnings array if needed
                        }
                    } catch (\Exception $e) {
                        // Start date validation already handled above
                    }
                }
            } catch (\Exception $e) {
                $errors[] = 'Invalid end date format.';
            }
        }
        
        // Additional validation: Check for XSS attempts
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                // Check for common XSS patterns
                if (preg_match('/<script|javascript:|onerror=|onload=/i', $value)) {
                    $errors[] = 'Invalid input detected. Please remove any script tags or JavaScript code.';
                    break;
                }
            }
        }
        
        return $errors;
    }
}
