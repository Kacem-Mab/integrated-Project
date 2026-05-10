# Intégration PHPStan - Analyse Statique du Code

## 📋 Vue d'ensemble

PHPStan est un outil d'analyse statique qui détecte les erreurs dans le code PHP sans l'exécuter.

---

## 🚀 Installation

### Étape 1 : Installation via Composer

```bash
composer require --dev phpstan/phpstan
```

**Résultat :**
- PHPStan 2.1.40 installé
- Ajouté dans `composer.json` (require-dev)

### Étape 2 : Vérification de l'installation

```bash
vendor/bin/phpstan --version
```

**Output :**
```
PHPStan - PHP Static Analysis Tool 2.1.40
```

---

## ⚙️ Configuration

### Fichier phpstan.neon (Niveau 5)

```yaml
parameters:
    level: 5
    paths:
        - src
    excludePaths:
        - src/Kernel.php
```

**Explication des paramètres :**

- `level: 5` - Niveau d'analyse (0 = basique, 9 = maximum)
- `paths` - Dossiers à analyser
- `excludePaths` - Fichiers à exclure (Kernel généré par Symfony)

---

## 📊 Niveaux d'Analyse PHPStan

| Niveau | Description | Détections |
|--------|-------------|------------|
| 0 | Basique | Classes/fonctions inexistantes |
| 1 | | Variables inconnues |
| 2 | | Méthodes/propriétés inconnues |
| 3 | | Types de retour |
| 4 | | Vérifications basiques de types |
| 5 | **Recommandé** | Vérifications avancées |
| 6 | | Paramètres manquants |
| 7 | | Unions de types nullables |
| 8 | Strict | Vérifications très strictes |
| 9 | Maximum | Toutes les vérifications |

---

## 🔍 Première Analyse (Niveau 5)

### Commande

```bash
vendor/bin/phpstan analyse --memory-limit=512M
```

### Résultats Principaux

**Erreurs détectées :**

#### 1. Méthodes non définies sur interfaces

```
Line 41: Call to an undefined method 
Symfony\Component\Console\Helper\HelperInterface::ask()
```

**Cause :** Type trop générique (`HelperInterface` au lieu de `QuestionHelper`)

#### 2. Méthodes personnalisées de Repository

```
Line 209: Call to an undefined method 
Doctrine\ORM\EntityRepository<App\Entity\User>::countByMonth()
```

**Cause :** PHPStan ne connaît pas les méthodes custom des repositories

#### 3. Méthodes sur UserInterface

```
Line 34: Call to an undefined method 
Symfony\Component\Security\Core\User\UserInterface::getRoleEnum()
```

**Cause :** `UserInterface` ne définit pas ces méthodes custom

#### 4. Propriétés non utilisées

```
Line 31: Property $offerRepository is never read, only written
```

**Cause :** Propriété injectée mais jamais utilisée

---

## 🔧 Types d'Erreurs Détectées

### 1. Appels de méthodes inexistantes

**Problème :**
```php
$helper = $this->getHelper('question'); // HelperInterface
$answer = $helper->ask($input, $output, $question); // ❌ ask() non défini
```

**Solution :**
```php
/** @var QuestionHelper $helper */
$helper = $this->getHelper('question');
$answer = $helper->ask($input, $output, $question); // ✅
```

### 2. Types de retour manquants

**Problème :**
```php
public function getData() // ❌ Pas de type de retour
{
    return $this->data;
}
```

**Solution :**
```php
public function getData(): array // ✅
{
    return $this->data;
}
```

### 3. Paramètres non typés

**Problème :**
```php
public function process($data) // ❌ Paramètre non typé
{
    // ...
}
```

**Solution :**
```php
public function process(array $data): void // ✅
{
    // ...
}
```

### 4. Accès à des valeurs nullables

**Problème :**
```php
$user = $this->getUser(); // UserInterface|null
$name = $user->getName(); // ❌ Peut être null
```

