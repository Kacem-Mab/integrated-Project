# 🎓 ATELIER PHPSTAN - SYMFONY 6.4
## Guide Complet pour Étudiants

---

## 📋 TABLE DES MATIÈRES

1. [Installation de PHPStan](#1-installation-de-phpstan)
2. [Première analyse du projet](#2-première-analyse-du-projet)
3. [Création du fichier de configuration](#3-création-du-fichier-de-configuration)
4. [Analyse avec configuration](#4-analyse-avec-configuration)
5. [Augmentation du niveau d'analyse](#5-augmentation-du-niveau-danalyse)
6. [Correction des erreurs courantes](#6-correction-des-erreurs-courantes)
7. [Analyse ciblée](#7-analyse-ciblée)
8. [Ignorer certaines erreurs](#8-ignorer-certaines-erreurs)

---

## 1️⃣ INSTALLATION DE PHPSTAN

### Qu'est-ce que PHPStan?

PHPStan est un **outil d'analyse statique** pour PHP. Il analyse votre code **sans l'exécuter** et détecte:
- Les erreurs de typage
- Les variables non définies
- Les méthodes inexistantes
- Les incohérences de types de retour

### Commande d'installation

```bash
composer require --dev phpstan/phpstan
```

**Explication**:
- `--dev` : PHPStan est un outil de développement uniquement
- Il sera ajouté dans `require-dev` de `composer.json`

### Vérification de l'installation

```bash
composer show phpstan/phpstan
```

✅ **Résultat attendu**: Affiche la version installée (ex: 2.1.40)

---

## 2️⃣ PREMIÈRE ANALYSE DU PROJET

### Commande de base

```bash
vendor/bin/phpstan analyse src --level 0
```

**Explication**:
- `vendor/bin/phpstan` : Exécutable PHPStan
- `analyse` : Commande d'analyse
- `src` : Dossier à analyser
- `--level 0` : Niveau le plus basique (0 à 9)

### Types d'erreurs détectées

#### 1. **Variables non définies** (`variable.undefined`)
```php
// ❌ INCORRECT
public function show()
{
    echo $meetingLink; // Variable jamais définie
}

// ✅ CORRECT
public function show()
{
    $meetingLink = 'https://meet.google.com/abc';
    echo $meetingLink;
}
```

#### 2. **Constantes inexistantes** (`classConstant.notFound`)
```php
// ❌ INCORRECT
$type = ProjectType::WEB_APPLICATION; // Constante n'existe pas

// ✅ CORRECT
$type = ProjectType::WEB; // Constante existe
```

#### 3. **Méthodes inexistantes** (`method.notFound`)
```php
// ❌ INCORRECT
$user->getFullname(); // Méthode n'existe pas

// ✅ CORRECT
$user->getName(); // Méthode existe
```

---

## 3️⃣ CRÉATION DU FICHIER DE CONFIGURATION

### Créer `phpstan.neon` à la racine du projet

```yaml
parameters:
    # Niveau d'analyse (0 = basique, 9 = maximum)
    level: 6
    
    # Dossiers à analyser
    paths:
        - src/
    
    # Ignorer certains fichiers
    excludePaths:
        - src/Kernel.php
```

### Explication des paramètres

| Paramètre | Description | Exemple |
|-----------|-------------|---------|
| `level` | Niveau de strictesse (0-9) | `6` = équilibré |
| `paths` | Dossiers à analyser | `src/`, `tests/` |
| `excludePaths` | Fichiers à ignorer | `src/Kernel.php` |

### Niveaux PHPStan expliqués

| Niveau | Description | Recommandé pour |
|--------|-------------|-----------------|
| 0 | Erreurs basiques uniquement | Découverte |
| 3-5 | Typage modéré | Projets existants |
| 6-7 | Typage strict | Nouveaux projets |
| 8-9 | Ultra strict | Code production |

---

## 4️⃣ ANALYSE AVEC CONFIGURATION

### Commande

```bash
vendor/bin/phpstan analyse
```

**Note**: PHPStan utilise automatiquement `phpstan.neon` s'il existe.

### Résultats attendus (Level 6)

```
Found 383 errors
```

### Catégories d'erreurs principales

#### 1. **Types manquants dans les tableaux** (`missingType.iterableValue`)

**Problème**: PHPStan ne sait pas quel type contient le tableau

```php
// ❌ INCORRECT
private array $skills;

public function getSkills(): array
{
    return $this->skills;
}
```

**Solution**: Ajouter une annotation PHPDoc

```php
// ✅ CORRECT
/**
 * @var array<string>
 */
private array $skills;

/**
 * @return array<string>
 */
public function getSkills(): array
{
    return $this->skills;
}
```

#### 2. **Collections Doctrine non typées** (`missingType.generics`)

**Problème**: Les Collections Doctrine doivent spécifier leur contenu

```php
// ❌ INCORRECT
#[ORM\OneToMany(mappedBy: 'project', targetEntity: Task::class)]
private Collection $tasks;
```

**Solution**: Ajouter l'annotation `@var`

```php
// ✅ CORRECT
/**
 * @var Collection<int, Task>
 */
#[ORM\OneToMany(mappedBy: 'project', targetEntity: Task::class)]
private Collection $tasks;
```

#### 3. **Propriétés avec types inutilisés** (`property.unusedType`)

**Problème**: Une propriété est déclarée `?int` mais n'est jamais `null`

```php
// ❌ INCORRECT
#[ORM\Column]
private ?int $id = null; // Doctrine assigne toujours un int, jamais null après persist
```

**Solution**: Garder `?int` car c'est correct pour Doctrine (avant persist, l'ID est null)

```php
// ✅ CORRECT (à garder tel quel)
#[ORM\Column]
private ?int $id = null;
```

---

## 5️⃣ AUGMENTATION DU NIVEAU D'ANALYSE

### Modifier `phpstan.neon`

```yaml
parameters:
    level: 8  # ⬆️ Augmenté de 6 à 8
    paths:
        - src/
```

### Relancer l'analyse

```bash
vendor/bin/phpstan analyse
```

### Pourquoi plus d'erreurs?

Le niveau 8 ajoute des vérifications supplémentaires:
- Vérification des types de retour plus stricte
- Détection des propriétés jamais lues
- Analyse des comparaisons toujours vraies/fausses
- Vérification des offsets de tableaux

**Exemple d'erreur niveau 8**:

```php
// Niveau 6: ✅ Pas d'erreur
// Niveau 8: ❌ Erreur "property.onlyWritten"
private string $profilePicture;

public function setProfilePicture(string $pic): void
{
    $this->profilePicture = $pic; // Écrit mais jamais lu
}
// Manque un getter!
```

---

## 6️⃣ CORRECTION DES ERREURS COURANTES

### Erreur 1: Types de retour manquants

#### ❌ Code incorrect

```php
public function getMatchedSkills()
{
    return $this->matchedSkills;
}
```

#### ✅ Code corrigé

```php
/**
 * @return array<string>
 */
public function getMatchedSkills(): array
{
    return $this->matchedSkills;
}
```

---

### Erreur 2: Paramètres non typés

#### ❌ Code incorrect

```php
public function findByUser($user)
{
    return $this->createQueryBuilder('m')
        ->where('m.user = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();
}
```

#### ✅ Code corrigé

```php
/**
 * @return array<Meeting>
 */
public function findByUser(User $user): array
{
    return $this->createQueryBuilder('m')
        ->where('m.user = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();
}
```

---

### Erreur 3: Valeurs nulles non gérées

#### ❌ Code incorrect

```php
public function getFullName(): string
{
    return $this->firstName . ' ' . $this->lastName; // firstName peut être null
}
```

#### ✅ Code corrigé

```php
public function getFullName(): string
{
    return ($this->firstName ?? '') . ' ' . ($this->lastName ?? '');
}
```

---

### Erreur 4: Propriétés non initialisées

#### ❌ Code incorrect

```php
class Meeting
{
    private Collection $participants; // Jamais initialisé
}
```

#### ✅ Code corrigé

```php
class Meeting
{
    /**
     * @var Collection<int, User>
     */
    private Collection $participants;
    
    public function __construct()
    {
        $this->participants = new ArrayCollection();
    }
}
```

---

### Erreur 5: Repositories sans types génériques

#### ❌ Code incorrect

```php
class MeetingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meeting::class);
    }
}
```

#### ✅ Code corrigé

```php
/**
 * @extends ServiceEntityRepository<Meeting>
 */
class MeetingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Meeting::class);
    }
}
```

---

## 7️⃣ ANALYSE CIBLÉE

### Analyser uniquement les Controllers

```bash
vendor/bin/phpstan analyse src/Controller
```

### Analyser uniquement les Services

```bash
vendor/bin/phpstan analyse src/Service
```

### Analyser plusieurs dossiers

```bash
vendor/bin/phpstan analyse src/Controller src/Service
```

### Erreurs typiques dans les Controllers

#### Injection de dépendances

```php
// ❌ INCORRECT
public function index(Request $request)
{
    $service = new MeetingService(); // Mauvaise pratique
}

// ✅ CORRECT
public function index(
    Request $request,
    MeetingService $meetingService
): Response {
    // Symfony injecte automatiquement
}
```

### Erreurs typiques dans les Services

#### Types de retour manquants

```php
// ❌ INCORRECT
public function calculateScore($candidature, $offer)
{
    return ['score' => 85, 'matched' => ['PHP', 'Symfony']];
}

// ✅ CORRECT
/**
 * @return array{score: int, matched: array<string>}
 */
public function calculateScore(
    Candidature $candidature,
    ProjectOffer $offer
): array {
    return ['score' => 85, 'matched' => ['PHP', 'Symfony']];
}
```

---

## 8️⃣ IGNORER CERTAINES ERREURS

### Quand ignorer des erreurs?

✅ **Cas légitimes**:
- Code généré automatiquement (migrations Doctrine)
- Bibliothèques tierces mal typées
- Faux positifs temporaires

❌ **Mauvaises raisons**:
- "C'est trop de travail"
- "Ça marche déjà"
- "Je ne comprends pas l'erreur"

### Méthode 1: Ignorer par chemin

```yaml
parameters:
    level: 6
    paths:
        - src/
    excludePaths:
        - src/Kernel.php
        - src/Migrations/*
```

### Méthode 2: Ignorer par message d'erreur

```yaml
parameters:
    level: 6
    paths:
        - src/
    ignoreErrors:
        # Ignorer les erreurs "property.unusedType" sur les IDs Doctrine
        - '#Property .+::\$id \(.+\) is never assigned#'
        
        # Ignorer les erreurs sur les propriétés jamais lues (temporaire)
        - '#Property .+::\$profilePicture is never read#'
```

### Méthode 3: Ignorer dans le code (à éviter)

```php
/** @phpstan-ignore-next-line */
$result = $this->someComplexMethod();
```

---

## 📊 RÉCAPITULATIF DES COMMANDES

| Commande | Description |
|----------|-------------|
| `composer require --dev phpstan/phpstan` | Installer PHPStan |
| `vendor/bin/phpstan analyse` | Analyser avec config |
| `vendor/bin/phpstan analyse src --level 0` | Analyser niveau 0 |
| `vendor/bin/phpstan analyse src/Controller` | Analyser Controllers |
| `vendor/bin/phpstan clear-result-cache` | Vider le cache |

---

## 🎯 OBJECTIFS DE L'ATELIER

À la fin de cet atelier, vous devez être capable de:

✅ Installer et configurer PHPStan  
✅ Comprendre les différents niveaux d'analyse  
✅ Identifier et corriger les erreurs de typage  
✅ Typer correctement les Collections Doctrine  
✅ Ajouter des annotations PHPDoc  
✅ Analyser des parties spécifiques du code  
✅ Ignorer intelligemment certaines erreurs  

---

## 📚 RESSOURCES COMPLÉMENTAIRES

- [Documentation officielle PHPStan](https://phpstan.org/)
- [PHPStan Playground](https://phpstan.org/try) - Tester en ligne
- [PHPStan Blog](https://phpstan.org/blog) - Articles et tutoriels
- [Symfony + PHPStan](https://symfony.com/doc/current/the-fast-track/en/27-tests.html#static-analysis)

---

## ✅ CHECKLIST FINALE

Avant de rendre l'atelier, vérifiez:

- [ ] PHPStan est installé (`composer show phpstan/phpstan`)
- [ ] Le fichier `phpstan.neon` existe et est configuré
- [ ] Vous avez lancé au moins une analyse complète
- [ ] Vous avez corrigé au moins 5 erreurs différentes
- [ ] Vous comprenez la différence entre les niveaux 0, 6 et 8
- [ ] Vous savez analyser un dossier spécifique
- [ ] Vous avez documenté vos corrections

---

**Bon courage! 🚀**
