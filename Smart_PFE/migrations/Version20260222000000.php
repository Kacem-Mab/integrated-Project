<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter les champs IA de résumé de meetings
 */
final class Version20260222000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des champs raw_content, ai_summary et ai_summary_generated_at pour les résumés IA de meetings';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE meetings ADD raw_content LONGTEXT DEFAULT NULL COMMENT \'Contenu brut du meeting (notes, discussion)\'');
        $this->addSql('ALTER TABLE meetings ADD ai_summary LONGTEXT DEFAULT NULL COMMENT \'Résumé généré automatiquement par l\'\'IA\'');
        $this->addSql('ALTER TABLE meetings ADD ai_summary_generated_at DATETIME DEFAULT NULL COMMENT \'Date de génération du résumé IA\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE meetings DROP raw_content');
        $this->addSql('ALTER TABLE meetings DROP ai_summary');
        $this->addSql('ALTER TABLE meetings DROP ai_summary_generated_at');
    }
}
