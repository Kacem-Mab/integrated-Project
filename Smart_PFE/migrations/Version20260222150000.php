<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajout de la colonne raw_meeting_text dans meeting_reports
 * Pour la fonctionnalité de génération IA de meeting reports
 */
final class Version20260222150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add raw_meeting_text column to meeting_reports table for AI generation';
    }

    public function up(Schema $schema): void
    {
        // Ajouter la colonne raw_meeting_text
        $this->addSql('ALTER TABLE meeting_reports ADD COLUMN raw_meeting_text LONGTEXT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Supprimer la colonne raw_meeting_text
        $this->addSql('ALTER TABLE meeting_reports DROP COLUMN raw_meeting_text');
    }
}
