# 🎯 Exercices Supplémentaires - Tests Unitaires

## Pour approfondir vos connaissances en tests unitaires

---

## 📚 Exercice 1 : Validation de la durée du meeting

### Objectif
Ajouter une règle métier : la durée d'un meeting doit être entre 15 et 480 minutes.

### Étapes

1. **Ajouter la méthode dans `MeetingManager`**

```php
/**
 * Valide la durée d'un meeting
 * 
 * @param Meeting $meeting
 * @return bool
 * @throws \InvalidArgumentException Si la durée est invalide
 */
public function validateDuration(Meeting $meeting): bool
{
    $duration = $meeting->getDuration();
    
    if ($duration === null) {
        throw new \InvalidArgumentException('La durée est obligatoire');
    }
    
    if ($duration < 15) {
        throw new \InvalidArgumentException('La durée minimale est de 15 minutes');
    }
    
    if ($duration > 480) {
        throw new \InvalidArgumentException('La durée maximale est de 480 minutes (8 heures)');
    }
    
    return true;
}
```

2. **Ajouter les tests dans `MeetingManagerTest`**

```php
/**
 * Test : Durée valide (60 minutes)
 */
public function testValidateDurationWithValidValue(): void
{
    $meeting = new Meeting();
    $meeting->setDuration(60);
    
    $result = $this->meetingManager->validateDuration($meeting);
    
    $this->assertTrue($result);
}

/**
 * Test : Durée trop courte (10 minutes)
 */
public function testValidateDurationTooShortThrowsException(): void
{
    $meeting = new Meeting();
    $meeting->setDuration(10);
    
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('La durée minimale est de 15 minutes');
    
    $this->meetingManager->validateDuration($meeting);
}

/**
 * Test : Durée trop longue (500 minutes)
 */
public function testValidateDurationTooLongThrowsException(): void
{
    $meeting = new Meeting();
    $meeting->setDuration(500);
    
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('La durée maximale est de 480 minutes');
    
    $this->meetingManager->validateDuration($meeting);
}

/**
 * Test : Durée manquante
 */
public function testValidateDurationNullThrowsException(): void
{
    $meeting = new Meeting();
    $meeting->setDuration(null);
    
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('La durée est obligatoire');
    
    $this->meetingManager->validateDuration($meeting);
}
```

3. **Exécuter les tests**

```bash
php bin/phpunit tests/Service/MeetingManagerTest.php
```

---

## 📚 Exercice 2 : Validation de la date du meeting

### Objectif
Ajouter une règle métier : la date du meeting doit être dans le futur.

### Étapes

1. **Ajouter la méthode dans `MeetingManager`**

```php
/**
 * Valide que la date du meeting est dans le futur
 * 
 * @param Meeting $meeting
 * @return bool
 * @throws \InvalidArgumentException Si la date est dans le passé
 */
public function validateScheduledDate(Meeting $meeting): bool
{
    $scheduledDate = $meeting->getScheduledDate();
    
    if ($scheduledDate === null) {
        throw new \InvalidArgumentException('La date du meeting est obligatoire');
    }
    
    $now = new \DateTime();
    
    if ($scheduledDate <= $now) {
        throw new \InvalidArgumentException('La date du meeting doit être dans le futur');
    }
    
    return true;
}
```

2. **Ajouter les tests**

```php
/**
 * Test : Date dans le futur (demain)
 */
public function testValidateScheduledDateInFuture(): void
{
    $meeting = new Meeting();
    $tomorrow = new \DateTime('+1 day');
    $meeting->setScheduledDate($tomorrow);
    
    $result = $this->meetingManager->validateScheduledDate($meeting);
    
    $this->assertTrue($result);
}

/**
 * Test : Date dans le passé (hier)
 */
public function testValidateScheduledDateInPastThrowsException(): void
{
    $meeting = new Meeting();
    $yesterday = new \DateTime('-1 day');
    $meeting->setScheduledDate($yesterday);
    
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('La date du meeting doit être dans le futur');
    
    $this->meetingManager->validateScheduledDate($meeting);
}

/**
 * Test : Date manquante
 */
public function testValidateScheduledDateNullThrowsException(): void
{
    $meeting = new Meeting();
    $meeting->setScheduledDate(null);
    
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('La date du meeting est obligatoire');
    
    $this->meetingManager->validateScheduledDate($meeting);
}
```

