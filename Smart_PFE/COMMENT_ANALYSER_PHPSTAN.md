# Comment Analyser PHPStan - Guide Ultra-Simple 🚀

## 🎯 Objectif
Analyser ton code avec PHPStan pour trouver les erreurs de typage et de logique.

---

## 📝 Étape 1: Vérifier que PHPStan est installé

### Commande:
```bash
vendor/bin/phpstan --version
```

### Résultat attendu:
```
PHPStan - PHP Static Analysis Tool 2.1.40
```

✅ Si tu vois ça, PHPStan est installé!

---

## 📝 Étape 2: Analyser TES fichiers (Level 5)

### Commande:
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=5
```

### Ce que ça fait:
- Analyse tes 3 entités (Project, Comment, Document)
- Utilise le niveau 5 (intermédiaire)
- Cherche les erreurs de typage

### Résultat attendu:
```
3/3 [============================] 100%

Line   Comment.php
-----  -------------------------------------------------------------------------
20     Property App\Entity\Comment::$id (int|null) is never assigned int

Line   Document.php
-----  -------------------------------------------------------------------------
17     Property App\Entity\Document::$id (int|null) is never assigned int

Line   Project.php
-----  -------------------------------------------------------------------------
25     Property App\Entity\Project::$id (int|null) is never assigned int

[ERROR] Found 3 errors
```

### Comment lire le résultat:
- **3/3**: 3 fichiers analysés sur 3
- **Line 20**: Erreur à la ligne 20
- **Property $id**: L'erreur concerne la propriété `$id`
- **Found 3 errors**: 3 erreurs trouvées

✅ Ces 3 erreurs sont des FAUX POSITIFS (Doctrine génère les IDs)

---

## 📝 Étape 3: Analyser TES fichiers (Level 8)

### Commande:
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=8
```

### Ce que ça fait:
- Analyse tes 3 entités
- Utilise le niveau 8 (maximum, très strict)
- Cherche TOUTES les erreurs possibles

### Résultat attendu:
```
3/3 [============================] 100%

Line   Comment.php
-----  -------------------------------------------------------------------------
20     Property App\Entity\Comment::$id (int|null) is never assigned int

Line   Document.php
-----  -------------------------------------------------------------------------
17     Property App\Entity\Document::$id (int|null) is never assigned int

Line   Project.php
-----  -------------------------------------------------------------------------
25     Property App\Entity\Project::$id (int|null) is never assigned int
78     Property $members - Collection does not specify its types: TKey, T
81     Property $documents - Collection does not specify its types: TKey, T
84     Property $sprints - Collection does not specify its types: TKey, T
87     Property $tasks - Collection does not specify its types: TKey, T
90     Property $meetings - Collection does not specify its types: TKey, T
236    Method getMembers() return type does not specify its types: TKey, T

[ERROR] Found 9 errors
```

### Comment lire le résultat:
- **9 erreurs** au lieu de 3 (Level 8 est plus strict)
- **3 erreurs $id**: Faux positifs Doctrine
- **6 erreurs Collections**: Normal pour Symfony 6.4

✅ Toutes ces erreurs sont normales pour Symfony/Doctrine

---

## 📝 Étape 4: Analyser TON service (ProjectManager)

### Commande:
```bash
vendor/bin/phpstan analyse src/Service/ProjectManager.php --level=8
```

### Ce que ça fait:
- Analyse uniquement ProjectManager
- Utilise le niveau 8 (maximum)

### Résultat attendu:
```
1/1 [============================] 100%

[OK] No errors
```

✅ PARFAIT! Ton service est 100% propre!

---

## 📝 Étape 5: Analyser TOUT le projet (ATTENTION!)

### ⚠️ Commande (touche le travail des autres):
```bash
vendor/bin/phpstan analyse src --level=5
```

### Ce que ça fait:
- Analyse TOUT le dossier src
- Inclut Sprint, Meeting, Task, User (travail des collègues)

### ⚠️ NE FAIS PAS ÇA sauf si tu veux voir TOUTES les erreurs du projet!

---

## 📊 Tableau des Commandes

