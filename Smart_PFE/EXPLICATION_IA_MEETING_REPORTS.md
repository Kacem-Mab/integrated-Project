# 🤖 Explication : Intelligence Artificielle pour Meeting Reports

## 📋 Vue d'ensemble

L'IA est utilisée **UNIQUEMENT dans les Meeting Reports** pour générer automatiquement un rapport structuré à partir d'un texte libre.

**Important** : On n'utilise PLUS l'IA pour les résumés de meetings simples, seulement pour les rapports structurés.

---

## 🎯 Fonctionnement

### Principe
L'utilisateur écrit un texte libre décrivant le meeting, et l'IA génère automatiquement 4 sections structurées :

1. **💬 Discussion Points** - Ce qui a été discuté
2. **✅ Decisions Made** - Les décisions prises
3. **📋 Action Items** - Les actions à réaliser (avec responsables)
4. **🚀 Next Steps** - Les prochaines étapes

### Algorithme NLP (Natural Language Processing)

**100% GRATUIT** - Pas d'API externe payante (ChatGPT, Google AI, etc.)

L'algorithme fonctionne par **extraction intelligente** :

```
Texte libre → Détection de patterns → Extraction → Reformulation → 4 sections
```

---

## 📁 Fichiers impliqués

### 1. Service IA Principal
**Fichier** : `src/Service/MeetingReportAIService.php` (~700 lignes)

**Méthodes principales** :
- `generateMeetingReport()` - Point d'entrée principal
- `generateStructuredReport()` - Génère le rapport structuré
- `extractAndSummarizeDiscussions()` - Extrait les discussions
- `extractAndSummarizeDecisions()` - Extrait les décisions
- `extractAndSummarizeActions()` - Extrait les actions
- `extractAndSummarizeNextSteps()` - Extrait les prochaines étapes
- `summarizeSentence()` - Résume et reformule une phrase

**Algorithme d'extraction** :
```php
// 1. Détection par mots-clés
$discussionKeywords = ['discuté', 'discussion', 'abordé', 'parlé', 'évoqué'];
$decisionKeywords = ['décision', 'décidé', 'validé', 'approuvé', 'choisi'];
$actionKeywords = ['doit', 'devra', 'responsable', 'charge', 'réaliser'];
$nextStepKeywords = ['prochain', 'suivant', 'étape', 'planifié', 'prévu'];

// 2. Extraction ligne par ligne
foreach ($lines as $line) {
    if (stripos($line, $keyword) !== false) {
        $summary = $this->summarizeSentence($line, $type);
    }
}

// 3. Reformulation intelligente (pas de copie)
// Exemple : "Nous avons discuté du retard dans le backend"
// Devient : "Retard dans la partie backend"
```

**Reformulation intelligente** :
- Supprime les formulations narratives ("nous avons", "il a été")
- Extrait l'essence de la phrase
- Reformule de manière concise
- Détecte les responsables dans les actions
- Extrait les dates et échéances

### 2. Controller
**Fichier** : `src/Controller/MeetingReportController.php`

**Route IA** :
```php
#[Route('/generate-with-ai', name: 'meeting_report_generate_ai', methods: ['POST'])]
public function generateWithAI(
    Request $request,
    MeetingReportAIService $aiService
): JsonResponse
```

**Flux** :
1. Reçoit le texte brut en JSON
2. Appelle `$aiService->generateMeetingReport($rawText)`
3. Retourne les 4 sections en JSON
4. Le JavaScript remplit automatiquement le formulaire

### 3. Entity
**Fichier** : `src/Entity/MeetingReport.php`

**Propriétés** :
```php
private ?string $discussionPoints = null;  // Section 1
private ?string $decisions = null;         // Section 2
private ?string $actionItems = null;       // Section 3
private ?string $nextSteps = null;         // Section 4
private ?string $rawMeetingText = null;    // Texte brut (optionnel)
```

### 4. Template
**Fichier** : `templates/meeting_report/create.html.twig`

**Interface IA** :
- Zone de texte pour le texte libre
- Bouton "🤖 Generate report with AI"
- Animation de chargement
- Remplissage automatique des 4 champs du formulaire

