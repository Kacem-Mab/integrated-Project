<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260214000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add meeting_participants table for many-to-many relationship between meetings and users';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE meeting_participants (
            meeting_id INT NOT NULL,
            user_id INT NOT NULL,
            PRIMARY KEY(meeting_id, user_id),
            INDEX IDX_meeting_participants_meeting_id (meeting_id),
            INDEX IDX_meeting_participants_user_id (user_id),
            CONSTRAINT FK_meeting_participants_meeting_id FOREIGN KEY (meeting_id) REFERENCES meetings (id) ON DELETE CASCADE,
            CONSTRAINT FK_meeting_participants_user_id FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE meeting_participants');
    }
}
