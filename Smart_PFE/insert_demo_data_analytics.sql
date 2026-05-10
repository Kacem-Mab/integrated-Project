-- Script SQL pour insérer des données de démonstration pour tester les Analytics
-- À exécuter dans votre base de données MySQL

-- Note: Assurez-vous d'avoir au moins un établissement et un étudiant dans votre base
-- Remplacez les IDs ci-dessous par les IDs réels de votre base de données

-- Variables à adapter selon votre base:
-- @establishment_id : ID d'un établissement existant
-- @student_id : ID d'un étudiant existant

-- Exemple: Insérer 10 offres sur les 6 derniers mois
INSERT INTO project_offers (establishment_id, title, description, status, required_skills, deadline, created_at) VALUES
(1, 'Développeur Full Stack', 'Développement d\'une application web moderne', 'open', 'PHP,Symfony,JavaScript,React', '2025-06-30', DATE_SUB(NOW(), INTERVAL 5 MONTH)),
(1, 'Data Scientist', 'Analyse de données et machine learning', 'open', 'Python,TensorFlow,Pandas', '2025-07-15', DATE_SUB(NOW(), INTERVAL 4 MONTH)),
(1, 'Designer UI/UX', 'Conception d\'interfaces utilisateur', 'published', 'Figma,Adobe XD,Sketch', '2025-06-01', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(1, 'DevOps Engineer', 'Gestion infrastructure cloud', 'open', 'Docker,Kubernetes,AWS', '2025-08-01', DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(1, 'Mobile Developer', 'Développement application mobile', 'published', 'React Native,Flutter,Firebase', '2025-07-20', DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(1, 'Cybersecurity Analyst', 'Sécurité des systèmes informatiques', 'open', 'Security,Penetration Testing,SIEM', '2025-09-01', DATE_SUB(NOW(), INTERVAL 1 WEEK)),
(1, 'Backend Developer', 'Développement API REST', 'open', 'Node.js,Express,MongoDB', '2025-06-15', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(1, 'Frontend Developer', 'Développement interfaces web', 'published', 'Vue.js,TypeScript,CSS', '2025-07-01', DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(1, 'AI Engineer', 'Intelligence artificielle et NLP', 'open', 'Python,PyTorch,NLP', '2025-08-15', DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(1, 'Cloud Architect', 'Architecture cloud et microservices', 'closed', 'AWS,Azure,Microservices', '2025-05-30', DATE_SUB(NOW(), INTERVAL 4 MONTH));

-- Exemple: Insérer 30 candidatures sur les 6 derniers mois
-- Note: Remplacez offer_id et student_id par des IDs valides de votre base

-- Candidatures pour l'offre 1 (Full Stack)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(1, 1, 'accepted', 'Je suis très motivé pour ce poste...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 4 MONTH), DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(1, 2, 'rejected', 'Candidature spontanée...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 4 MONTH), DATE_SUB(NOW(), INTERVAL 3 MONTH)),
(1, 3, 'pending', 'Très intéressé par votre offre...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 1 WEEK), NOW());

-- Scores AI pour les candidatures de l'offre 1
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 85.00, 90.00, 80.00, 85.00, 'excellent', DATE_SUB(NOW(), INTERVAL 4 MONTH) FROM candidatures WHERE offer_id = 1 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 45.00, 40.00, 50.00, 45.00, 'low', DATE_SUB(NOW(), INTERVAL 4 MONTH) FROM candidatures WHERE offer_id = 1 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 72.00, 75.00, 70.00, 70.00, 'good', DATE_SUB(NOW(), INTERVAL 1 WEEK) FROM candidatures WHERE offer_id = 1 AND student_id = 3;

-- Candidatures pour l'offre 2 (Data Scientist)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(2, 1, 'pending', 'Passionné par la data science...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 3 MONTH), NOW()),
(2, 2, 'accepted', 'Expérience en machine learning...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 3 MONTH), DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(2, 3, 'rejected', 'Candidature...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 3 MONTH), DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- Scores AI pour les candidatures de l'offre 2
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 90.00, 95.00, 85.00, 90.00, 'excellent', DATE_SUB(NOW(), INTERVAL 3 MONTH) FROM candidatures WHERE offer_id = 2 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 88.00, 90.00, 85.00, 88.00, 'excellent', DATE_SUB(NOW(), INTERVAL 3 MONTH) FROM candidatures WHERE offer_id = 2 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 55.00, 50.00, 60.00, 55.00, 'fair', DATE_SUB(NOW(), INTERVAL 3 MONTH) FROM candidatures WHERE offer_id = 2 AND student_id = 3;

-- Candidatures pour l'offre 3 (Designer)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(3, 1, 'accepted', 'Portfolio disponible...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 2 MONTH), DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(3, 2, 'pending', 'Designer créatif...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 2 WEEK), NOW());

-- Scores AI pour les candidatures de l'offre 3
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 92.00, 95.00, 90.00, 90.00, 'excellent', DATE_SUB(NOW(), INTERVAL 2 MONTH) FROM candidatures WHERE offer_id = 3 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 78.00, 80.00, 75.00, 78.00, 'good', DATE_SUB(NOW(), INTERVAL 2 WEEK) FROM candidatures WHERE offer_id = 3 AND student_id = 2;

-- Candidatures pour l'offre 4 (DevOps)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(4, 1, 'pending', 'Expérience avec Docker et Kubernetes...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 1 MONTH), NOW()),
(4, 2, 'accepted', 'Certifié AWS...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 1 MONTH), DATE_SUB(NOW(), INTERVAL 2 WEEK)),
(4, 3, 'rejected', 'Débutant en DevOps...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 1 MONTH), DATE_SUB(NOW(), INTERVAL 2 WEEK));

-- Scores AI pour les candidatures de l'offre 4
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 82.00, 85.00, 80.00, 80.00, 'excellent', DATE_SUB(NOW(), INTERVAL 1 MONTH) FROM candidatures WHERE offer_id = 4 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 95.00, 98.00, 92.00, 95.00, 'excellent', DATE_SUB(NOW(), INTERVAL 1 MONTH) FROM candidatures WHERE offer_id = 4 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 38.00, 35.00, 40.00, 38.00, 'low', DATE_SUB(NOW(), INTERVAL 1 MONTH) FROM candidatures WHERE offer_id = 4 AND student_id = 3;

-- Candidatures pour l'offre 5 (Mobile)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(5, 1, 'accepted', 'Développeur React Native...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 3 WEEK), DATE_SUB(NOW(), INTERVAL 1 WEEK)),
(5, 2, 'pending', 'Passionné par le mobile...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 2 WEEK), NOW()),
(5, 3, 'pending', 'Expérience Flutter...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 1 WEEK), NOW());

-- Scores AI pour les candidatures de l'offre 5
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 87.00, 90.00, 85.00, 85.00, 'excellent', DATE_SUB(NOW(), INTERVAL 3 WEEK) FROM candidatures WHERE offer_id = 5 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 75.00, 78.00, 72.00, 75.00, 'good', DATE_SUB(NOW(), INTERVAL 2 WEEK) FROM candidatures WHERE offer_id = 5 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 80.00, 82.00, 78.00, 80.00, 'good', DATE_SUB(NOW(), INTERVAL 1 WEEK) FROM candidatures WHERE offer_id = 5 AND student_id = 3;

-- Candidatures pour l'offre 6 (Cybersecurity)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(6, 1, 'pending', 'Certifié en sécurité...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 5 DAY), NOW()),
(6, 2, 'pending', 'Passionné par la cybersécurité...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 3 DAY), NOW());

-- Scores AI pour les candidatures de l'offre 6
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 91.00, 95.00, 88.00, 90.00, 'excellent', DATE_SUB(NOW(), INTERVAL 5 DAY) FROM candidatures WHERE offer_id = 6 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 68.00, 70.00, 65.00, 68.00, 'good', DATE_SUB(NOW(), INTERVAL 3 DAY) FROM candidatures WHERE offer_id = 6 AND student_id = 2;

-- Candidatures pour l'offre 7 (Backend)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(7, 1, 'accepted', 'Expert Node.js...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 2 MONTH), DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(7, 2, 'rejected', 'Débutant...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 2 MONTH), DATE_SUB(NOW(), INTERVAL 1 MONTH)),
(7, 3, 'pending', 'Expérience API REST...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 1 WEEK), NOW());

-- Scores AI pour les candidatures de l'offre 7
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 89.00, 92.00, 86.00, 88.00, 'excellent', DATE_SUB(NOW(), INTERVAL 2 MONTH) FROM candidatures WHERE offer_id = 7 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 42.00, 40.00, 45.00, 40.00, 'low', DATE_SUB(NOW(), INTERVAL 2 MONTH) FROM candidatures WHERE offer_id = 7 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 76.00, 78.00, 74.00, 76.00, 'good', DATE_SUB(NOW(), INTERVAL 1 WEEK) FROM candidatures WHERE offer_id = 7 AND student_id = 3;

-- Candidatures pour l'offre 8 (Frontend)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(8, 1, 'pending', 'Expert Vue.js...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 1 MONTH), NOW()),
(8, 2, 'accepted', 'TypeScript master...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 1 MONTH), DATE_SUB(NOW(), INTERVAL 2 WEEK));

-- Scores AI pour les candidatures de l'offre 8
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 93.00, 95.00, 90.00, 93.00, 'excellent', DATE_SUB(NOW(), INTERVAL 1 MONTH) FROM candidatures WHERE offer_id = 8 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 88.00, 90.00, 85.00, 88.00, 'excellent', DATE_SUB(NOW(), INTERVAL 1 MONTH) FROM candidatures WHERE offer_id = 8 AND student_id = 2;

-- Candidatures pour l'offre 9 (AI Engineer)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(9, 1, 'pending', 'Recherche en NLP...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 2 WEEK), NOW()),
(9, 2, 'pending', 'Passionné par l\'IA...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 1 WEEK), NOW()),
(9, 3, 'rejected', 'Débutant en IA...', '/uploads/cv3.pdf', DATE_SUB(NOW(), INTERVAL 2 WEEK), DATE_SUB(NOW(), INTERVAL 1 WEEK));

-- Scores AI pour les candidatures de l'offre 9
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 94.00, 96.00, 92.00, 94.00, 'excellent', DATE_SUB(NOW(), INTERVAL 2 WEEK) FROM candidatures WHERE offer_id = 9 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 81.00, 83.00, 79.00, 81.00, 'excellent', DATE_SUB(NOW(), INTERVAL 1 WEEK) FROM candidatures WHERE offer_id = 9 AND student_id = 2;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 35.00, 32.00, 38.00, 35.00, 'low', DATE_SUB(NOW(), INTERVAL 2 WEEK) FROM candidatures WHERE offer_id = 9 AND student_id = 3;

-- Candidatures pour l'offre 10 (Cloud Architect)
INSERT INTO candidatures (offer_id, student_id, status, motivation_letter, cv_path, created_at, updated_at) VALUES
(10, 1, 'accepted', 'Architecte cloud expérimenté...', '/uploads/cv1.pdf', DATE_SUB(NOW(), INTERVAL 3 MONTH), DATE_SUB(NOW(), INTERVAL 2 MONTH)),
(10, 2, 'rejected', 'Peu d\'expérience...', '/uploads/cv2.pdf', DATE_SUB(NOW(), INTERVAL 3 MONTH), DATE_SUB(NOW(), INTERVAL 2 MONTH));

-- Scores AI pour les candidatures de l'offre 10
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 96.00, 98.00, 94.00, 96.00, 'excellent', DATE_SUB(NOW(), INTERVAL 3 MONTH) FROM candidatures WHERE offer_id = 10 AND student_id = 1;
INSERT INTO matching_scores (candidature_id, score, skills_score, description_score, keywords_score, match_level, calculated_at)
SELECT id, 48.00, 45.00, 50.00, 48.00, 'low', DATE_SUB(NOW(), INTERVAL 3 MONTH) FROM candidatures WHERE offer_id = 10 AND student_id = 2;

-- Vérification
SELECT 'Offres insérées:' as info, COUNT(*) as count FROM project_offers WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH);
SELECT 'Candidatures insérées:' as info, COUNT(*) as count FROM candidatures WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH);
SELECT 'Candidatures par statut:' as info, status, COUNT(*) as count FROM candidatures GROUP BY status;
