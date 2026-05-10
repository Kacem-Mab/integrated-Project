<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajout du champ raw_meeting_text pour la génération automatique de reports avec l'IA
 */
final class Version20260222140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout du champ raw_meeting_text dans meeting_reports pour la génération IA';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE meeting_reports ADD raw_meeting_text LONGTEXT DEFAULT NULL COMMENT \'Texte brut du meeting pour génération IA\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE meeting_reports DROP raw_meeting_text');
    }
}
