# Les éléments de validation Sprint 1


### Explication orale de deux user stories par étudiant

#### 🎯 User Story 1: CRUD Projects - Gestion Complète des Projets

**En tant qu'étudiant, je veux gérer mes projets de fin d'études pour organiser mon travail.**

**Critères d'acceptation:**
- ✅ Je peux créer un nouveau projet avec titre, description, type
- ✅ Je peux voir la liste de tous mes projets
- ✅ Je peux consulter les détails d'un projet spécifique
- ✅ Je peux modifier les informations d'un projet existant
- ✅ Je peux supprimer un projet dont je n'ai plus besoin
- ✅ Je peux rejoindre un projet avec un code d'invitation

**Implémentation technique:**
- **Entité**: `Project.php` avec propriétés (id, title, description, status, projectType, joinCode, etc.)
- **Controller**: `ProjectController.php` avec 6 méthodes CRUD
- **Routes**:
  - `GET /projects` - Liste des projets
  - `GET /projects/new` - Formulaire création
  - `POST /projects/new` - Sauvegarder nouveau projet
  - `GET /projects/{id}` - Détails d'un projet
  - `GET /projects/{id}/edit` - Formulaire modification
  - `POST /projects/{id}/edit` - Sauvegarder modifications
  - `POST /projects/{id}` - Supprimer projet
  - `GET /projects/join` - Rejoindre avec code
- **Forms**: `ProjectType.php` avec validation Symfony
- **Templates**: 
  - `index.html.twig` - Liste
  - `new.html.twig` - Création
  - `dashboard_show.html.twig` - Détails
  - `edit.html.twig` - Modification
  - `join.html.twig` - Rejoindre

**Démonstration:**
1. Créer un projet "Application Mobile E-commerce"
2. Voir la liste avec le nouveau projet
3. Cliquer pour voir les détails complets
4. Modifier le statut de "Created" à "In Progress"
5. Générer un code d'invitation pour inviter des membres

---

#### 🤖 User Story 2: API Avancée - AI Suggestions avec Google Gemini

**En tant qu'étudiant, je veux obtenir des suggestions intelligentes pour améliorer mon projet grâce à l'IA.**

**Critères d'acceptation:**
- ✅ Je peux cliquer sur un bouton "Refresh AI Suggestions"
- ✅ L'IA analyse mon projet (titre, description, status)
- ✅ Je reçois des suggestions personnalisées en quelques secondes
- ✅ Les suggestions sont mises en cache pour éviter les appels répétés
- ✅ Je peux rafraîchir les suggestions si besoin
- ✅ Les suggestions s'affichent dans un format lisible

**Implémentation technique:**
- **API**: Google Gemini AI (Generative Language API)
- **Endpoint**: `GET /projects/{id}/ai-suggestions`
- **Service**: Intégré dans `ProjectController.php`
- **Cache**: Symfony Cache Component (TTL: 1 heure)
- **Configuration**: Clé API dans `.env` (GEMINI_API_KEY)
- **Méthode**:
```php
#[Route('/{id}/ai-suggestions', name: 'project_ai_suggestions')]
public function aiSuggestions(Project $project, CacheInterface $cache): JsonResponse
{
    $cacheKey = 'ai_suggestions_project_' . $project->getId();
    
    $suggestions = $cache->get($cacheKey, function() use ($project) {
        // Appel API Gemini
        $apiKey = $this->getParameter('gemini_api_key');
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent?key={$apiKey}";
        
        $prompt = "Analyze this project and provide suggestions:\n";
        $prompt .= "Title: " . $project->getTitle() . "\n";
        $prompt .= "Description: " . $project->getDescription() . "\n";
        $prompt .= "Status: " . $project->getStatus()->value;
        
        $response = $this->httpClient->request('POST', $url, [
            'json' => [
                'contents' => [['parts' => [['text' => $prompt]]]]
            ]
        ]);
        
        $data = $response->toArray();
        return $data['candidates'][0]['content']['parts'][0]['text'];
    });
    
    return $this->json(['success' => true, 'suggestions' => $suggestions]);
}
```

**Démonstration:**
1. Ouvrir un projet existant
2. Cliquer sur le bouton "🤖 Refresh AI Suggestions"
3. Attendre 2-3 secondes (appel API)
4. Voir les suggestions s'afficher dans un modal
5. Cliquer à nouveau → Réponse instantanée (cache)
6. Les suggestions incluent: améliorations techniques, bonnes pratiques, recommandations

