-- Create candidature_notes table
CREATE TABLE IF NOT EXISTS candidature_notes (
    id INT AUTO_INCREMENT NOT NULL,
    candidature_id INT NOT NULL,
    author_id INT NOT NULL,
    content LONGTEXT NOT NULL,
    rating SMALLINT DEFAULT NULL,
    is_private TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY(id),
    INDEX IDX_candidature (candidature_id),
    INDEX IDX_author (author_id),
    CONSTRAINT FK_candidature_notes_candidature 
        FOREIGN KEY (candidature_id) 
        REFERENCES candidatures (id) 
        ON DELETE CASCADE,
    CONSTRAINT FK_candidature_notes_author 
        FOREIGN KEY (author_id) 
        REFERENCES users (id) 
        ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;
