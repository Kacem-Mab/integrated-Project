<?php

namespace App\Command;

use App\Enum\CandidatureStatus;
use App\Repository\CandidatureRepository;
use App\Repository\UserRepository;
use App\Service\EmailNotificationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:send-pending-reminders',
    description: 'Send reminder emails to establishments with pending applications',
)]
class SendPendingRemindersCommand extends Command
{
    public function __construct(
        private CandidatureRepository $candidatureRepository,
        private UserRepository $userRepository,
        private EmailNotificationService $emailNotificationService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('days', 'd', InputOption::VALUE_OPTIONAL, 'Minimum days pending (default: 3)', 3)
            ->setHelp('This command sends reminder emails to establishments that have applications pending for more than X days.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $minDays = (int) $input->getOption('days');

        $io->title('Sending Pending Application Reminders');
        $io->text(sprintf('Looking for applications pending for more than %d days...', $minDays));

        // Get all establishment users
        $establishmentUsers = $this->userRepository->findByRole('ROLE_ESTABLISHMENT');
        
        $totalReminders = 0;
        $totalPendingApplications = 0;

        foreach ($establishmentUsers as $user) {
            $establishment = $user->getEstablishment();
            if (!$establishment) {
                continue;
            }

            // Get pending candidatures for this establishment older than X days
            $pendingCandidatures = $this->candidatureRepository->findPendingOlderThan(
                $establishment,
                $minDays
            );

            if (count($pendingCandidatures) > 0) {
                $this->emailNotificationService->sendPendingApplicationsReminder($user, $pendingCandidatures);
                
                $io->success(sprintf(
                    'Sent reminder to %s (%s) - %d pending applications',
                    $establishment->getName(),
                    $user->getEmail(),
                    count($pendingCandidatures)
                ));
                
                $totalReminders++;
                $totalPendingApplications += count($pendingCandidatures);
            }
        }

        $io->newLine();
        $io->success(sprintf(
            'Reminders sent: %d establishments, %d total pending applications',
            $totalReminders,
            $totalPendingApplications
        ));

        return Command::SUCCESS;
    }
}
