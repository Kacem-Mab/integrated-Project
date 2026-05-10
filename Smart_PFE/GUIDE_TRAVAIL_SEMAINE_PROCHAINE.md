# 📚 GUIDE SIMPLE - TRAVAIL SEMAINE PROCHAINE (02/03/2026)

## 🎯 QU'EST-CE QU'ON DOIT FAIRE?

Tu dois faire **5 choses** pour la semaine prochaine:

1. ✅ Tests Unitaires
2. ✅ PHPStan (analyse du code)
3. ✅ Doctrine Doctor (trouver les problèmes)
4. ✅ Améliorer l'IA dans ton projet
5. ✅ Remplir un rapport avec des captures d'écran

---

## 📝 PARTIE 1: TESTS UNITAIRES (Le plus simple)

### C'est quoi un test unitaire?
C'est comme vérifier que ton code fonctionne bien. Par exemple:
- "Est-ce que le nom du projet est obligatoire?"
- "Est-ce que l'email est valide?"

### Étapes TRÈS SIMPLES:

#### Étape 1: Choisir une entité
Tu as déjà: **Project**, **Comment**, **Document**
Choisis **Project** (le plus simple)

#### Étape 2: Trouver 2 règles métier
Exemples pour Project:
1. "Le titre du projet est obligatoire"
2. "Le titre doit avoir au moins 3 caractères"

#### Étape 3: Créer un service
Crée le fichier `src/Service/ProjectManager.php`:

```php
<?php
namespace App\Service;

use App\Entity\Project;

class ProjectManager
{
    public function validate(Project $project): bool
    {
        // Règle 1: Le titre est obligatoire
        if (empty($project->getTitle())) {
            throw new \InvalidArgumentException('Le titre est obligatoire');
        }
        
        // Règle 2: Le titre doit avoir au moins 3 caractères
        if (strlen($project->getTitle()) < 3) {
            throw new \InvalidArgumentException('Le titre doit avoir au moins 3 caractères');
        }
        
        return true;
    }
}
```

#### Étape 4: Générer le test
```bash
php bin/console make:test
```
- Choisis: **TestCase**
- Nom: **ProjectManagerTest**

#### Étape 5: Écrire le test
Modifie `tests/Service/ProjectManagerTest.php`:

```php
<?php
namespace App\Tests\Service;

use App\Entity\Project;
use App\Service\ProjectManager;
use PHPUnit\Framework\TestCase;

class ProjectManagerTest extends TestCase
{
    // Test 1: Projet valide
    public function testValidProject()
    {
        $project = new Project();
        $project->setTitle('Mon Super Projet');
        
        $manager = new ProjectManager();
        $this->assertTrue($manager->validate($project));
    }
    
    // Test 2: Projet sans titre
    public function testProjectWithoutTitle()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $project = new Project();
        $project->setTitle(''); // Titre vide
        
        $manager = new ProjectManager();
        $manager->validate($project);
    }
    
    // Test 3: Titre trop court
    public function testProjectWithShortTitle()
    {
        $this->expectException(\InvalidArgumentException::class);
        
        $project = new Project();
        $project->setTitle('AB'); // Seulement 2 caractères
        
        $manager = new ProjectManager();
        $manager->validate($project);
    }
}
```

#### Étape 6: Lancer les tests
```bash
php bin/phpunit
```

**Résultat attendu:**
```
OK (3 tests, 3 assertions)
```

✅ **FAIT! Tu as tes tests unitaires!**

---

## 🔍 PARTIE 2: PHPSTAN (Analyse du code)

### C'est quoi PHPStan?
C'est un outil qui lit ton code et dit: "Attention, ici il y a un problème!"

### Étapes TRÈS SIMPLES:

#### Étape 1: Installer PHPStan
```bash
composer require --dev phpstan/phpstan
```

#### Étape 2: Vérifier l'installation
```bash
vendor/bin/phpstan --version
```

#### Étape 3: Créer le fichier de config
Crée `phpstan.neon` à la racine:

```yaml
parameters:
    level: 5
    paths:
        - src
```

#### Étape 4: Lancer l'analyse AVANT correction
```bash
vendor/bin/phpstan analyse
```

**📸 CAPTURE 1: Prends une capture d'écran des erreurs**

Exemple d'erreurs:
- "Method getTitle() has no return type"
- "Property $title is never read"

#### Étape 5: Corriger les erreurs

**Avant:**
```php
public function getTitle()
{
    return $this->title;
}
```

**Après:**
```php
public function getTitle(): ?string
{
    return $this->title;
}
```

#### Étape 6: Relancer l'analyse APRÈS correction
```bash
vendor/bin/phpstan analyse
```

**📸 CAPTURE 2: Prends une capture d'écran (moins d'erreurs)**

✅ **FAIT! Tu as analysé ton code!**

---

## 🩺 PARTIE 3: DOCTRINE DOCTOR (Trouver les problèmes)

### C'est quoi Doctrine Doctor?
C'est comme un docteur qui examine ta base de données et dit: "Tu as un problème ici!"

### Étapes TRÈS SIMPLES:

#### Étape 1: Installer Doctrine Doctor
```bash
composer require --dev ahmed-bhs/doctrine-doctor
```

Si erreur, tape:
```bash
composer require ahmed-bhs/doctrine-doctor:^1.0 webmozart/assert:^1.11 --with-all-dependencies
composer require --dev ahmed-bhs/doctrine-doctor
```