---

## 📚 Exercice 3 : Service MeetingReportManager

### Objectif
Créer un service pour gérer les règles métier des MeetingReport.

### Règles métier à implémenter

1. Un MeetingReport doit être lié à un Meeting
2. Les champs `discussionPoints`, `decisions`, et `actionItems` sont obligatoires
3. Chaque champ doit contenir au moins 10 caractères
4. Un MeetingReport ne peut être créé que si le Meeting est terminé (status = COMPLETED)

### Structure

```php
// src/Service/MeetingReportManager.php

namespace App\Service;

use App\Entity\MeetingReport;
use App\Enum\MeetingStatus;

class MeetingReportManager
{
    public function validate(MeetingReport $report): bool
    {
        // TODO : Implémenter les règles métier
    }
    
    public function canCreateReport(MeetingReport $report): bool
    {
        // TODO : Vérifier que le meeting est terminé
    }
}
```

### Tests à créer

```php
// tests/Service/MeetingReportManagerTest.php

namespace App\Tests\Service;

use App\Entity\Meeting;
use App\Entity\MeetingReport;
use App\Enum\MeetingStatus;
use App\Service\MeetingReportManager;
use PHPUnit\Framework\TestCase;

class MeetingReportManagerTest extends TestCase
{
    private MeetingReportManager $reportManager;
    
    protected function setUp(): void
    {
        $this->reportManager = new MeetingReportManager();
    }
    
    // TODO : Ajouter les tests
}
```

---

## 📚 Exercice 4 : Test de la méthode `isOnline()`

### Objectif
Tester la méthode `isOnline()` de l'entité Meeting.

### Tests à créer

```php
/**
 * Test : Meeting ONLINE retourne true
 */
public function testIsOnlineReturnsTrueForOnlineMeeting(): void
{
    $meeting = new Meeting();
    $meeting->setMeetingType(MeetingType::ONLINE);
    
    $this->assertTrue($meeting->isOnline());
}

/**
 * Test : Meeting IN_PERSON retourne false
 */
public function testIsOnlineReturnsFalseForInPersonMeeting(): void
{
    $meeting = new Meeting();
    $meeting->setMeetingType(MeetingType::IN_PERSON);
    
    $this->assertFalse($meeting->isOnline());
}

/**
 * Test : Meeting PLANNING retourne false
 */
public function testIsOnlineReturnsFalseForPlanningMeeting(): void
{
    $meeting = new Meeting();
    $meeting->setMeetingType(MeetingType::PLANNING);
    
    $this->assertFalse($meeting->isOnline());
}
```

---

## 📚 Exercice 5 : Test avec des données multiples (Data Provider)

### Objectif
Utiliser un Data Provider pour tester plusieurs scénarios avec une seule méthode.

### Exemple

```php
/**
 * Test : Validation de différentes durées
 * 
 * @dataProvider durationProvider
 */
public function testValidateDurationWithDataProvider(int $duration, bool $shouldPass): void
{
    $meeting = new Meeting();
    $meeting->setDuration($duration);
    
    if ($shouldPass) {
        $result = $this->meetingManager->validateDuration($meeting);
        $this->assertTrue($result);
    } else {
        $this->expectException(\InvalidArgumentException::class);
        $this->meetingManager->validateDuration($meeting);
    }
}

/**
 * Fournit des données de test pour la durée
 */
public function durationProvider(): array
{
    return [
        'Durée valide 15 min' => [15, true],
        'Durée valide 60 min' => [60, true],
        'Durée valide 120 min' => [120, true],
        'Durée valide 480 min' => [480, true],
        'Durée invalide 10 min' => [10, false],
        'Durée invalide 500 min' => [500, false],
        'Durée invalide 0 min' => [0, false],
    ];
}
```

