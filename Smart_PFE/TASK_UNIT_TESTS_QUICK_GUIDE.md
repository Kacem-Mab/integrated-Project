# Tests Unitaires Task - Guide Rapide

## 📁 Fichiers Créés

```
src/Service/TaskManager.php              ← Service avec logique métier
tests/Service/TaskManagerTest.php        ← Tests unitaires (10 tests)
```

---

## 🎯 Règles Métier

1. **assignTo ne doit pas être vide**
2. **assignTo doit correspondre à un utilisateur qui possède au moins un projet**

---

## 💻 Service TaskManager

### Constructeur avec Injection de Dépendances

```php
public function __construct(
    private ProjectRepository $projectRepository
) {}
```

### Méthode Principale

```php
public function validate(Task $task): bool
{
    // Règle 1 : Vérifier assignTo
    if ($task->getAssignedTo() === null) {
        throw new InvalidArgumentException('...');
    }
    
    // Règle 2 : Vérifier que l'utilisateur a des projets
    $projects = $this->projectRepository->findByUserOwnerOrMember($user);
    if (empty($projects)) {
        throw new InvalidArgumentException('...');
    }
    
    return true;
}
```

---

## 🧪 Tests avec Mocks

### Configuration du Mock

```php
protected function setUp(): void
{
    // Créer le mock
    $this->projectRepositoryMock = $this->createMock(ProjectRepository::class);
    
    // Injecter dans le service
    $this->taskManager = new TaskManager($this->projectRepositoryMock);
}
```

### Test 1 : Tâche Valide ✅

```php
public function testValidTask(): void
{
    $user = new User();
    $task = new Task();
    $task->setAssignedTo($user);
    
    // Configurer le mock pour retourner un projet
    $this->projectRepositoryMock
        ->expects($this->once())
        ->method('findByUserOwnerOrMember')
        ->with($user)
        ->willReturn([$project]);
    
    $result = $this->taskManager->validate($task);
    
    $this->assertTrue($result);
}
```

### Test 2 : Sans Utilisateur Assigné ❌

```php
public function testTaskWithoutAssignTo(): void
{
    $task = new Task();
    // Pas d'utilisateur assigné
    
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('La tâche doit être assignée à un utilisateur.');
    
    $this->taskManager->validate($task);
}
```

### Test 3 : Utilisateur Sans Projet ❌

```php
public function testTaskWithUserWithoutProject(): void
{
    $user = new User();
    $task = new Task();
    $task->setAssignedTo($user);
    
    // Configurer le mock pour retourner un tableau vide
    $this->projectRepositoryMock
        ->expects($this->once())
        ->method('findByUserOwnerOrMember')
        ->with($user)
        ->willReturn([]); // Aucun projet
    
    $this->expectException(InvalidArgumentException::class);
    $this->expectExceptionMessage('L\'utilisateur assigné doit posséder au moins un projet.');
    
    $this->taskManager->validate($task);
}
```

---

## ▶️ Exécuter les Tests

```bash
# Tous les tests
php bin/phpunit tests/Service/TaskManagerTest.php

# Avec noms des tests
php bin/phpunit tests/Service/TaskManagerTest.php --testdox

# Test spécifique
php bin/phpunit --filter testValidTask
```

---

## ✅ Résultats

```
Task Manager (App\Tests\Service\TaskManager)
 ✔ Valid task
 ✔ Task without assign to
 ✔ Task with user without project
 ✔ Validate assignment with valid user
 ✔ Validate assignment without user
 ✔ Validate user has projects with projects
 ✔ Validate user has projects without projects
 ✔ Is valid with valid task
 ✔ Is valid with invalid task
 ✔ Task with user having multiple projects

Tests: 10, Assertions: 20 ✅
Time: 182ms
```

---

## 🔑 Concepts Clés

### Mock = Simulation

```php
// Au lieu d'appeler la vraie base de données
$projects = $repository->findByUserOwnerOrMember($user);

// On simule le comportement
$mock->method('findByUserOwnerOrMember')->willReturn([$project]);
```

### Avantages des Mocks

- ✅ Pas de base de données
- ✅ Tests rapides (182ms)
- ✅ Contrôle total
- ✅ Tests isolés

---

## 📊 Architecture

```
┌─────────────────────────────────────┐
│         TaskController              │
│  (Gère les requêtes HTTP)           │
└──────────────┬──────────────────────┘
               │ utilise
               ▼
┌─────────────────────────────────────┐
│         TaskManager                 │
│  (Logique métier)                   │
│  - validate()                       │
│  - validateAssignment()             │
└──────────────┬──────────────────────┘
               │ utilise
               ▼
┌─────────────────────────────────────┐
│      ProjectRepository              │
│  (Accès aux données)                │
│  - findByUserOwnerOrMember()        │
└─────────────────────────────────────┘
```

---

## 💡 Utilisation dans un Contrôleur

```php
class TaskController extends AbstractController
{
    public function __construct(
        private TaskManager $taskManager
    ) {}

    #[Route('/task/create', methods: ['POST'])]
    public function create(Request $request): Response
    {
        $task = new Task();
        // ... remplir la tâche
        
        try {
            $this->taskManager->validate($task);
            // Sauvegarder en base
        } catch (InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }
    }
}
```

---

## 📝 Checklist

| Exigence | Statut |
|----------|--------|
| Définir 2 règles métier | ✅ |
| Créer TaskManager | ✅ |
| Injecter ProjectRepository | ✅ |
| Méthode validate() | ✅ |
| Créer TaskManagerTest | ✅ |
| Étendre TestCase | ✅ |
| Utiliser Mock | ✅ |
| testValidTask() | ✅ |
| testTaskWithoutAssignTo() | ✅ |
| testTaskWithUserWithoutProject() | ✅ |
| expectException() | ✅ |
| assertTrue() | ✅ |
| Pas de base de données | ✅ |
| Architecture Symfony | ✅ |

**TOUT EST COMPLET** ✅

---

**Créé le :** 1 mars 2026  
**Symfony :** 6.4  
**PHPUnit :** 10.5.63
