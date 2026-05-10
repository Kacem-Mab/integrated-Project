<?php

namespace App\Command;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Entity\Task;
use App\Entity\User;
use App\Enum\ProjectStatus;
use App\Enum\ProjectType;
use App\Enum\SprintStatus;
use App\Enum\TaskPriority;
use App\Enum\TaskStatus;
use App\Enum\UserRole;
use App\Entity\Meeting;
use App\Entity\MeetingReport;
use App\Entity\ProjectMember;
use App\Enum\MeetingStatus;
use App\Enum\MeetingType;
use App\Enum\MeetingReportStatus;
use App\Enum\ProjectMemberStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-test-data',
    description: 'Creates test data including supervisor, student, project, sprints, and tasks',
)]
class CreateTestDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Creating Test Data');

        // Create Supervisor
        $io->section('Creating Supervisor User');
        $supervisor = $this->createSupervisor();
        $io->success('Supervisor created: ' . $supervisor->getEmail());

        // Create Student
        $io->section('Creating Student User');
        $student = $this->createStudent();
        $io->success('Student created: ' . $student->getEmail());

        // Create Projects
        $io->section('Creating Projects');
        $project1 = $this->createProject($supervisor, $student, 'AI-Powered Learning Platform', ProjectStatus::IN_PROGRESS);
        $project2 = $this->createProject($supervisor, $student, 'E-Commerce Microservices', ProjectStatus::IN_PROGRESS);
        $project3 = $this->createProject($supervisor, $student, 'IoT Smart Home System', ProjectStatus::CREATED);
        $io->success('Created 3 projects');

        // Create Sprints for Project 1
        $io->section('Creating Sprints for Project 1');
        $sprint1 = $this->createSprint($project1, 'Sprint 1: Foundation', 1, SprintStatus::CLOSED, -30, -16);
        $sprint2 = $this->createSprint($project1, 'Sprint 2: Core Features', 2, SprintStatus::ACTIVE, -14, 0);
        $sprint3 = $this->createSprint($project1, 'Sprint 3: Advanced Features', 3, SprintStatus::PLANNED, 2, 16);
        $io->success('Created 3 sprints for Project 1');

        // Create Tasks for Sprint 1 (Closed)
        $io->section('Creating Tasks for Sprint 1');
        $this->createTask($project1, $sprint1, 'Setup Project Structure', TaskStatus::DONE, TaskPriority::HIGH, $student);
        $this->createTask($project1, $sprint1, 'Database Design', TaskStatus::DONE, TaskPriority::HIGH, $student);
        $this->createTask($project1, $sprint1, 'User Authentication', TaskStatus::DONE, TaskPriority::MEDIUM, $student);
        $this->createTask($project1, $sprint1, 'Basic UI Layout', TaskStatus::DONE, TaskPriority::MEDIUM, $student);
        $io->success('Created 4 tasks for Sprint 1');

        // Create Tasks for Sprint 2 (Active)
        $io->section('Creating Tasks for Sprint 2');
        $this->createTask($project1, $sprint2, 'Course Management Module', TaskStatus::DONE, TaskPriority::HIGH, $student);
        $this->createTask($project1, $sprint2, 'Video Upload Feature', TaskStatus::IN_PROGRESS, TaskPriority::HIGH, $student);
        $this->createTask($project1, $sprint2, 'Quiz System', TaskStatus::IN_PROGRESS, TaskPriority::MEDIUM, $student);
        $this->createTask($project1, $sprint2, 'Student Dashboard', TaskStatus::TODO, TaskPriority::MEDIUM, $student);
        $this->createTask($project1, $sprint2, 'Progress Tracking', TaskStatus::BLOCKED, TaskPriority::LOW, $student);
        $io->success('Created 5 tasks for Sprint 2');

        // Create Tasks for Sprint 3 (Planned)
        $io->section('Creating Tasks for Sprint 3');
        $this->createTask($project1, $sprint3, 'AI Recommendation Engine', TaskStatus::TODO, TaskPriority::HIGH, $student);
        $this->createTask($project1, $sprint3, 'Analytics Dashboard', TaskStatus::TODO, TaskPriority::MEDIUM, $student);
        $this->createTask($project1, $sprint3, 'Mobile App Integration', TaskStatus::TODO, TaskPriority::LOW, $student);
        $io->success('Created 3 tasks for Sprint 3');

        // Create Backlog Tasks
        $io->section('Creating Backlog Tasks');
        $this->createTask($project1, null, 'Email Notifications', TaskStatus::TODO, TaskPriority::MEDIUM, null);
        $this->createTask($project1, null, 'Social Media Integration', TaskStatus::TODO, TaskPriority::LOW, null);
        $this->createTask($project1, null, 'Payment Gateway', TaskStatus::TODO, TaskPriority::HIGH, null);
        $io->success('Created 3 backlog tasks');

        // Create Sprints for Project 2
        $io->section('Creating Sprints for Project 2');
        $sprint4 = $this->createSprint($project2, 'Sprint 1: Microservices Setup', 1, SprintStatus::ACTIVE, -7, 7);
        $io->success('Created 1 sprint for Project 2');

        // Create Tasks for Project 2
        $io->section('Creating Tasks for Project 2');
        $this->createTask($project2, $sprint4, 'User Service', TaskStatus::DONE, TaskPriority::HIGH, $student);
        $this->createTask($project2, $sprint4, 'Product Service', TaskStatus::IN_PROGRESS, TaskPriority::HIGH, $student);
        $this->createTask($project2, $sprint4, 'Order Service', TaskStatus::TODO, TaskPriority::MEDIUM, $student);
        $this->createTask($project2, null, 'API Gateway', TaskStatus::TODO, TaskPriority::HIGH, null);
        $io->success('Created 4 tasks for Project 2');

        // Flush all changes
        $this->entityManager->flush();

        $io->success('All test data created successfully!');
        
        $io->section('Login Credentials');
        $io->table(
            ['Role', 'Email', 'Password'],
            [
                ['Supervisor', 'supervisor@test.com', 'password123'],
                ['Student', 'student@test.com', 'password123'],
            ]
        );

        $io->note('You can now login and view the projects at /supervisor/projects');

        return Command::SUCCESS;
    }

    private function createSupervisor(): User
    {
        // Check if supervisor already exists
        $existing = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'supervisor@test.com']);
        
        if ($existing) {
            return $existing;
        }

        $supervisor = new User();
        $supervisor->setEmail('supervisor@test.com');
        $supervisor->setName('Dr. Sarah Supervisor');
        $supervisor->setRoleEnum(UserRole::SUPERVISOR);
        $supervisor->setIsActive(true);
        $supervisor->setIsVerified(true);
        $supervisor->setEmailVerifiedAt(new \DateTime());
        
        $hashedPassword = $this->passwordHasher->hashPassword($supervisor, 'password123');
        $supervisor->setPassword($hashedPassword);

        $this->entityManager->persist($supervisor);

        return $supervisor;
    }

    private function createStudent(): User
    {
        // Check if student already exists
        $existing = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'student@test.com']);
        
        if ($existing) {
            return $existing;
        }

        $student = new User();
        $student->setEmail('student@test.com');
        $student->setName('Ahmed Student');
        $student->setRoleEnum(UserRole::STUDENT);
        $student->setIsActive(true);
        $student->setIsVerified(true);
        $student->setEmailVerifiedAt(new \DateTime());
        
        $hashedPassword = $this->passwordHasher->hashPassword($student, 'password123');
        $student->setPassword($hashedPassword);

        $this->entityManager->persist($student);

        return $student;
    }

    private function createProject(User $supervisor, User $owner, string $title, ProjectStatus $status): Project
    {
        $project = new Project();
        $project->setTitle($title);
        $project->setDescription('This is a test project for ' . $title);
        $project->setSupervisor($supervisor);
        $project->setOwner($owner);
        $project->setStatus($status);
        $project->setProjectType(ProjectType::TEAM);
        $project->setJoinCode(strtoupper(substr(md5($title), 0, 8)));

        $this->entityManager->persist($project);

        return $project;
    }

    private function createSprint(
        Project $project, 
        string $name, 
        int $sprintNumber, 
        SprintStatus $status,
        int $startDaysOffset,
        int $endDaysOffset
    ): Sprint {
        $sprint = new Sprint();
        $sprint->setProject($project);
        $sprint->setName($name);
        $sprint->setSprintNumber($sprintNumber);
        $sprint->setStatus($status);
        $sprint->setGoal('Complete all planned features for ' . $name);
        
        $startDate = new \DateTime();
        $startDate->modify($startDaysOffset . ' days');
        $sprint->setStartDate($startDate);
        
        $endDate = new \DateTime();
        $endDate->modify($endDaysOffset . ' days');
        $sprint->setEndDate($endDate);

        $this->entityManager->persist($sprint);

        return $sprint;
    }

    private function createTask(
        Project $project,
        ?Sprint $sprint,
        string $title,
        TaskStatus $status,
        TaskPriority $priority,
        ?User $assignedTo
    ): Task {
        $task = new Task();
        $task->setProject($project);
        $task->setSprint($sprint);
        $task->setTitle($title);
        $task->setDescription('Description for ' . $title);
        $task->setStatus($status);
        $task->setPriority($priority);
        $task->setAssignedTo($assignedTo);
        $task->setStoryPoints(rand(1, 8));

        if ($status === TaskStatus::BLOCKED) {
            $task->setIsBlocked(true);
            $task->setBlockerDescription('Waiting for API documentation');
        }

        $this->entityManager->persist($task);

        return $task;
        // Récupérer l'utilisateur étudiant
        $student = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'mayssemsallah5@gmail.com']);

        if (!$student) {
            $io->error('Student user not found. Please create it first.');
            return Command::FAILURE;
        }

        // Récupérer les projets
        $projects = $this->entityManager->getRepository(Project::class)->findAll();

        if (empty($projects)) {
            $io->error('No projects found. Please create projects first.');
            return Command::FAILURE;
        }

        $project = $projects[0]; // Utiliser le premier projet

        // Ajouter l'étudiant au projet s'il n'y est pas déjà
        $existingMember = $this->entityManager->getRepository(ProjectMember::class)
            ->findOneBy(['project' => $project, 'user' => $student]);

        if (!$existingMember) {
            $member = new ProjectMember();
            $member->setProject($project);
            $member->setUser($student);
            $member->setStatus(ProjectMemberStatus::APPROVED);
            $member->setJoinedAt(new \DateTime());
            $this->entityManager->persist($member);
            $io->success('Student added to project: ' . $project->getTitle());
        }

        // Créer des meetings
        $meetingTypes = [
            MeetingType::PROGRESS_REVIEW,
            MeetingType::TECHNICAL,
            MeetingType::PLANNING,
            MeetingType::PROGRESS_REVIEW,
            MeetingType::TECHNICAL,
        ];

        $meetingStatuses = [
            MeetingStatus::PENDING,
            MeetingStatus::CONFIRMED,
            MeetingStatus::CANCELLED,
        ];

        $locations = [
            'Salle 101',
            'Salle 202',
            'Zoom Meeting',
            'Microsoft Teams',
            'Amphithéâtre A',
        ];

        $agendas = [
            "Discussion des objectifs du projet\nPrésentation de l'équipe\nPlanification initiale",
            "Revue du sprint précédent\nPlanification du prochain sprint\nEstimation des tâches",
            "Point quotidien sur l'avancement\nProblèmes rencontrés\nActions du jour",
            "Démonstration des fonctionnalités\nFeedback du superviseur\nValidation des livrables",
            "Rétrospective du sprint\nPoints positifs et négatifs\nActions d'amélioration",
        ];

        $createdMeetings = 0;
        $createdReports = 0;

        for ($i = 0; $i < 5; $i++) {
            $meeting = new Meeting();
            $meeting->setProject($project);
            $meeting->setMeetingType($meetingTypes[$i % count($meetingTypes)]);
            
            // Dates variées (passées et futures)
            $daysOffset = $i - 2; // -2, -1, 0, 1, 2
            $scheduledDate = new \DateTime();
            $scheduledDate->modify("$daysOffset days");
            $scheduledDate->setTime(14 + $i, 0); // 14h, 15h, 16h, etc.
            
            $meeting->setScheduledDate($scheduledDate);
            $meeting->setDuration(60 + ($i * 15)); // 60, 75, 90, 105, 120 minutes
            $meeting->setLocation($locations[$i % count($locations)]);
            $meeting->setAgenda($agendas[$i % count($agendas)]);
            $meeting->setStatus($meetingStatuses[$i % count($meetingStatuses)]);
            $meeting->setRescheduleCount(0);

            $this->entityManager->persist($meeting);
            $createdMeetings++;

            // Créer un rapport pour les meetings confirmés
            if ($meeting->getStatus() === MeetingStatus::CONFIRMED) {
                $report = new MeetingReport();
                $report->setMeeting($meeting);
                $report->setCreatedBy($student);
                
                $report->setDiscussionPoints(
                    "Points discutés lors de la réunion :\n" .
                    "- Avancement du projet\n" .
                    "- Problèmes techniques rencontrés\n" .
                    "- Planification des prochaines étapes"
                );
                
                $report->setDecisions(
                    "Décisions prises :\n" .
                    "- Adoption de la nouvelle architecture\n" .
                    "- Validation du design proposé\n" .
                    "- Choix des technologies à utiliser"
                );
                
                $report->setActionItems(
                    "Actions à entreprendre :\n" .
                    "- " . $student->getName() . " : Implémenter le module d'authentification\n" .
                    "- Équipe : Rédiger la documentation technique\n" .
                    "- Superviseur : Valider les spécifications"
                );
                
                $report->setNextSteps(
                    "Prochaines étapes :\n" .
                    "- Continuer le développement\n" .
                    "- Préparer la démonstration\n" .
                    "- Planifier la prochaine réunion dans 1 semaine"
                );
                
                $report->setStatus(MeetingReportStatus::SUBMITTED);
                
                $this->entityManager->persist($report);
                $createdReports++;
            }
        }

        $this->entityManager->flush();

        $io->success([
            'Test data created successfully!',
            "Meetings created: $createdMeetings",
            "Reports created: $createdReports",
            "Student added to project: " . $project->getTitle(),
        ]);

        $io->note([
            'You can now login with:',
            'Email: mayssemsallah5@gmail.com',
            'Password: mokamanef26',
            '',
            'Access meetings at: http://localhost:8000/meetings',
        ]);

        return Command::SUCCESS;
    }
}
