# PHPStan - Commandes Simples 🚀

## 🎯 Les 4 Commandes Essentielles

### 1️⃣ Vérifier la version
```bash
vendor/bin/phpstan --version
```
**Résultat**: `PHPStan 2.1.40`

---

### 2️⃣ Analyser tes entités (Level 5)
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=5
```
**Résultat**: `Found 3 errors` (faux positifs sur `$id`)

---

### 3️⃣ Analyser tes entités (Level 8)
```bash
vendor/bin/phpstan analyse src/Entity/Project.php src/Entity/Comment.php src/Entity/Document.php --level=8
```
**Résultat**: `Found 9 errors` (faux positifs + Collections)

---

### 4️⃣ Analyser ton service
```bash
vendor/bin/phpstan analyse src/Service/ProjectManager.php --level=8
```
**Résultat**: `[OK] No errors` ✅

---

## 📊 Comment Lire les Résultats

### Exemple de résultat:
```
3/3 [============================] 100%

Line   Comment.php
-----  -------------------------------------------------------------------------
20     Property App\Entity\Comment::$id (int|null) is never assigned int

[ERROR] Found 3 errors
```

### Explication:
- **3/3**: 3 fichiers analysés
- **Line 20**: Erreur à la ligne 20
- **Property $id**: Concerne la propriété `$id`
- **Found 3 errors**: 3 erreurs trouvées

---

## ✅ C'est Tout!

Ces 4 commandes suffisent pour le workshop PHPStan!
