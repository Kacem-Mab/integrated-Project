<?php

namespace App\Command;

use App\Entity\Establishment;
use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-establishment-test',
    description: 'Create a test establishment account',
)]
class CreateEstablishmentTestCommand extends Command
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

        // Check if establishment already exists
        $existingUser = $this->entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'isg@test.tn']);

        if ($existingUser) {
            $io->warning('Test establishment account already exists!');
            $io->info('Email: isg@test.tn');
            $io->info('Password: Test123!@#');
            return Command::SUCCESS;
        }

        // Create establishment
        $establishment = new Establishment();
        $establishment->setName('ISG - Institut Supérieur de Gestion');
        $establishment->setEmail('contact@isg.tn');
        $establishment->setPhone('22344568');
        $establishment->setAddress('41 Ave de la Liberté, Tunis 2000');
        $establishment->setIsApproved(true); // Approved by default for test

        $this->entityManager->persist($establishment);

        // Create user
        $user = new User();
        $user->setEmail('isg@test.tn');
        $user->setName('ISG Admin');
        $user->setRole(UserRole::ESTABLISHMENT);
        $user->setRoles(['ROLE_ESTABLISHMENT']);
        $user->setIsActive(true);
        $user->setEstablishment($establishment);

        // Hash password
        $hashedPassword = $this->passwordHasher->hashPassword($user, 'Test123!@#');
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success('Test establishment account created successfully!');
        $io->section('Login credentials:');
        $io->text('Email: isg@test.tn');
        $io->text('Password: Test123!@#');
        $io->text('URL: http://127.0.0.1:8000/login');

        return Command::SUCCESS;
    }
}
