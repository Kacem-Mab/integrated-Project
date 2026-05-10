<?php

namespace App\Controller;

use App\Entity\Sprint;
use App\Form\SprintType;
use App\Repository\ProjectRepository;
use App\Repository\SprintRepository;
use App\Service\SprintService;
use App\Service\PdfGeneratorService;
use App\Service\SprintAssignmentService;
use App\Service\SmsNotificationService;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/supervisor/sprints')]
#[IsGranted('ROLE_SUPERVISOR')]
class SupervisorSprintController extends AbstractController
{
    public function __construct(
        private ProjectRepository $projectRepository,
        private SprintRepository $sprintRepository,
        private SprintService $sprintService,
        private PdfGeneratorService $pdfGenerator,
        private SprintAssignmentService $assignmentService,
        private SmsNotificationService $smsService,
        private EmailNotificationService $emailService,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/', name: 'supervisor_sprint_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $supervisor = $this->getUser();
        
        // Get all projects supervised by this supervisor
        /** @var array<int, \App\Entity\Project> $projects */
        $projects = $this->projectRepository->findBy(['supervisor' => $supervisor]);
        
        // Get all sprints from these projects
        /** @var array<int, \App\Entity\Sprint> $allSprints */
        $allSprints = [];
        foreach ($projects as $project) {
            /** @var array<int, \App\Entity\Sprint> $sprints */
            $sprints = $this->sprintRepository->findBy(
                ['project' => $project],
                ['sprintNumber' => 'DESC']
            );
            foreach ($sprints as $sprint) {
                $allSprints[] = $sprint;
            }
        }
        
        // Calculate statistics
        $stats = [
            'total' => count($allSprints),
            'planned' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'planned';
            })),
            'active' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'active';
            })),
            'closed' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'closed';
            })),
        ];
        
        // For AJAX requests, return JSON
        if ($request->isXmlHttpRequest()) {
            $sprintsData = [];
            foreach ($allSprints as $sprint) {
                $sprintsData[] = $this->getSprintData($sprint);
            }
            
            return $this->json([
                'success' => true,
                'sprints' => $sprintsData,
                'stats' => $stats,
            ]);
        }
        
        return $this->render('supervisor/sprints/index.html.twig', [
            'sprints' => $allSprints,
            'projects' => $projects,
            'stats' => $stats,
        ]);
    }

    #[Route('/project/{projectId}', name: 'supervisor_sprint_list', methods: ['GET'])]
    public function listByProject(int $projectId, Request $request): Response
    {
        $project = $this->projectRepository->find($projectId);

        if (!$project instanceof \App\Entity\Project) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'Project not found'], 404);
            }
            throw $this->createNotFoundException('Project not found');
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this project'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this project');
        }

        $sprints = $this->sprintRepository->findBy(
            ['project' => $project],
            ['sprintNumber' => 'DESC']
        );

        // For AJAX requests, return JSON
        if ($request->isXmlHttpRequest()) {
            $sprintsData = [];
            /** @var \App\Entity\Sprint $sprint */
            foreach ($sprints as $sprint) {
                $sprintStatus = $sprint->getStatus();
                $sprintsData[] = [
                    'id' => $sprint->getId(),
                    'name' => $sprint->getName(),
                    'status' => $sprintStatus ? $sprintStatus->value : 'planned',
                    'sprintNumber' => $sprint->getSprintNumber(),
                ];
            }
            
            return $this->json([
                'success' => true,
                'sprints' => $sprintsData,
            ]);
        }

        return $this->render('supervisor/sprints/list.html.twig', [
            'project' => $project,
            'sprints' => $sprints,
        ]);
    }

    #[Route('/project/{projectId}/create', name: 'supervisor_sprint_create', methods: ['GET', 'POST'])]
    public function create(Request $request, int $projectId): Response
    {
        /** @var \App\Entity\User $supervisor */
        $supervisor = $this->getUser();
        
        $project = $this->projectRepository->find($projectId);

        if (!$project instanceof \App\Entity\Project) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'Project not found'], 404);
            }
            throw $this->createNotFoundException('Project not found');
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $supervisor) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this project'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this project');
        }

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
                return $this->json([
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
                $this->sprintService->createSprint($sprint, $project, $supervisor);
                
                // Check if supervisor manually selected a student
                $assignedStudentId = $request->request->get('assigned_student_id');
                
                if (is_string($assignedStudentId) && $assignedStudentId !== 'team' && strlen($assignedStudentId) > 0) {
                    // Manual assignment by supervisor to a specific student
                    $userRepository = $this->entityManager->getRepository(\App\Entity\User::class);
                    $assignedUser = $userRepository->find($assignedStudentId);
                    
                    if ($assignedUser) {
                        $sprint->setAssignedTo($assignedUser);
                        $this->sprintRepository->save($sprint, true);
                        
                        // Send email notification to the assigned student
                        $emailSent = $this->emailService->notifySprintAssignment($sprint, $assignedUser);
                        
                        // Send SMS notification to the assigned student
                        $smsSent = $this->smsService->notifySprintAssignment($sprint, $assignedUser);
                        
                        $message = 'Sprint created and assigned to ' . $assignedUser->getName() . '!';
                        $notifications = [];
                        if ($emailSent) {
                            $notifications[] = 'Email sent';
                        }
                        if ($smsSent) {
                            $notifications[] = 'SMS sent';
                        }
                        if (!empty($notifications)) {
                            $message .= ' (' . implode(', ', $notifications) . ')';
                        }
                        
                        if ($request->isXmlHttpRequest()) {
                            return $this->json([
                                'success' => true,
                                'message' => $message,
                                'sprint' => $this->getSprintData($sprint),
                                'emailSent' => $emailSent,
                                'smsSent' => $smsSent
                            ]);
                        }
                        
                        $this->addFlash('supervisor_sprint_success', $message);
                        return $this->redirectToRoute('supervisor_sprint_list', ['projectId' => $projectId]);
                    }
                }
                
                // No manual assignment or explicitly set as team sprint - sprint remains as team sprint
                $message = 'Sprint created as team sprint! All team members can work on this sprint.';
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => $message,
                        'sprint' => $this->getSprintData($sprint),
                        'isTeamSprint' => true
                    ]);
                }
                
                $this->addFlash('supervisor_sprint_success', $message);
                return $this->redirectToRoute('supervisor_sprint_list', ['projectId' => $projectId]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_sprint_error', $e->getMessage());
            }
        }

        if ($request->isXmlHttpRequest() && $form->isSubmitted()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                if ($error instanceof \Symfony\Component\Form\FormError) {
                    $errors[] = $error->getMessage();
                }
            }
            return $this->json(['success' => false, 'message' => implode(', ', $errors), 'errors' => $errors], 400);
        }

        return $this->render('supervisor/sprints/create.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/{id}', name: 'supervisor_sprint_show', methods: ['GET'])]
    public function show(Sprint $sprint, Request $request): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this sprint');
        }

        $statistics = $this->sprintService->getSprintStatistics($sprint);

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

            $sprintStatus = $sprint->getStatus();
            $startDate = $sprint->getStartDate();
            $endDate = $sprint->getEndDate();
            
            return $this->json([
                'success' => true,
                'sprint' => [
                    'id' => $sprint->getId(),
                    'name' => $sprint->getName(),
                    'goal' => $sprint->getGoal(),
                    'startDate' => $startDate ? $startDate->format('d/m/Y') : '',
                    'endDate' => $endDate ? $endDate->format('d/m/Y') : '',
                    'status' => $sprintStatus ? $sprintStatus->value : 'planned',
                    'sprintNumber' => $sprint->getSprintNumber(),
                    'project' => [
                        'id' => $sprintProject->getId(),
                        'title' => $sprintProject->getTitle(),
                    ],
                ],
                'statistics' => $statistics,
                'tasks' => $tasks,
            ]);
        }

        return $this->render('supervisor/sprints/show.html.twig', [
            'sprint' => $sprint,
            'statistics' => $statistics,
        ]);
    }

    #[Route('/{id}/edit', name: 'supervisor_sprint_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this sprint');
        }

        $form = $this->createForm(SprintType::class, $sprint, [
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX GET requests, return sprint data
        if ($request->isXmlHttpRequest() && $request->isMethod('GET')) {
            $startDate = $sprint->getStartDate();
            $endDate = $sprint->getEndDate();
            
            return $this->json([
                'success' => true,
                'sprint' => [
                    'id' => $sprint->getId(),
                    'name' => $sprint->getName(),
                    'goal' => $sprint->getGoal(),
                    'startDate' => $startDate ? $startDate->format('Y-m-d') : '',
                    'endDate' => $endDate ? $endDate->format('Y-m-d') : '',
                ]
            ]);
        }
        
        // For AJAX POST requests, manually handle the form data with validation
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('sprint');
            
            // Server-side validation
            $errors = $this->validateSprintData($data, true);
            
            if (!empty($errors)) {
                return $this->json([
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
                $this->sprintService->updateSprint($sprint, $this->getUser());
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => 'Sprint updated successfully!',
                        'sprint' => $this->getSprintData($sprint)
                    ]);
                }
                
                $this->addFlash('supervisor_sprint_success', 'Sprint updated successfully');
                return $this->redirectToRoute('supervisor_sprint_show', ['id' => $sprint->getId()]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_sprint_error', $e->getMessage());
            }
        }

        if ($request->isXmlHttpRequest() && $form->isSubmitted()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                if ($error instanceof \Symfony\Component\Form\FormError) {
                    $errors[] = $error->getMessage();
                }
            }
            return $this->json(['success' => false, 'message' => implode(', ', $errors), 'errors' => $errors], 400);
        }

        return $this->render('supervisor/sprints/edit.html.twig', [
            'form' => $form->createView(),
            'sprint' => $sprint,
        ]);
    }

    #[Route('/{id}/delete', name: 'supervisor_sprint_delete', methods: ['POST', 'DELETE'])]
    public function delete(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this sprint');
        }

        $token = $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token');
        $tokenString = is_string($token) ? $token : '';
        
        if ($this->isCsrfTokenValid('delete' . $sprint->getId(), $tokenString)) {
            try {
                $projectId = $sprintProject->getId();
                $this->sprintService->deleteSprint($sprint, $this->getUser());
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => 'Sprint deleted successfully! All tasks have been moved to the product backlog.'
                    ]);
                }
                
                $this->addFlash('supervisor_sprint_success', 'Sprint deleted successfully');
                return $this->redirectToRoute('supervisor_sprint_list', ['projectId' => $projectId]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_sprint_error', $e->getMessage());
                return $this->redirectToRoute('supervisor_sprint_show', ['id' => $sprint->getId()]);
            }
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
        }
        
        return $this->redirectToRoute('supervisor_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/{id}/start', name: 'supervisor_sprint_start', methods: ['POST'])]
    public function start(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this sprint');
        }

        $tokenString = is_string($request->request->get('_token')) ? $request->request->get('_token') : '';
        
        if ($this->isCsrfTokenValid('start' . $sprint->getId(), $tokenString)) {
            try {
                $this->sprintService->startSprint($sprint, $this->getUser());
                
                if ($request->isXmlHttpRequest()) {
                    $sprintStatus = $sprint->getStatus();
                    
                    return $this->json([
                        'success' => true,
                        'message' => 'Sprint started successfully!',
                        'sprint' => [
                            'id' => $sprint->getId(),
                            'status' => $sprintStatus ? $sprintStatus->value : 'active',
                        ]
                    ]);
                }
                
                $this->addFlash('supervisor_sprint_success', 'Sprint started successfully');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_sprint_error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('supervisor_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/{id}/close', name: 'supervisor_sprint_close', methods: ['POST'])]
    public function close(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this sprint');
        }

        $tokenString = is_string($request->request->get('_token')) ? $request->request->get('_token') : '';
        
        if ($this->isCsrfTokenValid('close' . $sprint->getId(), $tokenString)) {
            try {
                $this->sprintService->closeSprint($sprint, $this->getUser());
                
                if ($request->isXmlHttpRequest()) {
                    $sprintStatus = $sprint->getStatus();
                    
                    return $this->json([
                        'success' => true,
                        'message' => 'Sprint closed successfully!',
                        'sprint' => [
                            'id' => $sprint->getId(),
                            'status' => $sprintStatus ? $sprintStatus->value : 'closed',
                        ]
                    ]);
                }
                
                $this->addFlash('supervisor_sprint_success', 'Sprint closed successfully');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_sprint_error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('supervisor_sprint_show', ['id' => $sprint->getId()]);
    }

    #[Route('/export/pdf', name: 'supervisor_sprint_export_pdf', methods: ['GET'])]
    public function exportPdf(): Response
    {
        /** @var \App\Entity\User $supervisor */
        $supervisor = $this->getUser();
        
        // Get all projects supervised by this supervisor
        /** @var array<int, \App\Entity\Project> $projects */
        $projects = $this->projectRepository->findBy(['supervisor' => $supervisor]);
        
        // Get all sprints from these projects
        /** @var array<int, \App\Entity\Sprint> $allSprints */
        $allSprints = [];
        foreach ($projects as $project) {
            /** @var array<int, \App\Entity\Sprint> $sprints */
            $sprints = $this->sprintRepository->findBy(
                ['project' => $project],
                ['sprintNumber' => 'DESC']
            );
            foreach ($sprints as $sprint) {
                $allSprints[] = $sprint;
            }
        }
        
        // Calculate statistics
        $stats = [
            'total' => count($allSprints),
            'planned' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'planned';
            })),
            'active' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'active';
            })),
            'closed' => count(array_filter($allSprints, function(\App\Entity\Sprint $s): bool {
                $status = $s->getStatus();
                return $status !== null && $status->value === 'closed';
            })),
        ];
        
        // Generate PDF
        $pdfContent = $this->pdfGenerator->generateSprintListPdf(
            $allSprints,
            $stats,
            $supervisor->getName() ?? $supervisor->getUserIdentifier(),
            'Supervisor'
        );
        
        // Return PDF response
        return new Response(
            $pdfContent,
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="sprints_report_' . date('Y-m-d') . '.pdf"',
            ]
        );
    }

    #[Route('/{id}/recommendations', name: 'supervisor_sprint_recommendations', methods: ['GET'])]
    public function getRecommendations(Sprint $sprint, Request $request): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
        }

        $recommendations = $this->assignmentService->getRecommendations($sprint);

        $formattedRecommendations = array_map(function($rec) {
            return [
                'userId' => $rec['user']->getId(),
                'userName' => $rec['user']->getName(),
                'userEmail' => $rec['user']->getEmail(),
                'score' => $rec['score'],
                'matchedSkills' => $rec['matchedSkills'],
                'matchDetails' => $rec['matchDetails'] ?? [],
                'reason' => $rec['reason'],
            ];
        }, $recommendations);

        return $this->json([
            'success' => true,
            'recommendations' => $formattedRecommendations,
            'currentAssignment' => $sprint->getAssignedTo() ? [
                'id' => $sprint->getAssignedTo()->getId(),
                'name' => $sprint->getAssignedTo()->getName(),
            ] : null,
        ]);
    }

    #[Route('/{id}/assign', name: 'supervisor_sprint_assign', methods: ['POST'])]
    public function assignToStudent(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
        }

        // Check if sprint is closed
        if ($sprint->getStatus() === \App\Enum\SprintStatus::CLOSED) {
            return $this->json(['success' => false, 'message' => 'Cannot assign students to a closed sprint'], 400);
        }

        $data = json_decode($request->getContent(), true);
        $userId = $data['userId'] ?? null;

        if (!$userId) {
            return $this->json(['success' => false, 'message' => 'User ID is required'], 400);
        }

        // Verify the user is a team member
        $teamMembers = [];
        
        $projectOwner = $sprintProject->getOwner();
        if ($projectOwner && $projectOwner->getId() === $userId) {
            $teamMembers[] = $projectOwner;
        }
        
        foreach ($sprintProject->getMembers() as $member) {
            if ($member->getUser()->getId() === $userId) {
                $teamMembers[] = $member->getUser();
                break;
            }
        }

        if (empty($teamMembers)) {
            return $this->json(['success' => false, 'message' => 'User is not a member of this project'], 400);
        }

        $assignedUser = $teamMembers[0];
        $sprint->setAssignedTo($assignedUser);
        
        $this->sprintRepository->save($sprint, true);
        
        // Send email notification to the assigned student
        $emailSent = $this->emailService->notifySprintAssignment($sprint, $assignedUser);
        
        // Send SMS notification to the assigned student
        $smsSent = $this->smsService->notifySprintAssignment($sprint, $assignedUser);
        
        $message = 'Sprint assigned to ' . $assignedUser->getName();
        $notifications = [];
        if ($emailSent) {
            $notifications[] = 'Email sent';
        }
        if ($smsSent) {
            $notifications[] = 'SMS sent';
        }
        if (!empty($notifications)) {
            $message .= ' (' . implode(', ', $notifications) . ')';
        }

        return $this->json([
            'success' => true,
            'message' => $message,
            'assignedTo' => [
                'id' => $assignedUser->getId(),
                'name' => $assignedUser->getName(),
            ],
            'emailSent' => $emailSent,
            'smsSent' => $smsSent,
        ]);
    }

    #[Route('/{id}/unassign', name: 'supervisor_sprint_unassign', methods: ['POST'])]
    public function unassignSprint(Request $request, Sprint $sprint): Response
    {
        $sprintProject = $sprint->getProject();
        
        // Check if supervisor has access to this sprint's project
        if (!$sprintProject || $sprintProject->getSupervisor() !== $this->getUser()) {
            return $this->json(['success' => false, 'message' => 'You do not have access to this sprint'], 403);
        }

        // Check if sprint is closed
        if ($sprint->getStatus() === \App\Enum\SprintStatus::CLOSED) {
            return $this->json(['success' => false, 'message' => 'Cannot unassign students from a closed sprint'], 400);
        }

        // Store the previously assigned user for notification
        $previouslyAssignedUser = $sprint->getAssignedTo();

        $sprint->setAssignedTo(null);
        $this->sprintRepository->save($sprint, true);

        // Send email notification to the previously assigned student
        $emailSent = false;
        if ($previouslyAssignedUser) {
            $emailSent = $this->emailService->notifySprintUnassignment($sprint, $previouslyAssignedUser);
        }

        $message = 'Sprint is now accessible to all team members';
        if ($emailSent) {
            $message .= ' (Email notification sent)';
        }

        return $this->json([
            'success' => true,
            'message' => $message,
            'emailSent' => $emailSent,
        ]);
    }

    #[Route('/analyze-description', name: 'supervisor_sprint_analyze_description', methods: ['POST'])]
    public function analyzeDescription(Request $request): Response
    {
        $data = json_decode($request->getContent(), true);
        $projectId = $data['projectId'] ?? null;
        $description = $data['description'] ?? '';

        if (!$projectId || !$description) {
            return $this->json(['success' => false, 'message' => 'Project ID and description are required'], 400);
        }

        $project = $this->projectRepository->find($projectId);

        if (!$project instanceof \App\Entity\Project) {
            return $this->json(['success' => false, 'message' => 'Project not found'], 404);
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            return $this->json(['success' => false, 'message' => 'You do not have access to this project'], 403);
        }

        // Create a temporary sprint object for analysis
        $tempSprint = new Sprint();
        $tempSprint->setProject($project);
        $tempSprint->setGoal($description);

        // Get AI recommendations
        $recommendations = $this->assignmentService->getRecommendations($tempSprint);

        if (empty($recommendations)) {
            return $this->json([
                'success' => true,
                'recommendations' => [],
                'message' => 'No specific skills detected. This will be a team sprint.'
            ]);
        }

        $formattedRecommendations = array_map(function($rec) {
            return [
                'user' => [
                    'id' => $rec['user']->getId(),
                    'name' => $rec['user']->getName(),
                    'email' => $rec['user']->getEmail(),
                ],
                'score' => $rec['score'],
                'matchedSkills' => $rec['matchedSkills'],
                'matchDetails' => $rec['matchDetails'] ?? [],
                'reason' => $rec['reason'],
            ];
        }, $recommendations);

        return $this->json([
            'success' => true,
            'recommendations' => $formattedRecommendations,
        ]);
    }

    #[Route('/project/{projectId}/members', name: 'supervisor_sprint_project_members', methods: ['GET'])]
    public function getProjectMembers(int $projectId): Response
    {
        $project = $this->projectRepository->find($projectId);

        if (!$project instanceof \App\Entity\Project) {
            return $this->json(['success' => false, 'message' => 'Project not found'], 404);
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            return $this->json(['success' => false, 'message' => 'You do not have access to this project'], 403);
        }

        $members = [];

        // Add project owner
        $owner = $project->getOwner();
        if ($owner) {
            $members[] = [
                'id' => $owner->getId(),
                'name' => $owner->getName(),
                'email' => $owner->getEmail(),
            ];
        }

        // Add approved project members
        foreach ($project->getMembers() as $projectMember) {
            if ($projectMember->getStatus() === \App\Enum\ProjectMemberStatus::APPROVED) {
                $user = $projectMember->getUser();
                $members[] = [
                    'id' => $user->getId(),
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                ];
            }
        }

        return $this->json([
            'success' => true,
            'members' => $members,
        ]);
    }
    
    /**
     * Get sprint data formatted for JSON response
     */
    /**
     * Get sprint data formatted for JSON response
     * @param Sprint $sprint
     * @return array<string, mixed>
     */
    private function getSprintData(Sprint $sprint): array
    {
        $tasks = $sprint->getTasks();
        $totalTasks = count($tasks);
        $completedTasks = count(array_filter($tasks->toArray(), function(\App\Entity\Task $t): bool {
            $status = $t->getStatus();
            return $status !== null && $status->value === 'done';
        }));
        $inProgressTasks = count(array_filter($tasks->toArray(), function(\App\Entity\Task $t): bool {
            $status = $t->getStatus();
            return $status !== null && $status->value === 'in_progress';
        }));
        $todoTasks = count(array_filter($tasks->toArray(), function(\App\Entity\Task $t): bool {
            $status = $t->getStatus();
            return $status !== null && $status->value === 'todo';
        }));
        
        $sprintProject = $sprint->getProject();
        $sprintStatus = $sprint->getStatus();
        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();
        $projectOwner = $sprintProject ? $sprintProject->getOwner() : null;
        
        return [
            'id' => $sprint->getId(),
            'name' => $sprint->getName(),
            'goal' => $sprint->getGoal(),
            'startDate' => $startDate ? $startDate->format('Y-m-d') : '',
            'endDate' => $endDate ? $endDate->format('Y-m-d') : '',
            'status' => $sprintStatus ? $sprintStatus->value : 'planned',
            'sprintNumber' => $sprint->getSprintNumber(),
            'totalTasks' => $totalTasks,
            'completedTasks' => $completedTasks,
            'inProgressTasks' => $inProgressTasks,
            'todoTasks' => $todoTasks,
            'project' => $sprintProject ? [
                'id' => $sprintProject->getId(),
                'title' => $sprintProject->getTitle(),
                'owner' => $projectOwner ? $projectOwner->getName() : 'Unknown',
            ] : null,
        ];
    }
    
    /**
     * Validate sprint data with comprehensive server-side checks
     */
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
            
            if (strlen($name) < 3) {
                $errors[] = 'Sprint name must be at least 3 characters long.';
            }
            
            if (strlen($name) > 100) {
                $errors[] = 'Sprint name cannot be longer than 100 characters.';
            }
            
            if (!preg_match('/^[a-zA-Z0-9\s\-_:.,!()]+$/u', $name)) {
                $errors[] = 'Sprint name contains invalid characters.';
            }
        }
        
        // Validate sprint goal (optional but with constraints if provided)
        if (!empty($data['goal'])) {
            $goal = trim($data['goal']);
            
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
                
                $oneYearAgo = new \DateTime('-1 year');
                if ($startDate < $oneYearAgo) {
                    $errors[] = 'Start date cannot be more than 1 year in the past.';
                }
                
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
                
                $twoYearsFromNow = new \DateTime('+2 years');
                if ($endDate > $twoYearsFromNow) {
                    $errors[] = 'End date cannot be more than 2 years in the future.';
                }
                
                if (!empty($data['startDate'])) {
                    try {
                        $startDate = new \DateTime($data['startDate']);
                        
                        if ($endDate <= $startDate) {
                            $errors[] = 'End date must be after start date.';
                        }
                        
                        $interval = $startDate->diff($endDate);
                        $days = $interval->days;
                        
                        if ($days < 1) {
                            $errors[] = 'Sprint must be at least 1 day long.';
                        }
                        
                        if ($days > 180) {
                            $errors[] = 'Sprint cannot be longer than 6 months (180 days).';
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
        foreach ($data as $value) {
            if (is_string($value)) {
                if (preg_match('/<script|javascript:|onerror=|onload=/i', $value)) {
                    $errors[] = 'Invalid input detected. Please remove any script tags or JavaScript code.';
                    break;
                }
            }
        }
        
        return $errors;
    }
}
