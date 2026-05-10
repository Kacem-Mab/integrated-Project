# 📋 SPRINT BACKLOG - Sprint 1

## Informations du Sprint

**Sprint**: Sprint 1  
**Durée**: 10 jours (17-26 février 2025)  
**Équipe**: 1 développeur  
**Objectif**: Développer les fonctionnalités CRUD et APIs avancées pour Smart PFE

---

## Product Backlog Items (PBIs) sélectionnés

| ID | User Story | Priorité | Story Points | Status |
|----|------------|----------|--------------|--------|
| US-01 | CRUD Projects | HIGH | 6 | ✅ DONE |
| US-02 | CRUD Comments | HIGH | 6 | ✅ DONE |
| US-03 | CRUD Documents | HIGH | 4 | ✅ DONE |
| US-04 | API Gemini AI Suggestions | HIGH | 3 | ✅ DONE |
| US-05 | API Gemini Sentiment Analysis | MEDIUM | 2 | ✅ DONE |
| US-06 | Export PDF (Dompdf) | MEDIUM | 2 | ✅ DONE |
| US-07 | Export Excel/CSV | MEDIUM | 2 | ✅ DONE |
| US-08 | Timeline/Historique | MEDIUM | 2 | ✅ DONE |
| US-09 | Voice Comments | LOW | 2 | ✅ DONE |
| US-10 | Akismet Anti-Spam | LOW | 1 | ✅ DONE |

**Total Story Points**: 30 points

---

## Détails des User Stories

### US-01: CRUD Projects (6 points)

**En tant qu'étudiant, je veux gérer mes projets de fin d'études pour organiser mon travail.**

**Critères d'acceptation:**
- ✅ Je peux créer un nouveau projet avec titre, description, type
- ✅ Je peux voir la liste de tous mes projets
- ✅ Je peux consulter les détails d'un projet spécifique
- ✅ Je peux modifier les informations d'un projet existant
- ✅ Je peux supprimer un projet dont je n'ai plus besoin
- ✅ Je peux rejoindre un projet avec un code d'invitation

**Tâches techniques:**
1. Créer l'entité Project avec Doctrine
2. Créer ProjectController avec 6 méthodes CRUD
3. Créer ProjectType form avec validation
4. Créer 5 templates Twig (index, new, show, edit, join)
5. Configurer les routes Symfony
6. Tests manuels

**Fichiers:**
- `src/Entity/Project.php`
- `src/Controller/ProjectController.php`
- `src/Form/ProjectType.php`
- `templates/project/*.html.twig`

**Definition of Done:**
- ✅ Code écrit et testé
- ✅ Validation Symfony fonctionnelle
- ✅ Templates responsive
- ✅ Pas d'erreurs en console
- ✅ Mergé dans main

---

### US-02: CRUD Comments (6 points)

**En tant qu'utilisateur, je veux commenter les projets et documents pour collaborer avec mon équipe.**

**Critères d'acceptation:**
- ✅ Je peux créer un commentaire sur un projet ou document
- ✅ Je peux voir la liste de tous les commentaires
- ✅ Je peux voir les commentaires d'un élément spécifique
- ✅ Je peux modifier mes commentaires
- ✅ Je peux supprimer mes commentaires
- ✅ Je peux répondre à un commentaire existant

**Tâches techniques:**
1. Créer l'entité Comment avec relations
2. Créer CommentController avec 6 méthodes
3. Créer CommentType form
4. Implémenter système de réponses (parent/child)
5. Créer templates pour commentaires
6. Intégrer badges (type, target, importance)

**Fichiers:**
- `src/Entity/Comment.php`
- `src/Controller/CommentController.php`
- `src/Form/CommentType.php`
- `templates/comment/*.html.twig`

**Definition of Done:**
- ✅ Système de réponses fonctionnel
- ✅ Badges affichés correctement
- ✅ Validation des champs
- ✅ Tests OK

---

### US-03: CRUD Documents (4 points)

**En tant qu'étudiant, je veux uploader et gérer des documents liés à mon projet.**

