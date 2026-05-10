# Workshop 3: Doctrine Doctor - Guide Complet 🏥

## 🎯 Objectif
Utiliser Doctrine Doctor pour analyser les problèmes de base de données (intégrité, sécurité, configuration, requêtes lentes).

---

## ✅ Étape 1: Vérifier l'Installation

### Commande:
```bash
composer show ahmed-bhs/doctrine-doctor
```

### Résultat attendu:
```
name     : ahmed-bhs/doctrine-doctor
versions : * v1.0.4
```

✅ Doctrine Doctor est déjà installé!

---

## ✅ Étape 2: Vérifier la Configuration

### Fichier 1: config/bundles.php

Vérifier que cette ligne existe:
```php
AhmedBhs\DoctrineDoctor\DoctrineDoctorBundle::class => ['dev' => true],
```

✅ Déjà configuré!

### Fichier 2: config/packages/doctrine_doctor.yaml

Vérifier que le fichier contient:
```yaml
doctrine_doctor:
    enabled: true
```

✅ Déjà configuré!

---

## 📝 Étape 3: Vider le Cache

### Commande:
```bash
php bin/console cache:clear
```

### Résultat attendu:
```
[OK] Cache for the "dev" environment was successfully cleared.
```

---

## 🚀 Étape 4: Lancer le Serveur

### Commande:
```bash
symfony server:start
```

### Résultat attendu:
```
[OK] Web server listening on http://127.0.0.1:8000
```

---

## 🌐 Étape 5: Accéder à une Page avec Tes Entités

### Option 1: Page Project
```
http://127.0.0.1:8000/project
```

### Option 2: Page Comment
```
http://127.0.0.1:8000/comment
```

### Option 3: Page Document
```
http://127.0.0.1:8000/document
```

**Choisis n'importe quelle page qui utilise tes entités (Project, Comment, Document)**

---

## 🔍 Étape 6: Ouvrir le Profiler Symfony

### Où trouver le profiler?

1. **En bas de la page**, tu verras une barre noire (Symfony Web Profiler)
2. Clique sur cette barre pour ouvrir le profiler
3. Cherche l'onglet **"Doctrine Doctor"**

### Si tu ne vois pas la barre de debug:

Vérifie que tu es en mode `dev`:
```bash
# Dans .env
APP_ENV=dev
```

---

## 📊 Étape 7: Analyser les Résultats

### Dans le panel "Doctrine Doctor", tu verras:

#### 1. **Integrity Issues** (Problèmes d'intégrité)
- Associations bidirectionnelles incohérentes
- Relations orphelines
- Champs nullable incorrects

#### 2. **Security Issues** (Problèmes de sécurité)
- Champs sensibles non protégés (password, token, etc.)
- Données non chiffrées

#### 3. **Configuration Issues** (Problèmes de configuration)
- Collation de tables différente
- InnoDB buffer pool trop petit
- Timezone mismatch

#### 4. **Slowest Queries** (Requêtes lentes)
- Les 3 requêtes les plus lentes
- Temps d'exécution
- Suggestions d'optimisation

---

## 📸 Étape 8: Faire des Captures d'Écran

### Captures à faire:

1. **Vue d'ensemble**: Capture du panel Doctrine Doctor complet
2. **Integrity**: Capture des problèmes d'intégrité
3. **Security**: Capture des problèmes de sécurité
4. **Configuration**: Capture des problèmes de configuration
5. **Slowest Queries**: Capture des requêtes lentes

---

## 📝 Étape 9: Documenter les Résultats

### Pour chaque problème trouvé, note:

1. **Type**: Integrity / Security / Configuration / Performance
2. **Gravité**: Critical / Warning / Info
3. **Description**: Qu'est-ce que le problème?
4. **Entité concernée**: Project / Comment / Document / Autre
5. **Action**: Corriger / Ignorer / Documenter

---

## ⚠️ IMPORTANT: Ne PAS Corriger les Problèmes!

**Pourquoi?**
- Risque de casser le code existant
- Risque de toucher le travail des collègues
- L'objectif du workshop est d'IDENTIFIER et DOCUMENTER, pas de corriger

**Ce que tu dois faire:**
- ✅ IDENTIFIER les problèmes
- ✅ DOCUMENTER les problèmes
- ✅ EXPLIQUER pourquoi tu ne corriges pas
- ❌ NE PAS corriger les problèmes

---

## 📊 Résultats Attendus

### Problèmes typiques que tu vas trouver:

#### 1. Timezone Mismatch (Critical)
```
MySQL timezone: Africa/Lagos
PHP timezone: Europe/Berlin
```
**Impact**: Problèmes de dates/heures

#### 2. Bidirectional Association Inconsistency (Warning)
```
Project::$members <-> ProjectMember::$project
```
**Impact**: Relations bidirectionnelles non synchronisées

#### 3. Nullable Creator Fields (Warning)
```
Comment::$author peut être null
```
**Impact**: Risque de données incohérentes

#### 4. Sensitive Fields Not Protected (Security)
```
User::$password non chiffré
User::$verificationToken non protégé
```
**Impact**: Risque de sécurité

#### 5. Collation Mismatch (Configuration)
```
22 tables avec collation différente
```
**Impact**: Problèmes de performance

#### 6. Slow Queries (Performance)
```
3 requêtes lentes identifiées
```
**Impact**: Performance de l'application

---

## 📝 Template de Rapport

```markdown
# Rapport Doctrine Doctor

## Résumé
- **Total de problèmes**: X
- **Critical**: X
- **Warning**: X
- **Configuration**: X
- **Security**: X

## Détails par Catégorie

### 1. Integrity Issues (X problèmes)
- Problème 1: Description
- Problème 2: Description

### 2. Security Issues (X problèmes)
- Problème 1: Description
- Problème 2: Description

### 3. Configuration Issues (X problèmes)
- Problème 1: Description
- Problème 2: Description

### 4. Slowest Queries (X requêtes)
- Requête 1: Description + Temps
- Requête 2: Description + Temps

## Conclusion
Les problèmes identifiés sont documentés mais non corrigés pour éviter 
les risques sur le code existant et le travail des collègues.
```

---

## ✅ Checklist du Workshop Doctrine Doctor

- [ ] Doctrine Doctor installé et vérifié
- [ ] Configuration vérifiée (bundles.php + doctrine_doctor.yaml)
- [ ] Cache vidé
- [ ] Serveur lancé
- [ ] Page avec entités accédée
- [ ] Profiler ouvert
- [ ] Panel "Doctrine Doctor" trouvé
- [ ] Captures d'écran prises
- [ ] Problèmes documentés
- [ ] Rapport créé

---

## 🚀 Commandes Rapides

```bash
# 1. Vérifier l'installation
composer show ahmed-bhs/doctrine-doctor

# 2. Vider le cache
php bin/console cache:clear

# 3. Lancer le serveur
symfony server:start

# 4. Ouvrir dans le navigateur
# http://127.0.0.1:8000/project

# 5. Cliquer sur la barre de debug en bas
# 6. Chercher "Doctrine Doctor"
# 7. Faire des captures d'écran
```

---

## 💡 Conseils

1. **Prends ton temps** pour analyser chaque problème
2. **Fais des captures claires** pour ton rapport
3. **Documente bien** chaque problème trouvé
4. **N'essaie PAS de corriger** les problèmes
5. **Explique au prof** pourquoi tu ne corriges pas

---

## ✅ Tu es Prêt!

Maintenant tu sais comment utiliser Doctrine Doctor pour ton workshop!

**Prochaine étape**: Faire les captures et créer le rapport final!
