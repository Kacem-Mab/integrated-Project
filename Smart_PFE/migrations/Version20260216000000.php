<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260216000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create meeting_participants table for ManyToMany relationship';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE meeting_participants (meeting_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_C5D4B0E467433D9C (meeting_id), INDEX IDX_C5D4B0E4A76ED395 (user_id), PRIMARY KEY(meeting_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE meeting_participants ADD CONSTRAINT FK_C5D4B0E467433D9C FOREIGN KEY (meeting_id) REFERENCES meetings (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE meeting_participants ADD CONSTRAINT FK_C5D4B0E4A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE meeting_participants DROP FOREIGN KEY FK_C5D4B0E467433D9C');
        $this->addSql('ALTER TABLE meeting_participants DROP FOREIGN KEY FK_C5D4B0E4A76ED395');
        $this->addSql('DROP TABLE meeting_participants');
    }
}
