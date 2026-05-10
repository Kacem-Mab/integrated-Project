# 🤖 Génération Automatique de Meeting Reports avec IA

## Description
Fonctionnalité d'intelligence artificielle pour générer automatiquement des meeting reports structurés à partir d'un texte libre.

## Fonctionnalités Implémentées

### 1. Service IA - MeetingReportAIService
- Analyse intelligente du texte brut du meeting
- Extraction automatique des informations clés
- Génération de 4 sections structurées:
  - 💬 Discussion Points
  - ✅ Decisions Made
  - 📋 Action Items (avec détection des responsables)
  - 🚀 Next Steps

### 2. Interface Utilisateur
- Design moderne avec gradient rouge/jaune (#a12c2f → #f5a425)
- Zone de texte pour saisir le contenu du meeting
- Bouton "Generate report with AI"
- Pré-remplissage automatique des 4 champs du formulaire

### 3. Algorithme Intelligent
- Détection des mots-clés par catégorie
- Reformulation des phrases (pas de copie du texte source)
- Phrases courtes et professionnelles (max 80 caractères)
- Maximum 4 points par section
- Détection automatique des responsables dans les actions

### 4. Base de Données
- Ajout de la colonne `raw_meeting_text` dans `meeting_reports`
- Migration: `Version20260222150000.php`

## Fichiers Créés/Modifiés

### Services
- `src/Service/MeetingReportAIService.php` - Service principal IA
- `src/Service/MeetingSummaryAIService.php` - Service résumé meetings

### Controllers
- `src/Controller/MeetingReportController.php` - Route API `/meeting-reports/generate-with-ai`

### Templates
- `templates/meeting_report/create.html.twig` - Interface IA ajoutée

### Entities
- `src/Entity/MeetingReport.php` - Champ `rawMeetingText` ajouté

### Migrations
- `migrations/Version20260222150000.php` - Ajout colonne `raw_meeting_text`

## Améliorations Supplémentaires

### Distance Calculator
- Correction des profils OSRM (car/foot)
- Système de retry automatique (3 tentatives)
- Calcul manuel des durées avec vitesses réalistes
- Affichage uniquement de la durée (km supprimé)

### Traductions
- Interface IA traduite en anglais
- Messages d'erreur en anglais

## Technologies Utilisées
- Symfony 6.4
- HuggingFace API (avec fallback intelligent)
- OSRM (OpenStreetMap Routing Machine)
- JavaScript ES6+
- MySQL

## Configuration Requise
```env
HF_API_TOKEN=your_huggingface_token
```

## Utilisation

1. Aller dans Meetings → Sélectionner un meeting
2. Cliquer sur "Create Report"
3. Cliquer sur l'onglet "🤖 Automatic Generation with AI"
4. Saisir le texte du meeting
5. Cliquer sur "Generate report with AI"
6. Les 4 sections sont automatiquement remplies
7. Modifier si nécessaire et sauvegarder

## Exemple de Résultat

**Texte source:**
```
Aujourd'hui, nous avons discuté de l'avancement du projet Smart PFE. 
Le superviseur a remarqué un retard dans la partie backend. 
Il a été décidé de modifier la structure de la base de données.
Samira doit finaliser les fonctionnalités avant vendredi.
Le prochain meeting est prévu lundi prochain à 10h.
```

**Résultat IA:**
- Discussion Points: Avancement du projet Smart PFE, Retard dans la partie backend
- Decisions Made: Modifier la structure de la base de données
- Action Items: Finaliser la gestion des meetings (Responsable: Samira)
- Next Steps: Meeting lundi prochain à 10h

## Auteur
Développé par l'équipe Smart PFE - Branche gestion_meetings

## Date
Février 2026
