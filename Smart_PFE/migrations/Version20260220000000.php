<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add AI-powered sprint assignment fields
 */
final class Version20260220000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add assigned_to_id and ai_recommendations fields to sprints table for AI-powered sprint assignment';
    }

    public function up(Schema $schema): void
    {
        // Add assigned_to_id foreign key to users table
        $this->addSql('ALTER TABLE sprints ADD assigned_to_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE sprints ADD ai_recommendations JSON DEFAULT NULL COMMENT \'(DC2Type:json)\'');
        $this->addSql('ALTER TABLE sprints ADD CONSTRAINT FK_1D3C4E0BF4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id)');
        $this->addSql('CREATE INDEX IDX_1D3C4E0BF4BD7827 ON sprints (assigned_to_id)');
    }

    public function down(Schema $schema): void
    {
        // Remove the fields
        $this->addSql('ALTER TABLE sprints DROP FOREIGN KEY FK_1D3C4E0BF4BD7827');
        $this->addSql('DROP INDEX IDX_1D3C4E0BF4BD7827 ON sprints');
        $this->addSql('ALTER TABLE sprints DROP assigned_to_id');
        $this->addSql('ALTER TABLE sprints DROP ai_recommendations');
    }
}
