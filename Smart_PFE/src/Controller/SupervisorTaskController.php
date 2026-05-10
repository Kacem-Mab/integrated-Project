<?php

namespace App\Controller;

use App\Entity\Task;
use App\Enum\TaskStatus;
use App\Form\TaskType;
use App\Repository\ProjectRepository;
use App\Repository\SprintRepository;
use App\Repository\TaskRepository;
use App\Service\TaskService;
use App\Service\EmailNotificationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/supervisor/tasks')]
#[IsGranted('ROLE_SUPERVISOR')]
class SupervisorTaskController extends AbstractController
{
    public function __construct(
        private ProjectRepository $projectRepository,
        private SprintRepository $sprintRepository,
        private TaskRepository $taskRepository,
        private TaskService $taskService,
        private EmailNotificationService $emailService
    ) {
    }

    #[Route('/', name: 'supervisor_task_index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $supervisor = $this->getUser();
        
        // Get all projects supervised by this supervisor
        /** @var array<int, \App\Entity\Project> $projects */
        $projects = $this->projectRepository->findBy(['supervisor' => $supervisor]);
        
        // Get filter parameters
        $statusFilter = $request->query->get('status');
        $priorityFilter = $request->query->get('priority');
        $projectFilter = $request->query->get('project');
        
        // Get all tasks from these projects
        /** @var array<int, \App\Entity\Task> $allTasks */
        $allTasks = [];
        foreach ($projects as $project) {
            $criteria = ['project' => $project];
            
            if ($statusFilter && is_string($statusFilter)) {
                try {
                    $criteria['status'] = \App\Enum\TaskStatus::from($statusFilter);
                } catch (\ValueError $e) {
                    // Invalid status, skip filter
                }
            }
            if ($priorityFilter && is_string($priorityFilter)) {
                try {
                    $criteria['priority'] = \App\Enum\TaskPriority::from($priorityFilter);
                } catch (\ValueError $e) {
                    // Invalid priority, skip filter
                }
            }
            
            $projectIdFilter = is_string($projectFilter) ? (int)$projectFilter : null;
            if (!$projectIdFilter || $projectIdFilter == $project->getId()) {
                /** @var array<int, \App\Entity\Task> $tasks */
                $tasks = $this->taskRepository->findBy($criteria, ['priority' => 'DESC', 'createdAt' => 'ASC']);
                foreach ($tasks as $task) {
                    $allTasks[] = $task;
                }
            }
        }
        
        // Calculate statistics
        $stats = [
            'total' => count($allTasks),
            'todo' => count(array_filter($allTasks, function(\App\Entity\Task $t): bool {
                $status = $t->getStatus();
                return $status !== null && $status->value === 'todo';
            })),
            'in_progress' => count(array_filter($allTasks, function(\App\Entity\Task $t): bool {
                $status = $t->getStatus();
                return $status !== null && $status->value === 'in_progress';
            })),
            'done' => count(array_filter($allTasks, function(\App\Entity\Task $t): bool {
                $status = $t->getStatus();
                return $status !== null && $status->value === 'done';
            })),
            'blocked' => count(array_filter($allTasks, function(\App\Entity\Task $t): bool {
                $status = $t->getStatus();
                return $status !== null && $status->value === 'blocked';
            })),
        ];
        
