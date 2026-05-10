<?php

namespace App\Controller;

use App\Entity\Task;
use App\Enum\SprintStatus;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Form\TaskType;
use App\Repository\ProjectRepository;
use App\Repository\SprintRepository;
use App\Repository\TaskRepository;
use App\Service\TaskService;
use App\Security\SprintPermissionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

class StudentTaskController extends AbstractController
{
    public function __construct(
        private SprintPermissionService $permissionService,
        private \App\Service\EmailNotificationService $emailService
    ) {
    }
    #[Route('/student/tasks', name: 'student_tasks')]
    public function index(
        Request $request,
        ProjectRepository $projectRepository,
        TaskRepository $taskRepository,
        SprintRepository $sprintRepository
    ): Response {
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            $this->addFlash('error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project
        $project = $projects[0];

        $search = $request->query->get('search');
        $status = $request->query->get('status');
        $priority = $request->query->get('priority');
        $sprintId = $request->query->get('sprint');
        
        // Convert to proper types
        $searchString = is_string($search) ? $search : null;
        $statusString = is_string($status) ? $status : null;
        $priorityString = is_string($priority) ? $priority : null;
        $sprintIdInt = $sprintId !== null && $sprintId !== '' ? (int) $sprintId : null;

        $tasks = $taskRepository->searchAndFilter($project, $searchString, $statusString, $priorityString, $sprintIdInt);
        $sprints = $sprintRepository->findByProject($project);
        
        // Calculate statistics
        /** @var array<int, \App\Entity\Task> $allTasks */
        $allTasks = $taskRepository->findBy(['project' => $project]);
        $totalTasks = count($allTasks);
        $todoTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::TODO));
        $inProgressTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::IN_PROGRESS));
        $doneTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::DONE));
        $blockedTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::BLOCKED));
        
        $highPriorityTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::HIGH));
        $mediumPriorityTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::MEDIUM));
        $lowPriorityTasks = count(array_filter($allTasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::LOW));
        $totalStoryPoints = array_sum(array_map(fn(\App\Entity\Task $t): int => $t->getStoryPoints() ?? 0, $allTasks));

        return $this->render('student/tasks/index.html.twig', [
            'tasks' => $tasks,
            'project' => $project,
            'sprints' => $sprints,
            'currentSearch' => $search,
            'currentStatus' => $status,
            'currentPriority' => $priority,
            'currentSprint' => $sprintId,
            'stats' => [
                'totalTasks' => $totalTasks,
                'todoTasks' => $todoTasks,
                'inProgressTasks' => $inProgressTasks,
                'doneTasks' => $doneTasks,
                'blockedTasks' => $blockedTasks,
                'highPriorityTasks' => $highPriorityTasks,
                'mediumPriorityTasks' => $mediumPriorityTasks,
                'lowPriorityTasks' => $lowPriorityTasks,
                'totalStoryPoints' => $totalStoryPoints,
            ],
        ]);
    }

    #[Route('/student/task/create', name: 'student_task_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request,
        ProjectRepository $projectRepository,
        SprintRepository $sprintRepository,
        TaskService $taskService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'You need to create or join a project first.'], 400);
            }
            $this->addFlash('error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project
        $project = $projects[0];

        $task = new Task();
        $task->setProject($project);

        // Pre-select sprint if sprint_id is provided (from query or form data)
        $sprintId = $request->query->get('sprint_id') ?? $request->request->get('sprint_id');
        if ($sprintId) {
            $sprint = $sprintRepository->find($sprintId);
            if ($sprint instanceof \App\Entity\Sprint && $sprint->getProject() === $project) {
                // Check if sprint is not closed
                if ($sprint->getStatus() === SprintStatus::CLOSED) {
                    if ($request->isXmlHttpRequest()) {
                        return new JsonResponse(['success' => false, 'message' => 'Cannot add tasks to a closed sprint.'], 400);
                    }
                    $this->addFlash('error', 'Cannot add tasks to a closed sprint.');
                    return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
                }
                
                // Check if user has permission to manage tasks in this sprint
                if (!$this->permissionService->canManageTasks($user, $sprint)) {
                    $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'add tasks to');
                    if ($request->isXmlHttpRequest()) {
                        return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
                    }
                    $this->addFlash('error', $errorMessage);
                    return $this->redirectToRoute('student_sprint_show', ['id' => $sprint->getId()]);
                }
                
                $task->setSprint($sprint);
            }
        }

        $form = $this->createForm(TaskType::class, $task, [
            'project' => $project,
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX requests, manually handle the form data
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('task');
            
            // If sprint is provided in the data, use it
            if (!empty($data['sprint'])) {
                $sprint = $sprintRepository->find($data['sprint']);
                if ($sprint instanceof \App\Entity\Sprint && $sprint->getProject() === $project) {
                    if ($sprint->getStatus() === SprintStatus::CLOSED) {
                        return new JsonResponse(['success' => false, 'message' => 'Cannot add tasks to a closed sprint.'], 400);
                    }
                    
                    // Check permissions
                    if (!$this->permissionService->canManageTasks($user, $sprint)) {
                        $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $sprint, 'add tasks to');
                        return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
                    }
                    
                    $task->setSprint($sprint);
                }
            }
            
            if ($data) {
                $form->submit($data);
            }
        } else {
            $form->handleRequest($request);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Additional validation: check if sprint is closed and user has permission
                if ($task->getSprint()) {
                    if ($task->getSprint()->getStatus() === SprintStatus::CLOSED) {
                        if ($request->isXmlHttpRequest()) {
                            return new JsonResponse(['success' => false, 'message' => 'Cannot add tasks to a closed sprint.'], 400);
                        }
                        $this->addFlash('error', 'Cannot add tasks to a closed sprint.');
                        return $this->render('student/tasks/create.html.twig', [
                            'form' => $form->createView(),
                            'project' => $project,
                        ]);
                    }
                    
                    if (!$this->permissionService->canManageTasks($user, $task->getSprint())) {
                        $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $task->getSprint(), 'add tasks to');
                        if ($request->isXmlHttpRequest()) {
                            return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
                        }
                        $this->addFlash('error', $errorMessage);
                        return $this->render('student/tasks/create.html.twig', [
                            'form' => $form->createView(),
                            'project' => $project,
                        ]);
                    }
                }
                
                $taskService->createTask($task, $user);
                
                // Send email notification to supervisor
                $emailSent = $this->emailService->notifySupervisorTaskCreated($task, $user);
                
                $message = 'Task created successfully!';
                if ($emailSent) {
                    $message .= ' (Supervisor notified)';
                }
                
                if ($request->isXmlHttpRequest()) {
                    $taskStatus = $task->getStatus();
                    
                    return new JsonResponse([
                        'success' => true,
                        'message' => $message,
                        'task' => [
                            'id' => $task->getId(),
                            'title' => $task->getTitle(),
                            'status' => $taskStatus ? $taskStatus->value : 'todo',
                        ],
                        'emailSent' => $emailSent
                    ]);
                }
                
                $this->addFlash('success', $message);
                
                // Redirect to sprint page if task is assigned to a sprint
                if ($task->getSprint()) {
                    return $this->redirectToRoute('student_sprint_show', ['id' => $task->getSprint()->getId()]);
                }
                return $this->redirectToRoute('student_sprints');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('error', $e->getMessage());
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

        return $this->render('student/tasks/create.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/student/task/{id}', name: 'student_task_show')]
    public function show(Task $task, Request $request): Response
    {
        // AJAX request for task details
        if ($request->isXmlHttpRequest()) {
            $taskStatus = $task->getStatus();
            $taskPriority = $task->getPriority();
            $taskSprint = $task->getSprint();
            $sprintStatus = $taskSprint ? $taskSprint->getStatus() : null;
            
            return new JsonResponse([
                'success' => true,
                'task' => [
                    'id' => $task->getId(),
                    'title' => $task->getTitle(),
                    'description' => $task->getDescription(),
                    'status' => $taskStatus ? $taskStatus->value : 'todo',
                    'priority' => $taskPriority ? $taskPriority->value : null,
                    'storyPoints' => $task->getStoryPoints(),
                    'sprint' => $taskSprint ? [
                        'id' => $taskSprint->getId(),
                        'name' => $taskSprint->getName(),
                        'status' => $sprintStatus ? $sprintStatus->value : 'planned',
                    ] : null,
                    'assignedTo' => $task->getAssignedTo() ? $task->getAssignedTo()->getName() : null,
                    'createdAt' => $task->getCreatedAt() ? $task->getCreatedAt()->format('d/m/Y H:i') : null,
                    'updatedAt' => $task->getUpdatedAt() ? $task->getUpdatedAt()->format('d/m/Y H:i') : null,
                ],
            ]);
        }
        
        return $this->render('student/tasks/show.html.twig', [
            'task' => $task,
        ]);
    }

    #[Route('/student/task/{id}/edit', name: 'student_task_edit')]
    public function edit(
        Task $task,
        Request $request,
        TaskService $taskService,
        SprintRepository $sprintRepository
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check if task belongs to a sprint and if user has permission
        if ($task->getSprint() && !$this->permissionService->canManageTasks($user, $task->getSprint())) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $task->getSprint(), 'edit tasks in');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('task_error', $errorMessage);
            return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
        }

        if ($task->getSprint() && $task->getSprint()->getStatus() !== SprintStatus::PLANNED) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'Cannot edit task: sprint is not in planned status.'], 400);
            }
            $this->addFlash('task_error', 'Cannot edit task: sprint is not in planned status.');
            return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
        }

        $form = $this->createForm(TaskType::class, $task, [
            'project' => $task->getProject(),
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX GET requests, return task data
        if ($request->isXmlHttpRequest() && $request->isMethod('GET')) {
            $taskStatus = $task->getStatus();
            $taskPriority = $task->getPriority();
            
            return new JsonResponse([
                'success' => true,
                'task' => [
                    'id' => $task->getId(),
                    'title' => $task->getTitle(),
                    'description' => $task->getDescription(),
                    'status' => $taskStatus ? $taskStatus->value : 'todo',
                    'priority' => $taskPriority ? $taskPriority->value : null,
                    'storyPoints' => $task->getStoryPoints(),
                    'sprint' => $task->getSprint() ? $task->getSprint()->getId() : null,
                ]
            ]);
        }
        
        // For AJAX POST requests, manually handle the form data
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('task');
            
            // Server-side validation
            $errors = $this->validateTaskData($data);
            
            if (!empty($errors)) {
                return new JsonResponse([
                    'success' => false, 
                    'message' => implode(', ', $errors),
                    'errors' => $errors
                ], 400);
            }
            
            // If sprint is provided in the data, validate it
            if (!empty($data['sprint'])) {
                $sprint = $sprintRepository->find($data['sprint']);
                if ($sprint instanceof \App\Entity\Sprint && $sprint->getProject() === $task->getProject()) {
                    if ($sprint->getStatus() === SprintStatus::CLOSED) {
                        return new JsonResponse(['success' => false, 'message' => 'Cannot move task to a closed sprint.'], 400);
                    }
                }
            }
            
            if ($data) {
                $form->submit($data);
            }
        } else {
            $form->handleRequest($request);
        }

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Additional validation: check if new sprint is closed
                if ($task->getSprint() && $task->getSprint()->getStatus() === SprintStatus::CLOSED) {
                    if ($request->isXmlHttpRequest()) {
                        return new JsonResponse(['success' => false, 'message' => 'Cannot move task to a closed sprint.'], 400);
                    }
                    $this->addFlash('task_error', 'Cannot move task to a closed sprint.');
                    return $this->render('student/tasks/edit.html.twig', [
                        'form' => $form->createView(),
                        'task' => $task,
                    ]);
                }
                
                $taskService->updateTask($task);
                
                if ($request->isXmlHttpRequest()) {
                    $taskStatus = $task->getStatus();
                    $taskPriority = $task->getPriority();
                    
                    return new JsonResponse([
                        'success' => true,
                        'message' => 'Task updated successfully!',
                        'task' => [
                            'id' => $task->getId(),
                            'title' => $task->getTitle(),
                            'description' => $task->getDescription(),
                            'status' => $taskStatus ? $taskStatus->value : 'todo',
                            'priority' => $taskPriority ? $taskPriority->value : null,
                            'storyPoints' => $task->getStoryPoints(),
                        ]
                    ]);
                }
                
                $this->addFlash('task_success', 'Task updated successfully!');
                return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('task_error', $e->getMessage());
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

        return $this->render('student/tasks/edit.html.twig', [
            'form' => $form->createView(),
            'task' => $task,
        ]);
    }

    #[Route('/student/task/{id}/status/{status}', name: 'student_task_status')]
    public function updateStatus(
        Task $task,
        string $status,
        TaskService $taskService,
        Request $request
    ): Response {
        try {
            $newStatus = TaskStatus::from($status);
            $taskService->updateTaskStatus($task, $newStatus);
            
            if ($request->isXmlHttpRequest()) {
                $taskStatus = $task->getStatus();
                
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Task status updated successfully!',
                    'task' => [
                        'id' => $task->getId(),
                        'status' => $taskStatus ? $taskStatus->value : 'todo',
                    ]
                ]);
            }
            
            $this->addFlash('task_success', 'Task status updated successfully!');
        } catch (\ValueError $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => 'Invalid status value.'], 400);
            }
            $this->addFlash('task_error', 'Invalid status value.');
        } catch (\RuntimeException $e) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
            }
            $this->addFlash('task_error', $e->getMessage());
        }

        return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
    }

    #[Route('/student/task/{id}/delete', name: 'student_task_delete', methods: ['POST', 'DELETE'])]
    public function delete(
        Task $task,
        Request $request,
        TaskService $taskService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        // Check if task belongs to a sprint and if user has permission
        if ($task->getSprint() && !$this->permissionService->canManageTasks($user, $task->getSprint())) {
            $errorMessage = $this->permissionService->getPermissionErrorMessage($user, $task->getSprint(), 'delete tasks from');
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'message' => $errorMessage], 403);
            }
            $this->addFlash('task_error', $errorMessage);
            return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
        }

        $token = $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token');
        $tokenString = is_string($token) ? $token : '';
        
        if ($this->isCsrfTokenValid('delete' . $task->getId(), $tokenString)) {
            try {
                $sprintId = $task->getSprint()?->getId();
                $taskService->deleteTask($task, $user);
                
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse([
                        'success' => true,
                        'message' => 'Task deleted successfully!'
                    ]);
                }
                
                $this->addFlash('task_success', 'Task deleted successfully!');
                
                if ($sprintId) {
                    return $this->redirectToRoute('student_sprint_show', ['id' => $sprintId]);
                }
                return $this->redirectToRoute('student_tasks');
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return new JsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('task_error', $e->getMessage());
                return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
            }
        }

        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
        }
        
        $this->addFlash('task_error', 'Invalid CSRF token.');
        return $this->redirectToRoute('student_task_show', ['id' => $task->getId()]);
    }

    #[Route('/student/tasks/statistics', name: 'student_task_statistics')]
    public function statistics(
        ProjectRepository $projectRepository,
        TaskRepository $taskRepository
    ): Response {
        $user = $this->getUser();
        
        // Find projects where user is owner or approved member
        $projects = $projectRepository->findByUserOwnerOrMember($user);
        
        if (empty($projects)) {
            $this->addFlash('error', 'You need to create or join a project first.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Use the first project
        $project = $projects[0];

        /** @var array<int, \App\Entity\Task> $tasks */
        $tasks = $taskRepository->findBy(['project' => $project]);
        
        // Calculate statistics
        $totalTasks = count($tasks);
        $todoTasks = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::TODO));
        $inProgressTasks = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::IN_PROGRESS));
        $doneTasks = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::DONE));
        $blockedTasks = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getStatus() === TaskStatus::BLOCKED));
        
        $lowPriority = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::LOW));
        $mediumPriority = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::MEDIUM));
        $highPriority = count(array_filter($tasks, fn(\App\Entity\Task $t): bool => $t->getPriority() === TaskPriority::HIGH));

        return $this->render('student/tasks/statistics.html.twig', [
            'tasks' => $tasks,
            'project' => $project,
            'stats' => [
                'totalTasks' => $totalTasks,
                'todoTasks' => $todoTasks,
                'inProgressTasks' => $inProgressTasks,
                'doneTasks' => $doneTasks,
                'blockedTasks' => $blockedTasks,
                'lowPriority' => $lowPriority,
                'mediumPriority' => $mediumPriority,
                'highPriority' => $highPriority,
            ],
        ]);
    }
    
    /**
     * Validate task data with comprehensive server-side checks
     * 
     * @param array<string, mixed> $data The task data to validate
     * @return array<int, string> Array of error messages (empty if valid)
     */
    private function validateTaskData(array $data): array
    {
        $errors = [];
        
        // Validate task title
        if (empty($data['title'])) {
            $errors[] = 'Task title is required.';
        } else {
            $title = trim($data['title']);
            
            // Check minimum length
            if (strlen($title) < 3) {
                $errors[] = 'Task title must be at least 3 characters long.';
            }
            
            // Check maximum length
            if (strlen($title) > 150) {
                $errors[] = 'Task title cannot be longer than 150 characters.';
            }
        }
        
        // Validate description (optional but with constraints if provided)
        if (!empty($data['description'])) {
            $description = trim($data['description']);
            
            // Check maximum length
            if (strlen($description) > 1000) {
                $errors[] = 'Description cannot be longer than 1000 characters.';
            }
        }
        
        // Validate story points (optional but with constraints if provided)
        if (isset($data['storyPoints']) && $data['storyPoints'] !== '') {
            $storyPoints = $data['storyPoints'];
            
            if (!is_numeric($storyPoints)) {
                $errors[] = 'Story points must be a number.';
            } else {
                $storyPoints = (int) $storyPoints;
                
                if ($storyPoints < 0 || $storyPoints > 5) {
                    $errors[] = 'Story points must be between 0 and 5.';
                }
            }
        }
        
        // Validate priority
        if (empty($data['priority'])) {
            $errors[] = 'Priority is required.';
        } else {
            $validPriorities = ['low', 'medium', 'high'];
            if (!in_array($data['priority'], $validPriorities)) {
                $errors[] = 'Invalid priority value.';
            }
        }
        
        // Additional validation: Check for XSS attempts
        foreach ($data as $value) {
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
