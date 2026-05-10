|

---

### 2. **Sprints Superviseur** (`/supervisor/sprints`)

**Fichier :** `templates/supervisor/sprints/index.html.twig`

#### Opérations AJAX :

| Action | URL | Méthode | Description |
|--------|-----|---------|-------------|
| **Créer Sprint** | `/supervisor/sprints/project/{id}/create` | POST | Création avec AI |
| **Modifier Sprint** | `/supervisor/sprints/{id}/edit` | POST | Modification |
| **Voir Sprint** | `/supervisor/sprints/{id}` | GET | Détails |
| **Supprimer Sprint** | `/supervisor/sprints/{id}/delete` | POST | Suppression |
| **Assigner Sprint** | `/supervisor/sprints/{id}/assign` | POST | Assignation étudiant |
| **Analyser Description** | `/supervisor/sprints/analyze-description` | POST | AI recommendations |

---

## 💻 Exemples de Code AJAX

### Exemple 1 : Créer un Sprint (Modal)

**Template :** `templates/student/sprints/index.html.twig` (ligne ~924)

```javascript
// Fonction appelée lors de la soumission du formulaire
function submitSprintForm(event) {
    event.preventDefault(); // Empêche le rechargement de page
    
    const form = event.target;
    const formData = new FormData(form);
    const sprintId = document.getElementById('edit_sprint_id')?.value;
    
    // Déterminer l'URL selon création ou modification
    const url = sprintId 
        ? `/student/sprint/${sprintId}/edit` 
        : '/student/sprint/create';
    
    // Appel AJAX avec fetch
    fetch(url, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest' // Indique que c'est AJAX
        }
    })
    .then(response => response.json()) // Convertir la réponse en JSON
    .then(data => {
        if (data.success) {
            // Succès : Fermer le modal et recharger la liste
            showSuccessMessage(data.message);
            closeModal('sprintModal');
            location.reload(); // Recharge la page pour afficher le nouveau sprint
        } else {
            // Erreur : Afficher le message d'erreur
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('An error occurred. Please try again.');
    });
}
```

**Côté Serveur :** `src/Controller/StudentSprintController.php` (ligne ~90)

```php
public function create(Request $request, ...): Response
{
    // ...
    
    // Détecter si c'est une requête AJAX
    if ($request->isXmlHttpRequest() && $request->isMethod('POST')) {
        $data = $request->request->all('sprint');
        
        // Validation côté serveur
        $errors = $this->validateSprintData($data);
        
        if (!empty($errors)) {
            // Retourner JSON en cas d'erreur
            return new JsonResponse([
                'success' => false, 
                'message' => implode(', ', $errors),
                'errors' => $errors
            ], 400);
        }
        
        // ...
    }
    
    if ($form->isSubmitted() && $form->isValid()) {
        try {
            $sprintService->createSprint($sprint, $project, $user);
            
            // Retourner JSON en cas de succès
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Sprint created successfully!',
                    'sprint' => [
                        'id' => $sprint->getId(),
                        'name' => $sprint->getName(),
                        // ...
                    ]
                ]);
            }
        } catch (\RuntimeException $e) {
            // Retourner JSON en cas d'erreur
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse([
                    'success' => false, 
                    'message' => $e->getMessage()
                ], 400);
            }
        }
    }
}
```

---

### Exemple 2 : Voir Détails d'un Sprint (Modal)

**JavaScript :** (ligne ~603)