        return $this->render('supervisor/tasks/index.html.twig', [
            'tasks' => $allTasks,
            'projects' => $projects,
            'stats' => $stats,
            'currentStatus' => $statusFilter,
            'currentPriority' => $priorityFilter,
            'currentProject' => $projectFilter,
        ]);
    }

    #[Route('/project/{projectId}', name: 'supervisor_task_list', methods: ['GET'])]
    public function listByProject(int $projectId, Request $request): Response
    {
        $project = $this->projectRepository->find($projectId);

        if (!$project instanceof \App\Entity\Project) {
            throw $this->createNotFoundException('Project not found');
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You do not have access to this project');
        }

        $sprintId = $request->query->get('sprint');
        
        if ($sprintId) {
            $sprint = $this->sprintRepository->find($sprintId);
            if ($sprint instanceof \App\Entity\Sprint && $sprint->getProject() === $project) {
                $tasks = $this->taskRepository->findBy(['sprint' => $sprint], ['priority' => 'DESC', 'createdAt' => 'ASC']);
            } else {
                $tasks = [];
            }
        } else {
            $tasks = $this->taskRepository->findBy(['project' => $project], ['priority' => 'DESC', 'createdAt' => 'ASC']);
        }

        $sprints = $this->sprintRepository->findBy(['project' => $project], ['sprintNumber' => 'DESC']);

        return $this->render('supervisor/tasks/list.html.twig', [
            'project' => $project,
            'tasks' => $tasks,
            'sprints' => $sprints,
            'selectedSprintId' => $sprintId,
        ]);
    }

    #[Route('/project/{projectId}/create', name: 'supervisor_task_create', methods: ['GET', 'POST'])]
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

        $task = new Task();
        $task->setProject($project);

        $form = $this->createForm(TaskType::class, $task, [
            'project' => $project,
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX requests, manually handle the form data
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('task');
            
            // Server-side validation
            $errors = $this->validateTaskData($data);
            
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
                $this->taskService->createTask($task, $supervisor);
                
                // Send email notifications
                $emailsSent = 0;
                
                // 1. If task is assigned to a specific student, notify them
                if ($task->getAssignedTo()) {
                    if ($this->emailService->notifyTaskAssignment($task, $task->getAssignedTo())) {
                        $emailsSent++;
                    }
                }
                
                // 2. If task is added to a sprint, notify all students with access to that sprint
                if ($task->getSprint()) {
                    $result = $this->emailService->notifyTaskAddedToSprint($task, $task->getSprint());
                    $emailsSent += $result['success_count'];
                }
                
                $message = 'Task created successfully!';
                if ($emailsSent > 0) {
                    $message .= sprintf(' (%d email notification%s sent)', $emailsSent, $emailsSent > 1 ? 's' : '');
                }
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => $message,
                        'task' => $this->getTaskData($task),
                        'emailsSent' => $emailsSent
                    ]);
                }
                
                $this->addFlash('supervisor_task_success', $message);
                return $this->redirectToRoute('supervisor_task_list', ['projectId' => $projectId]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_task_error', $e->getMessage());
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

        return $this->render('supervisor/tasks/create.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/{id}', name: 'supervisor_task_show', methods: ['GET'])]
    public function show(Task $task, Request $request): Response
    {
        $taskProject = $task->getProject();
        
        // Check if supervisor has access to this task's project
        if (!$taskProject || $taskProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this task'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this task');
        }

        // AJAX request for task details
        if ($request->isXmlHttpRequest()) {
            return $this->json([
                'success' => true,
                'task' => $this->getTaskData($task)
            ]);
        }

        return $this->render('supervisor/tasks/show.html.twig', [
            'task' => $task,
        ]);
    }

    #[Route('/{id}/edit', name: 'supervisor_task_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Task $task): Response
    {
        $taskProject = $task->getProject();
        
        // Check if supervisor has access to this task's project
        if (!$taskProject || $taskProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this task'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this task');
        }

        // Store the previous assignment BEFORE form submission
        $previousAssignee = $task->getAssignedTo();

        $form = $this->createForm(TaskType::class, $task, [
            'project' => $task->getProject(),
            'csrf_protection' => !$request->isXmlHttpRequest(),
        ]);
        
        // For AJAX GET requests, return task data
        if ($request->isXmlHttpRequest() && $request->isMethod('GET')) {
            return $this->json([
                'success' => true,
                'task' => $this->getTaskData($task, true)
            ]);
        }
        
        // For AJAX POST requests, manually handle the form data
        if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
            $data = $request->request->all('task');
            
            // Server-side validation
            $errors = $this->validateTaskData($data, true);
            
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
                $this->taskService->updateTask($task);
                
                // Send email notification if task assignment changed
                $emailSent = false;
                $currentAssignee = $task->getAssignedTo();
                
                // Check if assignment changed (new assignment or reassignment to different student)
                if ($currentAssignee && (!$previousAssignee || $previousAssignee->getId() !== $currentAssignee->getId())) {
                    $emailSent = $this->emailService->notifyTaskAssignment($task, $currentAssignee);
                }
                
                $message = 'Task updated successfully!';
                if ($emailSent) {
                    $message .= ' (Email notification sent)';
                }
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => $message,
                        'task' => $this->getTaskData($task),
                        'emailSent' => $emailSent
                    ]);
                }
                
                $this->addFlash('supervisor_task_success', $message);
                return $this->redirectToRoute('supervisor_task_show', ['id' => $task->getId()]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_task_error', $e->getMessage());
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

        return $this->render('supervisor/tasks/edit.html.twig', [
            'form' => $form->createView(),
            'task' => $task,
        ]);
    }

    #[Route('/{id}/delete', name: 'supervisor_task_delete', methods: ['POST'])]
    public function delete(Request $request, Task $task): Response
    {
        $taskProject = $task->getProject();
        
        // Check if supervisor has access to this task's project
        if (!$taskProject || $taskProject->getSupervisor() !== $this->getUser()) {
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'You do not have access to this task'], 403);
            }
            throw $this->createAccessDeniedException('You do not have access to this task');
        }

        $token = $request->request->get('_token') ?? $request->headers->get('X-CSRF-Token');
        $tokenString = is_string($token) ? $token : '';
        
        if ($this->isCsrfTokenValid('delete' . $task->getId(), $tokenString)) {
            try {
                $projectId = $taskProject->getId();
                $this->taskService->deleteTask($task, $this->getUser());
                
                if ($request->isXmlHttpRequest()) {
                    return $this->json([
                        'success' => true,
                        'message' => 'Task deleted successfully!'
                    ]);
                }
                
                $this->addFlash('supervisor_task_success', 'Task deleted successfully');
                return $this->redirectToRoute('supervisor_task_list', ['projectId' => $projectId]);
            } catch (\RuntimeException $e) {
                if ($request->isXmlHttpRequest()) {
                    return $this->json(['success' => false, 'message' => $e->getMessage()], 400);
                }
                $this->addFlash('supervisor_task_error', $e->getMessage());
                return $this->redirectToRoute('supervisor_task_show', ['id' => $task->getId()]);
            }
        }

        if ($request->isXmlHttpRequest()) {
            return $this->json(['success' => false, 'message' => 'Invalid CSRF token.'], 403);
        }
        
        return $this->redirectToRoute('supervisor_task_show', ['id' => $task->getId()]);
    }

    #[Route('/{id}/status', name: 'supervisor_task_status', methods: ['POST'])]
    public function updateStatus(Request $request, Task $task): Response
    {
        $taskProject = $task->getProject();
        
        // Check if supervisor has access to this task's project
        if (!$taskProject || $taskProject->getSupervisor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You do not have access to this task');
        }

        $tokenString = is_string($request->request->get('_token')) ? $request->request->get('_token') : '';
        $statusValue = $request->request->get('status');
        
        if ($this->isCsrfTokenValid('status' . $task->getId(), $tokenString)) {
            if (!is_string($statusValue)) {
                $this->addFlash('error', 'Invalid status value.');
                return $this->redirectToRoute('supervisor_task_show', ['id' => $task->getId()]);
            }
            
            try {
                $newStatus = TaskStatus::from($statusValue);
                $this->taskService->updateTaskStatus($task, $newStatus);
                $this->addFlash('success', 'Task status updated successfully');
            } catch (\ValueError $e) {
                $this->addFlash('error', 'Invalid status value.');
            } catch (\RuntimeException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->redirectToRoute('supervisor_task_show', ['id' => $task->getId()]);
    }
    
    /**
     * Get task data formatted for JSON response
     * @param Task $task
     * @param bool $forEdit
     * @return array<string, mixed>
     */
    private function getTaskData(Task $task, bool $forEdit = false): array
    {
        $taskProject = $task->getProject();
        $taskStatus = $task->getStatus();
        $taskPriority = $task->getPriority();
        
        $data = [
            'id' => $task->getId(),
            'title' => $task->getTitle(),
            'description' => $task->getDescription(),
            'status' => $taskStatus ? $taskStatus->value : 'todo',
            'priority' => $taskPriority ? $taskPriority->value : null,
            'storyPoints' => $task->getStoryPoints(),
            'deadline' => $task->getDeadline() ? $task->getDeadline()->format('Y-m-d') : null,
            'assignedTo' => $task->getAssignedTo() ? [
                'id' => $task->getAssignedTo()->getId(),
                'name' => $task->getAssignedTo()->getName(),
            ] : null,
            'sprint' => $task->getSprint() ? [
                'id' => $task->getSprint()->getId(),
                'name' => $task->getSprint()->getName(),
            ] : null,
            'project' => $taskProject ? [
                'id' => $taskProject->getId(),
                'title' => $taskProject->getTitle(),
            ] : null,
        ];
        
        if ($forEdit) {
            $data['deadlineFormatted'] = $task->getDeadline() ? $task->getDeadline()->format('Y-m-d') : '';
            $data['assignedToId'] = $task->getAssignedTo() ? $task->getAssignedTo()->getId() : null;
            $data['sprintId'] = $task->getSprint() ? $task->getSprint()->getId() : null;
        }
        
        return $data;
    }
    
    /**
     * Validate task data with comprehensive server-side checks
     * @param array<string, mixed> $data
     * @param bool $isEdit
     * @return array<int, string>
     */
    private function validateTaskData(array $data, bool $isEdit = false): array
    {
        $errors = [];
        
        // Validate task title
        if (empty($data['title'])) {
            $errors[] = 'Task title is required.';
        } else {
            $title = trim($data['title']);
            
            if (strlen($title) < 3) {
                $errors[] = 'Task title must be at least 3 characters long.';
            }
            
            if (strlen($title) > 150) {
                $errors[] = 'Task title cannot be longer than 150 characters.';
            }
        }
        
        // Validate description (optional but with constraints if provided)
        if (!empty($data['description'])) {
            $description = trim($data['description']);
            
            if (strlen($description) > 1000) {
                $errors[] = 'Task description cannot be longer than 1000 characters.';
            }
        }
        
        // Validate story points (optional but with constraints if provided)
        if (array_key_exists('storyPoints', $data) && $data['storyPoints'] !== null && $data['storyPoints'] !== '') {
            $storyPoints = (int)$data['storyPoints'];
            
            if ($storyPoints < 0 || $storyPoints > 100) {
                $errors[] = 'Story points must be between 0 and 100.';
            }
        }
        
        // Validate priority
        if (empty($data['priority'])) {
            $errors[] = 'Priority is required.';
        } else {
            $validPriorities = ['low', 'medium', 'high', 'critical'];
            if (!in_array($data['priority'], $validPriorities)) {
                $errors[] = 'Invalid priority value.';
            }
        }
        
        // Validate deadline (optional but with constraints if provided)
        if (!empty($data['deadline'])) {
            try {
                $deadline = new \DateTime($data['deadline']);
                
                $oneYearAgo = new \DateTime('-1 year');
                if ($deadline < $oneYearAgo) {
                    $errors[] = 'Deadline cannot be more than 1 year in the past.';
                }
                
                $twoYearsFromNow = new \DateTime('+2 years');
                if ($deadline > $twoYearsFromNow) {
                    $errors[] = 'Deadline cannot be more than 2 years in the future.';
                }
            } catch (\Exception $e) {
                $errors[] = 'Invalid deadline format.';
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
