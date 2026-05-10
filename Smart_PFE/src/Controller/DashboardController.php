<?php

namespace App\Controller;

use App\Entity\Establishment;
use App\Entity\User;
use App\Form\AdminUserType;
use App\Form\ProfileType;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        // If user is logged in, redirect to their specific dashboard based on their actual role
        if ($this->getUser()) {
            $user = $this->getUser();
            $roleEnum = $user->getRoleEnum();
            
            if ($roleEnum) {
                switch ($roleEnum->value) {
                    case 'admin':
                        return $this->redirectToRoute('admin_dashboard');
                    case 'supervisor':
                        return $this->redirectToRoute('supervisor_dashboard');
                    case 'student':
                        return $this->redirectToRoute('student_dashboard');
                    case 'establishment':
                        return $this->redirectToRoute('establishment_dashboard');
                }
            }
        }

        return $this->render('home.html.twig');
    }

    #[Route('/about', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('about.html.twig');
    }

    #[Route('/establishment/dashboard', name: 'establishment_dashboard')]
    public function establishmentDashboard(
        \App\Repository\ProjectOfferRepository $offerRepository,
        \App\Repository\CandidatureRepository $candidatureRepository,
        \App\Repository\ProjectRepository $projectRepository,
        \App\Repository\UserRepository $userRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        $establishment = $this->resolveEstablishment($entityManager);
        
        if (!$establishment) {
            $this->addFlash('error', 'No establishment linked to your account.');
            return $this->redirectToRoute('app_home');
        }
        
        // Get real data from repositories
        $projects = $projectRepository->findBy(['establishment' => $establishment]);
        $users = $userRepository->findBy(['establishment' => $establishment]);
        $offers = $offerRepository->findBy(['establishment' => $establishment]);
        $candidatures = $candidatureRepository->findByEstablishment($establishment);
        
        // Calculate project statistics
        $totalProjects = count($projects);
        $activeProjects = 0;
        $completedProjects = 0;
        $inProgressProjects = 0;
        $waitingProjects = 0;
        $suspendedProjects = 0;
        
        foreach ($projects as $project) {
            if ($project->getStatus()) {
                $status = $project->getStatus()->value;
                if (in_array($status, ['in_progress', 'supervised'])) {
                    $activeProjects++;
                    $inProgressProjects++;
                } elseif (in_array($status, ['finished', 'archived'])) {
                    $completedProjects++;
                } elseif (in_array($status, ['created', 'waiting_supervisor'])) {
                    $waitingProjects++;
                } elseif ($status === 'suspended') {
                    $suspendedProjects++;
                }
            }
        }
        
        // Calculate user statistics
        $totalUsers = count($users);
        $studentsCount = 0;
        $supervisorsCount = 0;
        
        foreach ($users as $user) {
            if ($user->getRoleEnum()) {
                if ($user->getRoleEnum()->value === 'student') {
                    $studentsCount++;
                } elseif ($user->getRoleEnum()->value === 'supervisor') {
                    $supervisorsCount++;
                }
            }
        }
        
        // Calculate offer statistics
        $activeOffers = 0;
        $closedOffers = 0;
        
        foreach ($offers as $offer) {
            if ($offer->getStatus() && $offer->getStatus()->value === 'open') {
                $activeOffers++;
            } else {
                $closedOffers++;
            }
        }
        
        // Calculate candidature statistics
        $totalCandidatures = count($candidatures);
        $pendingCandidatures = 0;
        $acceptedCandidatures = 0;
        $rejectedCandidatures = 0;
        
        foreach ($candidatures as $candidature) {
            if ($candidature->getStatus()) {
                $status = $candidature->getStatus()->value;
                if ($status === 'pending') {
                    $pendingCandidatures++;
                } elseif ($status === 'accepted') {
                    $acceptedCandidatures++;
                } elseif ($status === 'rejected') {
                    $rejectedCandidatures++;
                }
            }
        }
        
        // Get recent users (last 5)
        $recentUsers = $userRepository->findBy(
            ['establishment' => $establishment],
            ['createdAt' => 'DESC'],
            5
        );

        return $this->render('establishment_dashboard.html.twig', [
            'totalProjects' => $totalProjects,
            'activeProjects' => $activeProjects,
            'completedProjects' => $completedProjects,
            'inProgressProjects' => $inProgressProjects,
            'waitingProjects' => $waitingProjects,
            'suspendedProjects' => $suspendedProjects,
            'totalUsers' => $totalUsers,
            'studentsCount' => $studentsCount,
            'supervisorsCount' => $supervisorsCount,
            'activeOffers' => $activeOffers,
            'closedOffers' => $closedOffers,
            'totalOffers' => count($offers),
            'totalCandidatures' => $totalCandidatures,
            'pendingCandidatures' => $pendingCandidatures,
            'acceptedCandidatures' => $acceptedCandidatures,
            'rejectedCandidatures' => $rejectedCandidatures,
            'recentUsers' => $recentUsers,
            'pendingValidations' => 0,
            'pendingProjectValidations' => [],
            'openReclamations' => 0,
        ]);
    }

    #[Route('/establishment/projects', name: 'establishment_projects')]
    public function establishmentProjects(ProjectRepository $projectRepository, EntityManagerInterface $entityManager): Response
    {
        $establishment = $this->resolveEstablishment($entityManager);
        
        if (!$establishment) {
            $this->addFlash('error', 'No establishment linked to your account.');
            return $this->redirectToRoute('establishment_dashboard');
        }
        
        // Get all projects from this establishment
        $projects = $projectRepository->findBy(
            ['establishment' => $establishment],
            ['createdAt' => 'DESC']
        );
        
        // Calculate statistics
        $stats = [
            'total' => count($projects),
            'active' => 0,
            'completed' => 0,
            'pending' => 0,
        ];
        
        foreach ($projects as $project) {
            if ($project->getStatus()) {
                $status = $project->getStatus()->value;
                if (in_array($status, ['in_progress', 'supervised'])) {
                    $stats['active']++;
                } elseif (in_array($status, ['finished', 'archived'])) {
                    $stats['completed']++;
                } elseif (in_array($status, ['created', 'waiting_supervisor'])) {
                    $stats['pending']++;
                }
            }
        }
        
        return $this->render('establishment/projects.html.twig', [
            'projects' => $projects,
            'establishment' => $establishment,
            'stats' => $stats,
        ]);
    }

    #[Route('/establishment/project/{id}', name: 'establishment_project_detail')]
    public function establishmentProjectDetail(int $id, ProjectRepository $projectRepository, EntityManagerInterface $entityManager): Response
    {
        $establishment = $this->resolveEstablishment($entityManager);
        
        if (!$establishment) {
            $this->addFlash('error', 'No establishment linked to your account.');
            return $this->redirectToRoute('establishment_dashboard');
        }
        
        $project = $projectRepository->find($id);
        
        if (!$project) {
            throw $this->createNotFoundException('Project not found');
        }
        
        // Check if project belongs to this establishment
        if ($project->getEstablishment() !== $establishment) {
            throw $this->createAccessDeniedException('This project does not belong to your establishment');
        }
        
        return $this->render('establishment/project_detail.html.twig', [
            'project' => $project,
            'establishment' => $establishment,
        ]);
    }


    #[Route('/establishment/users', name: 'establishment_users')]
    public function establishmentUsers(\App\Repository\UserRepository $userRepository, \Symfony\Component\HttpFoundation\Request $request, EntityManagerInterface $entityManager): Response
    {
        $establishment = $this->resolveEstablishment($entityManager);

        if (!$establishment) {
            return $this->render('establishment/users.html.twig', [
                'users'         => [],
                'establishment' => null,
                'total'         => 0,
            ]);
        }

        $role   = $request->query->get('role');
        $search = $request->query->get('q');

        // Find students and supervisors belonging to this establishment via:
        // 1. users.establishment_id directly set
        // 2. supervisor_id on projects of this establishment
        // 3. project_members of projects of this establishment
        $conn = $entityManager->getConnection();

        $sql = '
            SELECT DISTINCT u.id FROM users u
            WHERE u.role IN (:roles)
            AND (
                u.establishment_id = :estId
                OR u.id IN (
                    SELECT p.supervisor_id FROM projects p
                    WHERE p.establishment_id = :estId AND p.supervisor_id IS NOT NULL
                )
                OR u.id IN (
                    SELECT pm.user_id FROM project_members pm
                    INNER JOIN projects p ON pm.project_id = p.id
                    WHERE p.establishment_id = :estId
                )
            )
        ';

        $allowedRoles = ['student', 'supervisor'];
        if ($role === 'student') {
            $allowedRoles = ['student'];
        } elseif ($role === 'supervisor') {
            $allowedRoles = ['supervisor'];
        }

        $stmt = $conn->executeQuery(
            $sql,
            ['roles' => $allowedRoles, 'estId' => $establishment->getId()],
            ['roles' => \Doctrine\DBAL\ArrayParameterType::STRING, 'estId' => \Doctrine\DBAL\ParameterType::INTEGER]
        );

        $ids = array_column($stmt->fetchAllAssociative(), 'id');

        if (empty($ids)) {
            return $this->render('establishment/users.html.twig', [
                'users'         => [],
                'establishment' => $establishment,
                'total'         => 0,
            ]);
        }

        $qb = $userRepository->createQueryBuilder('u')
            ->where('u.id IN (:ids)')
            ->setParameter('ids', $ids)
            ->orderBy('u.role', 'ASC')
            ->addOrderBy('u.name', 'ASC');

        if ($search) {
            $qb->andWhere('u.name LIKE :search OR u.email LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        $users = $qb->getQuery()->getResult();

        return $this->render('establishment/users.html.twig', [
            'users'         => $users,
            'establishment' => $establishment,
            'total'         => count($users),
        ]);
    }

    #[Route('/establishment/validations', name: 'establishment_validations')]
    public function establishmentValidations(): Response
    {
        return new Response('Establishment Validations (Not Implemented Yet)');
    }

    #[Route('/establishment/reclamations', name: 'establishment_reclamations')]
    public function establishmentReclamations(): Response
    {
        return new Response('Establishment Reclamations (Not Implemented Yet)');
    }

    #[Route('/establishment/statistics', name: 'establishment_statistics')]
    public function establishmentStatistics(): Response
    {
        return new Response('Establishment Statistics (Not Implemented Yet)');
    }

    #[Route('/establishment/profile', name: 'establishment_profile')]
    public function establishmentProfile(): Response
    {
        return $this->render('establishment/settings.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/establishment/validation/{id}/approve', name: 'establishment_validation_approve')]
    public function establishmentValidationApprove($id): Response
    {
        return new Response("Approve Validation $id (Not Implemented Yet)");
    }

    #[Route('/establishment/validation/{id}', name: 'establishment_validation_view')]
    public function establishmentValidationView($id): Response
    {
        return new Response("View Validation $id (Not Implemented Yet)");
    }


    #[Route('/establishment/user/invite', name: 'establishment_user_invite')]
    public function establishmentUserInvite(): Response
    {
        return new Response("Invite User (Not Implemented Yet)");
    }

    #[Route('/establishment/report/export', name: 'establishment_report_export')]
    public function establishmentReportExport(): Response
    {
        return new Response("Export Report (Not Implemented Yet)");
    }

    #[Route('/dashboard_redirect', name: 'app_dashboard_redirect')]
    public function redirectAfterLogin(): Response
    {
        return $this->index();
    }

    #[Route('/student/dashboard', name: 'student_dashboard')]
    public function studentDashboard(
        \App\Repository\ProjectRepository $projectRepository,
        \App\Repository\TaskRepository $taskRepository,
        \App\Repository\MeetingRepository $meetingRepository,
        \App\Repository\SprintRepository $sprintRepository
    ): Response
    {
        $user = $this->getUser();
        
        try {
            // Get user's projects (as owner or member) - with timeout protection
            $projects = $projectRepository->createQueryBuilder('p')
                ->leftJoin('p.owner', 'o')
                ->where('p.owner = :user')
                ->setParameter('user', $user)
                ->setMaxResults(10)
                ->getQuery()
                ->getResult();
            
            // Get the most recent active project
            $currentProject = null;
            foreach ($projects as $project) {
                if ($project->getStatus() && 
                    in_array($project->getStatus()->value, ['ACTIVE', 'IN_PROGRESS', 'CREATED'])) {
                    $currentProject = $project;
                    break;
                }
            }
            
            // If no active project, get the most recent one
            if (!$currentProject && count($projects) > 0) {
                $currentProject = $projects[0];
            }
            
            // Initialize default values
            $myTasks = [];
            $totalTasks = 0;
            $completedTasks = 0;
            $upcomingMeetings = [];
            $upcomingMeetingsCount = 0;
            $activeSprint = null;
            $daysRemaining = 0;
            $completionPercentage = 0;
            
            // Only load data if we have a project
            if ($currentProject) {
                // Get tasks - limited to 20 for performance
                try {
                    $allTasks = $taskRepository->createQueryBuilder('t')
                        ->where('t.project = :project')
                        ->setParameter('project', $currentProject)
                        ->orderBy('t.deadline', 'ASC')
                        ->setMaxResults(20)
                        ->getQuery()
                        ->getResult();
                    
                    $myTasks = array_slice($allTasks, 0, 5);
                    $totalTasks = count($allTasks);
                    
                    foreach ($allTasks as $task) {
                        if ($task->getStatus() && in_array($task->getStatus()->value, ['COMPLETED', 'DONE'])) {
                            $completedTasks++;
                        }
                    }
                    
                    if ($totalTasks > 0) {
                        $completionPercentage = round(($completedTasks / $totalTasks) * 100);
                    }
                } catch (\Exception $e) {
                    // Log error but continue
                    error_log('Error loading tasks: ' . $e->getMessage());
                }
                
                // Get upcoming meetings - limited to 6
                try {
                    $upcomingMeetings = $meetingRepository->createQueryBuilder('m')
                        ->where('m.project = :project')
                        ->andWhere('m.scheduledDate > :now')
                        ->setParameter('project', $currentProject)
                        ->setParameter('now', new \DateTime())
                        ->orderBy('m.scheduledDate', 'ASC')
                        ->setMaxResults(6)
                        ->getQuery()
                        ->getResult();
                    $upcomingMeetingsCount = count($upcomingMeetings);
                } catch (\Exception $e) {
                    error_log('Error loading meetings: ' . $e->getMessage());
                }
                
                // Get active sprint
                try {
                    $activeSprint = $sprintRepository->findOneBy([
                        'project' => $currentProject,
                        'status' => \App\Enum\SprintStatus::ACTIVE
                    ]);
                    
                    if ($activeSprint && $activeSprint->getEndDate()) {
                        $now = new \DateTime();
                        $endDate = $activeSprint->getEndDate();
                        $diff = $now->diff($endDate);
                        $daysRemaining = $diff->days;
                    }
                } catch (\Exception $e) {
                    error_log('Error loading sprint: ' . $e->getMessage());
                }
                
                // Add completion percentage to project
                if ($currentProject) {
                    $currentProject->completionPercentage = $completionPercentage;
                }
            }
            
            return $this->render('student_dashboard.html.twig', [
                'student' => $user,
                'currentUser' => [
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                ],
                'project' => $currentProject,
                'hasProject' => $currentProject !== null,
                'totalProjects' => count($projects),
                'stats' => [
                    'totalTasks' => $totalTasks,
                    'completedTasks' => $completedTasks,
                    'upcomingMeetings' => $upcomingMeetingsCount,
                    'daysRemaining' => $daysRemaining,
                ],
                'activeSprint' => $activeSprint,
                'myTasks' => $myTasks,
                'upcomingMeetings' => $upcomingMeetings,
                'recentActivities' => [], // Empty for now to avoid timeout
            ]);
            
        } catch (\Exception $e) {
            // If anything fails, show error page
            error_log('Dashboard error: ' . $e->getMessage());
            
            return $this->render('student_dashboard.html.twig', [
                'student' => $user,
                'currentUser' => [
                    'name' => $user->getName(),
                    'email' => $user->getEmail(),
                ],
                'project' => null,
                'hasProject' => false,
                'totalProjects' => 0,
                'stats' => [
                    'totalTasks' => 0,
                    'completedTasks' => 0,
                    'upcomingMeetings' => 0,
                    'daysRemaining' => 0,
                ],
                'activeSprint' => null,
                'myTasks' => [],
                'upcomingMeetings' => [],
                'recentActivities' => [],
            ]);
        }
    }

    #[Route('/supervisor/dashboard', name: 'supervisor_dashboard')]
    public function supervisorDashboard(
        \App\Repository\ProjectRepository $projectRepository,
        \App\Repository\SprintRepository $sprintRepository,
        \App\Repository\MeetingRepository $meetingRepository
    ): Response
    {
        $user = $this->getUser();
        
        // Get all projects supervised by this user
        $projects = $projectRepository->findBySupervisor($user);
        
        // Get sprint statistics by status
        $sprintStats = $sprintRepository->getSprintStatisticsByStatus($projects);
        
        // Get upcoming meetings (future meetings only, ordered by date)
        $upcomingMeetings = $meetingRepository->createQueryBuilder('m')
            ->leftJoin('m.project', 'p')
            ->addSelect('p')
            ->where('p.supervisor = :user')
            ->andWhere('m.scheduledDate > :now')
            ->andWhere('m.status != :cancelled')
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTime())
            ->setParameter('cancelled', \App\Enum\MeetingStatus::CANCELLED)
            ->orderBy('m.scheduledDate', 'ASC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        // Mock data for pending requests
        $pendingRequests = [];

        return $this->render('supervisor_dashboard.html.twig', [
            'currentUser' => [
                'name' => $user->getName(),
                'email' => $user->getEmail(),
            ],
            'supervisedProjects' => $projects,
            'activeProjects' => $projects,
            'averageProgress' => 67,
            'pendingItems' => count($pendingRequests),
            'pendingRequests' => $pendingRequests,
            'upcomingMeetings' => $upcomingMeetings,
            'sprintStats' => $sprintStats,
        ]);
    }

    #[Route('/supervisor/profile', name: 'supervisor_profile')]
    public function supervisorProfile(): Response
    {
        return $this->render('supervisor/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/supervisor/profile/edit', name: 'supervisor_profile_edit')]
    public function supervisorProfileEdit(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle profile picture upload
            $pictureFile = $form->get('profilePictureFile')->getData();
            if ($pictureFile) {
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/profile_pictures';
                $newFilename = 'user_' . $user->getId() . '_' . uniqid() . '.' . $pictureFile->guessExtension();
                $pictureFile->move($uploadsDir, $newFilename);

                // Delete old picture if it exists locally
                if ($user->getProfilePicture() && str_starts_with($user->getProfilePicture(), 'uploads/')) {
                    $oldFile = $this->getParameter('kernel.project_dir') . '/public/' . $user->getProfilePicture();
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }

                $user->setProfilePicture('uploads/profile_pictures/' . $newFilename);
            }

            $entityManager->flush();
            $this->addFlash('success', 'Profile updated successfully!');

            return $this->redirectToRoute('supervisor_profile');
        }

        return $this->render('supervisor/profile_edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/dashboard', name: 'admin_dashboard')]
    public function adminDashboard(
        \App\Repository\ProjectRepository $projectRepository,
        \App\Repository\UserRepository $userRepository,
        \App\Repository\AuditLogRepository $auditLogRepository
    ): Response
    {
        $user = $this->getUser();
        
        // Get all projects (optimized - only loads necessary fields)
        $projects = $projectRepository->findAllForDashboardStats();
        
        // Calculate project statistics
        $totalProjects = count($projects);
        $activeProjects = 0;
        $completedProjects = 0;
        $inProgressProjects = 0;
        $waitingProjects = 0;
        
        foreach ($projects as $project) {
            if ($project->getStatus()) {
                $status = $project->getStatus()->value;
                
                // Active: in_progress, supervised, waiting_validation
                if (in_array($status, ['in_progress', 'supervised', 'waiting_validation'])) {
                    $activeProjects++;
                }
                
                // Completed: finished, archived
                if (in_array($status, ['finished', 'archived'])) {
                    $completedProjects++;
                }
                
                // In Progress specifically
                if ($status === 'in_progress') {
                    $inProgressProjects++;
                }
                
                // Waiting: created, waiting_supervisor, waiting_validation
                if (in_array($status, ['created', 'waiting_supervisor', 'waiting_validation'])) {
                    $waitingProjects++;
                }
            }
        }
        
        // Calculate projects this month
        $currentMonth = new \DateTime('first day of this month');
        $projectsThisMonth = 0;
        foreach ($projects as $project) {
            if ($project->getCreatedAt() >= $currentMonth) {
                $projectsThisMonth++;
            }
        }
        
        // Calculate user statistics (optimized - uses COUNT queries)
        $totalUsers = $userRepository->countAll();
        $newUsersThisMonth = $userRepository->countNewThisMonth();
        
        // Get recent activities from audit logs
        $recentLogs = $auditLogRepository->findBy([], ['createdAt' => 'DESC'], 10);
        $recentActivities = [];
        
        foreach ($recentLogs as $log) {
            $activity = [
                'type' => 'system',
                'icon' => '📝',
                'user' => $log->getUser() ? $log->getUser()->getName() : 'System',
                'action' => $this->formatAuditAction($log->getAction()),
                'timestamp' => $log->getCreatedAt()
            ];
            
            // Determine icon and type based on action
            $action = $log->getAction();
            if (str_contains($action, 'USER')) {
                $activity['type'] = 'user';
                $activity['icon'] = '👤';
            } elseif (str_contains($action, 'PROJECT')) {
                $activity['type'] = 'project';
                $activity['icon'] = '📁';
            } elseif (str_contains($action, 'ESTABLISHMENT')) {
                $activity['type'] = 'establishment';
                $activity['icon'] = '🏢';
            } elseif (str_contains($action, 'LOGIN')) {
                $activity['type'] = 'auth';
                $activity['icon'] = '🔐';
            } elseif (str_contains($action, 'LOGOUT')) {
                $activity['type'] = 'auth';
                $activity['icon'] = '🚪';
            } elseif (str_contains($action, 'DELETE')) {
                $activity['type'] = 'delete';
                $activity['icon'] = '🗑️';
            } elseif (str_contains($action, 'CREATE')) {
                $activity['type'] = 'create';
                $activity['icon'] = '➕';
            } elseif (str_contains($action, 'UPDATE') || str_contains($action, 'EDIT')) {
                $activity['type'] = 'update';
                $activity['icon'] = '✏️';
            }
            
            $recentActivities[] = $activity;
        }
        
        return $this->render('admin_dashboard.html.twig', [
            'currentUser' => [
                'name' => $user->getName(),
                'email' => $user->getEmail(),
            ],
            'pendingUsers' => 5,
            'escalatedReclamations' => 2,
            'systemAlerts' => [
                ['severity' => 'critical', 'title' => 'High Server Load', 'description' => 'CPU usage > 90% for 5 mins', 'id' => 1],
                ['severity' => 'warning', 'title' => 'Backup Delayed', 'description' => 'Daily backup took longer than expected', 'id' => 2],
            ],
            'totalUsers' => $totalUsers,
            'newUsersThisMonth' => $newUsersThisMonth,
            'activeProjects' => $activeProjects,
            'totalProjects' => $totalProjects,
            'establishments' => [1, 2, 3], // Just for counting
            'pendingEstablishments' => 2,
            'platformHealth' => 98,
            'projectsThisMonth' => $projectsThisMonth,
            'completedProjects' => $completedProjects,
            'inProgressProjects' => $inProgressProjects,
            'waitingProjects' => $waitingProjects,
            'storageUsed' => 34,
            'lastBackup' => new \DateTime('yesterday 02:00'),

            'recentUsers' => $userRepository->findBy([], ['createdAt' => 'DESC'], 5),
            'recentActivities' => $recentActivities,
        ]);
    }
    
    /**
     * Resolve the establishment for the current user.
     * If the user has no establishment linked, tries to find one by email or name match
     * and auto-links it so future requests work without this fallback.
     */
    private function resolveEstablishment(EntityManagerInterface $em): ?Establishment
    {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        if (!$user) return null;

        // Already linked
        if ($user->getEstablishment()) return $user->getEstablishment();

        $repo = $em->getRepository(Establishment::class);

        // 1. Match by email
        $est = $repo->findOneBy(['email' => $user->getEmail()]);

        // 2. Match by name (case-insensitive via DQL)
        if (!$est) {
            $est = $em->createQuery(
                'SELECT e FROM App\Entity\Establishment e WHERE LOWER(e.name) = LOWER(:name)'
            )->setParameter('name', $user->getName())->getOneOrNullResult();
        }

        // 3. Last resort: first establishment in DB
        if (!$est) {
            $est = $repo->findOneBy([], ['id' => 'ASC']);
        }

        if ($est) {
            // Persist the link so this fallback is never needed again
            $user->setEstablishment($est);
            $em->flush();
        }

        return $est;
    }

    /**
     * Format audit action for display
     */
    private function formatAuditAction(string $action): string
    {
        // Convert ACTION_NAME to readable format
        $formatted = str_replace('_', ' ', $action);
        $formatted = ucwords(strtolower($formatted));
        
        // Add more specific formatting
        $formatted = str_replace('User', 'user', $formatted);
        $formatted = str_replace('Project', 'project', $formatted);
        $formatted = str_replace('Admin', 'admin', $formatted);
        
        return $formatted;
    }

    #[Route('/student/profile', name: 'student_profile')]
    public function studentProfile(): Response
    {
        return $this->render('student/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/student/profile/edit', name: 'student_profile_edit')]
    public function studentProfileEdit(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(\App\Form\ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle profile picture upload
            $pictureFile = $form->get('profilePictureFile')->getData();
            if ($pictureFile) {
                $uploadsDir = $this->getParameter('kernel.project_dir') . '/public/uploads/profile_pictures';
                $newFilename = 'user_' . $user->getId() . '_' . uniqid() . '.' . $pictureFile->guessExtension();
                $pictureFile->move($uploadsDir, $newFilename);

                // Delete old picture if it exists locally
                if ($user->getProfilePicture() && str_starts_with($user->getProfilePicture(), 'uploads/')) {
                    $oldFile = $this->getParameter('kernel.project_dir') . '/public/' . $user->getProfilePicture();
                    if (file_exists($oldFile)) {
                        unlink($oldFile);
                    }
                }

                $user->setProfilePicture('uploads/profile_pictures/' . $newFilename);
            }

            $entityManager->flush();

            // AJAX response
            if ($request->isXmlHttpRequest()) {
                return $this->json([
                    'success' => true,
                    'message' => 'Profile updated successfully!',
                    'profilePicture' => $user->getProfilePicture(),
                    'user' => [
                        'name' => $user->getName(),
                        'phone' => $user->getPhone(),
                        'bio' => $user->getBio(),
                        'skills' => $user->getSkills(),
                        'experiences' => $user->getExperiences(),
                        'formations' => $user->getFormations(),
                        'competences' => $user->getCompetences(),
                    ]
                ]);
            }

            $this->addFlash('success', 'Profile updated successfully!');
            return $this->redirectToRoute('student_profile');
        }

        // Handle AJAX validation errors
        if ($request->isXmlHttpRequest() && $form->isSubmitted()) {
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $errors[] = $error->getMessage();
            }
            return $this->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $errors
            ], 400);
        }

        return $this->render('student/profile_edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    // Stub routes to prevent errors in templates
    #[Route('/student/project', name: 'student_project')]
    public function studentProject(): Response
    {
        return $this->redirectToRoute('project_index');
    }
    
    #[Route('/student/project/new', name: 'student_project_new')]
    public function studentProjectNew(): Response
    {
        return $this->redirectToRoute('project_new');
    }

    #[Route('/student/meetings', name: 'student_meetings')]
    public function studentMeetings(): Response
    {
        return $this->redirectToRoute('meeting_index');
    }
    #[Route('/student/documents', name: 'student_documents')]
    public function studentDocuments(): Response
    {
        return $this->redirectToRoute('document_index');
    }
    #[Route('/student/offers', name: 'student_offers')]
    public function studentOffers(): Response
    {
        return new Response('Student Offers Page');
    }

    #[Route('/student/document/upload', name: 'student_document_upload')]
    public function docUpload(): Response
    {
        return $this->redirectToRoute('document_upload');
    }

    #[Route('/student/meeting/request', name: 'student_meeting_request')]
    public function meetingRequest(): Response
    {
        return new Response('Request Meeting');
    }

    // Supervisor Stubs
    #[Route('/supervisor/requests', name: 'supervisor_requests')]
    public function supervisorRequests(): Response
    {
        return new Response('Supervisor Requests');
    }
    #[Route('/supervisor/meetings', name: 'supervisor_meetings')]
    public function supervisorMeetings(): Response
    {
        return new Response('Supervisor Meetings');
    }
    #[Route('/supervisor/reports', name: 'supervisor_reports')]
    public function supervisorReports(): Response
    {
        return new Response('Supervisor Reports');
    }
    #[Route('/supervisor/meeting/{id}', name: 'supervisor_meeting_view')]
    public function meetingView($id): Response
    {
        return new Response("View Meeting $id");
    }


    #[Route('/supervisor/request/{id}/accept', name: 'supervisor_request_accept')]
    public function requestAccept($id): Response
    {
        return new Response("Accept Request $id");
    }
    #[Route('/supervisor/request/{id}/reject', name: 'supervisor_request_reject')]
    public function requestReject($id): Response
    {
        return new Response("Reject Request $id");
    }
    #[Route('/supervisor/request/{id}', name: 'supervisor_request_view')]
    public function requestView($id): Response
    {
        return new Response("View Request $id");
    }
    // COMMENTED OUT - Using SupervisorProjectController instead
    // #[Route('/supervisor/project/{id}', name: 'supervisor_project_view')]
    // public function projectView($id): Response
    // {
    //     return new Response("View Project $id");
    // }

    // Admin Stubs
    #[Route('/admin/analytics', name: 'admin_analytics')]
    public function adminAnalytics(): Response
    {
        // Redirect to the new advanced analytics page with charts for offers and candidatures
        return $this->redirectToRoute('admin_analytics_advanced');
    }
    #[Route('/admin/users', name: 'admin_users')]
    public function adminUsers(\Symfony\Component\HttpFoundation\Request $request, \App\Repository\UserRepository $userRepository): Response
    {
        $query = $request->query->get('q');
        $role = $request->query->get('role');
        $status = $request->query->get('status');

        $users = $userRepository->findBySearchQuery($query, $role, $status);

        return $this->render('admin/users.html.twig', [
            'users' => $users,
            'currentFilters' => [
                'q' => $query,
                'role' => $role,
                'status' => $status
            ]
        ]);
    }

    #[Route('/admin/user/{id}/toggle-status', name: 'admin_user_toggle_status')]
    public function adminUserToggleStatus(\App\Entity\User $user, \Doctrine\ORM\EntityManagerInterface $entityManager): Response
    {
        $user->setIsActive(!$user->isActive());
        $entityManager->flush();

        $this->addFlash('success', 'User status updated successfully.');
        return $this->redirectToRoute('admin_users');
    }
    #[Route('/admin/user/{id}/verify', name: 'admin_user_verify')]
    public function adminUserVerify(\App\Entity\User $user, \Doctrine\ORM\EntityManagerInterface $entityManager): Response
    {
        if ($user->isVerified()) {
            $this->addFlash('warning', 'User is already verified.');
        } else {
            $user->setIsVerified(true);
            $user->setEmailVerifiedAt(new \DateTime());

            // Audit Log
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('USER_MANUAL_VERIFY');
            $audit->setUser($this->getUser());
            $audit->setDetails(['target_user' => $user->getEmail()]);
            $audit->setIpAddress($this->container->get('request_stack')->getCurrentRequest()->getClientIp());
            $entityManager->persist($audit);

            $entityManager->flush();
            $this->addFlash('success', 'User verified successfully.');
        }

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/admin/user/{id}/edit', name: 'admin_user_edit')]
    public function adminUserEdit(
        \App\Entity\User $user,
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response
    {
        $form = $this->createForm(AdminUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Handle password change if provided
            $plainPassword = $form->get('plainPassword')->getData();
            if ($plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            // Update role enum based on roles array
            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::ADMIN);
            } elseif (in_array('ROLE_ESTABLISHMENT', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::ESTABLISHMENT);
            } elseif (in_array('ROLE_SUPERVISOR', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::SUPERVISOR);
            } elseif (in_array('ROLE_STUDENT', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::STUDENT);
            }

            // Audit Log
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('USER_UPDATED');
            $audit->setUser($this->getUser());
            $audit->setDetails(['target_user' => $user->getEmail()]);
            $audit->setIpAddress($request->getClientIp());
            $entityManager->persist($audit);

            $entityManager->flush();

            $this->addFlash('success', 'User updated successfully.');
            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/user/edit.html.twig', [
            'form' => $form->createView(),
            'user' => $user,
        ]);
    }

    #[Route('/admin/user/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function adminUserDelete(
        \App\Entity\User $user,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response
    {
        // Prevent admin from deleting themselves
        if ($user->getId() === $this->getUser()->getId()) {
            $this->addFlash('error', 'You cannot delete your own account.');
            return $this->redirectToRoute('admin_users');
        }

        // Verify CSRF token
        if ($this->isCsrfTokenValid('delete' . $user->getId(), $request->request->get('_token'))) {
            // Audit Log before deletion
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('USER_DELETED');
            $audit->setUser($this->getUser());
            $audit->setDetails([
                'deleted_user_email' => $user->getEmail(),
                'deleted_user_name' => $user->getName(),
                'deleted_user_role' => $user->getRoleEnum()?->value
            ]);
            $audit->setIpAddress($request->getClientIp());
            $entityManager->persist($audit);

            $entityManager->remove($user);
            $entityManager->flush();

            $this->addFlash('success', 'User deleted successfully.');
        } else {
            $this->addFlash('error', 'Invalid CSRF token.');
        }

        return $this->redirectToRoute('admin_users');
    }

    #[Route('/admin/establishments', name: 'admin_establishments')]
    public function adminEstablishments(
        \App\Repository\EstablishmentRepository $establishmentRepository,
        \Symfony\Component\HttpFoundation\Request $request
    ): Response
    {
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', 'all');
        
        $qb = $establishmentRepository->createQueryBuilder('e')
            ->leftJoin('e.users', 'u')
            ->leftJoin('e.projects', 'p')
            ->addSelect('COUNT(DISTINCT u.id) as userCount')
            ->addSelect('COUNT(DISTINCT p.id) as projectCount')
            ->groupBy('e.id')
            ->orderBy('e.createdAt', 'DESC');
        
        if ($search) {
            $qb->andWhere('e.name LIKE :search OR e.email LIKE :search OR e.address LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        if ($status === 'approved') {
            $qb->andWhere('e.isApproved = true');
        } elseif ($status === 'pending') {
            $qb->andWhere('e.isApproved = false');
        }
        
        $results = $qb->getQuery()->getResult();
        
        return $this->render('admin_establishments.html.twig', [
            'establishments' => array_map(fn($row) => [
                'entity' => $row[0],
                'userCount' => $row['userCount'],
                'projectCount' => $row['projectCount']
            ], $results),
            'search' => $search,
            'status' => $status,
        ]);
    }

    #[Route('/admin/establishment/{id}/toggle-approval', name: 'admin_establishment_toggle_approval', methods: ['POST'])]
    public function toggleEstablishmentApproval(
        Establishment $establishment,
        EntityManagerInterface $entityManager
    ): Response
    {
        $establishment->setIsApproved(!$establishment->isApproved());
        $entityManager->flush();
        
        $this->addFlash('success', 'Establishment approval status updated successfully.');
        
        return $this->redirectToRoute('admin_establishments');
    }
    #[Route('/admin/projects', name: 'admin_projects')]
    public function adminProjects(
        \App\Repository\ProjectRepository $projectRepository,
        \Symfony\Component\HttpFoundation\Request $request
    ): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered projects
        $projects = $projectRepository->searchProjects(
            null, // No user filter for admin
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
            'individual' => 0,
            'statusCounts' => [],
            'typeCounts' => []
        ];
        
        foreach ($projects as $project) {
            $projStatus = $project->getStatus();
            if ($projStatus) {
                $statusVal = $projStatus->value;
                $stats['statusCounts'][$statusVal] = ($stats['statusCounts'][$statusVal] ?? 0) + 1;
                
                // Active: in_progress, supervised, waiting_validation
                if (in_array($statusVal, ['in_progress', 'supervised', 'waiting_validation'])) {
                    $stats['active']++;
                } 
                // Completed: finished, archived
                elseif (in_array($statusVal, ['finished', 'archived'])) {
                    $stats['completed']++;
                } 
            }
            
            $projType = $project->getProjectType();
            if ($projType) {
                $typeVal = $projType->value;
                $stats['typeCounts'][$typeVal] = ($stats['typeCounts'][$typeVal] ?? 0) + 1;
                
                if ($typeVal === 'team') {
                    $stats['team']++;
                } else {
                    $stats['individual']++;
                }
            }
        }

        if ($request->query->get('ajax')) {
            return $this->render('admin/projects.html.twig', [
                'projects' => $projects,
                'ajax' => true
            ]);
        }
        
        return $this->render('admin/projects.html.twig', [
            'projects' => $projects,
            'stats' => $stats,
            'currentFilters' => [
                'search' => $search,
                'status' => $status,
                'type' => $type,
                'sort' => $sortBy,
                'order' => $order,
            ],
        ]);
    }

    /**
     * Export admin projects list to PDF
     */
    #[Route('/admin/projects/export-pdf', name: 'admin_projects_export_pdf', methods: ['GET'])]
    public function adminProjectsExportPdf(
        \App\Repository\ProjectRepository $projectRepository,
        \Symfony\Component\HttpFoundation\Request $request,
        \App\Service\PdfGeneratorService $pdfGenerator
    ): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered projects
        $projects = $projectRepository->searchProjects(
            null, // No user filter for admin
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
            'attachment; filename="admin-projects-report-' . date('Y-m-d') . '.pdf"'
        );
        
        return $response;
    }
    #[Route('/admin/reclamations', name: 'admin_reclamations')]
    public function adminReclamations(): Response
    {
        return new Response('Admin Reclamations');
    }
    #[Route('/admin/audit-logs', name: 'admin_audit_logs')]
    public function adminAuditLogs(
        \App\Repository\AuditLogRepository $auditLogRepository,
        \Symfony\Component\HttpFoundation\Request $request
    ): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        $action = $request->query->get('action', '');
        $userId = $request->query->get('user', '');
        $dateFrom = $request->query->get('date_from', '');
        $dateTo = $request->query->get('date_to', '');
        
        $qb = $auditLogRepository->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->orderBy('a.createdAt', 'DESC');
        
        if ($action) {
            $qb->andWhere('a.action LIKE :action')
               ->setParameter('action', '%' . $action . '%');
        }
        
        if ($userId) {
            $qb->andWhere('a.user = :userId')
               ->setParameter('userId', $userId);
        }
        
        if ($dateFrom) {
            $qb->andWhere('a.createdAt >= :dateFrom')
               ->setParameter('dateFrom', new \DateTime($dateFrom . ' 00:00:00'));
        }
        
        if ($dateTo) {
            $qb->andWhere('a.createdAt <= :dateTo')
               ->setParameter('dateTo', new \DateTime($dateTo . ' 23:59:59'));
        }
        
        $totalQuery = clone $qb;
        $total = count($totalQuery->getQuery()->getResult());
        $totalPages = ceil($total / $limit);
        
        $logs = $qb->setFirstResult($offset)
                   ->setMaxResults($limit)
                   ->getQuery()
                   ->getResult();
        
        // Get unique actions for filter
        $actions = $auditLogRepository->createQueryBuilder('a')
            ->select('DISTINCT a.action')
            ->orderBy('a.action', 'ASC')
            ->getQuery()
            ->getResult();
        
        return $this->render('admin_audit_logs.html.twig', [
            'logs' => $logs,
            'actions' => array_column($actions, 'action'),
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'filters' => [
                'action' => $action,
                'user' => $userId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
        ]);
    }
    #[Route('/admin/settings', name: 'admin_settings', methods: ['GET', 'POST'])]
    public function adminSettings(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response
    {
        $user = $this->getUser();
        
        if ($request->isMethod('POST')) {
            $action = $request->request->get('action');
            
            // Verify CSRF token
            if (!$this->isCsrfTokenValid('admin_settings', $request->request->get('_token'))) {
                $this->addFlash('error', 'Invalid security token.');
                return $this->redirectToRoute('admin_settings');
            }
            
            if ($action === 'update_profile') {
                // Update current admin profile
                $name = $request->request->get('name');
                $email = $request->request->get('email');
                $phone = $request->request->get('phone');
                $password = $request->request->get('password');
                
                $user->setName($name);
                $user->setEmail($email);
                $user->setPhone($phone);
                
                if ($password) {
                    $user->setPassword($passwordHasher->hashPassword($user, $password));
                }
                
                // Audit Log
                $audit = new \App\Entity\AuditLog();
                $audit->setAction('ADMIN_PROFILE_UPDATED');
                $audit->setUser($user);
                $audit->setDetails(['updated_fields' => ['name', 'email', 'phone']]);
                $audit->setIpAddress($request->getClientIp());
                $entityManager->persist($audit);
                
                $entityManager->flush();
                
                $this->addFlash('success', 'Profile updated successfully.');
                return $this->redirectToRoute('admin_settings');
                
            } elseif ($action === 'create_admin') {
                // Create new admin
                $name = $request->request->get('name');
                $email = $request->request->get('email');
                $phone = $request->request->get('phone');
                $password = $request->request->get('password');
                
                $newAdmin = new User();
                $newAdmin->setName($name);
                $newAdmin->setEmail($email);
                $newAdmin->setPhone($phone);
                $newAdmin->setPassword($passwordHasher->hashPassword($newAdmin, $password));
                $newAdmin->setRoleEnum(\App\Enum\UserRole::ADMIN);
                $newAdmin->setIsActive(true);
                $newAdmin->setIsVerified(true);
                $newAdmin->setEmailVerifiedAt(new \DateTime());
                $newAdmin->setCreatedAt(new \DateTime());
                $newAdmin->setUpdatedAt(new \DateTime());
                
                $entityManager->persist($newAdmin);
                
                // Audit Log
                $audit = new \App\Entity\AuditLog();
                $audit->setAction('ADMIN_CREATED');
                $audit->setUser($user);
                $audit->setDetails([
                    'new_admin_email' => $email,
                    'new_admin_name' => $name
                ]);
                $audit->setIpAddress($request->getClientIp());
                $entityManager->persist($audit);
                
                $entityManager->flush();
                
                $this->addFlash('success', 'New administrator created successfully.');
                return $this->redirectToRoute('admin_settings');
            }
        }
        
        return $this->render('admin/settings.html.twig', [
            'user' => $user,
        ]);
    }
    #[Route('/admin/export/report', name: 'admin_export_report')]
    public function adminExport(): Response
    {
        return new Response('Export Report');
    }
    #[Route('/admin/user/create', name: 'admin_user_create')]
    public function adminUserCreate(\Symfony\Component\HttpFoundation\Request $request, \Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface $userPasswordHasher, \Doctrine\ORM\EntityManagerInterface $entityManager): Response
    {
        $user = new \App\Entity\User();
        $form = $this->createForm(\App\Form\AdminUserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Encode the password
            $user->setPassword(
                $userPasswordHasher->hashPassword(
                    $user,
                    $form->get('plainPassword')->getData()
                )
            );

            // Set timestamps and other default values if needed
            $user->setCreatedAt(new \DateTime());
            
            // Set role enum based on roles array
            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::ADMIN);
            } elseif (in_array('ROLE_ESTABLISHMENT', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::ESTABLISHMENT);
            } elseif (in_array('ROLE_SUPERVISOR', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::SUPERVISOR);
            } elseif (in_array('ROLE_STUDENT', $roles)) {
                $user->setRoleEnum(\App\Enum\UserRole::STUDENT);
            } else {
                // Default to STUDENT if no role specified
                $user->setRoleEnum(\App\Enum\UserRole::STUDENT);
            }

            $entityManager->persist($user);

            // Audit Log
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('USER_CREATED_BY_ADMIN');
            $audit->setUser($this->getUser());
            $audit->setDetails(['target_user' => $user->getEmail(), 'roles' => $user->getRoles()]);
            $audit->setIpAddress($request->getClientIp());
            $entityManager->persist($audit);

            $entityManager->flush();

            $this->addFlash('success', 'User created successfully.');

            return $this->redirectToRoute('admin_users');
        }

        return $this->render('admin/user/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route('/admin/alerts', name: 'admin_alerts')]
    public function adminAlerts(): Response
    {
        return new Response('Admin Alerts');
    }
    #[Route('/admin/alert/{id}/resolve', name: 'admin_alert_resolve')]
    public function adminAlertResolve($id): Response
    {
        return new Response("Resolve Alert $id");
    }

    #[Route('/admin/establishment/create', name: 'admin_establishment_create')]
    public function adminEstablishmentCreate(\Symfony\Component\HttpFoundation\Request $request, \Doctrine\ORM\EntityManagerInterface $entityManager): Response
    {
        $establishment = new \App\Entity\Establishment();
        $form = $this->createForm(\App\Form\EstablishmentType::class, $establishment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($establishment);

            // Audit Log
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('ESTABLISHMENT_CREATED');
            $audit->setUser($this->getUser());
            $audit->setDetails(['name' => $establishment->getName(), 'email' => $establishment->getEmail()]);
            $audit->setIpAddress($request->getClientIp());
            $entityManager->persist($audit);

            $entityManager->flush();

            return $this->redirectToRoute('admin_establishments');
        }

        return $this->render('admin/establishment/create.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/admin/backup', name: 'admin_backup')]
    public function adminBackup(): Response
    {
        return new Response('System Backup');
    }

    #[Route('/admin/reports', name: 'admin_reports')]
    public function adminReports(): Response
    {
        return new Response('Admin Reports');
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \Exception('This should be handled by security.yaml');
    }

    /**
     * Admin: List all comments
     */
    #[Route('/admin/comments', name: 'admin_comments')]
    public function adminComments(
        \App\Repository\CommentRepository $commentRepository,
        Request $request
    ): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered comments (admin sees all)
        $comments = $commentRepository->searchComments(
            null, // No user filter for admin
            $search,
            $type,
            null,
            $sortBy,
            $order
        );
        
        // Load authors for comments
        $comments = $commentRepository->loadAuthors($comments);
        
        // Get statistics
        $stats = $commentRepository->getStatistics(null);

        if ($request->query->get('ajax')) {
            return $this->render('admin/comments.html.twig', [
                'comments' => $comments,
                'ajax' => true
            ]);
        }
        
        return $this->render('admin/comments.html.twig', [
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
     * Admin: View comment details
     */
    #[Route('/admin/comments/{id}', name: 'admin_comment_show', requirements: ['id' => '\d+'])]
    public function adminCommentShow(\App\Entity\Comment $comment): Response
    {
        return $this->render('admin/comment_show.html.twig', [
            'comment' => $comment,
        ]);
    }

    /**
     * Admin: Edit comment
     */
    #[Route('/admin/comments/{id}/edit', name: 'admin_comment_edit', requirements: ['id' => '\d+'])]
    public function adminCommentEdit(
        \Symfony\Component\HttpFoundation\Request $request,
        \App\Entity\Comment $comment,
        \Doctrine\ORM\EntityManagerInterface $entityManager
    ): Response
    {
        $form = $this->createForm(\App\Form\CommentType::class, $comment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            
            $this->addFlash('success', 'Comment updated successfully!');
            
            return $this->redirectToRoute('admin_comment_show', ['id' => $comment->getId()]);
        }

        return $this->render('admin/comment_edit.html.twig', [
            'comment' => $comment,
            'form' => $form,
        ]);
    }

    /**
     * Admin: Delete comment
     */
    #[Route('/admin/comments/{id}/delete', name: 'admin_comment_delete', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function adminCommentDelete(
        \Symfony\Component\HttpFoundation\Request $request,
        \App\Entity\Comment $comment,
        \Doctrine\ORM\EntityManagerInterface $entityManager
    ): Response
    {
        if ($this->isCsrfTokenValid('delete'.$comment->getId(), $request->request->get('_token'))) {
            $entityManager->remove($comment);
            $entityManager->flush();
            
            $this->addFlash('success', 'Comment deleted successfully!');
        } else {
            $this->addFlash('error', 'Invalid security token.');
        }

        return $this->redirectToRoute('admin_comments');
    }

    /**
     * Admin: Export comments to PDF
     */
    #[Route('/admin/comments/export-pdf', name: 'admin_comments_export_pdf', methods: ['GET'])]
    public function adminCommentsExportPdf(
        \App\Repository\CommentRepository $commentRepository,
        Request $request,
        \App\Service\PdfGeneratorService $pdfGenerator
    ): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered comments
        $comments = $commentRepository->searchComments(
            null, // No user filter for admin
            $search,
            $type,
            null,
            $sortBy,
            $order
        );
        
        // Get statistics
        $stats = $commentRepository->getStatistics(null);
        
        // Generate the PDF
        $pdfContent = $pdfGenerator->generateCommentListPdf($comments, $stats);
        
        // Create the response
        $response = new Response($pdfContent);
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="admin-comments-report-' . date('Y-m-d') . '.pdf"'
        );
        
        return $response;
    }

    /**
     * Admin: List all documents
     */
    #[Route('/admin/documents', name: 'admin_documents')]
    public function adminDocuments(
        \App\Repository\DocumentRepository $documentRepository,
        Request $request
    ): Response
    {
        // Get filter parameters
        $search = $request->query->get('search', '');
        $category = $request->query->get('category', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'uploadedAt');
        $order = $request->query->get('order', 'DESC');
        
        // Get filtered documents
        $documents = $documentRepository->searchDocuments(
            $search,
            $category,
            $type,
            $sortBy,
            $order
        );
        
        // Get statistics
        $stats = $documentRepository->getStatistics();

        if ($request->query->get('ajax')) {
            return $this->render('admin/documents.html.twig', [
                'documents' => $documents,
                'ajax' => true
            ]);
        }
        
        return $this->render('admin/documents.html.twig', [
            'documents' => $documents,
            'stats' => $stats,
            'currentFilters' => [
                'search' => $search,
                'category' => $category,
                'type' => $type,
                'sort' => $sortBy,
                'order' => $order,
            ],
        ]);
    }
}