**Critères d'acceptation:**
- ✅ Je peux uploader un document (PDF, Word, Excel, images)
- ✅ Je peux voir la liste de tous mes documents
- ✅ Je peux télécharger un document
- ✅ Je peux supprimer un document

**Tâches techniques:**
1. Créer l'entité Document
2. Créer DocumentController
3. Créer FileUploadService pour gérer les uploads
4. Configurer le dossier uploads
5. Créer templates upload/liste
6. Sécuriser les téléchargements

**Fichiers:**
- `src/Entity/Document.php`
- `src/Controller/DocumentController.php`
- `src/Service/FileUploadService.php`
- `templates/document/*.html.twig`

**Definition of Done:**
- ✅ Upload fonctionne (max 10MB)
- ✅ Téléchargement sécurisé
- ✅ Validation des types de fichiers
- ✅ Tests avec différents formats

---

### US-04: API Gemini AI Suggestions (3 points) - AVANCÉE

**En tant qu'étudiant, je veux obtenir des suggestions intelligentes pour améliorer mon projet grâce à l'IA.**

**Critères d'acceptation:**
- ✅ Je peux cliquer sur un bouton "Refresh AI Suggestions"
- ✅ L'IA analyse mon projet (titre, description, status)
- ✅ Je reçois des suggestions personnalisées en quelques secondes
- ✅ Les suggestions sont mises en cache pour éviter les appels répétés
- ✅ Je peux rafraîchir les suggestions si besoin

**Tâches techniques:**
1. Configurer clé API Gemini dans .env
2. Créer route `/projects/{id}/ai-suggestions`
3. Intégrer HttpClient Symfony
4. Implémenter appel API Gemini
5. Intégrer Symfony Cache (TTL: 1h)
6. Créer bouton et modal dans template
7. JavaScript AJAX pour appel asynchrone

**API utilisée:**
- Google Gemini AI (Generative Language API)
- Endpoint: `https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent`

**Fichiers:**
- `src/Controller/ProjectController.php` (méthode aiSuggestions)
- `templates/project/dashboard_show.html.twig`
- `.env` (GEMINI_API_KEY)

**Definition of Done:**
- ✅ API fonctionne avec clé gratuite
- ✅ Cache optimise les performances
- ✅ Suggestions pertinentes
- ✅ Gestion des erreurs API
- ✅ Tests avec vrais projets

---

### US-05: API Gemini Sentiment Analysis (2 points)

**En tant que superviseur, je veux voir automatiquement si les commentaires sont positifs ou négatifs.**

**Critères d'acceptation:**
- ✅ Chaque commentaire est analysé automatiquement
- ✅ Un badge affiche le sentiment (positif/négatif/neutre)
- ✅ L'analyse se fait lors de la création du commentaire

**Tâches techniques:**
1. Ajouter champ sentiment dans entité Comment
2. Créer méthode analyzeSentiment() dans CommentController
3. Appel API Gemini pour analyse
4. Afficher badges avec emojis (😊 😠 😐)

**Fichiers:**
- `src/Entity/Comment.php`
- `src/Controller/CommentController.php`
- `templates/comment/*.html.twig`

---

### US-06: Export PDF (2 points)

**En tant qu'utilisateur, je veux exporter mes projets et commentaires en PDF.**

**Critères d'acceptation:**
- ✅ Je peux exporter un projet en PDF
- ✅ Je peux exporter les commentaires en PDF
- ✅ Le PDF est bien formaté et lisible

**Tâches techniques:**
1. Installer Dompdf
2. Créer PdfGeneratorService
3. Créer templates PDF
4. Routes d'export

**Fichiers:**
- `src/Service/PdfGeneratorService.php`
- `templates/pdf/*.html.twig`

---

### US-07: Export Excel/CSV (2 points)

**En tant qu'utilisateur, je veux exporter mes données en Excel pour les analyser hors ligne.**

**Critères d'acceptation:**
- ✅ Je peux exporter les projets en CSV
- ✅ Je peux exporter les commentaires en CSV
- ✅ Je peux exporter les documents en CSV
- ✅ Les fichiers sont bien formatés avec headers