**JavaScript** :
```javascript
async function generateReportWithAI() {
    const rawText = document.getElementById('raw-meeting-text').value;
    
    const response = await fetch('/meeting-reports/generate-with-ai', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ rawMeetingText: rawText })
    });
    
    const result = await response.json();
    
    // Remplir les 4 champs
    document.getElementById('discussion-points').value = result.data.discussionPoints;
    document.getElementById('decisions-made').value = result.data.decisionsMade;
    document.getElementById('action-items').value = result.data.actionItems;
    document.getElementById('next-steps').value = result.data.nextSteps;
}
```

### 5. Migration
**Fichier** : `migrations/Version20260222150000.php`

Ajoute la colonne `raw_meeting_text` pour stocker le texte brut.

### 6. Configuration
**Fichier** : `config/services.yaml`

```yaml
App\Service\MeetingReportAIService:
    public: true
    arguments:
        $hfApiToken: '%env(HF_API_TOKEN)%'
    tags:
        - { name: 'monolog.logger', channel: 'ai_report' }
```

---

## 🔄 Flux complet

```
1. Utilisateur écrit texte libre
   ↓
2. Clique sur "Generate with AI"
   ↓
3. JavaScript envoie POST /meeting-reports/generate-with-ai
   ↓
4. MeetingReportController::generateWithAI()
   ↓
5. MeetingReportAIService::generateMeetingReport()
   ↓
6. Algorithme NLP :
   - Détection de patterns par mots-clés
   - Extraction ligne par ligne
   - Reformulation intelligente
   - Génération des 4 sections
   ↓
7. Retour JSON avec les 4 sections
   ↓
8. JavaScript remplit automatiquement le formulaire
   ↓
9. Utilisateur peut modifier et soumettre
```

---

## 💡 Exemple concret

**Texte libre** :
```
Aujourd'hui, nous avons discuté de l'avancement du projet Smart PFE. 
Le superviseur a remarqué un retard dans la partie backend. 
Il a été décidé de modifier la structure de la base de données. 
Samira doit finaliser les fonctionnalités avant vendredi. 
Le prochain meeting est prévu lundi prochain à 10h en salle A12.
```

**Résultat généré par l'IA** :

**💬 Discussion Points**
```
- Avancement du projet Smart PFE
- Retard dans la partie backend
```

**✅ Decisions Made**
```
- Modifier la structure de la base de données
```

**📋 Action Items**
```
- Finaliser les fonctionnalités avant vendredi (Responsable: Samira)
```

**🚀 Next Steps**
```
- Meeting lundi prochain à 10h (salle A12)
```

---

## 🗑️ Nettoyage effectué

### Fichiers supprimés
- ❌ `src/Service/MeetingSummaryAIService.php` (obsolète)
- ❌ `test_improved_ai_summary.php` (fichier de test)
- ❌ Routes dans `MeetingController` :
  - `meeting_generate_ai_summary`
  - `meeting_regenerate_ai_summary`

### Configuration nettoyée
- ❌ Supprimé `MeetingSummaryAIService` de `config/services.yaml`

---

## ✅ Système final

**IA utilisée UNIQUEMENT pour** :
- ✅ Meeting Reports (génération structurée en 4 sections)

**IA NON utilisée pour** :
- ❌ Résumés simples de meetings
- ❌ Autres fonctionnalités

**Avantages** :
- 100% gratuit (pas d'API externe)
- Algorithme NLP maison
- Reformulation intelligente (pas de copie)
- Rapide et efficace
- Pas de configuration nécessaire

---

## 📝 Notes techniques

### Pourquoi pas d'API externe ?

1. **Coût** : ChatGPT, Google AI sont payants
2. **Dépendance** : Pas de dépendance externe
3. **Performance** : Algorithme local très rapide
4. **Confidentialité** : Données restent sur le serveur

### Limitations

- Fonctionne mieux avec du texte structuré
- Nécessite au moins 50 caractères
- Maximum 4 points par section
- Langue française uniquement (mots-clés en français)

### Améliorations possibles

- Ajouter support multilingue
- Améliorer la détection de dates
- Détecter automatiquement les participants
- Extraire les décisions avec vote/consensus

---

**Date de création** : 22 février 2026
**Dernière mise à jour** : 22 février 2026
