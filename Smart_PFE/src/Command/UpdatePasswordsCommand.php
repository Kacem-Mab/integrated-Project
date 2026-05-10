<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:update-passwords',
    description: 'Update passwords for test users',
)]
class UpdatePasswordsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private UserRepository $userRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Update admin
        $admin = $this->userRepository->findOneBy(['email' => 'admin@smartpfe.com']);
        if ($admin) {
            $hashedPassword = $this->passwordHasher->hashPassword($admin, 'admin123');
            $admin->setPassword($hashedPassword);
            $io->success('Admin password updated');
        }

        // Update student
        $student = $this->userRepository->findOneBy(['email' => 'student@smartpfe.com']);
        if ($student) {
            $hashedPassword = $this->passwordHasher->hashPassword($student, 'student123');
            $student->setPassword($hashedPassword);
            $io->success('Student password updated');
        }

        // Update supervisor
        $supervisor = $this->userRepository->findOneBy(['email' => 'supervisor@smartpfe.com']);
        if ($supervisor) {
            $hashedPassword = $this->passwordHasher->hashPassword($supervisor, 'supervisor123');
            $supervisor->setPassword($hashedPassword);
            $io->success('Supervisor password updated');
        }

        $this->entityManager->flush();

        $io->success('All passwords updated successfully!');
        $io->text('You can now login with:');
        $io->text('- admin@smartpfe.com / admin123');
        $io->text('- student@smartpfe.com / student123');
        $io->text('- supervisor@smartpfe.com / supervisor123');

        return Command::SUCCESS;
    }
}
