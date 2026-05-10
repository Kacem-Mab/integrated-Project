<?php

namespace App\Command;

use App\Entity\Establishment;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-establishments',
    description: 'Seed the database with sample establishments',
)]
class SeedEstablishmentsCommand extends Command
{
    private array $establishments = [
        [
            'name' => 'ESPRIT - École Supérieure Privée d\'Ingénierie et de Technologies',
            'email' => 'contact@esprit.tn',
            'address' => 'Zone Technopole El Ghazala, Ariana 2083, Tunisia',
            'phone' => '+216 70 250 000',
        ],
        [
            'name' => 'INSAT - Institut National des Sciences Appliquées et de Technologie',
            'email' => 'contact@insat.rnu.tn',
            'address' => 'Centre Urbain Nord BP 676, 1080 Tunis Cedex, Tunisia',
            'phone' => '+216 71 703 829',
        ],
        [
            'name' => 'ENIT - École Nationale d\'Ingénieurs de Tunis',
            'email' => 'contact@enit.rnu.tn',
            'address' => 'BP 37, Le Belvédère 1002 Tunis, Tunisia',
            'phone' => '+216 71 874 700',
        ],
        [
            'name' => 'Polytechnique Sousse',
            'email' => 'contact@polytech-sousse.tn',
            'address' => 'Rue Lamine Abassi, 4000 Sousse, Tunisia',
            'phone' => '+216 73 369 500',
        ],
        [
            'name' => 'ISIMS - Institut Supérieur d\'Informatique et de Mathématiques de Sfax',
            'email' => 'contact@isims.rnu.tn',
            'address' => 'Route de Tunis Km 10, BP 242, 3021 Sfax, Tunisia',
            'phone' => '+216 74 246 951',
        ],
        [
            'name' => 'FST - Faculté des Sciences de Tunis',
            'email' => 'contact@fst.rnu.tn',
            'address' => 'Campus Universitaire El Manar, 2092 Tunis, Tunisia',
            'phone' => '+216 71 872 600',
        ],
        [
            'name' => 'SUPCOM - École Supérieure des Communications de Tunis',
            'email' => 'contact@supcom.tn',
            'address' => 'Cité Technologique des Communications, Route de Raoued Km 3.5, 2083 Ariana, Tunisia',
            'phone' => '+216 71 857 000',
        ],
        [
            'name' => 'TEK-UP University',
            'email' => 'contact@tek-up.de',
            'address' => 'Rue de l\'Artisanat, Charguia 2, 2035 Tunis, Tunisia',
            'phone' => '+216 71 941 500',
        ],
    ];

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Seeding Establishments');
        $io->text('Adding sample establishments to the database...');

        $count = 0;
        $skipped = 0;

        foreach ($this->establishments as $data) {
            // Check if establishment already exists
            $existing = $this->entityManager->getRepository(Establishment::class)
                ->findOneBy(['email' => $data['email']]);

            if ($existing) {
                $io->warning(sprintf('Establishment "%s" already exists (skipped)', $data['name']));
                $skipped++;
                continue;
            }

            $establishment = new Establishment();
            $establishment->setName($data['name']);
            $establishment->setEmail($data['email']);
            $establishment->setAddress($data['address']);
            $establishment->setPhone($data['phone']);
            $establishment->setIsApproved(true);

            $this->entityManager->persist($establishment);
            $count++;

            $io->text(sprintf('✓ Added: %s', $data['name']));
        }

        $this->entityManager->flush();

        $io->newLine();
        $io->success([
            sprintf('Successfully added %d establishment(s)', $count),
            sprintf('Skipped %d existing establishment(s)', $skipped),
        ]);

        return Command::SUCCESS;
    }
}
