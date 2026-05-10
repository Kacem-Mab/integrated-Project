-- Mettre à jour les anciens commentaires avec des valeurs par défaut
UPDATE comments 
SET subject = CONCAT('Comment #', id) 
WHERE subject IS NULL OR subject = '';

UPDATE comments 
SET comment_type = 'question' 
WHERE comment_type IS NULL OR comment_type = '';

UPDATE comments 
SET target = 'other' 
WHERE target IS NULL OR target = '';

UPDATE comments 
SET importance = 'medium' 
WHERE importance IS NULL OR importance = '';