**Solution :**
```php
$user = $this->getUser();
if ($user === null) {
    throw new \LogicException('User must be logged in');
}
$name = $user->getName(); // ✅
```

### 5. Propriétés non initialisées

**Problème :**
```php
class MyService
{
    private EntityManagerInterface $em; // ❌ Non initialisée
}
```

**Solution :**
```php
class MyService
{
    public function __construct(
        private EntityManagerInterface $em // ✅ Initialisée
    ) {}
}
```

---

## 📝 Exemples de Corrections

### Correction 1 : Type Hint sur Helper

**Avant :**
```php
// src/Command/AddEstablishmentCommand.php
protected function execute(InputInterface $input, OutputInterface $output)
{
    $helper = $this->getHelper('question');
    $name = $helper->ask($input, $output, new Question('Name: '));
}
```

**Après :**
```php
protected function execute(InputInterface $input, OutputInterface $output): int
{
    /** @var QuestionHelper $helper */
    $helper = $this->getHelper('question');
    $name = $helper->ask($input, $output, new Question('Name: '));
    
    return Command::SUCCESS;
}
```

**Explications :**
- Ajout du PHPDoc `@var` pour préciser le type
- Ajout du type de retour `: int`
- Retour explicite de `Command::SUCCESS`

### Correction 2 : Type Hint sur User

**Avant :**
```php
// src/Controller/CalendarController.php
public function index()
{
    $user = $this->getUser();
    $role = $user->getRoleEnum();
}
```

**Après :**
```php
public function index(): Response
{
    $user = $this->getUser();
    
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }
    
    $role = $user->getRoleEnum();
    
    return $this->render('calendar/index.html.twig', [
        'role' => $role
    ]);
}
```

**Explications :**
- Vérification que `$user` est bien une instance de `User`
- Ajout du type de retour `: Response`
- PHPStan comprend maintenant que `$user` a la méthode `getRoleEnum()`

### Correction 3 : Suppression de propriété inutilisée

**Avant :**
```php
class CandidatureController extends AbstractController
{
    private ProjectOfferRepository $offerRepository;
    
    public function __construct(
        ProjectOfferRepository $offerRepository
    ) {
        $this->offerRepository = $offerRepository; // Jamais utilisé
    }
}
```

**Après :**
```php
class CandidatureController extends AbstractController
{
    // Propriété supprimée car non utilisée
    
    public function __construct()
    {
        // Constructeur vide ou supprimé
    }
}
```