**Tâches techniques:**
1. Créer ExcelExportService
2. Utiliser fputcsv() PHP natif
3. Routes d'export (3)
4. Boutons verts dans templates

**Fichiers:**
- `src/Service/ExcelExportService.php`
- Controllers (3 routes)

---

### US-08: Timeline/Historique (2 points)

**En tant qu'utilisateur, je veux voir l'historique complet des actions sur un projet.**

**Critères d'acceptation:**
- ✅ Je peux voir une timeline animée
- ✅ Chaque action est enregistrée (création, modification, etc.)
- ✅ La timeline affiche date, utilisateur, action

**Tâches techniques:**
1. Créer entité ActivityLog
2. Créer ActivityLogService
3. Logger les actions importantes
4. Route `/projects/{id}/timeline`
5. Modal avec animations

**Fichiers:**
- `src/Entity/ActivityLog.php`
- `src/Service/ActivityLogService.php`
- `templates/project/dashboard_show.html.twig`

---

### US-09: Voice Comments (2 points)

**En tant qu'utilisateur, je veux dicter mes commentaires vocalement pour gagner du temps.**

**Critères d'acceptation:**
- ✅ Je peux cliquer sur un bouton "Voice"
- ✅ Je parle dans le micro et le texte s'affiche
- ✅ Je peux choisir la langue (EN, FR, AR)
- ✅ La transcription est en temps réel

**Tâches techniques:**
1. Créer voice-recorder.js
2. Intégrer Web Speech API
3. Support 3 langues
4. Boutons dans formulaires commentaires

**Fichiers:**
- `public/js/voice-recorder.js`
- `templates/comment/new_for_element.html.twig`
- `templates/comment/reply.html.twig`

---

### US-10: Akismet Anti-Spam (1 point)

**En tant qu'administrateur, je veux bloquer automatiquement les commentaires spam.**

**Critères d'acceptation:**
- ✅ Les commentaires sont vérifiés automatiquement
- ✅ Les spams sont bloqués
- ✅ L'utilisateur est notifié si spam détecté

**Tâches techniques:**
1. Créer AkismetService
2. Intégrer API Akismet
3. Vérification lors de création commentaire

**Fichiers:**
- `src/Service/AkismetService.php`
- `src/Controller/CommentController.php`

---

## Sprint Backlog - Vue Tableau

| Jour | User Stories | Tâches | Points | Status |
|------|--------------|--------|--------|--------|
| J1 | Setup | Config Symfony, BDD, Entités | 3 | ✅ |
| J2 | US-01 | CRUD Projects complet | 6 | ✅ |
| J3 | US-02 | CRUD Comments complet | 6 | ✅ |
| J4 | US-03 | CRUD Documents complet | 4 | ✅ |
| J5 | US-04 | API Gemini AI Suggestions | 3 | ✅ |
| J6 | US-05, US-10 | Sentiment + Akismet | 3 | ✅ |
| J7 | US-06 | Export PDF | 2 | ✅ |
| J8 | US-07 | Export Excel/CSV | 2 | ✅ |
| J9 | US-08 | Timeline/Historique | 2 | ✅ |
| J10 | US-09 | Voice Comments + Tests | 2 | ✅ |

---

## Résumé Sprint Backlog

**Total User Stories**: 10  
**Total Story Points**: 30  
**User Stories complétées**: 10 (100%)  
**Story Points complétés**: 30 (100%)

**Répartition:**
- CRUDS: 16 points (53%)
- APIs avancées: 6 points (20%)
- Exports: 4 points (13%)
- Nouveaux métiers: 4 points (14%)

**Vélocité du Sprint**: 30 points / 10 jours = 3 points/jour

---

## Technologies utilisées

- Symfony 6.4
- PHP 8.2
- MySQL 8.0
- Doctrine ORM
- Twig Templates
- Google Gemini AI API
- Akismet API
- Dompdf
- Web Speech API
- Bootstrap 5

---

## Definition of Done (Sprint)

✅ Toutes les user stories complétées  
✅ Code mergé dans main  
✅ Tests manuels réussis  
✅ Pas de bugs bloquants  
✅ Documentation à jour  
✅ Prêt pour démo/validation