#### Étape 2: Ajouter dans config/bundles.php
Ouvre `config/bundles.php` et ajoute:
```php
AhmedBhs\DoctrineDoctor\DoctrineDoctorBundle::class => ['dev' => true],
```

#### Étape 3: Lancer le serveur
```bash
symfony server:start
```

#### Étape 4: Ouvrir ton site
Va sur: `http://127.0.0.1:8000/projects`

#### Étape 5: Ouvrir le Profiler
En bas de la page, clique sur la barre Symfony (toolbar)

#### Étape 6: Cliquer sur "Doctrine Doctor"
Tu verras des onglets:
- **Integrity** (problèmes de structure)
- **Security** (problèmes de sécurité)
- **Configuration** (problèmes de config)
- **Slowest Queries** (requêtes lentes)

**📸 CAPTURE 3: Prends une capture de chaque onglet**

#### Étape 7: Corriger les problèmes

**Exemple de problème:**
"Missing index on column project_id"

**Solution:**
Ajoute dans ton entité:
```php
#[ORM\Index(name: "idx_project_id", columns: ["project_id"])]
```

Puis:
```bash
php bin/console doctrine:schema:update --force
```

#### Étape 8: Vérifier la correction
```bash
symfony server:stop
php bin/console cache:clear
symfony server:start
```

Retourne sur le Profiler → Doctrine Doctor

**📸 CAPTURE 4: Prends une capture (problème résolu)**

✅ **FAIT! Tu as corrigé les problèmes!**

---

## 🤖 PARTIE 4: AMÉLIORER L'IA

### C'est quoi?
Ajouter plus de fonctionnalités IA dans ton projet.

### Exemples simples:

#### Déjà fait:
- ✅ AI Suggestions pour projets
- ✅ Analyse de sentiment des commentaires

#### À ajouter (choisis 1 ou 2):

**Option 1: Résumé automatique de projet**
```php
public function generateSummary(Project $project): string
{
    $prompt = "Résume ce projet en 2 phrases: " . $project->getDescription();
    return $this->callGeminiApi($prompt);
}
```

**Option 2: Suggestions de tags**
```php
public function suggestTags(Project $project): array
{
    $prompt = "Suggère 5 tags pour ce projet: " . $project->getTitle();
    $response = $this->callGeminiApi($prompt);
    return explode(',', $response);
}
```

**Option 3: Détection de langue**
```php
public function detectLanguage(string $text): string
{
    $prompt = "Quelle est la langue de ce texte? Réponds en un mot: " . $text;
    return $this->callGeminiApi($prompt);
}
```

✅ **FAIT! Tu as amélioré l'IA!**

---

## 📊 PARTIE 5: REMPLIR LE RAPPORT

### Structure du rapport:

```
RAPPORT DE PERFORMANCE & OPTIMISATION
Nom du groupe: [Ton nom]

1. PHPSTAN
   a) Avant Optimisation
      - Capture 1: [Colle ta capture avec erreurs]
      - Nombre d'erreurs: 15
      
   b) Après Optimisation
      - Capture 2: [Colle ta capture avec moins d'erreurs]
      - Nombre d'erreurs: 3

2. TESTS UNITAIRES
   - Test 1: testValidProject → ✅ OK
   - Test 2: testProjectWithoutTitle → ✅ OK
   - Test 3: testProjectWithShortTitle → ✅ OK
   - Capture: [Résultat php bin/phpunit]

3. DOCTRINE DOCTOR
   Avant optimisation:
   - Problème 1: Missing index on project_id
   - Problème 2: No foreign key constraint
   - Capture: [Profiler avant]
   
   Après optimisation:
   - Problème 1: ✅ Résolu
   - Problème 2: ✅ Résolu
   - Capture: [Profiler après]

4. TABLEAU DE PERFORMANCE

| Indicateur | Avant | Après | Preuve |
|------------|-------|-------|--------|
| Temps page d'accueil | 250ms | 180ms | Capture |
| Temps création projet | 150ms | 100ms | Capture |
| Utilisation mémoire | 25MB | 20MB | Capture |
| Problèmes N+1 | 5 | 0 | Capture |
```

---

## 🎯 RÉSUMÉ ULTRA-COURT

**Ce que tu dois faire:**

1. **Tests Unitaires** (30 min)
   - Crée `ProjectManager.php`
   - Crée `ProjectManagerTest.php`
   - Lance `php bin/phpunit`
   - Capture le résultat

2. **PHPStan** (20 min)
   - Installe PHPStan
   - Lance l'analyse → Capture AVANT
   - Corrige les erreurs
   - Lance l'analyse → Capture APRÈS

3. **Doctrine Doctor** (30 min)
   - Installe le bundle
   - Ouvre le Profiler → Capture les problèmes
   - Corrige les problèmes
   - Ouvre le Profiler → Capture la correction

4. **Améliorer l'IA** (20 min)
   - Ajoute 1-2 nouvelles fonctions IA
   - Teste-les

5. **Rapport** (30 min)
   - Remplis le rapport avec tes captures
   - Explique ce que tu as fait

**TOTAL: 2h30 de travail**

---

## ✅ CHECKLIST FINALE

- [ ] Tests unitaires créés et qui passent
- [ ] PHPStan installé et analyse faite (avant/après)
- [ ] Doctrine Doctor installé et problèmes corrigés
- [ ] Au moins 1 amélioration IA ajoutée
- [ ] Rapport rempli avec captures d'écran
- [ ] Tout est sur GitHub

**C'est tout! Pas compliqué! 🚀**
