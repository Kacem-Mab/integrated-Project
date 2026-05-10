<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajout de la colonne ai_suggestions à la table projects
 */
final class Version20260222160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add ai_suggestions column to projects table';
    }

    public function up(Schema $schema): void
    {
        // Vérifier si la colonne existe déjà
        $this->addSql("
            ALTER TABLE projects 
            ADD COLUMN IF NOT EXISTS ai_suggestions LONGTEXT DEFAULT NULL
        ");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE projects DROP COLUMN IF EXISTS ai_suggestions');
    }
}
