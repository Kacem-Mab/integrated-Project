<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration pour ajouter les nouveaux champs à la table comments
 * IMPORTANT: Cette migration AJOUTE uniquement des colonnes, elle ne supprime AUCUNE donnée existante
 */
final class Version20260220060700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add new fields to comments table: subject, comment_type, target, importance, reference, is_hidden, hidden_reason, parent_id, updated_at';
    }

    public function up(Schema $schema): void
    {
        // Add subject column (titre du commentaire)
        $this->addSql('ALTER TABLE comments ADD subject VARCHAR(150) DEFAULT NULL');
        
        // Add comment_type column (type de feedback)
        $this->addSql('ALTER TABLE comments ADD comment_type VARCHAR(50) DEFAULT NULL');
        
        // Add target column (concerne quoi)
        $this->addSql('ALTER TABLE comments ADD target VARCHAR(50) DEFAULT NULL');
        
        // Add importance column (niveau d\'importance)
        $this->addSql('ALTER TABLE comments ADD importance VARCHAR(50) DEFAULT "medium"');
        
        // Add reference column (lien, fichier, référence)
        $this->addSql('ALTER TABLE comments ADD reference VARCHAR(255) DEFAULT NULL');
        
        // Add is_hidden column (modération)
        $this->addSql('ALTER TABLE comments ADD is_hidden TINYINT(1) DEFAULT 0 NOT NULL');
        
        // Add hidden_reason column (raison de modération)
        $this->addSql('ALTER TABLE comments ADD hidden_reason LONGTEXT DEFAULT NULL');
        
        // Add parent_id column (pour les réponses en thread)
        $this->addSql('ALTER TABLE comments ADD parent_id INT DEFAULT NULL');
        
        // Add updated_at column (date de mise à jour)
        $this->addSql('ALTER TABLE comments ADD updated_at DATETIME DEFAULT NULL');
        
        // Add foreign key for parent_id
        $this->addSql('ALTER TABLE comments ADD CONSTRAINT FK_5F9E962A727ACA70 FOREIGN KEY (parent_id) REFERENCES comments (id) ON DELETE CASCADE');
        $this->addSql('CREATE INDEX IDX_5F9E962A727ACA70 ON comments (parent_id)');
        
        // Update existing records with default values
        $this->addSql('UPDATE comments SET subject = "No subject" WHERE subject IS NULL');
        $this->addSql('UPDATE comments SET comment_type = "question" WHERE comment_type IS NULL');
        $this->addSql('UPDATE comments SET target = "other" WHERE target IS NULL');
        $this->addSql('UPDATE comments SET importance = "medium" WHERE importance IS NULL');
        $this->addSql('UPDATE comments SET updated_at = created_at WHERE updated_at IS NULL');
        
        // Make required fields NOT NULL after setting defaults
        $this->addSql('ALTER TABLE comments MODIFY subject VARCHAR(150) NOT NULL');
        $this->addSql('ALTER TABLE comments MODIFY comment_type VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE comments MODIFY target VARCHAR(50) NOT NULL');
        $this->addSql('ALTER TABLE comments MODIFY updated_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // Remove foreign key and index
        $this->addSql('ALTER TABLE comments DROP FOREIGN KEY FK_5F9E962A727ACA70');
        $this->addSql('DROP INDEX IDX_5F9E962A727ACA70 ON comments');
        
        // Remove all new columns
        $this->addSql('ALTER TABLE comments DROP subject');
        $this->addSql('ALTER TABLE comments DROP comment_type');
        $this->addSql('ALTER TABLE comments DROP target');
        $this->addSql('ALTER TABLE comments DROP importance');
        $this->addSql('ALTER TABLE comments DROP reference');
        $this->addSql('ALTER TABLE comments DROP is_hidden');
        $this->addSql('ALTER TABLE comments DROP hidden_reason');
        $this->addSql('ALTER TABLE comments DROP parent_id');
        $this->addSql('ALTER TABLE comments DROP updated_at');
    }
}
