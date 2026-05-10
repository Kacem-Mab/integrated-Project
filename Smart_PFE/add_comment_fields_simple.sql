-- Migration simplifiée pour ajouter les nouveaux champs à la table comments
-- IMPORTANT: Cette migration AJOUTE uniquement 6 colonnes, elle ne supprime AUCUNE donnée existante

-- 1. Add subject column (titre du commentaire)
ALTER TABLE comments ADD subject VARCHAR(150) DEFAULT NULL;

-- 2. Add comment_type column (type de feedback: correction, suggestion, validation, question)
ALTER TABLE comments ADD comment_type VARCHAR(50) DEFAULT NULL;

-- 3. Add target column (concerne quoi: code, design, database, other)
ALTER TABLE comments ADD target VARCHAR(50) DEFAULT NULL;

-- 4. Add importance column (niveau d'importance: low, medium, urgent)
ALTER TABLE comments ADD importance VARCHAR(50) DEFAULT 'medium';

-- 5. Add reference column (lien, fichier, référence)
ALTER TABLE comments ADD reference VARCHAR(255) DEFAULT NULL;

-- 6. Add parent_id column (pour les réponses en thread)
ALTER TABLE comments ADD parent_id INT DEFAULT NULL;

-- Add foreign key for parent_id (permet les réponses aux commentaires)
ALTER TABLE comments ADD CONSTRAINT FK_comments_parent FOREIGN KEY (parent_id) REFERENCES comments (id) ON DELETE CASCADE;
CREATE INDEX IDX_comments_parent ON comments (parent_id);

-- Update existing records with default values (PRESERVE EXISTING DATA)
UPDATE comments SET subject = 'No subject' WHERE subject IS NULL;
UPDATE comments SET comment_type = 'question' WHERE comment_type IS NULL;
UPDATE comments SET target = 'other' WHERE target IS NULL;
UPDATE comments SET importance = 'medium' WHERE importance IS NULL;

-- Make required fields NOT NULL after setting defaults
ALTER TABLE comments MODIFY subject VARCHAR(150) NOT NULL;
ALTER TABLE comments MODIFY comment_type VARCHAR(50) NOT NULL;
ALTER TABLE comments MODIFY target VARCHAR(50) NOT NULL;
