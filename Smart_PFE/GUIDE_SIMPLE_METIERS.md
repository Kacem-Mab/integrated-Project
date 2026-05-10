# 📖 Guide Simple - Comment Fonctionnent Tes Métiers

## 🎯 Principe de Base

**Chaque métier = 3 parties** :
1. 🔧 **Service** (le cerveau) - Fait le travail
2. 🎮 **Controller** (le chef) - Reçoit la demande, appelle le service
3. 🎨 **Template** (l'affichage) - Montre le résultat

---

## 1️⃣ Email Notification

### Comment ça marche ?
```
Utilisateur crée projet → Controller → EmailService → Email envoyé
```

### Les fichiers :
- **Service** : `src/Service/EmailService.php`
  - Méthode : `sendProjectCreatedEmail()`
  - Fait : Envoie l'email via Gmail

- **Controller** : `src/Controller/ProjectController.php`
  - Ligne : `$this->emailService->sendProjectCreatedEmail(...)`
  - Fait : Appelle le service après création du projet

- **Configuration** : `.env`
  - `MAILER_DSN=gmail://...`
  - Fait : Connexion Gmail

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Ils n'utilisent PAS `EmailService` (ils ont `EmailNotificationService`)
✅ Fichiers différents, pas de conflit

---

## 2️⃣ Markdown Support

### Comment ça marche ?
```
Utilisateur écrit **gras** → Twig filtre → HTML <strong>gras</strong>
```

### Les fichiers :
- **Bundle** : `twig/markdown-extra` (installé via composer)
  - Fait : Convertit Markdown en HTML

- **Template** : `templates/comment/by_element.html.twig`
  - Ligne : `{{ comment.content|markdown_to_html|raw }}`
  - Fait : Applique le filtre Markdown

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Filtre Twig = utilisé UNIQUEMENT dans TES templates
✅ Leurs templates n'ont pas ce filtre

---

## 3️⃣ Chart.js Statistiques

### Comment ça marche ?
```
Controller prépare données → Template reçoit données → Chart.js dessine graphique
```

### Les fichiers :
- **Controller** : `src/Controller/ProjectController.php`
  - Méthode : `getStatusCounts()`, `getTypeCounts()`
  - Fait : Compte les projets par statut/type

- **Template** : `templates/project/student_index.html.twig`
  - JavaScript : `new Chart(ctx, { type: 'doughnut', data: ... })`
  - Fait : Dessine le graphique

- **CDN** : `https://cdn.jsdelivr.net/npm/chart.js`
  - Fait : Bibliothèque JavaScript chargée depuis internet

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Code JavaScript UNIQUEMENT dans `student_index.html.twig`
✅ Leurs pages n'ont pas ce code

---

## 4️⃣ Akismet Anti-Spam

### Comment ça marche ?
```
Utilisateur poste commentaire → Controller → AkismetService vérifie → Bloque si spam
```

### Les fichiers :
- **Service** : `src/Service/AkismetService.php`
  - Méthode : `isSpam($content, $author, $email, $ip)`
  - Fait : Appelle API Akismet pour vérifier

- **Controller** : `src/Controller/CommentController.php`
  - Ligne : `if ($this->akismetService->isSpam(...)) { ... }`
  - Fait : Vérifie avant de sauvegarder le commentaire

- **Configuration** : `.env`
  - `AKISMET_KEY=0a2cc5d18aba`
  - Fait : Clé API pour Akismet

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Vérifie UNIQUEMENT les commentaires (ton module)
✅ Pas utilisé dans Meetings/Sprints/Offers

---

## 5️⃣ Google Translate

### Comment ça marche ?
```
Utilisateur clique FR/EN/AR → JavaScript → API MyMemory → Traduction affichée
```

### Les fichiers :
- **Template** : `templates/comment/by_element.html.twig`
  - JavaScript : `function translateComment(commentId, targetLang)`
  - Fait : Appelle API MyMemory et affiche résultat

- **API** : `https://api.mymemory.translated.net/`
  - Gratuite, pas de clé nécessaire
  - Fait : Traduit le texte

### Pourquoi ça ne touche pas le travail des collègues ?
✅ JavaScript UNIQUEMENT dans `by_element.html.twig` (commentaires)
✅ Pas de code dans leurs templates

---

## 6️⃣ Gemini AI Suggestions

### Comment ça marche ?
```
Utilisateur clique "🤖 Refresh" → Controller → GeminiService → API Gemini → 5 suggestions
```

### Les fichiers :
- **Service** : `src/Service/GeminiService.php`
  - Méthode : `getProjectSuggestions($title, $description)`
  - Fait : Appelle API Gemini avec le titre/description du projet

- **Controller** : `src/Controller/ProjectController.php`
  - Route : `/projects/{id}/ai-suggestions`
  - Fait : Reçoit la demande, appelle le service, retourne JSON

- **Template** : `templates/project/dashboard_show.html.twig`
  - JavaScript : `function loadAiSuggestions(projectId)`
  - Fait : Appelle la route AJAX et affiche les suggestions

- **Configuration** : `.env`
  - `GEMINI_API_KEY=AIzaSy...`
  - Fait : Clé API pour Google Gemini

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Route `/projects/{id}/ai-suggestions` = UNIQUEMENT pour projets
✅ GeminiService utilisé UNIQUEMENT par toi (pas par eux)

---

## 7️⃣ Sentiment Analysis

### Comment ça marche ?
```
Page charge → JavaScript → Route /comments/{id}/sentiment → Analyse → Badge affiché
```

### Les fichiers :
- **Service** : `src/Service/HuggingFaceClient.php`
  - Méthode : `analyzeSentiment($text)`
  - Fait : Analyse le texte avec des mots-clés (positif/négatif/neutre)

- **Controller** : `src/Controller/CommentController.php`
  - Route : `/comments/{id}/sentiment`
  - Fait : Appelle le service et retourne le sentiment en JSON

- **Template** : `templates/comment/by_element.html.twig`
  - JavaScript : Appelle la route pour chaque commentaire
  - Fait : Crée un badge coloré (😊/😐/😠)

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Route `/comments/{id}/sentiment` = UNIQUEMENT pour commentaires
✅ Pas d'analyse de sentiment dans Meetings/Sprints

---

## 8️⃣ Gemini Vision OCR

### Comment ça marche ?
```
Utilisateur clique "🔍" → Controller → GeminiService → API Gemini Vision → Texte extrait
```

### Les fichiers :
- **Service** : `src/Service/GeminiService.php`
  - Méthode : `extractTextFromDocument($filePath)`
  - Fait : Envoie l'image/PDF à Gemini Vision, reçoit le texte

- **Controller** : `src/Controller/DocumentController.php`
  - Route : `/documents/{id}/ocr`
  - Fait : Récupère le fichier, appelle le service, retourne le texte

- **Template** : `templates/document/index.html.twig`
  - JavaScript : `function runOcr(documentId)`
  - Fait : Appelle la route et affiche le texte dans une popup

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Route `/documents/{id}/ocr` = UNIQUEMENT pour documents
✅ Pas d'OCR dans leur travail

---

## 9️⃣ Gemini Document Analysis

### Comment ça marche ?
```
Utilisateur clique "✨" → Controller → GeminiService → API Gemini → Résumé + Pertinence
```

### Les fichiers :
- **Service** : `src/Service/GeminiService.php`
  - Méthode : `analyzeDocumentContent($filePath, $projectTitle, $projectDescription)`
  - Fait : Analyse le document et vérifie s'il est pertinent pour le projet

- **Controller** : `src/Controller/DocumentController.php`
  - Route : `/documents/{id}/analyze`
  - Fait : Récupère le fichier + infos projet, appelle le service

- **Template** : `templates/document/index.html.twig`
  - JavaScript : `function runAnalysis(documentId)`
  - Fait : Appelle la route et affiche l'analyse

### Pourquoi ça ne touche pas le travail des collègues ?
✅ Route `/documents/{id}/analyze` = UNIQUEMENT pour documents
✅ Analyse liée aux projets (ton module)

---

## 🔑 Règle d'Or : Séparation des Modules

### TON TRAVAIL (Projects/Comments/Documents)
```
Routes : /projects/*, /comments/*, /documents/*
Services : EmailService, GeminiService, AkismetService
Templates : templates/project/*, templates/comment/*, templates/document/*
```

### LEUR TRAVAIL (Meetings/Sprints/Offers)
```
Routes : /meetings/*, /sprints/*, /offers/*
Services : EmailNotificationService, HuggingFaceService, SprintService
Templates : templates/meeting/*, templates/supervisor/sprints/*, templates/student/offers/*
```

### Pourquoi pas de conflit ?
✅ **Routes différentes** → Pas de collision
✅ **Services différents** → Pas de confusion
✅ **Templates différents** → Pas de mélange

---

## 📝 Résumé Ultra-Simple

**Chaque métier = Fichiers isolés**

1. Email → `EmailService` + route `/projects/new`
2. Markdown → Filtre Twig dans templates commentaires
3. Chart.js → JavaScript dans `student_index.html.twig`
4. Akismet → `AkismetService` + vérification dans `CommentController`
5. Translate → JavaScript dans `by_element.html.twig`
6. AI Suggestions → `GeminiService` + route `/projects/{id}/ai-suggestions`
7. Sentiment → `HuggingFaceClient` + route `/comments/{id}/sentiment`
8. OCR → `GeminiService` + route `/documents/{id}/ocr`
9. Analysis → `GeminiService` + route `/documents/{id}/analyze`

**Aucun fichier partagé avec les collègues = Aucun conflit possible** ✅