---

## 📚 Exercice 6 : Mock d'un service externe

### Objectif
Apprendre à mocker un service externe (par exemple, un service d'envoi d'email).

### Contexte

Imaginons que `MeetingManager` doit envoyer un email de confirmation après validation.

```php
// src/Service/MeetingManager.php

public function __construct(
    private EmailService $emailService
) {}

public function validateAndNotify(Meeting $meeting): bool
{
    $this->validate($meeting);
    
    // Envoyer un email de confirmation
    $this->emailService->sendMeetingConfirmation($meeting);
    
    return true;
}
```

### Test avec Mock

```php
use PHPUnit\Framework\MockObject\MockObject;

public function testValidateAndNotifySendsEmail(): void
{
    // Créer un mock du service d'email
    /** @var EmailService|MockObject $emailService */
    $emailService = $this->createMock(EmailService::class);
    
    // Définir les attentes : sendMeetingConfirmation doit être appelé 1 fois
    $emailService->expects($this->once())
        ->method('sendMeetingConfirmation');
    
    // Créer le manager avec le mock
    $manager = new MeetingManager($emailService);
    
    // Préparer un meeting valide
    $project = new Project();
    $project->setTitle('Projet Test');
    
    $meeting = new Meeting();
    $meeting->setMeetingType(MeetingType::ONLINE);
    $meeting->setProject($project);
    
    // Exécuter la méthode
    $result = $manager->validateAndNotify($meeting);
    
    // Vérifier le résultat
    $this->assertTrue($result);
}
```

---

## 🎯 Récapitulatif des exercices

| Exercice | Difficulté | Concepts |
|----------|-----------|----------|
| 1. Validation durée | ⭐ Facile | Assertions, exceptions |
| 2. Validation date | ⭐⭐ Moyen | DateTime, comparaisons |
| 3. MeetingReportManager | ⭐⭐ Moyen | Service complet, règles métier |
| 4. Test isOnline() | ⭐ Facile | Tests simples, boolean |
| 5. Data Provider | ⭐⭐⭐ Avancé | Optimisation des tests |
| 6. Mock service | ⭐⭐⭐ Avancé | Dépendances, mocks |

---

## 📖 Ressources pour aller plus loin

### Documentation officielle

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [Symfony Testing](https://symfony.com/doc/current/testing.html)
- [PHPUnit Assertions](https://phpunit.readthedocs.io/en/9.6/assertions.html)

### Concepts avancés

- **Test-Driven Development (TDD)** : Écrire les tests AVANT le code
- **Code Coverage** : Mesurer le pourcentage de code testé
- **Mocking** : Simuler des dépendances externes
- **Data Providers** : Tester plusieurs scénarios avec une seule méthode
- **Fixtures** : Préparer des données de test réutilisables

### Commandes utiles

```bash
# Exécuter avec couverture de code
php bin/phpunit --coverage-html coverage

# Exécuter avec détails
php bin/phpunit --testdox

# Exécuter un test spécifique
php bin/phpunit --filter testValidateDuration

# Exécuter avec verbosité
php bin/phpunit --verbose
```

---

## 🎓 Conseils pour réussir

1. **Commencez simple** : Un test à la fois
2. **Suivez le pattern AAA** : Arrange, Act, Assert
3. **Nommez clairement vos tests** : Le nom doit expliquer ce qui est testé
4. **Testez les cas limites** : Valeurs nulles, négatives, extrêmes
5. **Isolez vos tests** : Chaque test doit être indépendant
6. **Utilisez setUp()** : Pour initialiser les objets communs
7. **Commentez vos tests** : Expliquez le scénario testé

---

**Bon courage pour les exercices ! 🚀**
