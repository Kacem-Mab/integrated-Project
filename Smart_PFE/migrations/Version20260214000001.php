<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260214000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove completed status from meetings - convert to confirmed';
    }

    public function up(Schema $schema): void
    {
        // Mettre à jour toutes les réunions avec le statut 'completed' vers 'confirmed'
        $this->addSql("UPDATE meetings SET status = 'confirmed' WHERE status = 'completed'");
    }

    public function down(Schema $schema): void
    {
        // Pas de rollback car on ne peut pas savoir quelles réunions étaient 'completed' avant
    }
}
