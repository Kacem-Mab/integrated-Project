# 🎓 WORKSHOP : Tests Unitaires avec Meeting & MeetingReport
## Symfony 6.4 + PHPUnit - Approche Pédagogique Universitaire

---

## 📋 Table des matières

1. [Contexte et objectifs](#contexte)
2. [Règles métier à implémenter](#règles-métier)
3. [Partie 1 : Génération du test unitaire](#partie-1)
4. [Partie 2 : Organisation des dossiers](#partie-2)
5. [Partie 3 : Création du service métier](#partie-3)
6. [Partie 4 : Implémentation des tests unitaires](#partie-4)
7. [Partie 5 : Exécution des tests](#partie-5)
8. [Partie 6 : Explication pédagogique](#partie-6)

---

## 🎯 Contexte et objectifs {#contexte}

### Pourquoi des tests unitaires ?

La phase de test vient **après le développement**. Elle permet de :
- ✅ Valider la logique métier sans dépendre de l'interface utilisateur
- ✅ Tester sans base de données (tests rapides et isolés)
- ✅ Détecter les bugs avant la mise en production
- ✅ Documenter le comportement attendu du code

### Entités concernées

- **Meeting** : Représente une réunion (type, projet, lien, date, etc.)
- **MeetingReport** : Compte-rendu d'une réunion

---

## 🧩 Règles métier à implémenter {#règles-métier}

### Règle 1 : Génération conditionnelle du lien de meeting

> 📌 **Le lien du meeting ne doit être généré QUE si le type de meeting est `online`**

```
Si type = ONLINE → le lien est autorisé/généré
Si type = IN_PERSON (ou autre) → le lien ne doit PAS être généré
```

**Exemple concret :**
- Meeting en ligne (visioconférence) → lien Jitsi/Google Meet autorisé ✅
- Meeting présentiel (salle physique) → lien interdit ❌

**Note :** L'enum `MeetingType` contient les valeurs : `ONLINE`, `IN_PERSON`, `PLANNING`

### Règle 2 : Champs obligatoires

> 📌 **Les champs `type` et `projet` sont obligatoires**

```
Si type est vide → InvalidArgumentException
Si projet est vide → InvalidArgumentException
```

---

## 🔧 Partie 1 : Génération du test unitaire {#partie-1}

### Commande à exécuter

```bash
php bin/console make:test
```

### Interaction avec la console

```
Which test type would you like?
 [TestCase       ] basic PHPUnit tests
 [KernelTestCase ] basic tests that have access to Symfony services
 [WebTestCase    ] to run browser-like scenarios, but that don't execute JavaScript code
 [ApiTestCase    ] to run API-oriented scenarios
 [PantherTestCase] to run e2e scenarios, using a real-browser or HTTP client and a real web server

> TestCase

The name of the test class (e.g. BlogPostTest):
> MeetingManagerTest

 created: tests/MeetingManagerTest.php

Success!
```

### ✅ Résultat attendu

Un fichier `tests/MeetingManagerTest.php` est créé avec la structure de base.

---

## 📁 Partie 2 : Organisation des dossiers {#partie-2}

### Arborescence du projet

```
projet-symfony/
├── src/
│   ├── Entity/
│   │   ├── Meeting.php
│   │   └── MeetingReport.php
│   └── Service/
│       └── MeetingManager.php          ← Service métier (à créer)
│
├── tests/
│   └── Service/
│       └── MeetingManagerTest.php      ← Tests unitaires (à créer)
│
└── vendor/
    └── phpunit/
```

### Pourquoi cette organisation ?

- **src/Service/** : Contient la logique métier (indépendante de la base de données)
- **tests/Service/** : Contient les tests unitaires correspondants
- **Principe** : 1 service = 1 fichier de test

---

## 🛠️ Partie 3 : Création du service métier {#partie-3}

### Créer le fichier `src/Service/MeetingManager.php`

```php
<?php

namespace App\Service;

use App\Entity\Meeting;
use App\Enum\MeetingType;

/**
 * Service métier pour gérer la validation des meetings
 * 
 * Ce service contient la logique métier pure, sans dépendance
 * à la base de données ou au framework Symfony.
 */
class MeetingManager
{
    /**
     * Valide un meeting selon les règles métier
     * 
     * Règles appliquées :
     * 1. Le type de meeting est obligatoire
     * 2. Le projet est obligatoire
     * 3. Le lien de meeting n'est autorisé QUE si le type est ONLINE
     * 
     * @param Meeting $meeting Le meeting à valider
     * @return bool True si le meeting est valide
     * @throws \InvalidArgumentException Si une règle métier n'est pas respectée
     */
    public function validate(Meeting $meeting): bool
    {
        // Règle 1 : Le type de meeting est obligatoire
        if ($meeting->getMeetingType() === null) {
            throw new \InvalidArgumentException(
                'Le type de meeting est obligatoire'
            );
        }

        // Règle 2 : Le projet est obligatoire
        if ($meeting->getProject() === null) {
            throw new \InvalidArgumentException(
                'Le projet est obligatoire'
            );
        }

        // Règle 3 : Le lien n'est autorisé QUE pour les meetings ONLINE
        if ($meeting->hasOnlineLink() && !$meeting->isOnline()) {
            throw new \InvalidArgumentException(
                'Un lien de visioconférence ne peut être généré que pour un meeting de type ONLINE'
            );
        }

        // Si toutes les règles sont respectées
        return true;
    }

    /**
     * Génère un lien de meeting si les conditions sont remplies
     * 
     * @param Meeting $meeting Le meeting pour lequel générer un lien
     * @return string|null Le lien généré ou null si non applicable
     */
    public function generateMeetingLink(Meeting $meeting): ?string
    {
        // On ne génère un lien QUE si le type est ONLINE
        if (!$meeting->isOnline()) {
            return null;
        }

        // Génération d'un lien fictif (dans la vraie vie, on appellerait l'API Jitsi/Google Meet)
        $roomId = uniqid('meeting-', true);
        return sprintf('https://meet.example.com/%s', $roomId);
    }
}
```

### 📝 Explications du code

#### Méthode `validate(Meeting $meeting): bool`

Cette méthode vérifie les 3 règles métier :

1. **Type obligatoire** : `getMeetingType() !== null`
2. **Projet obligatoire** : `getProject() !== null`
3. **Lien conditionnel** : Si un lien existe (`hasOnlineLink()`), le type DOIT être `ONLINE`

#### Méthode `generateMeetingLink(Meeting $meeting): ?string`

Cette méthode génère un lien uniquement si le type est `ONLINE`.

---

## ✅ Partie 4 : Implémentation des tests unitaires {#partie-4}

### Créer le fichier `tests/Service/MeetingManagerTest.php`

```php
<?php

namespace App\Tests\Service;

use App\Entity\Meeting;
use App\Entity\Project;
use App\Enum\MeetingType;
use App\Service\MeetingManager;
use PHPUnit\Framework\TestCase;

/**
 * Tests unitaires pour le service MeetingManager
 * 
 * Ces tests vérifient la logique métier sans dépendre de la base de données.
 * Chaque test est isolé et rapide à exécuter.
 */
class MeetingManagerTest extends TestCase
{
    private MeetingManager $meetingManager;

    /**
     * Méthode exécutée AVANT chaque test
     * Permet d'initialiser les objets nécessaires
     */
    protected function setUp(): void
    {
        $this->meetingManager = new MeetingManager();
    }

    /**
     * Test 1 : Meeting valide avec type ONLINE et lien autorisé
     * 
     * Scénario :
     * - Type = ONLINE
     * - Projet renseigné
     * - Lien de visioconférence présent
     * 
     * Résultat attendu : ✅ Validation réussie
     */
    public function testValidateMeetingWithOnlineTypeAndLink(): void
    {
        // ARRANGE : Préparation des données de test
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);
        $meeting->setProject($project);
        $meeting->setMeetingLink('https://meet.google.com/abc-defg-hij');

        // ACT : Exécution de la méthode à tester
        $result = $this->meetingManager->validate($meeting);

        // ASSERT : Vérification du résultat
        $this->assertTrue($result, 'Le meeting devrait être valide');
    }

    /**
     * Test 2 : Meeting sans type → Exception attendue
     * 
     * Scénario :
     * - Type = null
     * - Projet renseigné
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithoutTypeThrowsException(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(null); // Type manquant
        $meeting->setProject($project);

        // ASSERT : On s'attend à une exception
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le type de meeting est obligatoire');

        // ACT : Cette ligne doit lever une exception
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 3 : Meeting sans projet → Exception attendue
     * 
     * Scénario :
     * - Type = ONLINE
     * - Projet = null
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithoutProjectThrowsException(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);
        $meeting->setProject(null); // Projet manquant

        // ASSERT
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Le projet est obligatoire');

        // ACT
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 4 : Meeting IN_PERSON avec lien → Exception attendue
     * 
     * Scénario :
     * - Type = IN_PERSON (pas ONLINE)
     * - Lien de visioconférence présent (INTERDIT)
     * 
     * Résultat attendu : ❌ InvalidArgumentException
     */
    public function testValidateMeetingWithInPersonTypeAndLinkThrowsException(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);
        $meeting->setProject($project);
        $meeting->setMeetingLink('https://meet.google.com/abc-defg-hij'); // INTERDIT pour IN_PERSON

        // ASSERT
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Un lien de visioconférence ne peut être généré que pour un meeting de type ONLINE');

        // ACT
        $this->meetingManager->validate($meeting);
    }

    /**
     * Test 5 : Meeting IN_PERSON sans lien → Validation OK
     * 
     * Scénario :
     * - Type = IN_PERSON
     * - Projet renseigné
     * - Pas de lien (normal pour un meeting présentiel)
     * 
     * Résultat attendu : ✅ Validation réussie
     */
    public function testValidateMeetingWithInPersonTypeWithoutLink(): void
    {
        // ARRANGE
        $project = new Project();
        $project->setTitle('Projet Test');

        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);
        $meeting->setProject($project);
        $meeting->setMeetingLink(null); // Pas de lien pour un meeting présentiel

        // ACT
        $result = $this->meetingManager->validate($meeting);

        // ASSERT
        $this->assertTrue($result, 'Le meeting présentiel sans lien devrait être valide');
    }

    /**
     * Test 6 : Génération de lien pour meeting ONLINE
     * 
     * Scénario :
     * - Type = ONLINE
     * 
     * Résultat attendu : Un lien est généré
     */
    public function testGenerateMeetingLinkForOnlineMeeting(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::ONLINE);

        // ACT
        $link = $this->meetingManager->generateMeetingLink($meeting);

        // ASSERT
        $this->assertNotNull($link, 'Un lien devrait être généré pour un meeting ONLINE');
        $this->assertStringContainsString('meet.example.com', $link);
    }

    /**
     * Test 7 : Pas de génération de lien pour meeting IN_PERSON
     * 
     * Scénario :
     * - Type = IN_PERSON
     * 
     * Résultat attendu : Aucun lien généré (null)
     */
    public function testGenerateMeetingLinkForInPersonMeetingReturnsNull(): void
    {
        // ARRANGE
        $meeting = new Meeting();
        $meeting->setMeetingType(MeetingType::IN_PERSON);

        // ACT
        $link = $this->meetingManager->generateMeetingLink($meeting);

        // ASSERT
        $this->assertNull($link, 'Aucun lien ne devrait être généré pour un meeting IN_PERSON');
    }
}
```

### 📝 Structure d'un test unitaire

Chaque test suit le pattern **AAA** :

1. **ARRANGE** : Préparation des données de test
2. **ACT** : Exécution de la méthode à tester
3. **ASSERT** : Vérification du résultat

---

## 🚀 Partie 5 : Exécution des tests {#partie-5}

### Commande pour exécuter tous les tests

```bash
php bin/phpunit
```

### Commande pour exécuter uniquement les tests de MeetingManager

```bash
php bin/phpunit tests/Service/MeetingManagerTest.php
```

### Résultat attendu (tous les tests passent)

```
PHPUnit 9.6.x by Sebastian Bergmann and contributors.

Testing App\Tests\Service\MeetingManagerTest
.......                                                             7 / 7 (100%)

Time: 00:00.123, Memory: 10.00 MB

OK (7 tests, 9 assertions)
```

### Interprétation des résultats

- **`.`** : Test réussi ✅
- **`F`** : Test échoué ❌
- **`E`** : Erreur PHP ⚠️
- **`7 tests, 9 assertions`** : 7 tests exécutés, 9 vérifications effectuées

---

## 📚 Partie 6 : Explication pédagogique {#partie-6}

### Pourquoi placer la logique métier dans un service ?

#### ❌ Mauvaise pratique : Logique dans le contrôleur

```php
// ❌ NE PAS FAIRE : Logique métier dans le contrôleur
public function createMeeting(Request $request): Response
{
    $meeting = new Meeting();
    // ... hydratation du meeting

    // Logique métier mélangée avec le contrôleur
    if ($meeting->getMeetingType() === null) {
        throw new \Exception('Type obligatoire');
    }
    if ($meeting->getProject() === null) {
        throw new \Exception('Projet obligatoire');
    }
    // ...
}
```

**Problèmes :**
- Code difficile à tester (nécessite une requête HTTP)
- Logique métier dupliquée dans plusieurs contrôleurs
- Impossible de réutiliser la validation ailleurs

#### ✅ Bonne pratique : Logique dans un service

```php
// ✅ FAIRE : Logique métier dans un service
public function createMeeting(Request $request, MeetingManager $manager): Response
{
    $meeting = new Meeting();
    // ... hydratation du meeting

    // Validation simple et réutilisable
    $manager->validate($meeting);
    
    // ...
}
```

**Avantages :**
- Code testable sans base de données
- Logique métier centralisée et réutilisable
- Séparation des responsabilités (SRP)

### Pourquoi tester sans base de données ?

#### Tests unitaires vs Tests d'intégration

| Critère | Tests unitaires | Tests d'intégration |
|---------|----------------|---------------------|
| **Vitesse** | ⚡ Très rapide (< 1s) | 🐌 Lent (plusieurs secondes) |
| **Isolation** | ✅ Totale | ❌ Dépend de la BDD |
| **Complexité** | ✅ Simple | ❌ Configuration complexe |
| **Objectif** | Tester la logique métier | Tester l'intégration complète |

#### Exemple concret

```php
// Test unitaire : Pas de base de données
$meeting = new Meeting(); // Objet en mémoire
$meeting->setMeetingType(MeetingType::ONLINE);
$manager->validate($meeting); // Test instantané

// Test d'intégration : Avec base de données
$entityManager->persist($meeting); // Écriture en BDD
$entityManager->flush(); // Commit SQL
// Beaucoup plus lent !
```

### Le rôle des tests unitaires avant la livraison

#### Cycle de développement avec tests

```
1. Développement → Écriture du code métier
2. Tests unitaires → Validation de la logique
3. Tests d'intégration → Validation de l'intégration
4. Tests fonctionnels → Validation du comportement utilisateur
5. Livraison → Mise en production
```

#### Avantages des tests unitaires

1. **Détection précoce des bugs** : Avant même de lancer l'application
2. **Documentation vivante** : Les tests expliquent comment utiliser le code
3. **Refactoring sécurisé** : On peut modifier le code sans crainte
4. **Confiance** : On sait que le code fonctionne comme prévu

---

## 🎯 Récapitulatif du workshop

### Ce que vous avez appris

✅ Générer un test unitaire avec `make:test`  
✅ Organiser les services et les tests  
✅ Implémenter des règles métier dans un service  
✅ Écrire des tests unitaires avec PHPUnit  
✅ Utiliser les assertions (`assertTrue`, `expectException`)  
✅ Exécuter les tests avec `php bin/phpunit`  
✅ Comprendre l'importance des tests unitaires  

### Commandes à retenir

```bash
# Générer un test
php bin/console make:test

# Exécuter tous les tests
php bin/phpunit

# Exécuter un test spécifique
php bin/phpunit tests/Service/MeetingManagerTest.php

# Exécuter avec détails
php bin/phpunit --testdox
```

---

## 📖 Pour aller plus loin

### Ressources recommandées

- [Documentation PHPUnit](https://phpunit.de/documentation.html)
- [Symfony Testing Best Practices](https://symfony.com/doc/current/testing.html)
- [Test-Driven Development (TDD)](https://en.wikipedia.org/wiki/Test-driven_development)

### Exercices supplémentaires

1. Ajouter un test pour vérifier que la durée du meeting est positive
2. Tester la méthode `generateMeetingLink()` avec différents types de meetings
3. Créer un service `MeetingReportManager` avec ses propres règles métier
4. Implémenter des tests pour valider les dates de meeting (pas dans le passé)

---

**🎓 Fin du workshop - Bon courage pour vos tests !**
