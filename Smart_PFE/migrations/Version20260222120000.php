<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Ajout des colonnes created_by_id manquantes
 */
final class Version20260222120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add created_by_id columns to tasks, sprints, and meeting_reports tables';
    }

    public function up(Schema $schema): void
    {
        // Add created_by_id to tasks table
        $this->addSql('ALTER TABLE tasks ADD created_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_50586597B03A8386 ON tasks (created_by_id)');

        // Add created_by_id to sprints table
        $this->addSql('ALTER TABLE sprints ADD created_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE sprints ADD CONSTRAINT FK_3194E0FCB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_3194E0FCB03A8386 ON sprints (created_by_id)');

        // Add created_by_id to meeting_reports table
        $this->addSql('ALTER TABLE meeting_reports ADD created_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE meeting_reports ADD CONSTRAINT FK_8B7E8E5FB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('CREATE INDEX IDX_8B7E8E5FB03A8386 ON meeting_reports (created_by_id)');
    }

    public function down(Schema $schema): void
    {
        // Remove from meeting_reports
        $this->addSql('ALTER TABLE meeting_reports DROP FOREIGN KEY FK_8B7E8E5FB03A8386');
        $this->addSql('DROP INDEX IDX_8B7E8E5FB03A8386 ON meeting_reports');
        $this->addSql('ALTER TABLE meeting_reports DROP created_by_id');

        // Remove from sprints
        $this->addSql('ALTER TABLE sprints DROP FOREIGN KEY FK_3194E0FCB03A8386');
        $this->addSql('DROP INDEX IDX_3194E0FCB03A8386 ON sprints');
        $this->addSql('ALTER TABLE sprints DROP created_by_id');

        // Remove from tasks
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597B03A8386');
        $this->addSql('DROP INDEX IDX_50586597B03A8386 ON tasks');
        $this->addSql('ALTER TABLE tasks DROP created_by_id');
    }
}
