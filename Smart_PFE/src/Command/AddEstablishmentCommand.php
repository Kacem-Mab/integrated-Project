<?php

namespace App\Command;

use App\Entity\Establishment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Question\Question;

#[AsCommand(
    name: 'app:add-establishment',
    description: 'Add a new establishment to the database',
)]
class AddEstablishmentCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        $io->title('Add New Establishment');

        // Ask for establishment details
        $nameQuestion = new Question('Establishment name: ');
        $nameQuestion->setValidator(function ($answer) {
            if (empty(trim($answer))) {
                throw new \RuntimeException('Name cannot be empty');
            }
            return $answer;
        });
        $name = $helper->ask($input, $output, $nameQuestion);

        $emailQuestion = new Question('Email: ');
        $emailQuestion->setValidator(function ($answer) {
            if (empty(trim($answer))) {
                throw new \RuntimeException('Email cannot be empty');
            }
            if (!filter_var($answer, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Invalid email format');
            }
            return $answer;
        });
        $email = $helper->ask($input, $output, $emailQuestion);

        $addressQuestion = new Question('Address (optional, press Enter to skip): ');
        $address = $helper->ask($input, $output, $addressQuestion);

        $phoneQuestion = new Question('Phone (optional, press Enter to skip): ');
        $phone = $helper->ask($input, $output, $phoneQuestion);

        $approvedQuestion = new Question('Is approved? (yes/no) [yes]: ', 'yes');
        $isApprovedAnswer = $helper->ask($input, $output, $approvedQuestion);
        $isApproved = in_array(strtolower($isApprovedAnswer), ['yes', 'y', '1', 'true']);

        // Create establishment
        $establishment = new Establishment();
        $establishment->setName($name);
        $establishment->setEmail($email);
        
        if (!empty($address)) {
            $establishment->setAddress($address);
        }
        
        if (!empty($phone)) {
            $establishment->setPhone($phone);
        }
        
        $establishment->setIsApproved($isApproved);

        // Save to database
        $this->entityManager->persist($establishment);
        $this->entityManager->flush();

        $io->success([
            'Establishment created successfully!',
            sprintf('ID: %d', $establishment->getId()),
            sprintf('Name: %s', $establishment->getName()),
            sprintf('Email: %s', $establishment->getEmail()),
            sprintf('Approved: %s', $establishment->isApproved() ? 'Yes' : 'No'),
        ]);

        return Command::SUCCESS;
    }
}
