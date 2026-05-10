# 📋 LISTE CHRONOLOGIQUE DES MÉTIERS

## 🔵 PARTIE 1: CRUDS DE BASE (Avant les 3 nouveaux)

### 📁 PROJECTS - CRUD Complet
1. **Create** - Créer un projet (`/projects/new`)
2. **Read** - Voir liste des projets (`/projects`)
3. **Read** - Voir détails d'un projet (`/projects/{id}`)
4. **Update** - Modifier un projet (`/projects/{id}/edit`)
5. **Delete** - Supprimer un projet (bouton rouge)
6. **Join** - Rejoindre avec code (`/projects/join`)

### 💬 COMMENTS - CRUD Complet
7. **Create** - Créer un commentaire (`/comment/new/{type}/{id}`)
8. **Read** - Voir liste des commentaires (`/comments`)
9. **Read** - Voir commentaires par élément (`/comment/by/{type}/{id}`)
10. **Update** - Modifier un commentaire (`/comment/{id}/edit`)
11. **Delete** - Supprimer un commentaire (icône poubelle)
12. **Reply** - Répondre à un commentaire (`/comment/{id}/reply`)

### 📄 DOCUMENTS - CRUD Complet
13. **Create** - Upload un document (`/documents/new`)
14. **Read** - Voir liste des documents (`/documents`)
15. **Read** - Télécharger un document (bouton Download)
16. **Delete** - Supprimer un document (bouton rouge)

---

## 🟢 PARTIE 2: BUNDLES & APIS (Avant les 3 nouveaux)

### 📦 BUNDLES SYMFONY

#### 17. Dompdf Bundle (Export PDF)
- **Quoi**: Génère des PDF à partir de HTML
- **Utilisation**: Export PDF des projets et commentaires
- **Gratuit**: ✅ Oui
- **Fichiers**: `PdfGeneratorService.php`
- **Routes**: 
  - `/projects/{id}/pdf` - PDF d'un projet
  - `/comments/export/pdf` - PDF des commentaires

#### 18. Symfony Mailer (Emails)
- **Quoi**: Envoie des emails automatiques
- **Utilisation**: Notifications, confirmations
- **Gratuit**: ✅ Oui (Gmail SMTP)
- **Fichiers**: `EmailService.php`
- **Config**: `.env` (MAILER_DSN)

#### 19. Symfony Cache (Performance)
- **Quoi**: Met en cache les données pour accélérer
- **Utilisation**: Cache des suggestions IA
- **Gratuit**: ✅ Oui (intégré Symfony)
- **Config**: `config/packages/cache.yaml`

#### 20. Symfony Security (Authentification)
- **Quoi**: Gère les connexions et permissions
- **Utilisation**: Login, rôles (STUDENT, SUPERVISOR, ADMIN)
- **Gratuit**: ✅ Oui (intégré Symfony)

#### 21. Symfony Form (Formulaires)
- **Quoi**: Crée et valide les formulaires
- **Utilisation**: Tous les formulaires (projets, commentaires, documents)
- **Gratuit**: ✅ Oui (intégré Symfony)
- **Fichiers**: `ProjectType.php`, `CommentType.php`

#### 22. Doctrine ORM (Base de données)
- **Quoi**: Gère la base de données MySQL
- **Utilisation**: Toutes les entités (Project, Comment, Document)
- **Gratuit**: ✅ Oui (intégré Symfony)

### 🤖 APIS & INTELLIGENCE ARTIFICIELLE

#### 23. Google Gemini AI (Suggestions IA)
- **Quoi**: Génère des suggestions intelligentes pour les projets
- **Utilisation**: Bouton "Refresh AI Suggestions" sur les projets
- **Gratuit**: ✅ Oui (quota gratuit Google)
- **API**: `generativelanguage.googleapis.com`
- **Fichiers**: `ProjectController.php` (route `/projects/{id}/ai-suggestions`)
- **Clés**: Dans `.env` (GEMINI_API_KEY)