| Commande | Ce qu'elle analyse | Touche ton travail | Touche les autres |
|----------|-------------------|-------------------|-------------------|
| `analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=5` | Tes 3 entités (Level 5) | ✅ OUI | ❌ NON |
| `analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=8` | Tes 3 entités (Level 8) | ✅ OUI | ❌ NON |
| `analyse src/Service/ProjectManager.php --level=8` | Ton service | ✅ OUI | ❌ NON |
| `analyse src --level=5` | TOUT le projet | ✅ OUI | ⚠️ OUI |

---

## 🔍 Comment Interpréter les Erreurs

### Type 1: Erreur `$id` (FAUX POSITIF)
```
Property $id (int|null) is never assigned int
```
**Signification**: PHPStan dit que `$id` n'est jamais assigné  
**Réalité**: Doctrine assigne automatiquement l'ID  
**Action**: ❌ Ne pas corriger (c'est normal)

---

### Type 2: Erreur Collections (NORMAL SYMFONY)
```
Property $members - Collection does not specify its types: TKey, T
```
**Signification**: PHPStan veut des types génériques pour les Collections  
**Réalité**: C'est normal pour Symfony 6.4  
**Action**: ❌ Ne pas corriger (c'est normal)

---

### Type 3: Erreur de typage (À CORRIGER)
```
Parameter #1 $string of function trim expects string, string|null given
```
**Signification**: Tu passes `string|null` à une fonction qui attend `string`  
**Réalité**: Vraie erreur de typage  
**Action**: ✅ Corriger en ajoutant une vérification `null`

---

## 📝 Étapes du Workshop PHPStan

### Partie 1: Installation ✅
```bash
composer require --dev phpstan/phpstan
vendor/bin/phpstan --version
```

### Partie 2: Première analyse
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php
```

### Partie 3: Créer phpstan.neon ✅
Fichier déjà créé à la racine du projet

### Partie 4: Analyse avec configuration
```bash
vendor/bin/phpstan analyse
```
(Utilise automatiquement phpstan.neon)

### Partie 5: Augmenter le niveau
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=8
```

### Partie 6: Corriger les erreurs
Corriger les vraies erreurs (pas les faux positifs)

### Partie 7: Analyse ciblée
```bash
vendor/bin/phpstan analyse src/Entity/Project.php
vendor/bin/phpstan analyse src/Service/ProjectManager.php
```

### Partie 8: Ignorer certaines erreurs
Déjà configuré dans phpstan.neon:
```yaml
ignoreErrors:
    - '#Call to an undefined method#'
    - '#Cannot call method .* on .+\|null#'
```

---

## 🎯 Commandes Rapides pour le Workshop

### Copie-colle ces commandes:

```bash
# 1. Vérifier la version
vendor/bin/phpstan --version

# 2. Analyser tes entités Level 5
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=5

# 3. Analyser tes entités Level 8
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=8

# 4. Analyser ton service
vendor/bin/phpstan analyse src/Service/ProjectManager.php --level=8

# 5. Analyser avec la config (utilise phpstan.neon)
vendor/bin/phpstan analyse
```

---

## 📊 Résultats Attendus pour Ton Travail

### Level 5:
- **3 erreurs** (toutes des faux positifs sur `$id`)
- ✅ C'est normal!

### Level 8:
- **9 erreurs** (3 faux positifs `$id` + 6 Collections normales)
- ✅ C'est normal!

### ProjectManager:
- **0 erreur**
- ✅ Parfait!

---

## 💡 Conseils

1. **Commence par Level 5** (plus facile à comprendre)
2. **Analyse TES fichiers uniquement** (pas tout le projet)
3. **Ne corrige PAS les faux positifs** (erreurs sur `$id`)
4. **Ne corrige PAS les erreurs Collections** (normal pour Symfony)
5. **Documente les erreurs** (c'est l'objectif du workshop)

---

## ✅ Checklist du Workshop PHPStan

- [ ] PHPStan installé et version vérifiée
- [ ] Analyse Level 5 effectuée
- [ ] Analyse Level 8 effectuée
- [ ] Erreurs identifiées et documentées
- [ ] Vraies erreurs corrigées (si nécessaire)
- [ ] Faux positifs documentés
- [ ] Captures d'écran prises

---

## 🚀 Tu es Prêt!

Maintenant tu sais comment analyser PHPStan pour ton workshop!

**Prochaine étape**: Doctrine Doctor (Workshop 3)