```javascript
function viewSprintDetails(sprintId) {
    // Ouvrir le modal
    openModal('viewSprintModal');
    
    // Afficher un loader
    document.getElementById('sprint-details-content').innerHTML = 
        '<div class="loading">Loading...</div>';
    
    // Appel AJAX pour récupérer les détails
    fetch(`/student/sprint/${sprintId}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Construire le HTML avec les données reçues
            const html = `
                <h3>${data.sprint.name}</h3>
                <p><strong>Goal:</strong> ${data.sprint.goal}</p>
                <p><strong>Status:</strong> ${data.sprint.status}</p>
                <p><strong>Dates:</strong> ${data.sprint.startDate} - ${data.sprint.endDate}</p>
                <!-- ... -->
            `;
            
            // Afficher dans le modal
            document.getElementById('sprint-details-content').innerHTML = html;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('Failed to load sprint details');
    });
}
```

**Côté Serveur :** `src/Controller/StudentSprintController.php` (ligne ~200)

```php
public function show(Sprint $sprint, Request $request): Response
{
    // ...
    
    // Si c'est une requête AJAX, retourner JSON
    if ($request->isXmlHttpRequest()) {
        return new JsonResponse([
            'success' => true,
            'sprint' => [
                'id' => $sprint->getId(),
                'name' => $sprint->getName(),
                'goal' => $sprint->getGoal(),
                'startDate' => $sprint->getStartDate()->format('d/m/Y'),
                'endDate' => $sprint->getEndDate()->format('d/m/Y'),
                'status' => $sprint->getStatus()->value,
                // ...
            ],
            'statistics' => $statistics,
            'tasks' => $tasks,
        ]);
    }
    
    // Sinon, retourner une vue Twig normale
    return $this->render('student/sprints/show.html.twig', [
        'sprint' => $sprint,
        // ...
    ]);
}
```

---

### Exemple 3 : Supprimer un Sprint

**JavaScript :** (ligne ~987)

```javascript
function deleteSprint(sprintId, sprintName) {
    // Confirmation
    if (!confirm(`Are you sure you want to delete "${sprintName}"?`)) {
        return;
    }
    
    // Récupérer le token CSRF
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    
    const formData = new FormData();
    formData.append('_token', csrfToken);
    
    // Appel AJAX
    fetch(`/student/sprint/${sprintId}/delete`, {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccessMessage(data.message);
            
            // Supprimer l'élément du DOM sans recharger la page
            const sprintCard = document.querySelector(`[data-sprint-id="${sprintId}"]`);
            if (sprintCard) {
                sprintCard.remove();
            }
        } else {
            showErrorMessage(data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showErrorMessage('Failed to delete sprint');
    });
}
```

---

### Exemple 4 : AI Recommendations (Superviseur)

**JavaScript :** `templates/supervisor/sprints/create.html.twig`

```javascript
// Debounced AI analysis (attend 500ms après que l'utilisateur arrête de taper)
let analysisTimeout;
const goalInput = document.getElementById('sprint_goal');

goalInput.addEventListener('input', function() {
    const description = this.value;
    
    clearTimeout(analysisTimeout);
    
    // Attendre 500ms avant d'analyser
    analysisTimeout = setTimeout(() => {
        if (description.length >= 3) {
            analyzeSprintDescription(description);
        }
    }, 500);
});

function analyzeSprintDescription(description) {
    // Afficher un loader
    document.getElementById('ai-loading').style.display = 'block';
    
    // Appel AJAX vers l'API AI
    fetch('/supervisor/sprints/analyze-description', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            description: description,
            projectId: document.getElementById('projectId').value
        })
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('ai-loading').style.display = 'none';
        
        if (data.success && data.recommendations.length > 0) {
            // Afficher les recommandations AI
            displayRecommendations(data.recommendations);
        } else {
            document.getElementById('ai-recommendations').innerHTML = 
                '<p>No specific student match. This will be a team sprint.</p>';
        }
    })
    .catch(error => {
        console.error('AI analysis error:', error);
        document.getElementById('ai-loading').style.display = 'none';
    });
}
```

---

## 🔍 Comment Détecter AJAX dans le Code ?

### Côté JavaScript (Frontend)

Cherchez ces patterns :

```javascript
// 1. Appels fetch()
fetch('/url', { ... })

// 2. Header AJAX
headers: {
    'X-Requested-With': 'XMLHttpRequest'
}

// 3. Traitement JSON
.then(response => response.json())

// 4. Pas de rechargement de page
event.preventDefault()
```

### Côté PHP (Backend)

Cherchez ces patterns :

```php
// 1. Détection de requête AJAX
if ($request->isXmlHttpRequest()) {
    // Code AJAX
}

// 2. Retour JSON
return new JsonResponse([...]);