#### 24. Google Gemini AI (Analyse de Sentiment)
- **Quoi**: Détecte si un commentaire est positif/négatif/neutre
- **Utilisation**: Automatique sur chaque commentaire
- **Gratuit**: ✅ Oui
- **Affichage**: Badge avec emoji (😊 😠 😐)
- **Fichiers**: `CommentController.php`

#### 25. Akismet API (Anti-Spam)
- **Quoi**: Détecte et bloque les commentaires spam
- **Utilisation**: Automatique lors de la création de commentaires
- **Gratuit**: ✅ Oui (pour usage personnel)
- **Fichiers**: `AkismetService.php`
- **Config**: `.env` (AKISMET_API_KEY)

#### 26. URL Verification (Sécurité)
- **Quoi**: Vérifie que les liens dans les commentaires sont sûrs
- **Utilisation**: Automatique quand un commentaire contient une URL
- **Gratuit**: ✅ Oui (intégré)
- **Affichage**: Badge "URL verified" sur les commentaires

---

## 🟡 PARTIE 3: LES 3 NOUVEAUX MÉTIERS (Ajoutés hier)

### 27. 📊 Export Excel/CSV
- **Quoi**: Télécharge Projects, Comments, Documents en fichier CSV
- **Technologie**: PHP natif (fputcsv)
- **Gratuit**: ✅ Oui (pas d'API externe)
- **Fichiers**: `ExcelExportService.php`
- **Routes**:
  - `/projects/export` - Export projets
  - `/comments/export` - Export commentaires
  - `/documents/export` - Export documents
- **Boutons**: Verts "Export Excel" en haut des listes

### 28. 📅 Timeline/Historique
- **Quoi**: Affiche l'historique complet d'un projet avec animations
- **Technologie**: Base de données + JavaScript
- **Gratuit**: ✅ Oui (pas d'API externe)
- **Fichiers**: `ActivityLogService.php`
- **Route**: `/projects/{id}/timeline`
- **Bouton**: "View Timeline" (violet) sur la page du projet
- **Affichage**: Modal avec timeline animée

### 29. 🎤 Voice Comments (Speech-to-Text)
- **Quoi**: Parle dans le micro pour écrire un commentaire
- **Technologie**: Web Speech API (intégrée au navigateur)
- **Gratuit**: ✅ Oui (pas d'API externe)
- **Fichiers**: `public/js/voice-recorder.js`
- **Langues**: 🇺🇸 English, 🇫🇷 Français, 🇸🇦 العربية
- **Bouton**: "Voice" (violet) dans les formulaires de commentaire
- **Navigateurs**: Chrome, Edge (pas Firefox)

---

## 📊 RÉCAPITULATIF FINAL

| Catégorie | Nombre | Gratuit |
|-----------|--------|---------|
| **CRUDS de base** | 16 métiers | ✅ 100% |
| **Bundles Symfony** | 6 bundles | ✅ 100% |
| **APIs & IA** | 4 APIs | ✅ 100% |
| **3 Nouveaux métiers** | 3 métiers | ✅ 100% |
| **TOTAL** | **29 métiers** | ✅ **100%** |

---

## 🎯 ORDRE CHRONOLOGIQUE COMPLET

### Phase 1: CRUDS (Métiers 1-16)
✅ Projects CRUD (6 métiers)
✅ Comments CRUD (6 métiers)
✅ Documents CRUD (4 métiers)

### Phase 2: Bundles & APIs (Métiers 17-26)
✅ Dompdf (PDF)
✅ Mailer (Emails)
✅ Cache (Performance)
✅ Security (Auth)
✅ Forms (Formulaires)
✅ Doctrine (BDD)
✅ Gemini AI (Suggestions)
✅ Gemini AI (Sentiment)
✅ Akismet (Anti-spam)
✅ URL Verification (Sécurité)

### Phase 3: Les 3 Nouveaux (Métiers 27-29)
✅ Export Excel/CSV
✅ Timeline/Historique
✅ Voice Comments

---

## ✅ TOUS LES 29 MÉTIERS SONT:
- ✅ **100% gratuits** (pas d'API payante)
- ✅ **Fonctionnels** (testés)
- ✅ **Prêts pour la validation**
- ✅ **Sans toucher au travail des collègues**

**Total: 29 métiers complets! 🚀**
