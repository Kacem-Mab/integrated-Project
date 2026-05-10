<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260205155046 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE audit_logs (id INT AUTO_INCREMENT NOT NULL, action VARCHAR(255) NOT NULL, details JSON DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_D62F2858A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE candidatures (id INT AUTO_INCREMENT NOT NULL, motivation_letter LONGTEXT DEFAULT NULL, cv_path VARCHAR(255) DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, feedback LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, offer_id INT NOT NULL, student_id INT NOT NULL, INDEX IDX_DE57CF6653C674EE (offer_id), INDEX IDX_DE57CF66CB944F1A (student_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE comments (id INT AUTO_INCREMENT NOT NULL, commentable_type VARCHAR(50) DEFAULT NULL, commentable_id INT NOT NULL, content LONGTEXT NOT NULL, created_at DATETIME NOT NULL, author_id INT NOT NULL, INDEX IDX_5F9E962AF675F31B (author_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE documents (id INT AUTO_INCREMENT NOT NULL, filename VARCHAR(255) NOT NULL, file_path VARCHAR(255) NOT NULL, file_type VARCHAR(50) DEFAULT NULL, category VARCHAR(50) DEFAULT NULL, description LONGTEXT DEFAULT NULL, version INT DEFAULT 1 NOT NULL, uploaded_at DATETIME NOT NULL, project_id INT NOT NULL, uploaded_by_id INT DEFAULT NULL, INDEX IDX_A2B07288166D1F9C (project_id), INDEX IDX_A2B07288A2B28FE8 (uploaded_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE establishments (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, email VARCHAR(255) NOT NULL, address LONGTEXT DEFAULT NULL, phone VARCHAR(20) DEFAULT NULL, logo VARCHAR(255) DEFAULT NULL, is_approved TINYINT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_5C67EFC5E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE login_history (id INT AUTO_INCREMENT NOT NULL, email_attempted VARCHAR(255) DEFAULT NULL, ip_address VARCHAR(45) NOT NULL, status VARCHAR(20) NOT NULL, attempted_at DATETIME NOT NULL, user_id INT DEFAULT NULL, INDEX IDX_37976E36A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE meeting_reports (id INT AUTO_INCREMENT NOT NULL, discussion_points LONGTEXT DEFAULT NULL, decisions LONGTEXT DEFAULT NULL, action_items LONGTEXT DEFAULT NULL, next_steps LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, meeting_id INT NOT NULL, created_by_id INT DEFAULT NULL, INDEX IDX_69CDEFC867433D9C (meeting_id), INDEX IDX_69CDEFC8B03A8386 (created_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE meetings (id INT AUTO_INCREMENT NOT NULL, meeting_type VARCHAR(50) DEFAULT NULL, scheduled_date DATETIME NOT NULL, duration INT DEFAULT NULL, location VARCHAR(255) DEFAULT NULL, agenda LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, reschedule_count INT DEFAULT 0 NOT NULL, created_at DATETIME NOT NULL, project_id INT NOT NULL, INDEX IDX_44FE52E2166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project_members (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(50) DEFAULT NULL, joined_at DATETIME NOT NULL, project_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_D3BEDE9A166D1F9C (project_id), INDEX IDX_D3BEDE9AA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE project_offers (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, objectives LONGTEXT DEFAULT NULL, required_skills LONGTEXT DEFAULT NULL, max_candidates INT DEFAULT 10 NOT NULL, deadline DATE DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, establishment_id INT NOT NULL, assigned_supervisor_id INT DEFAULT NULL, INDEX IDX_CDE2EF6D8565851 (establishment_id), INDEX IDX_CDE2EF6DA3DB051A (assigned_supervisor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE projects (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, project_type VARCHAR(255) DEFAULT NULL, join_code VARCHAR(10) DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, owner_id INT DEFAULT NULL, supervisor_id INT DEFAULT NULL, establishment_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_5C93B3A4E64D7D01 (join_code), INDEX IDX_5C93B3A47E3C61F9 (owner_id), INDEX IDX_5C93B3A419E9AC5F (supervisor_id), INDEX IDX_5C93B3A48565851 (establishment_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE sprints (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(255) NOT NULL, goal LONGTEXT DEFAULT NULL, sprint_number INT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, start_date DATE DEFAULT NULL, end_date DATE DEFAULT NULL, retrospective LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, project_id INT NOT NULL, INDEX IDX_4EE46971166D1F9C (project_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE supervision_requests (id INT AUTO_INCREMENT NOT NULL, message LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, response_message LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, responded_at DATETIME DEFAULT NULL, project_id INT NOT NULL, supervisor_id INT NOT NULL, INDEX IDX_34B9F105166D1F9C (project_id), INDEX IDX_34B9F10519E9AC5F (supervisor_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tasks (id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, description LONGTEXT DEFAULT NULL, status VARCHAR(50) DEFAULT NULL, story_points INT DEFAULT NULL, priority VARCHAR(50) DEFAULT NULL, is_blocked TINYINT DEFAULT 0 NOT NULL, blocker_description LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, sprint_id INT DEFAULT NULL, project_id INT NOT NULL, assigned_to_id INT DEFAULT NULL, INDEX IDX_505865978C24077B (sprint_id), INDEX IDX_50586597166D1F9C (project_id), INDEX IDX_50586597F4BD7827 (assigned_to_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(255) NOT NULL, name VARCHAR(255) NOT NULL, phone VARCHAR(20) DEFAULT NULL, profile_picture VARCHAR(255) DEFAULT NULL, bio LONGTEXT DEFAULT NULL, skills JSON DEFAULT NULL, experiences JSON DEFAULT NULL, formations JSON DEFAULT NULL, is_active TINYINT DEFAULT 1 NOT NULL, is_verified TINYINT DEFAULT 0 NOT NULL, email_verified_at DATETIME DEFAULT NULL, verification_token VARCHAR(255) DEFAULT NULL, password_reset_token VARCHAR(255) DEFAULT NULL, password_reset_expires DATETIME DEFAULT NULL, failed_login_attempts INT DEFAULT 0 NOT NULL, locked_until DATETIME DEFAULT NULL, last_login_at DATETIME DEFAULT NULL, last_login_ip VARCHAR(45) DEFAULT NULL, two_factor_secret VARCHAR(255) DEFAULT NULL, two_factor_enabled TINYINT DEFAULT 0 NOT NULL, remember_token VARCHAR(100) DEFAULT NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, establishment_id INT DEFAULT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), UNIQUE INDEX UNIQ_1483A5E9C1CC006B (verification_token), UNIQUE INDEX UNIQ_1483A5E96B7BA4B6 (password_reset_token), INDEX IDX_1483A5E98565851 (establishment_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL, available_at DATETIME NOT NULL, delivered_at DATETIME DEFAULT NULL, INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE audit_logs ADD CONSTRAINT FK_D62F2858A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE candidatures ADD CONSTRAINT FK_DE57CF6653C674EE FOREIGN KEY (offer_id) REFERENCES project_offers (id)');
        $this->addSql('ALTER TABLE candidatures ADD CONSTRAINT FK_DE57CF66CB944F1A FOREIGN KEY (student_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE comments ADD CONSTRAINT FK_5F9E962AF675F31B FOREIGN KEY (author_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE documents ADD CONSTRAINT FK_A2B07288166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE documents ADD CONSTRAINT FK_A2B07288A2B28FE8 FOREIGN KEY (uploaded_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE login_history ADD CONSTRAINT FK_37976E36A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE meeting_reports ADD CONSTRAINT FK_69CDEFC867433D9C FOREIGN KEY (meeting_id) REFERENCES meetings (id)');
        $this->addSql('ALTER TABLE meeting_reports ADD CONSTRAINT FK_69CDEFC8B03A8386 FOREIGN KEY (created_by_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE meetings ADD CONSTRAINT FK_44FE52E2166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE project_members ADD CONSTRAINT FK_D3BEDE9A166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE project_members ADD CONSTRAINT FK_D3BEDE9AA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE project_offers ADD CONSTRAINT FK_CDE2EF6D8565851 FOREIGN KEY (establishment_id) REFERENCES establishments (id)');
        $this->addSql('ALTER TABLE project_offers ADD CONSTRAINT FK_CDE2EF6DA3DB051A FOREIGN KEY (assigned_supervisor_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A47E3C61F9 FOREIGN KEY (owner_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A419E9AC5F FOREIGN KEY (supervisor_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE projects ADD CONSTRAINT FK_5C93B3A48565851 FOREIGN KEY (establishment_id) REFERENCES establishments (id)');
        $this->addSql('ALTER TABLE sprints ADD CONSTRAINT FK_4EE46971166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE supervision_requests ADD CONSTRAINT FK_34B9F105166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE supervision_requests ADD CONSTRAINT FK_34B9F10519E9AC5F FOREIGN KEY (supervisor_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_505865978C24077B FOREIGN KEY (sprint_id) REFERENCES sprints (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597166D1F9C FOREIGN KEY (project_id) REFERENCES projects (id)');
        $this->addSql('ALTER TABLE tasks ADD CONSTRAINT FK_50586597F4BD7827 FOREIGN KEY (assigned_to_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE users ADD CONSTRAINT FK_1483A5E98565851 FOREIGN KEY (establishment_id) REFERENCES establishments (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_logs DROP FOREIGN KEY FK_D62F2858A76ED395');
        $this->addSql('ALTER TABLE candidatures DROP FOREIGN KEY FK_DE57CF6653C674EE');
        $this->addSql('ALTER TABLE candidatures DROP FOREIGN KEY FK_DE57CF66CB944F1A');
        $this->addSql('ALTER TABLE comments DROP FOREIGN KEY FK_5F9E962AF675F31B');
        $this->addSql('ALTER TABLE documents DROP FOREIGN KEY FK_A2B07288166D1F9C');
        $this->addSql('ALTER TABLE documents DROP FOREIGN KEY FK_A2B07288A2B28FE8');
        $this->addSql('ALTER TABLE login_history DROP FOREIGN KEY FK_37976E36A76ED395');
        $this->addSql('ALTER TABLE meeting_reports DROP FOREIGN KEY FK_69CDEFC867433D9C');
        $this->addSql('ALTER TABLE meeting_reports DROP FOREIGN KEY FK_69CDEFC8B03A8386');
        $this->addSql('ALTER TABLE meetings DROP FOREIGN KEY FK_44FE52E2166D1F9C');
        $this->addSql('ALTER TABLE project_members DROP FOREIGN KEY FK_D3BEDE9A166D1F9C');
        $this->addSql('ALTER TABLE project_members DROP FOREIGN KEY FK_D3BEDE9AA76ED395');
        $this->addSql('ALTER TABLE project_offers DROP FOREIGN KEY FK_CDE2EF6D8565851');
        $this->addSql('ALTER TABLE project_offers DROP FOREIGN KEY FK_CDE2EF6DA3DB051A');
        $this->addSql('ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A47E3C61F9');
        $this->addSql('ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A419E9AC5F');
        $this->addSql('ALTER TABLE projects DROP FOREIGN KEY FK_5C93B3A48565851');
        $this->addSql('ALTER TABLE sprints DROP FOREIGN KEY FK_4EE46971166D1F9C');
        $this->addSql('ALTER TABLE supervision_requests DROP FOREIGN KEY FK_34B9F105166D1F9C');
        $this->addSql('ALTER TABLE supervision_requests DROP FOREIGN KEY FK_34B9F10519E9AC5F');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_505865978C24077B');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597166D1F9C');
        $this->addSql('ALTER TABLE tasks DROP FOREIGN KEY FK_50586597F4BD7827');
        $this->addSql('ALTER TABLE users DROP FOREIGN KEY FK_1483A5E98565851');
        $this->addSql('DROP TABLE audit_logs');
        $this->addSql('DROP TABLE candidatures');
        $this->addSql('DROP TABLE comments');
        $this->addSql('DROP TABLE documents');
        $this->addSql('DROP TABLE establishments');
        $this->addSql('DROP TABLE login_history');
        $this->addSql('DROP TABLE meeting_reports');
        $this->addSql('DROP TABLE meetings');
        $this->addSql('DROP TABLE project_members');
        $this->addSql('DROP TABLE project_offers');
        $this->addSql('DROP TABLE projects');
        $this->addSql('DROP TABLE sprints');
        $this->addSql('DROP TABLE supervision_requests');
        $this->addSql('DROP TABLE tasks');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
