<?php

namespace App\Command;

use App\Entity\User;
use App\Enum\UserRole;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-supervisor',
    description: 'Creates a new supervisor user',
)]
class CreateSupervisorCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $userPasswordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'The email of the supervisor')
            ->addArgument('password', InputArgument::REQUIRED, 'The password of the supervisor')
            ->addArgument('name', InputArgument::REQUIRED, 'The name of the supervisor')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = $input->getArgument('email');
        $password = $input->getArgument('password');
        $name = $input->getArgument('name');

        // Vérifier si l'utilisateur existe déjà
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        
        if ($existingUser) {
            // Mettre à jour le mot de passe de l'utilisateur existant
            $io->warning(sprintf('User "%s" already exists. Updating password...', $email));
            
            $existingUser->setPassword(
                $this->userPasswordHasher->hashPassword($existingUser, $password)
            );
            $existingUser->setIsVerified(true);
            $existingUser->setIsActive(true);
            $existingUser->setRoleEnum(UserRole::SUPERVISOR);
            
            $this->entityManager->flush();
            
            $io->success(sprintf('Supervisor user "%s" password updated successfully.', $email));
        } else {
            // Créer un nouvel utilisateur
            $user = new User();
            $user->setEmail($email);
            $user->setName($name);
            $user->setRoleEnum(UserRole::SUPERVISOR);
            $user->setPassword(
                $this->userPasswordHasher->hashPassword($user, $password)
            );
            $user->setIsVerified(true);
            $user->setIsActive(true);

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $io->success(sprintf('Supervisor user "%s" created successfully.', $email));
        }

        return Command::SUCCESS;
    }
}
