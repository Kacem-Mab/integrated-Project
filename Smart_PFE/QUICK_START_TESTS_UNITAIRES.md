# 🚀 Quick Start - Tests Unitaires Meeting

## Guide rapide pour démarrer le workshop

### 📋 Prérequis

- Symfony 6.4 installé
- PHPUnit configuré
- PHP 8.1+

### ⚡ Étapes rapides (5 minutes)

#### 1. Créer le service métier

```bash
# Le fichier src/Service/MeetingManager.php est déjà créé
```

#### 2. Créer les tests

```bash
# Le fichier tests/Service/MeetingManagerTest.php est déjà créé
```

#### 3. Exécuter les tests

```bash
php bin/phpunit tests/Service/MeetingManagerTest.php
```

### ✅ Résultat attendu

```
.......                                                             7 / 7 (100%)

OK (7 tests, 11 assertions)
```

### 📚 Fichiers créés

```
projet/
├── src/Service/MeetingManager.php          ← Service métier
├── tests/Service/MeetingManagerTest.php    ← Tests unitaires
├── WORKSHOP_TESTS_UNITAIRES_MEETING.md     ← Guide complet
├── RESULTATS_TESTS_MEETING.md              ← Résultats détaillés
└── QUICK_START_TESTS_UNITAIRES.md          ← Ce fichier
```

### 🎯 Règles métier testées

1. **Type obligatoire** : Un meeting doit avoir un type
2. **Projet obligatoire** : Un meeting doit être lié à un projet
3. **Lien conditionnel** : Un lien ne peut être généré QUE pour un meeting ONLINE

### 🧪 Les 7 tests

| Test | Vérifie |
|------|---------|
| Test 1 | Meeting ONLINE avec lien → ✅ OK |
| Test 2 | Meeting sans type → ❌ Exception |
| Test 3 | Meeting sans projet → ❌ Exception |
| Test 4 | Meeting IN_PERSON avec lien → ❌ Exception |
| Test 5 | Meeting IN_PERSON sans lien → ✅ OK |
| Test 6 | Génération lien ONLINE → ✅ Lien créé |
| Test 7 | Génération lien IN_PERSON → ✅ null |

### 💡 Commandes essentielles

```bash
# Tous les tests
php bin/phpunit

# Tests spécifiques
php bin/phpunit tests/Service/MeetingManagerTest.php

# Avec détails
php bin/phpunit --testdox

# Un seul test
php bin/phpunit --filter testValidateMeetingWithOnlineTypeAndLink
```

### 🔍 Comprendre un test

```php
public function testValidateMeetingWithOnlineTypeAndLink(): void
{
    // ARRANGE : Préparer les données
    $meeting = new Meeting();
    $meeting->setMeetingType(MeetingType::ONLINE);
    $meeting->setProject($project);
    $meeting->setMeetingLink('https://meet.google.com/abc');

    // ACT : Exécuter la méthode
    $result = $this->meetingManager->validate($meeting);

    // ASSERT : Vérifier le résultat
    $this->assertTrue($result);
}
```

### 📖 Documentation complète

Pour plus de détails, consultez :
- `WORKSHOP_TESTS_UNITAIRES_MEETING.md` : Guide complet du workshop
- `RESULTATS_TESTS_MEETING.md` : Analyse détaillée des résultats

### 🎓 Concepts clés

- **Test unitaire** : Teste une unité de code isolée (sans BDD)
- **AAA Pattern** : Arrange, Act, Assert
- **Assertion** : Vérification d'une condition
- **Exception** : Erreur levée quand une règle métier n'est pas respectée

### ❓ FAQ

**Q : Pourquoi tester sans base de données ?**  
R : Tests plus rapides, plus simples, et isolés.

**Q : Que teste-t-on exactement ?**  
R : La logique métier pure (règles de validation).

**Q : Combien de temps prennent les tests ?**  
R : < 0.1 seconde pour 7 tests.

**Q : Puis-je modifier les tests ?**  
R : Oui ! Ajoutez vos propres scénarios de test.

### 🚀 Prochaines étapes

1. Exécuter les tests : `php bin/phpunit tests/Service/MeetingManagerTest.php`
2. Lire le guide complet : `WORKSHOP_TESTS_UNITAIRES_MEETING.md`
3. Ajouter vos propres tests
4. Créer un service `MeetingReportManager` avec ses tests

---

**Bon workshop ! 🎉**
