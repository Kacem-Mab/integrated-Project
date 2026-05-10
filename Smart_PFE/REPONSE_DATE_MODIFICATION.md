# 📅 Pourquoi la date ne change pas lors de la modification d'un commentaire?

## 🔍 EXPLICATION

La date affichée sur les commentaires est la date de **création** (`created_at`), pas la date de **modification**.

### Structure actuelle de la table `comments`

```sql
CREATE TABLE comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,  -- Date de création
    -- ... autres colonnes
);
```

### Comportement actuel

1. **Lors de la création d'un commentaire**:
   - `created_at` est défini automatiquement à la date/heure actuelle
   - Cette date ne change JAMAIS par la suite

2. **Lors de la modification d'un commentaire**:
   - Le contenu est mis à jour
   - Les champs (subject, type, target, importance, reference) sont mis à jour
   - Mais `created_at` reste inchangé (c'est normal!)

## ✅ SOLUTION: Ajouter un champ `updated_at`

Si vous voulez suivre la date de dernière modification, il faut:

### Option 1: Ajouter manuellement la colonne (RECOMMANDÉ)

```sql
-- Ajouter la colonne updated_at
ALTER TABLE comments ADD updated_at TIMESTAMP NULL DEFAULT NULL;

-- Mettre à jour les commentaires existants
UPDATE comments SET updated_at = created_at WHERE updated_at IS NULL;
```

Ensuite, je peux mettre à jour le code pour:
1. Ajouter le champ `updated_at` dans l'entité `Comment.php`
2. Mettre à jour automatiquement `updated_at` lors de l'édition
3. Afficher "Modifié le: [date]" dans les templates

### Option 2: Utiliser ON UPDATE CURRENT_TIMESTAMP (MySQL)

```sql
ALTER TABLE comments ADD updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;
```

Cette option met à jour automatiquement la colonne à chaque modification de la ligne.

## 📊 AFFICHAGE PROPOSÉ

Avec le champ `updated_at`, l'affichage serait:

```
👤 John Doe
📅 Created: Feb 20, 2025 at 10:30
✏️ Updated: Feb 20, 2025 at 14:45  (si modifié)
```

## ❓ VOULEZ-VOUS AJOUTER CE CHAMP?

Si vous voulez que je l'ajoute, dites-moi et je vais:
1. ✅ Créer le fichier SQL pour ajouter la colonne
2. ✅ Mettre à jour l'entité `Comment.php`
3. ✅ Mettre à jour le contrôleur pour définir `updated_at` lors de l'édition
4. ✅ Mettre à jour les templates pour afficher la date de modification

## 🚫 SI VOUS NE VOULEZ PAS CE CHAMP

C'est parfaitement normal de garder uniquement `created_at`. Beaucoup d'applications fonctionnent ainsi:
- La date affichée est toujours la date de création
- Les utilisateurs savent quand le commentaire a été posté
- Pas besoin de suivre les modifications

## 📝 RÉSUMÉ

**Question**: Pourquoi la date ne change pas lors de la modification?

**Réponse**: Parce que c'est la date de **création** qui est affichée, pas la date de **modification**. C'est le comportement normal et attendu.

**Pour changer ce comportement**: Il faut ajouter un champ `updated_at` dans la base de données et mettre à jour le code.

**Recommandation**: Gardez le système actuel (uniquement `created_at`) sauf si vous avez vraiment besoin de suivre les modifications. C'est plus simple et suffisant pour la plupart des cas d'usage.
