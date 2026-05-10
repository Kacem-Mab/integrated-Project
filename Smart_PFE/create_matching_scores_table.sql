-- Migration SQL pour créer la table matching_scores

CREATE TABLE IF NOT EXISTS matching_scores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidature_id INT NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    skills_score DECIMAL(5,2) DEFAULT NULL,
    description_score DECIMAL(5,2) DEFAULT NULL,
    keywords_score DECIMAL(5,2) DEFAULT NULL,
    matched_skills JSON DEFAULT NULL,
    missing_skills JSON DEFAULT NULL,
    recommendations TEXT DEFAULT NULL,
    match_level VARCHAR(20) NOT NULL,
    calculated_at DATETIME NOT NULL,
    UNIQUE KEY UNIQ_MATCHING_CANDIDATURE (candidature_id),
    CONSTRAINT FK_MATCHING_CANDIDATURE FOREIGN KEY (candidature_id) 
        REFERENCES candidatures (id) ON DELETE CASCADE,
    INDEX IDX_MATCH_LEVEL (match_level),
    INDEX IDX_SCORE (score),
    INDEX IDX_CALCULATED_AT (calculated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
