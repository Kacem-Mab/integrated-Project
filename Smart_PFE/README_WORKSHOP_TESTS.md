# 🎓 Workshop Tests Unitaires - Meeting & MeetingReport

## Vue d'ensemble complète du workshop Symfony 6.4 + PHPUnit

---

## 📦 Contenu du workshop

Ce workshop contient tout le nécessaire pour apprendre et pratiquer les tests unitaires avec Symfony 6.4 et PHPUnit.

### 📁 Fichiers créés

| Fichier | Description | Pour qui ? |
|---------|-------------|------------|
| `WORKSHOP_TESTS_UNITAIRES_MEETING.md` | Guide complet du workshop (50+ pages) | Tous les étudiants |
| `QUICK_START_TESTS_UNITAIRES.md` | Guide de démarrage rapide (5 min) | Débutants pressés |
| `RESULTATS_TESTS_MEETING.md` | Analyse détaillée des résultats | Analyse approfondie |
| `EXERCICES_SUPPLEMENTAIRES_TESTS.md` | 6 exercices pour approfondir | Étudiants avancés |
| `README_WORKSHOP_TESTS.md` | Ce fichier (vue d'ensemble) | Point d'entrée |

### 💻 Code source

| Fichier | Description | Lignes |
|---------|-------------|--------|
| `src/Service/MeetingManager.php` | Service métier avec règles de validation | ~60 |
| `tests/Service/MeetingManagerTest.php` | 7 tests unitaires complets | ~200 |

---

## 🎯 Objectifs pédagogiques

### Ce que vous allez apprendre

✅ Comprendre l'importance des tests unitaires  
✅ Générer un test avec `make:test`  
✅ Organiser les services et les tests  
✅ Implémenter des règles métier dans un service  
✅ Écrire des tests unitaires avec PHPUnit  
✅ Utiliser les assertions (`assertTrue`, `expectException`)  
✅ Exécuter les tests avec `php bin/phpunit`  
✅ Interpréter les résultats des tests  

### Compétences acquises

- **Niveau débutant** : Écrire et exécuter des tests simples
- **Niveau intermédiaire** : Tester des règles métier complexes
- **Niveau avancé** : Utiliser des mocks et data providers

---

## 🚀 Démarrage rapide (3 étapes)

### 1. Vérifier que tout est en place

```bash
# Vérifier que les fichiers existent
ls src/Service/MeetingManager.php
ls tests/Service/MeetingManagerTest.php
```

### 2. Exécuter les tests

```bash
php bin/phpunit tests/Service/MeetingManagerTest.php
```

### 3. Voir le résultat

```
.......                                                             7 / 7 (100%)

OK (7 tests, 11 assertions)
```

✅ **Si vous voyez ce résultat, tout fonctionne parfaitement !**

---

## 📚 Parcours d'apprentissage recommandé

### Pour les débutants

1. **Lire** : `QUICK_START_TESTS_UNITAIRES.md` (5 min)
2. **Exécuter** : Les tests pour voir le résultat
3. **Lire** : `WORKSHOP_TESTS_UNITAIRES_MEETING.md` (Parties 1-3)
4. **Comprendre** : Le code de `MeetingManager.php`
5. **Analyser** : Le code de `MeetingManagerTest.php`

### Pour les intermédiaires

1. **Lire** : `WORKSHOP_TESTS_UNITAIRES_MEETING.md` (complet)
2. **Analyser** : `RESULTATS_TESTS_MEETING.md`
3. **Pratiquer** : Exercices 1-3 de `EXERCICES_SUPPLEMENTAIRES_TESTS.md`
4. **Créer** : Vos propres tests pour d'autres entités

### Pour les avancés

1. **Réviser** : `WORKSHOP_TESTS_UNITAIRES_MEETING.md` (Partie 6)
2. **Pratiquer** : Exercices 4-6 de `EXERCICES_SUPPLEMENTAIRES_TESTS.md`
3. **Implémenter** : TDD (Test-Driven Development)
4. **Mesurer** : Code coverage avec PHPUnit

---

## 🧩 Règles métier implémentées

### Règle 1 : Champs obligatoires

```php
// Type obligatoire
if ($meeting->getMeetingType() === null) {
    throw new \InvalidArgumentException('Le type de meeting est obligatoire');
}

// Projet obligatoire
if ($meeting->getProject() === null) {
    throw new \InvalidArgumentException('Le projet est obligatoire');
}
```

### Règle 2 : Génération conditionnelle du lien

```php
// Le lien n'est autorisé QUE pour les meetings ONLINE
if ($meeting->hasOnlineLink() && !$meeting->isOnline()) {
    throw new \InvalidArgumentException(
        'Un lien de visioconférence ne peut être généré que pour un meeting de type ONLINE'
    );
}
```

---

## ✅ Les 7 tests unitaires

| # | Nom du test | Scénario | Résultat attendu |
|---|-------------|----------|------------------|
| 1 | `testValidateMeetingWithOnlineTypeAndLink` | Meeting ONLINE avec lien | ✅ Validation OK |
| 2 | `testValidateMeetingWithoutTypeThrowsException` | Meeting sans type | ❌ Exception |
| 3 | `testValidateMeetingWithoutProjectThrowsException` | Meeting sans projet | ❌ Exception |
| 4 | `testValidateMeetingWithInPersonTypeAndLinkThrowsException` | Meeting IN_PERSON avec lien | ❌ Exception |
| 5 | `testValidateMeetingWithInPersonTypeWithoutLink` | Meeting IN_PERSON sans lien | ✅ Validation OK |
| 6 | `testGenerateMeetingLinkForOnlineMeeting` | Génération lien ONLINE | ✅ Lien créé |
| 7 | `testGenerateMeetingLinkForInPersonMeetingReturnsNull` | Génération lien IN_PERSON | ✅ null retourné |

---

## 💡 Commandes essentielles

### Exécution des tests

```bash
# Tous les tests du projet
php bin/phpunit

# Tests spécifiques à MeetingManager
php bin/phpunit tests/Service/MeetingManagerTest.php

# Avec détails (testdox)
php bin/phpunit --testdox

# Un seul test
php bin/phpunit --filter testValidateMeetingWithOnlineTypeAndLink

# Avec verbosité
php bin/phpunit --verbose
```

### Génération de tests

```bash
# Créer un nouveau test
php bin/console make:test

# Choisir TestCase pour un test unitaire
```

---

## 📊 Statistiques du workshop

### Code créé

- **2 fichiers PHP** : 1 service + 1 fichier de tests
- **~260 lignes de code** : 60 lignes de service + 200 lignes de tests
- **7 tests unitaires** : Couvrant toutes les règles métier
- **11 assertions** : Vérifiant tous les cas possibles

### Documentation créée

- **5 fichiers Markdown** : ~500 lignes de documentation
- **Guide complet** : 50+ pages de contenu pédagogique
- **6 exercices supplémentaires** : Pour approfondir
- **Exemples de code** : 20+ snippets commentés

---

## 🎯 Concepts clés expliqués

### Test unitaire

Un test qui vérifie une **unité de code isolée** (une méthode, une fonction) sans dépendre de la base de données ou d'autres services externes.

**Avantages :**
- ⚡ Rapide (< 0.1 seconde)
- ✅ Isolé (pas de dépendances)
- 🔄 Reproductible (toujours le même résultat)

### Pattern AAA

Tous les tests suivent ce pattern :

1. **ARRANGE** : Préparer les données de test
2. **ACT** : Exécuter la méthode à tester
3. **ASSERT** : Vérifier le résultat

### Assertions courantes

```php
$this->assertTrue($value);              // Vérifie que $value est true
$this->assertFalse($value);             // Vérifie que $value est false
$this->assertNull($value);              // Vérifie que $value est null
$this->assertNotNull($value);           // Vérifie que $value n'est pas null
$this->assertEquals($expected, $actual); // Vérifie l'égalité
$this->assertStringContainsString($needle, $haystack); // Vérifie la présence
```

### Exceptions

```php
// Vérifier qu'une exception est levée
$this->expectException(\InvalidArgumentException::class);
$this->expectExceptionMessage('Le type de meeting est obligatoire');

// Exécuter le code qui doit lever l'exception
$this->meetingManager->validate($meeting);
```

---

## 🔍 Structure du code

### Service métier (`MeetingManager`)

```
MeetingManager
├── validate(Meeting $meeting): bool
│   ├── Vérifie le type (obligatoire)
│   ├── Vérifie le projet (obligatoire)
│   └── Vérifie le lien (conditionnel)
│
└── generateMeetingLink(Meeting $meeting): ?string
    └── Génère un lien uniquement si type = ONLINE
```

### Tests (`MeetingManagerTest`)

```
MeetingManagerTest
├── setUp(): void
│   └── Initialise le MeetingManager
│
├── Tests de validation
│   ├── testValidateMeetingWithOnlineTypeAndLink()
│   ├── testValidateMeetingWithoutTypeThrowsException()
│   ├── testValidateMeetingWithoutProjectThrowsException()
│   ├── testValidateMeetingWithInPersonTypeAndLinkThrowsException()
│   └── testValidateMeetingWithInPersonTypeWithoutLink()
│
└── Tests de génération de lien
    ├── testGenerateMeetingLinkForOnlineMeeting()
    └── testGenerateMeetingLinkForInPersonMeetingReturnsNull()
```

---

## 📖 Ressources supplémentaires

### Documentation officielle

- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [Symfony Testing](https://symfony.com/doc/current/testing.html)
- [PHPUnit Assertions](https://phpunit.readthedocs.io/en/9.6/assertions.html)

### Concepts avancés

- **TDD (Test-Driven Development)** : Écrire les tests avant le code
- **Code Coverage** : Mesurer le pourcentage de code testé
- **Mocking** : Simuler des dépendances externes
- **Data Providers** : Tester plusieurs scénarios avec une seule méthode

---

## ❓ FAQ

### Pourquoi tester sans base de données ?

Les tests unitaires sont **plus rapides** et **plus simples** sans base de données. Ils testent la logique métier pure, pas l'intégration avec la BDD.

### Quelle est la différence entre test unitaire et test d'intégration ?

| Critère | Test unitaire | Test d'intégration |
|---------|--------------|-------------------|
| Vitesse | ⚡ Très rapide | 🐌 Lent |
| Isolation | ✅ Totale | ❌ Dépend de la BDD |
| Objectif | Logique métier | Intégration complète |

### Combien de tests dois-je écrire ?

**Règle générale :** Au moins un test par règle métier + tests des cas limites (valeurs nulles, négatives, extrêmes).

### Que faire si un test échoue ?

1. Lire le message d'erreur
2. Identifier la ligne qui échoue
3. Vérifier les données de test
4. Déboguer le code métier
5. Relancer le test

---

## 🎓 Conclusion

Ce workshop vous a permis de :

✅ Comprendre l'importance des tests unitaires  
✅ Implémenter des règles métier dans un service  
✅ Écrire 7 tests unitaires complets  
✅ Exécuter et interpréter les résultats  
✅ Acquérir les bases pour créer vos propres tests  

### Prochaines étapes

1. **Pratiquer** : Faire les exercices supplémentaires
2. **Créer** : Vos propres services avec tests
3. **Approfondir** : TDD, mocking, code coverage
4. **Partager** : Vos connaissances avec vos collègues

---

## 📞 Support

Si vous avez des questions ou rencontrez des problèmes :

1. Relire le guide complet : `WORKSHOP_TESTS_UNITAIRES_MEETING.md`
2. Consulter les exercices : `EXERCICES_SUPPLEMENTAIRES_TESTS.md`
3. Vérifier les résultats attendus : `RESULTATS_TESTS_MEETING.md`

---

**Bon workshop et bon courage pour vos tests ! 🚀**

---

## 📝 Checklist de progression

- [ ] J'ai lu le Quick Start
- [ ] J'ai exécuté les tests avec succès
- [ ] J'ai compris le code de MeetingManager
- [ ] J'ai compris le code de MeetingManagerTest
- [ ] J'ai lu le guide complet
- [ ] J'ai fait l'exercice 1 (validation durée)
- [ ] J'ai fait l'exercice 2 (validation date)
- [ ] J'ai fait l'exercice 3 (MeetingReportManager)
- [ ] J'ai exploré les concepts avancés
- [ ] Je suis prêt à créer mes propres tests !

---

**Version du workshop :** 1.0  
**Date de création :** Mars 2026  
**Framework :** Symfony 6.4  
**PHP :** 8.1+  
**PHPUnit :** 10.5+
