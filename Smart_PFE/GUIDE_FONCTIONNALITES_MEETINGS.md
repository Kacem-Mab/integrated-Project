# 📅 Guide des Fonctionnalités Meetings - Smart PFE

## Table des Matières
1. [Résumé Intelligent IA pour Meetings](#1-résumé-intelligent-ia-pour-meetings)
2. [Génération Automatique de Meeting Reports avec IA](#2-génération-automatique-de-meeting-reports-avec-ia)
3. [Calculateur de Distance et Durée de Trajet](#3-calculateur-de-distance-et-durée-de-trajet)
4. [Emails de Notifications pour Meetings](#4-emails-de-notifications-pour-meetings)

---

## 1. Résumé Intelligent IA pour Meetings

### 1.1: Objectif
Permettre aux utilisateurs de saisir du texte libre pendant un meeting et générer automatiquement un résumé structuré avec l'IA.

### 1.2: Modifications de la Base de Données

**Migration:** `migrations/Version20260222120000.php`

Ajout de 3 colonnes dans la table `meetings`:
```sql
ALTER TABLE meetings 
ADD COLUMN raw_content LONGTEXT DEFAULT NULL,
ADD COLUMN ai_summary LONGTEXT DEFAULT NULL,
ADD COLUMN ai_summary_generated_at DATETIME DEFAULT NULL;
```

**Entity:** `src/Entity/Meeting.php`
```php
#[ORM\Column(type: Types::TEXT, nullable: true)]
private ?string $rawContent = null;

#[ORM\Column(type: Types::TEXT, nullable: true)]
private ?string $aiSummary = null;

#[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
private ?\DateTimeInterface $aiSummaryGeneratedAt = null;
```

### 1.3: Service IA - MeetingSummaryAIService

**Fichier:** `src/Service/MeetingSummaryAIService.php`

**Algorithme d'extraction intelligent:**
- Analyse du texte brut sans utiliser d'API externe
- Extraction par mots-clés et patterns
- Format de sortie structuré en 5 sections

**Sections du résumé:**
1. 📋 **Sujet principal** - Thème général du meeting
2. ✅ **Décisions prises** - Décisions importantes
3. 🎯 **Actions à réaliser** - Tâches et responsables
4. 📅 **Prochain meeting** - Date et lieu du prochain rendez-vous
5. 💡 **Conclusion** - Résumé final

**Configuration dans `config/services.yaml`:**
```yaml
App\Service\MeetingSummaryAIService:
    public: true
    arguments:
        $hfApiToken: '%env(HF_API_TOKEN)%'
    tags:
        - { name: 'monolog.logger', channel: 'ai_summary' }
```

### 1.4: Routes API dans MeetingController

**3 routes créées:**

```php
// 1. Sauvegarder le contenu brut
#[Route('/meetings/{id}/save-content', name: 'meeting_save_content', methods: ['POST'])]
public function saveContent(Meeting $meeting, Request $request): JsonResponse

// 2. Générer le résumé IA
#[Route('/meetings/{id}/generate-ai-summary', name: 'meeting_generate_ai_summary', methods: ['POST'])]
public function generateAiSummary(Meeting $meeting): JsonResponse

// 3. Régénérer le résumé IA
#[Route('/meetings/{id}/regenerate-ai-summary', name: 'meeting_regenerate_ai_summary', methods: ['POST'])]
public function regenerateAiSummary(Meeting $meeting): JsonResponse
```

### 1.5: Interface Utilisateur

**Template:** `templates/meeting/show.html.twig`

**Design:** Thème rouge/jaune (#a12c2f → #f5a425)

**Fonctionnalités:**
- Zone de texte pour saisir le contenu brut du meeting
- Bouton "Generate AI Summary" pour créer le résumé
- Bouton "Regenerate Summary" pour recréer le résumé
- Affichage du résumé structuré en 5 sections
- Sauvegarde automatique du contenu toutes les 30 secondes
- Pas de notifications JavaScript (supprimées)

---

## 2. Génération Automatique de Meeting Reports avec IA

### 2.1: Objectif
Permettre de générer automatiquement les 4 sections d'un meeting report à partir d'un texte libre.

### 2.2: Modifications de la Base de Données

**Migration:** `migrations/Version20260222150000.php`

Ajout d'une colonne dans la table `meeting_reports`:
```sql
ALTER TABLE meeting_reports 
ADD COLUMN raw_meeting_text LONGTEXT DEFAULT NULL;
```

**Entity:** `src/Entity/MeetingReport.php`
```php
#[ORM\Column(type: Types::TEXT, nullable: true)]
private ?string $rawMeetingText = null;
```

### 2.3: Service IA - MeetingReportAIService

**Fichier:** `src/Service/MeetingReportAIService.php`

**Algorithme d'extraction NLP:**
- Analyse du texte brut sans API externe
- Extraction intelligente par patterns et mots-clés
- 4 fonctions spécialisées pour chaque section

**Sections du meeting report:**
1. 📋 **Discussion Points** - Points discutés (max 4)
2. ✅ **Decisions Made** - Décisions prises (max 4)
3. 🎯 **Action Items** - Actions avec responsables (max 4)
4. 📅 **Next Steps** - Prochaines étapes (max 4)

**Règles de formatage:**
- Phrases COURTES et COMPLÈTES
- Pas de phrases tronquées ou incomplètes
- Pas de formulations narratives ("nous avons discuté", "il a été décidé")
- Verbes d'action pour les décisions
- Responsables mentionnés pour les actions
- Maximum 4 points par section
- Phrases reformulées (pas de copie du texte source)

**Configuration dans `config/services.yaml`:**
```yaml
App\Service\MeetingReportAIService:
    public: true
    arguments:
        $hfApiToken: '%env(HF_API_TOKEN)%'
    tags:
        - { name: 'monolog.logger', channel: 'ai_report' }
```

### 2.4: Route API dans MeetingReportController

```php
#[Route('/meeting-reports/generate-with-ai', name: 'meeting_report_generate_with_ai', methods: ['POST'])]
public function generateWithAi(Request $request): JsonResponse
```

### 2.5: Interface Utilisateur

**Template:** `templates/meeting_report/create.html.twig`

**Design:** Thème rouge/jaune (#a12c2f → #f5a425)

**Fonctionnalités:**
- Zone de texte pour saisir le texte libre du meeting
- Bouton "Generate with AI" pour créer le report automatiquement
- Remplissage automatique des 4 sections du formulaire
- Interface en anglais
- Pas de notifications JavaScript

**Exemple de texte source:**
```
We discussed the backend delay. It was decided to use PostgreSQL. 
Samira will finalize meetings management. Next meeting Monday at 10am in room B.
```

**Résultat généré:**
- Discussion Points: "Backend delay issue"
- Decisions Made: "Use PostgreSQL instead of MySQL"
- Action Items: "Finalize meetings management (Responsible: Samira)"
- Next Steps: "Meeting Monday at 10am (room B)"

---

## 3. Calculateur de Distance et Durée de Trajet

### 3.1: Objectif
Afficher la durée de trajet entre l'utilisateur et le lieu du meeting (à pied et en voiture).

### 3.2: Problème Initial
- Walking et driving affichaient la même durée (10 min)
- OSRM utilisait le même profil pour les deux modes

### 3.3: Solution Implémentée

**Fichier:** `public/js/meeting-distance-calculator-v2.js`

**Améliorations:**
1. Utilisation des bons profils OSRM:
   - `car` pour driving
   - `foot` pour walking

2. Recalcul manuel avec vitesses réalistes:
   - Marche: 5 km/h
   - Voiture: 35 km/h (en ville)

3. Système de retry automatique:
   - 3 tentatives avec backoff exponentiel
   - Gestion des erreurs réseau

4. Amélioration de la géolocalisation:
   - Timeout: 15 secondes
   - Cache: 5 minutes
   - Gestion des erreurs de permission

5. Affichage:
   - Suppression de la distance (km)
   - Affichage uniquement de la durée
   - Format: "X min" ou "X h Y min"

### 3.4: Intégration dans le Template

**Template:** `templates/meeting/show.html.twig`

```html
<script src="{{ asset('js/meeting-distance-calculator-v2.js') }}"></script>
```

**Affichage:**
```
🚶 Walking: 25 min
🚗 Driving: 8 min
```

---

## 4. Emails de Notifications pour Meetings

### 4.1: Configuration Gmail

**Étape 1:** Activer la validation en 2 étapes
- https://myaccount.google.com/security

**Étape 2:** Générer un mot de passe d'application
- https://myaccount.google.com/apppasswords
- Nom: "Smart PFE Symfony"
- Format: 16 caractères (sans espaces dans le .env)

**Étape 3:** Configuration dans `.env`
```env
MAILER_DSN=gmail+smtp://cursorc456@gmail.com:rccbogauxhtfyhwp@default
```

### 4.2: Service MeetingNotificationService

**Fichier:** `src/Service/MeetingNotificationService.php`

**Méthodes:**
- `sendMeetingInvitation()` - Invitation à un meeting
- `sendMeetingUpdate()` - Mise à jour d'un meeting
- `sendMeetingCancellation()` - Annulation d'un meeting

### 4.3: Templates d'Emails

**Template de base:** `templates/emails/base.html.twig`
- Design rouge/jaune (#a12c2f → #f5a425)
- Header avec logo Smart PFE
- Footer avec copyright

**Template invitation:** `templates/emails/meeting_invitation.html.twig`
- Détails du meeting (date, heure, durée, lieu)
- Lien vers le meeting online (si disponible)
- Bouton "Join Online Meeting"
- Bouton "View Meeting Details"

**Template update:** `templates/emails/meeting_update.html.twig`
- Alerte de mise à jour
- Nouveaux détails du meeting
- Bouton "View Updated Meeting"

**Template cancellation:** `templates/emails/meeting_cancellation.html.twig`
- Alerte d'annulation
- Détails du meeting annulé
- Raison de l'annulation (si fournie)

### 4.4: Intégration dans MeetingController

```php
// Lors de la création d'un meeting
$this->meetingNotificationService->sendMeetingInvitation($meeting, $participant);

// Lors de la mise à jour d'un meeting
$this->meetingNotificationService->sendMeetingUpdate($meeting, $participant);

// Lors de l'annulation d'un meeting
$this->meetingNotificationService->sendMeetingCancellation($meeting, $participant, $reason);
```

---

## 5. Résumé des Fichiers Créés/Modifiés

### Base de Données
- ✅ `migrations/Version20260222120000.php` - Colonnes IA pour meetings
- ✅ `migrations/Version20260222150000.php` - Colonne raw_meeting_text pour reports

### Entities
- ✅ `src/Entity/Meeting.php` - Ajout rawContent, aiSummary, aiSummaryGeneratedAt
- ✅ `src/Entity/MeetingReport.php` - Ajout rawMeetingText

### Services
- ✅ `src/Service/MeetingSummaryAIService.php` - Service IA pour résumés meetings
- ✅ `src/Service/MeetingReportAIService.php` - Service IA pour génération reports
- ✅ `src/Service/MeetingNotificationService.php` - Service emails meetings

### Controllers
- ✅ `src/Controller/MeetingController.php` - Routes API pour résumés IA
- ✅ `src/Controller/MeetingReportController.php` - Route API pour génération IA

### Templates
- ✅ `templates/meeting/show.html.twig` - Interface résumé IA
- ✅ `templates/meeting_report/create.html.twig` - Interface génération IA
- ✅ `templates/emails/base.html.twig` - Template de base emails
- ✅ `templates/emails/meeting_invitation.html.twig` - Email invitation
- ✅ `templates/emails/meeting_update.html.twig` - Email mise à jour
- ✅ `templates/emails/meeting_cancellation.html.twig` - Email annulation

### JavaScript
- ✅ `public/js/meeting-distance-calculator-v2.js` - Calculateur de distance corrigé

### Configuration
- ✅ `config/services.yaml` - Configuration des services IA
- ✅ `config/packages/mailer.yaml` - Configuration mailer
- ✅ `.env` - Variables d'environnement (MAILER_DSN, HF_API_TOKEN)

---

## 6. Variables d'Environnement Requises

```env
# HuggingFace API Token (pour les services IA)
HF_API_TOKEN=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

# Gmail Configuration (pour les emails)
MAILER_DSN=gmail+smtp://cursorc456@gmail.com:rccbogauxhtfyhwp@default

# Google Maps API (pour le calculateur de distance)
GOOGLE_MAPS_API_KEY=AIzaSyBijvFwfFVbZxIiXQQVbsHw7ISSfpri6ts
```

---

## 7. Commandes Utiles

```bash
# Appliquer les migrations
php bin/console doctrine:migrations:migrate

# Vider le cache
php bin/console cache:clear

# Tester l'envoi d'email
php bin/console mailer:test cursorc456@gmail.com

# Démarrer le serveur
php -S localhost:8000 -t public
```

---

## 8. Fonctionnalités Clés

### ✅ Résumé Intelligent IA
- Saisie de texte libre pendant le meeting
- Génération automatique d'un résumé structuré en 5 sections
- Sauvegarde automatique toutes les 30 secondes
- Possibilité de régénérer le résumé

### ✅ Génération Automatique de Reports
- Saisie de texte libre du meeting
- Génération automatique des 4 sections du report
- Phrases courtes, complètes et professionnelles
- Maximum 4 points par section

### ✅ Calculateur de Distance
- Calcul automatique de la durée de trajet
- Deux modes: à pied et en voiture
- Géolocalisation automatique de l'utilisateur
- Affichage uniquement de la durée (pas de distance)

### ✅ Emails de Notifications
- Invitation automatique lors de la création d'un meeting
- Notification de mise à jour
- Notification d'annulation
- Design professionnel rouge/jaune
- Lien vers le meeting online (si disponible)

---

**Auteur:** Smart PFE Team  
**Date:** Février 2026  
**Branche:** gestion_meetings
