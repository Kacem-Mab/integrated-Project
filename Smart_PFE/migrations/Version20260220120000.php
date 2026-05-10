<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add createdBy field to sprints and tasks tables
 */
final class Version20260220120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add createdBy field to sprints and tasks to track who created them';
    }

    public function up(Schema $schema): void
    {
        // Add createdBy to sprints table
        $this->addSql('ALTER TABLE sprints ADD created_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE sprints ADD CONSTRAINT FK_1D3C4E0BB03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_1D3C4E0BB03A8386 ON sprints (created_by_id)');

        // Add createdBy to tasks table
        $this->addSql('ALTER TABLE tasks ADD created_by_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_50586597B03A8386 ON tasks (created_by_id)');
    }

    public function down(Schema $schema): void
    {
        // Remove createdBy from sprints table
        $this->addSql('ALTER TABLE sprints DROP FOREIGN KEY FK_1D3C4E0BB03A8386');
        $this->addSql('DROP INDEX IDX_1D3C4E0BB03A8386 ON sprints');
        $this->addSql('ALTER TABLE sprints DROP created_by_id');

        // Remove createdBy from tasks table
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597B03A8386');
        $this->addSql('DROP INDEX IDX_50586597B03A8386 ON tasks');
        $this->addSql('ALTER TABLE tasks DROP created_by_id');
    }
}