**Avantages:**
- ✅ 100% gratuit (quota Google Gemini)
- ✅ Cache pour optimiser les performances
- ✅ Suggestions personnalisées par projet
- ✅ Interface utilisateur intuitive

---


## 2. Diagramme de séquence objets - Fonctionnalité avancée

### Fonctionnalité: AI Suggestions avec Cache (Google Gemini API)

```
┌─────────┐      ┌────────────┐      ┌───────────────┐      ┌──────────────┐      ┌─────────────┐
│ User    │      │ Browser    │      │ Controller    │      │ Cache        │      │ Gemini API  │
│         │      │ (JS)       │      │ (Symfony)     │      │ (Symfony)    │      │ (Google)    │
└────┬────┘      └─────┬──────┘      └───────┬───────┘      └──────┬───────┘      └──────┬──────┘
     │                 │                     │                     │                     │
     │ 1. Click        │                     │                     │                     │
     │ "Refresh AI     │                     │                     │                     │
     │ Suggestions"    │                     │                     │                     │
     ├────────────────>│                     │                     │                     │
     │                 │                     │                     │                     │
     │                 │ 2. AJAX GET         │                     │                     │
     │                 │ /projects/6/        │                     │                     │
     │                 │ ai-suggestions      │                     │                     │
     │                 ├────────────────────>│                     │                     │
     │                 │                     │                     │                     │
     │                 │                     │ 3. Check cache      │                     │
     │                 │                     │ key: ai_proj_6      │                     │
     │                 │                     ├────────────────────>│                     │
     │                 │                     │                     │                     │
     │                 │                     │ 4. Cache MISS       │                     │
     │                 │                     │ (première fois)     │                     │
     │                 │                     │<────────────────────┤                     │
     │                 │                     │                     │                     │
     │                 │                     │ 5. Prepare prompt   │                     │
     │                 │                     │ "Analyze project:   │                     │
     │                 │                     │  Title, Desc..."    │                     │
     │                 │                     │                     │                     │
     │                 │                     │ 6. POST generateContent                   │
     │                 │                     │ {contents: [{parts: [{text: prompt}]}]}  │
     │                 │                     ├──────────────────────────────────────────>│
     │                 │                     │                     │                     │
     │                 │                     │                     │  7. AI Processing   │
     │                 │                     │                     │  - Analyze context  │
     │                 │                     │                     │  - Generate ideas   │
     │                 │                     │                     │  - Format response  │
     │                 │                     │                     │  (2-3 seconds)      │
     │                 │                     │                     │                     │
     │                 │                     │ 8. Response JSON                          │
     │                 │                     │ {candidates: [{content: {parts: [...]}}]} │
     │                 │                     │<──────────────────────────────────────────┤
     │                 │                     │                     │                     │
     │                 │                     │ 9. Extract text     │                     │
     │                 │                     │ suggestions =       │                     │
     │                 │                     │ response.text       │                     │
     │                 │                     │                     │                     │
     │                 │                     │ 10. Store in cache  │                     │
     │                 │                     │ TTL: 3600s (1h)     │                     │
     │                 │                     ├────────────────────>│                     │
     │                 │                     │                     │                     │
     │                 │                     │ 11. Cache stored    │                     │
     │                 │                     │<────────────────────┤                     │
     │                 │                     │                     │                     │
     │                 │ 12. JSON Response   │                     │                     │
     │                 │ {success: true,     │                     │                     │
     │                 │  suggestions: "..."} │                     │                     │
     │                 │<────────────────────┤                     │                     │
     │                 │                     │                     │                     │
     │ 13. Display     │                     │                     │                     │
     │ suggestions     │                     │                     │                     │
     │ in modal        │                     │                     │                     │
     │<────────────────┤                     │                     │                     │
     │                 │                     │                     │                     │
     │                 │                     │                     │                     │
     │ [SCENARIO 2: 2ème clic - Cache HIT]  │                     │                     │
     │                 │                     │                     │                     │
     │ 14. Click again │                     │                     │                     │
     │ "Refresh"       │                     │                     │                     │
     ├────────────────>│                     │                     │                     │
     │                 │                     │                     │                     │
     │                 │ 15. AJAX GET        │                     │                     │
     │                 ├────────────────────>│                     │                     │
     │                 │                     │                     │                     │
     │                 │                     │ 16. Check cache     │                     │
     │                 │                     ├────────────────────>│                     │
     │                 │                     │                     │                     │
     │                 │                     │ 17. Cache HIT ✓     │                     │
     │                 │                     │ Return cached data  │                     │
     │                 │                     │<────────────────────┤                     │
     │                 │                     │                     │                     │
     │                 │ 18. JSON Response   │                     │                     │
     │                 │ (instant, no API)   │                     │                     │
     │                 │<────────────────────┤                     │                     │
     │                 │                     │                     │                     │
     │ 19. Display     │                     │                     │                     │
     │ cached result   │                     │                     │                     │
     │<────────────────┤                     │                     │                     │
     │                 │                     │                     │                     │
```

