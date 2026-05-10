-- Migration pour ajouter les nouveaux champs à la table comments
-- IMPORTANT: Cette migration AJOUTE uniquement des colonnes, elle ne supprime AUCUNE donnée existante

-- Add subject column (titre du commentaire)
ALTER TABLE comments ADD subject VARCHAR(150) DEFAULT NULL;

-- Add comment_type column (type de feedback)
ALTER TABLE comments ADD comment_type VARCHAR(50) DEFAULT NULL;

-- Add target column (concerne quoi)
ALTER TABLE comments ADD target VARCHAR(50) DEFAULT NULL;

-- Add importance column (niveau d'importance)
ALTER TABLE comments ADD importance VARCHAR(50) DEFAULT 'medium';

-- Add reference column (lien, fichier, référence)
ALTER TABLE comments ADD reference VARCHAR(255) DEFAULT NULL;

-- Add is_hidden column (modération)
ALTER TABLE comments ADD is_hidden TINYINT(1) DEFAULT 0 NOT NULL;

-- Add hidden_reason column (raison de modération)
ALTER TABLE comments ADD hidden_reason LONGTEXT DEFAULT NULL;

-- Add parent_id column (pour les réponses en thread)
ALTER TABLE comments ADD parent_id INT DEFAULT NULL;

-- Add updated_at column (date de mise à jour)
ALTER TABLE comments ADD updated_at DATETIME DEFAULT NULL;

-- Add foreign key for parent_id
ALTER TABLE comments ADD CONSTRAINT FK_5F9E962A727ACA70 FOREIGN KEY (parent_id) REFERENCES comments (id) ON DELETE CASCADE;
CREATE INDEX IDX_5F9E962A727ACA70 ON comments (parent_id);

-- Update existing records with default values (PRESERVE EXISTING DATA)
UPDATE comments SET subject = 'No subject' WHERE subject IS NULL;
UPDATE comments SET comment_type = 'question' WHERE comment_type IS NULL;
UPDATE comments SET target = 'other' WHERE target IS NULL;
UPDATE comments SET importance = 'medium' WHERE importance IS NULL;
UPDATE comments SET updated_at = created_at WHERE updated_at IS NULL;

-- Make required fields NOT NULL after setting defaults
ALTER TABLE comments MODIFY subject VARCHAR(150) NOT NULL;
ALTER TABLE comments MODIFY comment_type VARCHAR(50) NOT NULL;
ALTER TABLE comments MODIFY target VARCHAR(50) NOT NULL;
ALTER TABLE comments MODIFY updated_at DATETIME NOT NULL;
