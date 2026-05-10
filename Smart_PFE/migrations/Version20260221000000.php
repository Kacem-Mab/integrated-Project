<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter le champ meeting_link à la table meetings
 * Ce champ stockera les liens Google Meet générés automatiquement
 */
final class Version20260221000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add meeting_link column to meetings table for Google Meet integration';
    }

    public function up(Schema $schema): void
    {
        // Ajoute la colonne meeting_link (nullable)
        $this->addSql('ALTER TABLE meetings ADD meeting_link VARCHAR(500) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Supprime la colonne meeting_link
        $this->addSql('ALTER TABLE meetings DROP meeting_link');
    }
}