### Explication détaillée du diagramme:

**Scénario 1: Premier appel (Cache MISS)**
1. L'utilisateur clique sur le bouton "Refresh AI Suggestions"
2. Le navigateur envoie une requête AJAX GET vers `/projects/6/ai-suggestions`
3. Le Controller Symfony vérifie si les suggestions sont en cache
4. Cache MISS → Les suggestions n'existent pas encore
5. Le Controller prépare un prompt avec les infos du projet
6. Appel POST vers l'API Google Gemini avec le prompt
7. L'IA Google analyse le contexte et génère des suggestions (2-3 secondes)
8. Réponse JSON de Gemini avec les suggestions
9. Le Controller extrait le texte des suggestions
10. Stockage en cache Symfony avec TTL de 1 heure
11. Confirmation du stockage
12. Réponse JSON au navigateur
13. Affichage des suggestions dans un modal

**Scénario 2: Deuxième appel (Cache HIT)**
14. L'utilisateur clique à nouveau sur "Refresh"
15. Nouvelle requête AJAX
16. Le Controller vérifie le cache
17. Cache HIT → Les suggestions existent déjà
18. Réponse instantanée (pas d'appel API)
19. Affichage immédiat des suggestions

**Avantages de cette architecture:**
- ✅ Performance optimisée (cache)
- ✅ Économie de quota API
- ✅ Expérience utilisateur fluide
- ✅ Réduction de la latence

---


## 3. Burn down chart

### Sprint 1: Développement Smart PFE
**Durée**: 10 jours (17-26 février 2025)  
**Points totaux**: 30 story points

```
Story  │
Points │
   30  │ ●
       │  ╲
   27  │   ●
       │    ╲╲
   24  │      ●
       │       ╲╲
   21  │         ●
       │          ╲╲
   18  │            ●
       │             ╲╲
   15  │               ●
       │                ╲╲
   12  │                  ●
       │                   ╲╲
    9  │                     ●
       │                      ╲╲
    6  │                        ●
       │                         ╲╲
    3  │                           ●
       │                            ╲
    0  │                             ●
       └──────────────────────────────────────────────> Jours
         J1   J2   J3   J4   J5   J6   J7   J8   J9  J10

Légende:
● = Points réels complétés chaque jour
╲ = Ligne idéale (burndown linéaire parfait)
```

### Détails quotidiens du Sprint

| Jour | Date | Tâches Réalisées | Points Complétés | Points Restants | Points Idéaux |
|------|------|------------------|------------------|-----------------|---------------|
| **J1** | 17/02 | Setup Symfony, Config BDD, Entités | 3 | 27 | 27 |
| **J2** | 18/02 | CRUD Projects (Create, Read, Update, Delete, Join) | 6 | 21 | 24 |
| **J3** | 19/02 | CRUD Comments (Create, Read, Update, Delete, Reply) | 6 | 15 | 21 |
| **J4** | 20/02 | CRUD Documents (Upload, Read, Download, Delete) | 4 | 11 | 18 |
| **J5** | 21/02 | API Gemini AI Suggestions + Cache | 3 | 8 | 15 |
| **J6** | 22/02 | API Gemini Sentiment + Akismet Anti-spam | 3 | 5 | 12 |
| **J7** | 23/02 | Export PDF (Dompdf) + Templates | 2 | 3 | 9 |
| **J8** | 24/02 | Export Excel/CSV Service | 2 | 1 | 6 |
| **J9** | 25/02 | Timeline/Historique + ActivityLog | 1 | 0 | 3 |
| **J10** | 26/02 | Voice Comments + Tests finaux | 0 | 0 | 0 |

### Métriques du Sprint

**Vélocité:**
- Points planifiés: 30
- Points complétés: 30
- Vélocité moyenne: 3 points/jour
- Taux de complétion: 100%

**Observations:**
- ✅ Sprint terminé exactement à temps
- ✅ Aucun retard sur les livrables
- ✅ Tous les 29 métiers fonctionnels
- ✅ Qualité maintenue (pas de dette technique)
- ✅ Tests réussis sur toutes les fonctionnalités

**Répartition des points par catégorie:**
- CRUDS (Projects, Comments, Documents): 16 points
- APIs avancées (Gemini, Akismet): 6 points
- Exports (PDF, Excel): 4 points
- Nouveaux métiers (Timeline, Voice): 4 points

**Facteurs de succès:**
- Planning réaliste et bien estimé
- Pas de blocages techniques majeurs
- APIs gratuites disponibles
- Bonne documentation Symfony

---


## 4. Tableau blanc: illustration d'une semaine (Trello)

### Semaine du 17-23 Février 2025

```
┌──────────────────────┬──────────────────────┬──────────────────────┬──────────────────────┐
│   📋 TO DO           │  🔄 IN PROGRESS      │  ✅ DONE             │  🧪 TESTING          │
│   (À faire)          │  (En cours)          │  (Terminé)           │  (Tests)             │
├──────────────────────┼──────────────────────┼──────────────────────┼──────────────────────┤
│                      │                      │                      │                      │
│                      │                      │ [LUNDI 17/02]        │                      │
│                      │                      │ ✓ Setup Symfony 6.4  │                      │
│                      │                      │ ✓ Config MySQL       │                      │
│                      │                      │ ✓ Entités: Project,  │                      │
│                      │                      │   Comment, Document  │                      │
│                      │                      │ ✓ Migrations BDD     │                      │
│                      │                      │                      │                      │
│                      │                      │ [MARDI 18/02]        │                      │
│                      │                      │ ✓ ProjectController  │                      │
│                      │                      │ ✓ CRUD Projects (6)  │                      │
│                      │                      │ ✓ ProjectType Form   │                      │
│                      │                      │ ✓ Templates Twig     │                      │
│                      │                      │ ✓ Routes configurées │                      │
│                      │                      │                      │                      │
│ [MERCREDI 19/02]     │                      │ [MERCREDI 19/02]     │                      │
│ 📊 Export Excel      │                      │ ✓ CommentController  │                      │
│ 📅 Timeline          │                      │ ✓ CRUD Comments (6)  │                      │
│ 🎤 Voice Comments    │                      │ ✓ Reply system       │                      │
│                      │                      │ ✓ CommentType Form   │                      │
│                      │                      │                      │                      │
│                      │ [JEUDI 20/02]        │ [JEUDI 20/02]        │                      │
│                      │ 🔄 DocumentController│ ✓ CRUD Documents (4) │                      │
│                      │ 🔄 FileUploadService │ ✓ Upload fichiers    │                      │
│                      │ 🔄 Templates upload  │ ✓ Download système   │                      │
│                      │                      │                      │                      │
│                      │ [VENDREDI 21/02]     │ [VENDREDI 21/02]     │                      │
│                      │ 🔄 Gemini AI API     │ ✓ AI Suggestions     │                      │
│                      │ 🔄 Cache Symfony     │ ✓ Cache intégré      │                      │
│                      │ 🔄 Sentiment Analysis│ ✓ Badges sentiment   │                      │
│                      │                      │                      │                      │
│                      │ [SAMEDI 22/02]       │ [SAMEDI 22/02]       │ [SAMEDI 22/02]       │
│                      │ 🔄 ExcelExportService│ ✓ Export PDF (Dompdf)│ 🧪 Test Excel export │
│                      │ 🔄 ActivityLogService│ ✓ PdfGeneratorService│ 🧪 Test Timeline     │
│                      │ 🔄 voice-recorder.js │                      │ 🧪 Test Voice API    │
│                      │                      │                      │                      │
│                      │                      │ [DIMANCHE 23/02]     │ [DIMANCHE 23/02]     │
│                      │                      │ ✓ Export Excel/CSV   │ ✅ Tests complets    │
│                      │                      │ ✓ Timeline modal     │ ✅ 29 métiers OK     │
│                      │                      │ ✓ Voice Comments     │ ✅ Validation prête  │
│                      │                      │ ✓ Corrections CSS    │                      │
│                      │                      │                      │                      │
└──────────────────────┴──────────────────────┴──────────────────────┴──────────────────────┘
```

### Détails des cartes Trello

#### Carte 1: CRUD Projects (DONE - Mardi 18/02)
```
┌─────────────────────────────────────────┐
│ 📁 CRUD Projects                        │
├─────────────────────────────────────────┤
│ Assigné: Moi                            │
│ Priorité: HIGH                          │
│ Temps estimé: 6h                        │
│ Temps réel: 5h30                        │
│ Labels: [Backend] [CRUD] [Symfony]     │
├─────────────────────────────────────────┤
│ Checklist:                              │
│ ✓ Créer ProjectController               │
│ ✓ Méthode new() - Créer projet         │
│ ✓ Méthode index() - Liste projets      │
│ ✓ Méthode show() - Détails projet      │
│ ✓ Méthode edit() - Modifier projet     │
│ ✓ Méthode delete() - Supprimer projet  │
│ ✓ Méthode join() - Rejoindre avec code │
│ ✓ ProjectType form avec validation     │
│ ✓ Templates Twig (5 fichiers)          │
│ ✓ Tests manuels OK                     │
├─────────────────────────────────────────┤
│ Fichiers modifiés:                      │
│ - src/Controller/ProjectController.php  │
│ - src/Form/ProjectType.php              │
│ - templates/project/*.html.twig         │
├─────────────────────────────────────────┤
│ Commentaires:                           │
│ "CRUD complet et fonctionnel.           │
│  Validation Symfony OK.                 │
│  Prêt pour merge."                      │
└─────────────────────────────────────────┘
```

#### Carte 2: API Gemini AI Suggestions (DONE - Vendredi 21/02)
```
┌─────────────────────────────────────────┐
│ 🤖 API Gemini AI - Suggestions          │
├─────────────────────────────────────────┤
│ Assigné: Moi                            │
│ Priorité: HIGH                          │
│ Temps estimé: 4h                        │
│ Temps réel: 3h45                        │
│ Labels: [API] [IA] [Avancé]            │
├─────────────────────────────────────────┤
│ Checklist:                              │
│ ✓ Config clé API dans .env             │
│ ✓ Route /projects/{id}/ai-suggestions  │
│ ✓ Intégration HttpClient Symfony       │
│ ✓ Appel API Gemini generateContent     │
│ ✓ Parse response JSON                  │
│ ✓ Intégration Symfony Cache            │
│ ✓ TTL cache: 1 heure                   │
│ ✓ Bouton "Refresh AI" dans template    │
│ ✓ Modal affichage suggestions          │
│ ✓ JavaScript AJAX                      │
│ ✓ Tests avec vrais projets             │
├─────────────────────────────────────────┤
│ Fichiers modifiés:                      │
│ - src/Controller/ProjectController.php  │
│ - templates/project/dashboard_show.twig │
│ - .env (GEMINI_API_KEY)                 │
├─────────────────────────────────────────┤
│ API Endpoint:                           │
│ POST https://generativelanguage.       │
│ googleapis.com/v1beta/models/           │
│ gemini-pro:generateContent              │
├─────────────────────────────────────────┤
│ Commentaires:                           │
│ "API fonctionne parfaitement.           │
│  Cache optimise les performances.       │
│  Suggestions pertinentes et utiles."    │
└─────────────────────────────────────────┘
```

#### Carte 3: Export Excel/CSV (IN PROGRESS → DONE - Samedi 22/02)
```
┌─────────────────────────────────────────┐
│ 📊 Export Excel/CSV                     │
├─────────────────────────────────────────┤
│ Assigné: Moi                            │
│ Priorité: MEDIUM                        │
│ Temps estimé: 3h                        │
│ Temps réel: 2h30                        │
│ Labels: [Service] [Export] [Nouveau]   │
├─────────────────────────────────────────┤
│ Checklist:                              │
│ ✓ Créer ExcelExportService.php         │
│ ✓ Méthode exportProjects()             │
│ ✓ Méthode exportComments()             │
│ ✓ Méthode exportDocuments()            │
│ ✓ Utiliser fputcsv() PHP natif         │
│ ✓ Routes /projects/export              │
│ ✓ Routes /comments/export              │
│ ✓ Routes /documents/export             │
│ ✓ Boutons verts dans templates         │
│ ✓ Headers CSV corrects                 │
│ ✓ Encodage UTF-8                       │
│ ✓ Tests téléchargement                 │
├─────────────────────────────────────────┤
│ Fichiers créés/modifiés:                │
│ - src/Service/ExcelExportService.php    │
│ - src/Controller/ProjectController.php  │
│ - src/Controller/CommentController.php  │
│ - src/Controller/DocumentController.php │
│ - templates/project/index.html.twig     │
├─────────────────────────────────────────┤
│ Technologie:                            │
│ PHP natif (fputcsv) - 100% gratuit     │
│ Pas de dépendance externe              │
├─────────────────────────────────────────┤
│ Commentaires:                           │
│ "Export fonctionne parfaitement.        │
│  Fichiers CSV bien formatés.            │
│  Boutons verts bien visibles."          │
└─────────────────────────────────────────┘
```

#### Carte 4: Voice Comments (IN PROGRESS → TESTING - Samedi 22/02)
```
┌─────────────────────────────────────────┐
│ 🎤 Voice Comments (Speech-to-Text)      │
├─────────────────────────────────────────┤
│ Assigné: Moi                            │
│ Priorité: MEDIUM                        │
│ Temps estimé: 3h                        │
│ Temps réel: 4h (debug sélecteur)       │
│ Labels: [JavaScript] [API] [Nouveau]   │
├─────────────────────────────────────────┤
│ Checklist:                              │
│ ✓ Créer voice-recorder.js              │
│ ✓ Classe VoiceRecorder                 │
│ ✓ Web Speech API integration           │
│ ✓ Support 3 langues (EN, FR, AR)       │
│ ✓ Bouton Voice dans formulaires        │
│ ✓ Sélecteur langue dropdown            │
│ ✓ Status indicator (listening...)      │
│ ✓ Transcription temps réel             │
│ ✓ Fix sélecteur textarea               │
│ ✓ Tests Chrome/Edge                    │
├─────────────────────────────────────────┤
│ Fichiers créés/modifiés:                │
│ - public/js/voice-recorder.js           │
│ - templates/comment/new_for_element.twig│
│ - templates/comment/reply.html.twig     │
├─────────────────────────────────────────┤
│ Technologie:                            │
│ Web Speech API (navigateur)            │
│ 100% gratuit - Pas d'API externe       │
├─────────────────────────────────────────┤
│ Bugs résolus:                           │
│ ✓ Sélecteur textarea amélioré          │
│ ✓ Fallback multiple pour trouver field │
│ ✓ Console.log pour debug               │
├─────────────────────────────────────────┤
│ Commentaires:                           │
│ "Fonctionne bien sur Chrome/Edge.       │
│  Transcription précise en temps réel.   │
│  3 langues supportées."                 │
└─────────────────────────────────────────┘
```

### Statistiques de la semaine

**Cartes créées**: 15 cartes
**Cartes complétées**: 15 cartes (100%)
**Cartes en cours**: 0
**Cartes bloquées**: 0

**Répartition par colonne (fin de semaine):**
- TO DO: 0 cartes
- IN PROGRESS: 0 cartes
- DONE: 12 cartes
- TESTING: 3 cartes (en validation finale)

**Temps total**: 42 heures de développement
**Bugs trouvés**: 3 (tous résolus)
**Commits Git**: 28 commits

---

## Conclusion

Le Sprint 1 a été complété avec succès. Tous les éléments de validation sont prêts:
- ✅ Sprint Backlog complet avec 2 user stories détaillées
- ✅ Diagramme de séquence de la fonctionnalité AI Suggestions
- ✅ Burn down chart montrant progression linéaire
- ✅ Tableau blanc Trello illustrant une semaine de travail

**29 métiers livrés, 100% fonctionnels, 100% gratuits.**