// 3. Gestion différente selon le type de requête
if ($request->isXmlHttpRequest()) {
    return new JsonResponse([...]);
} else {
    return $this->render('template.html.twig', [...]);
}
```

---

## 🎯 Avantages d'AJAX dans votre Application

### 1. **Expérience Utilisateur Moderne**
- ✅ Pas de rechargement de page
- ✅ Modals fluides
- ✅ Feedback instantané

### 2. **Performance**
- ✅ Charge uniquement les données nécessaires
- ✅ Réduit la bande passante
- ✅ Plus rapide que le rechargement complet

### 3. **Interactivité**
- ✅ AI recommendations en temps réel
- ✅ Validation instantanée
- ✅ Mise à jour dynamique du DOM

---

## 📊 Flux AJAX Complet

```
┌─────────────────────────────────────────────────────────┐
│  1. UTILISATEUR                                          │
│     Clique sur "Create Sprint" dans le modal            │
└──────────────────┬──────────────────────────────────────┘
                   │
                   ▼
┌─────────────────────────────────────────────────────────┐
│  2. JAVASCRIPT (Frontend)                                │
│     - event.preventDefault() (pas de rechargement)      │
│     - Collecte les données du formulaire                │
│     - fetch('/student/sprint/create', {...})            │
│     - Header: 'X-Requested-With': 'XMLHttpRequest'      │
└──────────────────┬──────────────────────────────────────┘
                   │ HTTP POST
                   ▼
┌─────────────────────────────────────────────────────────┐
│  3. SYMFONY CONTROLLER (Backend)                         │
│     - Détecte: $request->isXmlHttpRequest()            │
│     - Valide les données                                │
│     - Appelle SprintService                             │
│     - Crée le sprint en base de données                 │
│     - return new JsonResponse([...])                    │
└──────────────────┬──────────────────────────────────────┘
                   │ JSON Response
                   ▼
┌─────────────────────────────────────────────────────────┐
│  4. JAVASCRIPT (Frontend)                                │
│     - .then(response => response.json())                │
│     - Vérifie data.success                              │
│     - Affiche message de succès/erreur                  │
│     - Ferme le modal                                    │
│     - Met à jour la liste (ou recharge)                 │
└─────────────────────────────────────────────────────────┘
```

---

## 🔧 Déboguer AJAX

### Dans le Navigateur (Chrome DevTools)

1. **Ouvrir DevTools** : F12
2. **Onglet Network** : Voir toutes les requêtes
3. **Filter XHR** : Voir uniquement les requêtes AJAX
4. **Cliquer sur une requête** : Voir les détails
   - Headers : Vérifier `X-Requested-With`
   - Payload : Voir les données envoyées
   - Response : Voir la réponse JSON

### Dans le Code

```javascript
// Ajouter des console.log
fetch('/url', {...})
    .then(response => {
        console.log('Response:', response);
        return response.json();
    })
    .then(data => {
        console.log('Data:', data);
        // ...
    })
    .catch(error => {
        console.error('Error:', error);
    });
```

---

## 📝 Résumé

### Où AJAX est utilisé ?

1. ✅ **Modals de Sprints** - Création, modification, suppression
2. ✅ **Modals de Tâches** - Création, modification
3. ✅ **Détails Sprint** - Affichage sans rechargement
4. ✅ **Actions Sprint** - Start, Close, Delete
5. ✅ **AI Recommendations** - Analyse en temps réel
6. ✅ **Assignation** - Assigner/désassigner étudiants

### Fichiers Principaux

- `templates/student/sprints/index.html.twig` - AJAX étudiant
- `templates/supervisor/sprints/index.html.twig` - AJAX superviseur
- `src/Controller/StudentSprintController.php` - Backend étudiant
- `src/Controller/SupervisorSprintController.php` - Backend superviseur

### Technologie

- **Frontend** : Fetch API (JavaScript moderne)
- **Backend** : Symfony JsonResponse
- **Format** : JSON
- **Détection** : `X-Requested-With: XMLHttpRequest`

---

**Créé le :** 1 mars 2026  
**Documentation :** AJAX Usage in Smart PFE