**Explications :**
- Suppression de la propriété non utilisée
- Amélioration de la performance (moins d'injections)

---

## 🎯 Analyse Spécifique

### Analyser uniquement les Controllers

```bash
vendor/bin/phpstan analyse src/Controller --memory-limit=512M
```

### Analyser uniquement les Services

```bash
vendor/bin/phpstan analyse src/Service --memory-limit=512M
```

### Analyser avec niveau 8

```bash
vendor/bin/phpstan analyse --level 8 --memory-limit=512M
```

---

## 🔧 Configuration Avancée

### phpstan.neon (Niveau 8 avec ignoreErrors)

```yaml
parameters:
    level: 8
    paths:
        - src
    excludePaths:
        - src/Kernel.php
    
    # Ignorer certaines erreurs spécifiques
    ignoreErrors:
        # Méthodes custom des repositories
        - '#Call to an undefined method .*Repository::.*\(\)#'
        
        # Méthodes custom sur UserInterface
        - '#Call to an undefined method .*UserInterface::get.*\(\)#'
        
        # Propriétés Doctrine non initialisées (normales)
        - '#Property .* is never written, only read#'
```

**Explications :**
- `ignoreErrors` : Liste d'expressions régulières pour ignorer certaines erreurs
- Utile pour les faux positifs ou erreurs non critiques
- À utiliser avec parcimonie

---

## 📊 Statistiques d'Analyse

### Niveau 5

```
Files analysed: 143
Errors found: ~50
Time: ~60 seconds
Memory: 512MB
```

### Types d'erreurs les plus fréquentes

1. **Méthodes inexistantes** (40%) - Interfaces trop génériques
2. **Types manquants** (25%) - Paramètres/retours non typés
3. **Propriétés non utilisées** (15%) - Code mort
4. **Accès nullable** (10%) - Vérifications manquantes
5. **Autres** (10%) - Divers

---

## 🚀 Commandes Utiles

### Analyse complète

```bash
vendor/bin/phpstan analyse --memory-limit=512M
```

### Analyse avec niveau spécifique

```bash
vendor/bin/phpstan analyse --level 8 --memory-limit=512M
```

### Analyse d'un fichier spécifique

```bash
vendor/bin/phpstan analyse src/Controller/DashboardController.php
```

### Générer un rapport

```bash
vendor/bin/phpstan analyse --error-format=table > phpstan-report.txt
```

### Analyse avec cache désactivé

```bash
vendor/bin/phpstan analyse --no-progress --memory-limit=512M
```

---

## 🎓 Bonnes Pratiques

### 1. Commencer avec un niveau bas

```yaml
parameters:
    level: 5  # Commencer ici
```

Puis augmenter progressivement : 5 → 6 → 7 → 8

### 2. Corriger les erreurs par catégorie

1. D'abord : Méthodes inexistantes
2. Ensuite : Types manquants
3. Puis : Propriétés non utilisées
4. Enfin : Vérifications nullables

### 3. Utiliser des PHPDoc quand nécessaire

```php
/** @var User $user */
$user = $this->getUser();
```

### 4. Ne pas ignorer trop d'erreurs

```yaml
ignoreErrors:
    # Seulement pour les faux positifs réels
    - '#specific error pattern#'
```

### 5. Intégrer dans CI/CD

```yaml
# .github/workflows/phpstan.yml
- name: PHPStan
  run: vendor/bin/phpstan analyse --memory-limit=512M
```

---

## 🔍 Erreurs Courantes et Solutions

### Erreur : "Class not found"

**Cause :** Autoload non à jour

**Solution :**
```bash
composer dump-autoload
```

### Erreur : "Out of memory"

**Cause :** Analyse trop gourmande

**Solution :**
```bash
vendor/bin/phpstan analyse --memory-limit=1G
```

### Erreur : "Method not found" sur Repository

**Cause :** PHPStan ne connaît pas les méthodes custom

**Solution :**
```yaml
# phpstan.neon
parameters:
    ignoreErrors:
        - '#Call to an undefined method .*Repository::.*\(\)#'
```

---

## 📈 Progression Recommandée

### Phase 1 : Niveau 5 (Actuel)

- ✅ Installation
- ✅ Configuration de base
- ✅ Première analyse
- 🔄 Correction des erreurs critiques

### Phase 2 : Niveau 6

- Corriger tous les types de retour manquants
- Corriger tous les paramètres non typés

### Phase 3 : Niveau 7

- Gérer tous les cas nullables
- Ajouter des vérifications

### Phase 4 : Niveau 8

- Strictement typer tout le code
- Éliminer toutes les ambiguïtés

---

## 🎯 Résumé

### Ce qui a été fait

✅ Installation de PHPStan 2.1.40  
✅ Création du fichier phpstan.neon  
✅ Première analyse (niveau 5)  
✅ Identification des erreurs principales  
✅ Documentation complète  

### Prochaines étapes

1. Corriger les erreurs de type hint
2. Ajouter les types de retour manquants
3. Gérer les cas nullables
4. Augmenter progressivement le niveau
5. Intégrer dans le workflow CI/CD

---

**Créé le :** 1 mars 2026  
**PHPStan Version :** 2.1.40  
**Symfony Version :** 6.4  
**Niveau actuel :** 5
