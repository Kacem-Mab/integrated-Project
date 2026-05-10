<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:unlock-users',
    description: 'Unlock all locked user accounts',
)]
class UnlockUsersCommand extends Command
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

        // Get all users
        $users = $this->userRepository->findAll();
        $unlockedCount = 0;

        foreach ($users as $user) {
            if ($user->getLockedUntil() !== null || $user->getFailedLoginAttempts() > 0) {
                $user->setLockedUntil(null);
                $user->setFailedLoginAttempts(0);
                $unlockedCount++;
                $io->text("✓ Unlocked: {$user->getEmail()}");
            }
        }

        $this->entityManager->flush();

        if ($unlockedCount > 0) {
            $io->success("Successfully unlocked {$unlockedCount} user account(s)!");
        } else {
            $io->info('No locked accounts found.');
        }

        return Command::SUCCESS;
    }
}
