<?php

namespace App\Controller;

use App\Repository\ProjectRepository;
use App\Repository\SprintRepository;
use App\Repository\TaskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/supervisor')]
#[IsGranted('ROLE_SUPERVISOR')]
class SupervisorProjectController extends AbstractController
{
    public function __construct(
        private ProjectRepository $projectRepository,
        private SprintRepository $sprintRepository,
        private TaskRepository $taskRepository
    ) {
    }

    #[Route('/projects', name: 'supervisor_projects')]
    public function index(): Response
    {
        $supervisor = $this->getUser();
        $projects = $this->projectRepository->findBy(['supervisor' => $supervisor]);

        // Calculate statistics for each project
        $projectsData = [];
        foreach ($projects as $project) {
            $sprints = $this->sprintRepository->findBy(['project' => $project]);
            $tasks = $this->taskRepository->findBy(['project' => $project]);
            
            $activeSprint = null;
            $sprintStats = [
                'total' => count($sprints),
                'active' => 0,
                'planned' => 0,
                'closed' => 0,
            ];
            
            foreach ($sprints as $sprint) {
                $status = $sprint->getStatus()->value;
                if ($status === 'active') {
                    $activeSprint = $sprint;
                    $sprintStats['active']++;
                } elseif ($status === 'planned') {
                    $sprintStats['planned']++;
                } elseif ($status === 'closed') {
                    $sprintStats['closed']++;
                }
            }
            
            $taskStats = [
                'total' => count($tasks),
                'todo' => 0,
                'in_progress' => 0,
                'blocked' => 0,
                'done' => 0,
            ];
            
            foreach ($tasks as $task) {
                $status = $task->getStatus()->value;
                $taskStats[$status] = ($taskStats[$status] ?? 0) + 1;
            }
            
            $completionPercentage = $taskStats['total'] > 0 
                ? round(($taskStats['done'] / $taskStats['total']) * 100) 
                : 0;
            
            $projectsData[] = [
                'project' => $project,
                'sprints' => $sprints,
                'tasks' => $tasks,
                'activeSprint' => $activeSprint,
                'sprintStats' => $sprintStats,
                'taskStats' => $taskStats,
                'completionPercentage' => $completionPercentage,
            ];
        }

        return $this->render('supervisor/projects/index.html.twig', [
            'projectsData' => $projectsData,
        ]);
    }

    #[Route('/project/{id}', name: 'supervisor_project_detail')]
    public function detail(int $id): Response
    {
        $project = $this->projectRepository->find($id);

        if (!$project) {
            throw $this->createNotFoundException('Project not found');
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You do not have access to this project');
        }

        $sprints = $this->sprintRepository->findBy(
            ['project' => $project],
            ['sprintNumber' => 'DESC']
        );
        
        $tasks = $this->taskRepository->findBy(
            ['project' => $project],
            ['priority' => 'DESC', 'createdAt' => 'ASC']
        );

        // Calculate statistics
        $activeSprint = null;
        $sprintStats = [
            'total' => count($sprints),
            'active' => 0,
            'planned' => 0,
            'closed' => 0,
        ];
        
        foreach ($sprints as $sprint) {
            $status = $sprint->getStatus()->value;
            if ($status === 'active') {
                $activeSprint = $sprint;
                $sprintStats['active']++;
            } elseif ($status === 'planned') {
                $sprintStats['planned']++;
            } elseif ($status === 'closed') {
                $sprintStats['closed']++;
            }
        }
        
        $taskStats = [
            'total' => count($tasks),
            'todo' => 0,
            'in_progress' => 0,
            'blocked' => 0,
            'done' => 0,
        ];
        
        $backlogTasks = [];
        $sprintTasks = [];
        
        foreach ($tasks as $task) {
            $status = $task->getStatus()->value;
            $taskStats[$status] = ($taskStats[$status] ?? 0) + 1;
            
            if ($task->getSprint() === null) {
                $backlogTasks[] = $task;
            } else {
                $sprintTasks[] = $task;
            }
        }
        
        $completionPercentage = $taskStats['total'] > 0 
            ? round(($taskStats['done'] / $taskStats['total']) * 100) 
            : 0;

        return $this->render('supervisor/projects/detail.html.twig', [
            'project' => $project,
            'sprints' => $sprints,
            'tasks' => $tasks,
            'backlogTasks' => $backlogTasks,
            'sprintTasks' => $sprintTasks,
            'activeSprint' => $activeSprint,
            'sprintStats' => $sprintStats,
            'taskStats' => $taskStats,
            'completionPercentage' => $completionPercentage,
        ]);
    }

    #[Route('/project/{id}/export-pdf', name: 'supervisor_project_export_pdf')]
    public function exportPdf(int $id, \App\Service\PdfExportService $pdfService): Response
    {
        $project = $this->projectRepository->find($id);

        if (!$project) {
            throw $this->createNotFoundException('Project not found');
        }

        // Check if supervisor has access to this project
        if ($project->getSupervisor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You do not have access to this project');
        }

        return $pdfService->generateProjectReport($project);
    }
}
