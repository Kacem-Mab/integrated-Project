<?php

namespace App\Command;

use App\Entity\Project;
use App\Enum\ProjectStatus;
use App\Enum\ProjectType;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-test-project',
    description: 'Creates a test project for development',
)]
class CreateTestProjectCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Find the student user
        $student = $this->userRepository->findOneBy(['email' => 'student@test.com']);
        
        if (!$student) {
            $io->error('Student user not found. Please create a student user first.');
            return Command::FAILURE;
        }

        // Create a test project
        $project = new Project();
        $project->setTitle('Smart PFE Management System');
        $project->setDescription('A comprehensive platform for managing academic final year projects using Scrum methodology.');
        $project->setProjectType(ProjectType::WEB_APPLICATION);
        $project->setStatus(ProjectStatus::IN_PROGRESS);
        $project->setOwner($student);
        $project->setJoinCode('TEST' . rand(1000, 9999));

        $this->entityManager->persist($project);
        $this->entityManager->flush();

        $io->success(sprintf('Test project "%s" created successfully with ID: %d', $project->getTitle(), $project->getId()));
        $io->info('You can now access sprints at: /project/' . $project->getId() . '/sprint');
        $io->info('You can now access tasks at: /project/' . $project->getId() . '/task/backlog');

        return Command::SUCCESS;
    }
}
