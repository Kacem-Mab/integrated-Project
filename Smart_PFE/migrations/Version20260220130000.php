<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Add competences column to users table
 */
final class Version20260220130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add competences JSON column to users table for storing student competencies';
    }

    public function up(Schema $schema): void
    {
        // Add competences column
        $this->addSql('ALTER TABLE users ADD competences JSON DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove competences column
        $this->addSql('ALTER TABLE users DROP competences');
    }
}
